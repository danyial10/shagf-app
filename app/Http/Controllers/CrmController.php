<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\User;
use App\CrmRep;
use App\CrmAssignment;
use App\CrmFollowup;
use App\CrmBooking;
use Carbon\Carbon;
use JWTAuth;

/**
 * CRM sales workflow: rep rotation, round-robin ownership, follow-ups, bookings.
 * "One lead, one owner, always." A rep owns a customer through subscription and
 * renewal. Agents see only their own customers; the sales manager sees all.
 */
class CrmController extends ApiBaseController
{
    // The free-session package a rep books for a lead. A customer with an order
    // of this name has a booked free trial (recorded by the system).
    const FREE_TRIAL = 'Free trial (one session)';

    private function me()
    {
        return JWTAuth::parseToken()->authenticate();
    }

    private function activeReps()
    {
        return CrmRep::where('active', 1)->orderBy('sort_order')->orderBy('id')->get();
    }

    private function isRep($userId)
    {
        return CrmRep::where('user_id', $userId)->where('active', 1)->exists();
    }

    // GET admin/crm/reps
    public function getReps()
    {
        $reps = CrmRep::orderBy('sort_order')->orderBy('id')->get();
        $users = User::whereIn('id', $reps->pluck('user_id')->all())->get()->keyBy('id');
        $out = $reps->map(function ($r) use ($users) {
            $u = $users->get($r->user_id);
            return [
                'id' => $r->id,
                'user_id' => $r->user_id,
                'name' => $r->name,
                'active' => (int) $r->active,
                'mobile' => $u ? $u->mobileno : null,
            ];
        });
        return $this->sendOk($out, 'ok', 200);
    }

    // POST admin/crm/reps  { reps: [{user_id, name, active}] } — replaces the rotation
    public function syncReps(Request $request)
    {
        $reps = $request->input('reps', []);
        CrmRep::truncate();
        $i = 0;
        foreach ($reps as $r) {
            if (empty($r['user_id']) && empty($r['name'])) {
                continue;
            }
            CrmRep::create([
                'user_id' => isset($r['user_id']) ? (int) $r['user_id'] : 0,
                'name' => isset($r['name']) && $r['name'] !== '' ? $r['name'] : ('Rep ' . ($i + 1)),
                'active' => isset($r['active']) ? (int) $r['active'] : 1,
                'sort_order' => $i,
            ]);
            $i++;
        }
        return $this->sendOk([], 'saved', 200);
    }

    // Resolve a dashboard user's display name from their id.
    // GET admin/crm/user-name/{id}
    public function userName($id)
    {
        $u = User::with('userprofile')->find($id);
        if (!$u) {
            return $this->sendOk(['name' => null], 'ok', 200);
        }
        $name = ($u->userprofile && $u->userprofile->name) ? $u->userprofile->name : ($u->email ?: ('User #' . $id));
        return $this->sendOk(['name' => $name], 'ok', 200);
    }

    // POST admin/crm/distribute {since?} — DAILY distribution: assign only NEW
    // unassigned customers (registered on/after `since`, default today) to the
    // active reps. Already-assigned/contacted customers are never touched, and a
    // rep who is off today is simply left inactive so they get no new leads.
    public function distribute(Request $request)
    {
        $reps = $this->activeReps();
        if ($reps->count() === 0) {
            return $this->sendNotOk('No active reps', 400);
        }
        $since = $request->input('since') ?: Carbon::now()->toDateString();
        $repUserIds = $reps->pluck('user_id')->values()->all();
        $assigned = CrmAssignment::pluck('customer_id')->all();

        $q = User::where('type', 6)->whereDate('created_at', '>=', $since);
        if (count($assigned)) {
            $q->whereNotIn('id', $assigned);
        }
        $customers = $q->orderBy('id')->pluck('id')->all();

        $n = count($repUserIds);
        $start = CrmAssignment::count(); // keep the rotation balanced across runs
        $count = 0;
        foreach ($customers as $idx => $cid) {
            CrmAssignment::create([
                'customer_id' => $cid,
                'owner_user_id' => $repUserIds[($start + $idx) % $n],
                'source' => 'auto',
                'assigned_at' => Carbon::now(),
            ]);
            $count++;
        }
        return $this->sendOk(['assigned' => $count, 'since' => $since], 'ok', 200);
    }

    // POST admin/crm/reset — clear all assignments (manager only)
    public function resetAssignments()
    {
        if ($this->isRep($this->me()->id)) {
            return $this->sendNotOk('Not allowed', 403);
        }
        CrmAssignment::truncate();
        return $this->sendOk([], 'reset', 200);
    }

    // GET admin/crm/assignments — ownership + last follow-up + booking flag (scoped)
    public function assignments()
    {
        $me = $this->me();
        $q = CrmAssignment::query();
        if ($this->isRep($me->id)) {
            $q->where('owner_user_id', $me->id);
        }
        $rows = $q->get();
        $custIds = $rows->pluck('customer_id')->all();
        $follows = CrmFollowup::whereIn('customer_id', $custIds)->orderBy('id')->get()->groupBy('customer_id');
        $bookings = CrmBooking::whereIn('customer_id', $custIds)->get()->groupBy('customer_id');
        $repNames = CrmRep::get()->keyBy('user_id');
        // customer info (name / mobile / city) — this endpoint is the scoped
        // source for the sales lists, so an agent only ever receives their own.
        $users = User::whereIn('id', $custIds)->with('userprofile.city')->get()->keyBy('id');
        // PAID orders per customer, EXCLUDING the free trial (so new/renewal is
        // real subscriptions only): 0 = new user, 1 = new, 2+ = renewal.
        $orderCounts = \DB::table('orders')->whereIn('user_id', $custIds)
            ->where('package_name', '!=', self::FREE_TRIAL)
            ->select('user_id', \DB::raw('count(*) as c'))->groupBy('user_id')->pluck('c', 'user_id');
        // customers who booked a free trial — this is recorded by the system, so
        // "booked" surfaces automatically (no manual booking).
        $freeTrial = array_flip(\DB::table('orders')->whereIn('user_id', $custIds)
            ->where('package_name', self::FREE_TRIAL)->distinct()->pluck('user_id')->all());

        $out = $rows->map(function ($a) use ($follows, $bookings, $repNames, $users, $orderCounts, $freeTrial) {
            $f = isset($follows[$a->customer_id]) ? $follows[$a->customer_id]->last() : null;
            $rep = $repNames->get($a->owner_user_id);
            $u = $users->get($a->customer_id);
            $prof = $u ? $u->userprofile : null;
            return [
                'customer_id' => $a->customer_id,
                'owner_user_id' => $a->owner_user_id,
                'owner_name' => $rep ? $rep->name : null,
                'name' => $prof ? $prof->name : null,
                'mobile' => $u ? $u->mobileno : null,
                'city' => ($prof && $prof->city) ? $prof->city->title : null,
                'orders' => isset($orderCounts[$a->customer_id]) ? (int) $orderCounts[$a->customer_id] : 0,
                'last_status' => $f ? $f->status : null,
                'last_type' => $f ? $f->type : null,
                'next_follow_date' => $f ? $f->next_follow_date : null,
                'booked' => isset($freeTrial[$a->customer_id]) || isset($bookings[$a->customer_id]),
            ];
        });
        return $this->sendOk($out, 'ok', 200);
    }

    // GET admin/crm/customer/{id} — CRM detail for one customer
    public function customer($id)
    {
        $a = CrmAssignment::where('customer_id', $id)->first();
        $repNames = CrmRep::get()->keyBy('user_id');
        $owner = $a ? $repNames->get($a->owner_user_id) : null;
        return $this->sendOk([
            'assignment' => $a ? [
                'owner_user_id' => $a->owner_user_id,
                'owner_name' => $owner ? $owner->name : null,
                'source' => $a->source,
            ] : null,
            'followups' => CrmFollowup::where('customer_id', $id)->orderBy('id')->get(),
            'bookings' => CrmBooking::where('customer_id', $id)->orderBy('id')->get(),
        ], 'ok', 200);
    }

    // POST admin/crm/followup {customer_id,type,status,note,next_follow_date}
    public function addFollowup(Request $request)
    {
        $me = $this->me();
        $cid = $request->input('customer_id');
        if (!$cid) {
            return $this->sendNotOk('customer_id required', 400);
        }
        $a = CrmAssignment::where('customer_id', $cid)->first();
        $f = CrmFollowup::create([
            'customer_id' => $cid,
            'owner_user_id' => $a ? $a->owner_user_id : $me->id,
            'created_by' => $me->id,
            'type' => $request->input('type', 'Follow-up'),
            'status' => $request->input('status'),
            'note' => $request->input('note'),
            'next_follow_date' => $request->input('next_follow_date') ?: null,
            'created_at' => Carbon::now(),
        ]);
        // a "Booked" follow-up is also a booking credited to the acting rep
        if (strtolower((string) $request->input('status')) === 'booked') {
            CrmBooking::create([
                'customer_id' => $cid,
                'rep_user_id' => $me->id,
                'session_date' => $request->input('next_follow_date') ?: null,
                'status' => 'booked',
                'created_at' => Carbon::now(),
            ]);
        }
        return $this->sendOk($f, 'saved', 200);
    }

    // POST admin/crm/book {customer_id, session_date, note} — credits the acting rep
    public function book(Request $request)
    {
        $me = $this->me();
        $cid = $request->input('customer_id');
        if (!$cid) {
            return $this->sendNotOk('customer_id required', 400);
        }
        $b = CrmBooking::create([
            'customer_id' => $cid,
            'rep_user_id' => $me->id,
            'session_date' => $request->input('session_date') ?: null,
            'status' => 'booked',
            'created_at' => Carbon::now(),
        ]);
        $a = CrmAssignment::where('customer_id', $cid)->first();
        CrmFollowup::create([
            'customer_id' => $cid,
            'owner_user_id' => $a ? $a->owner_user_id : $me->id,
            'created_by' => $me->id,
            'type' => 'Follow-up',
            'status' => 'Booked',
            'note' => $request->input('note', 'Free session booked'),
            'next_follow_date' => $request->input('session_date') ?: null,
            'created_at' => Carbon::now(),
        ]);
        return $this->sendOk($b, 'booked', 200);
    }

    // POST admin/crm/reassign {customer_id, owner_user_id} — manual override
    public function reassign(Request $request)
    {
        $cid = $request->input('customer_id');
        $owner = $request->input('owner_user_id');
        if (!$cid || !$owner) {
            return $this->sendNotOk('customer_id and owner_user_id required', 400);
        }
        $a = CrmAssignment::where('customer_id', $cid)->first();
        if ($a) {
            $a->owner_user_id = $owner;
            $a->source = 'manual';
            $a->save();
        } else {
            CrmAssignment::create([
                'customer_id' => $cid,
                'owner_user_id' => $owner,
                'source' => 'manual',
                'assigned_at' => Carbon::now(),
            ]);
        }
        return $this->sendOk([], 'reassigned', 200);
    }

    // GET admin/crm/distribution — per-rep counts for the manager table
    public function distribution()
    {
        $today = Carbon::now()->toDateString();
        $reps = CrmRep::orderBy('sort_order')->orderBy('id')->get();
        $out = $reps->map(function ($r) use ($today) {
            return [
                'name' => $r->name,
                'user_id' => $r->user_id,
                'active' => (int) $r->active,
                'owned' => CrmAssignment::where('owner_user_id', $r->user_id)->count(),
                'bookings' => CrmBooking::where('rep_user_id', $r->user_id)->count(),
                'due_today' => CrmFollowup::where('owner_user_id', $r->user_id)->whereDate('next_follow_date', $today)->count(),
            ];
        });
        return $this->sendOk($out, 'ok', 200);
    }
}
