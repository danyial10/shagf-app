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

    // The free-trial package id, and the slot statuses that mean the customer
    // actually has the session booked (anything else = took it, never booked).
    const FREE_TRIAL_PACKAGE = 384;
    const BOOKED_STATUSES = ['scheduled', 'confirmed', 'completed'];

    // A transferred package keeps the original order number with a -T… suffix
    // (e.g. SH-1782142901205-T1784552008). It is not a new sale — the revenue
    // was already counted when the package was first bought.
    // TODO: replace this with a proper transfer flag on the order.
    const TRANSFER_MARK = '%-T%';

    /**
     * Customers that must never count: any account whose name or email contains
     * "test", plus anything manually added to crm_excluded_customers.
     */
    private $excludedCache = null;
    private function excludedCustomerIds()
    {
        if ($this->excludedCache !== null) { return $this->excludedCache; }
        $a = \DB::table('user_profiles')->where('name', 'like', '%test%')->pluck('user_id')->all();
        $b = \DB::table('users')->where('email', 'like', '%test%')->pluck('id')->all();
        $c = \Schema::hasTable('crm_excluded_customers')
            ? \DB::table('crm_excluded_customers')->pluck('customer_id')->all() : [];
        return $this->excludedCache = array_values(array_unique(array_merge($a, $b, $c)));
    }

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
        $ex = $this->excludedCustomerIds();   // never hand test accounts to a rep
        if (count($ex)) { $q->whereNotIn('id', $ex); }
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

    /**
     * GET admin/crm/metric/{key}?start_date&end_date
     * The actual records behind a dashboard number. Each query mirrors the exact
     * filters used by Admin\DashboardController@dashboard, so the list can be
     * counted against the tile.
     */
    public function metric($key, Request $request)
    {
        $s = $request->input('start_date');
        $e = $request->input('end_date');
        $from = $s ? $s . ' 00:00:00' : null;
        $to = $e ? $e . ' 23:59:59' : null;
        $now = Carbon::now();
        $LIMIT = 200;
        $excluded = $this->excludedCustomerIds();

        // paid-order base used by revenue / active / expired / pending
        $paid = function () use ($from, $to, $excluded) {
            $q = \DB::table('orders')->where('orders.order_status_id', 1)->whereIn('orders.payment_status_id', [2, 7]);
            if ($from && $to) { $q->whereBetween('orders.created_at', [$from, $to]); }
            if (count($excluded)) { $q->whereNotIn('orders.user_id', $excluded); }
            return $q;
        };
        // who paid, on what: orders.package_name is almost always empty, so the
        // package title comes from the packages table (cakes) via package_id.
        $withCustomer = function ($q) {
            return $q->leftJoin('user_profiles', 'user_profiles.user_id', '=', 'orders.user_id')
                     ->leftJoin('cakes', 'cakes.id', '=', 'orders.package_id');
        };
        $orderCols = ['orders.id', 'orders.order_id', 'user_profiles.name as customer', 'orders.mobile',
            'cakes.title as package_title', 'orders.package_name', 'orders.total_price',
            'orders.payment_option', 'orders.created_at', 'orders.expiry_date'];
        $orderColumns = ['ID', 'Order', 'Customer', 'Mobile', 'Package', 'Amount', 'Paid via', 'Created', 'Expiry'];
        $mapOrder = function ($r) {
            $pkg = $r->package_name ?: ($r->package_title ?: null);
            return [$r->id, $r->order_id, $r->customer, $r->mobile, $pkg, $r->total_price,
                $r->payment_option, substr((string) $r->created_at, 0, 10), substr((string) $r->expiry_date, 0, 10)];
        };

        $columns = []; $rows = []; $total = 0; $sum = null; $summary = null; $extra = null;

        switch ($key) {
            case 'revenue':
                // real package sales only — the free trial is excluded (it is
                // always 0.00, so the money total is unchanged).
                $q = $paid()->where(function ($w) {
                    $w->whereNull('orders.package_id')->orWhere('orders.package_id', '!=', self::FREE_TRIAL_PACKAGE);
                })->where(function ($w) {
                    // transfers: the package was moved to another person, so the
                    // money was already counted on the original sale.
                    $w->whereNull('orders.order_id')->orWhere('orders.order_id', 'not like', self::TRANSFER_MARK);
                });
                $total = (clone $q)->count();
                $sum = (float) (clone $q)->sum('total_price');
                $summary = 'Paid packages only — free trials and transfers excluded.';
                $data = $withCustomer($q)->orderBy('orders.id', 'desc')->limit($LIMIT)->get($orderCols);
                $columns = $orderColumns; $rows = $data->map($mapOrder)->all();
                break;

            case 'active_sale':
                $q = \DB::table('orders')->where('orders.order_status_id', 1)->whereIn('orders.payment_status_id', [2, 7])
                    ->where('orders.expiry_date', '>=', $now);
                if (count($excluded)) { $q->whereNotIn('orders.user_id', $excluded); }
                if ($from && $to) { $q->whereBetween('orders.date_of_purchase', [$from, $to]); }
                $total = (clone $q)->count();
                $data = $withCustomer($q)->orderBy('orders.id', 'desc')->limit($LIMIT)->get($orderCols);
                $columns = $orderColumns; $rows = $data->map($mapOrder)->all();
                break;

            case 'expire_sale':
                $q = $paid()->where('orders.payment_option', '!=', 'Free')->where('orders.expiry_date', '<=', $now);
                $total = (clone $q)->count();
                $data = $withCustomer($q)->orderBy('orders.id', 'desc')->limit($LIMIT)->get($orderCols);
                $columns = $orderColumns; $rows = $data->map($mapOrder)->all();
                break;

            case 'pending_requests':
                $q = $paid()->whereNull('orders.service_provider_id')
                    ->whereNotExists(function ($sub) {
                        $sub->select(\DB::raw(1))->from('order_items')
                            ->whereRaw('order_items.order_id = orders.id')
                            ->whereIn('order_items.product_id', [383, 384]);
                    });
                $total = (clone $q)->count();
                $data = $withCustomer($q)->orderBy('orders.id', 'desc')->limit($LIMIT)->get($orderCols);
                $columns = $orderColumns; $rows = $data->map($mapOrder)->all();
                break;

            case 'free_package':
                // Who took a free trial — and did they actually book the session?
                // Booked = the order has a slot with status scheduled/confirmed/
                // completed. Everyone else took the trial but never booked it.
                $q = \DB::table('orders')->where('orders.package_id', self::FREE_TRIAL_PACKAGE);
                if ($from && $to) { $q->whereBetween('orders.created_at', [$from, $to]); }
                if (count($excluded)) { $q->whereNotIn('orders.user_id', $excluded); }
                $total = (clone $q)->count();
                $bookedTotal = (clone $q)->whereExists(function ($sub) {
                    $sub->select(\DB::raw(1))->from('service_provider_slots')
                        ->whereRaw('service_provider_slots.order_id = orders.id')
                        ->whereIn('service_provider_slots.status', self::BOOKED_STATUSES);
                })->count();
                $summary = $bookedTotal . ' booked the session · ' . ($total - $bookedTotal) . ' took the trial but never booked.';

                $data = $withCustomer($q)->orderBy('orders.id', 'desc')->limit($LIMIT)
                    ->get(['orders.id', 'orders.order_id', 'user_profiles.name as customer', 'orders.mobile', 'orders.created_at']);
                // latest slot per order
                $slots = [];
                $ids = $data->pluck('id')->all();
                if (count($ids)) {
                    foreach (\DB::table('service_provider_slots')->whereIn('order_id', $ids)
                        ->orderBy('id', 'desc')->get(['order_id', 'status', 'date']) as $sl) {
                        if (!isset($slots[$sl->order_id])) { $slots[$sl->order_id] = $sl; }
                    }
                }
                $columns = ['ID', 'Order', 'Customer', 'Mobile', 'Taken on', 'Booked?', 'Session status', 'Session date'];
                $rows = $data->map(function ($r) use ($slots) {
                    $sl = isset($slots[$r->id]) ? $slots[$r->id] : null;
                    $isBooked = $sl && in_array(strtolower((string) $sl->status), self::BOOKED_STATUSES);
                    return [$r->id, $r->order_id, $r->customer, $r->mobile,
                        substr((string) $r->created_at, 0, 10),
                        $isBooked ? 'Yes' : 'No',
                        $sl ? $sl->status : 'not booked',
                        $sl ? substr((string) $sl->date, 0, 10) : null];
                })->all();
                break;

            case 'active_users':
                $q = \DB::table('users')->where('users.type', 6)->where('users.status', 'active');
                if ($from && $to) { $q->whereBetween('users.created_at', [$from, $to]); }
                if (count($excluded)) { $q->whereNotIn('users.id', $excluded); }
                $total = (clone $q)->count();
                $data = $q->leftJoin('user_profiles', 'user_profiles.user_id', '=', 'users.id')
                    ->leftJoin('cities', 'cities.id', '=', 'user_profiles.city_id')
                    ->orderBy('users.id', 'desc')->limit($LIMIT)
                    ->get(['users.id', 'user_profiles.name as customer', 'users.mobileno', 'cities.title as city', 'users.created_at', 'users.status']);
                $columns = ['ID', 'Customer', 'Mobile', 'City', 'Registered', 'Status'];
                $rows = $data->map(function ($r) {
                    return [$r->id, $r->customer, $r->mobileno, $r->city, substr((string) $r->created_at, 0, 10), $r->status];
                })->all();
                break;

            case 'total_sessions':
                $q = \DB::table('service_provider_slots')->where('service_provider_slots.status', 'scheduled');
                if ($from && $to) { $q->whereBetween('service_provider_slots.created_at', [$from, $to]); }
                if (count($excluded)) { $q->whereNotIn('service_provider_slots.user_id', $excluded); }
                $total = (clone $q)->count();
                $data = $q->leftJoin('user_profiles', 'user_profiles.user_id', '=', 'service_provider_slots.user_id')
                    ->orderBy('service_provider_slots.id', 'desc')->limit($LIMIT)
                    ->get(['service_provider_slots.id', 'user_profiles.name as customer', 'service_provider_slots.date', 'service_provider_slots.time', 'service_provider_slots.status', 'service_provider_slots.created_at']);
                $columns = ['ID', 'Customer', 'Date', 'Time', 'Status', 'Created'];
                $rows = $data->map(function ($r) {
                    return [$r->id, $r->customer, substr((string) $r->date, 0, 10), $r->time, $r->status, substr((string) $r->created_at, 0, 10)];
                })->all();
                break;

            case 'newusers':
                $q = \DB::table('users')->where('users.type', 6);
                if ($from && $to) { $q->whereBetween('users.created_at', [$from, $to]); }
                if (count($excluded)) { $q->whereNotIn('users.id', $excluded); }
                $total = (clone $q)->count();
                // city breakdown over ALL of them (not a page sample)
                $cities = (clone $q)->leftJoin('user_profiles', 'user_profiles.user_id', '=', 'users.id')
                    ->leftJoin('cities', 'cities.id', '=', 'user_profiles.city_id')
                    ->select(\DB::raw('COALESCE(cities.title, "Unknown") as city'), \DB::raw('count(*) as c'))
                    ->groupBy('city')->orderBy('c', 'desc')->limit(10)->get();
                $extra = $cities->map(function ($r) { return ['city' => $r->city, 'count' => (int) $r->c]; })->all();
                $data = (clone $q)->leftJoin('user_profiles', 'user_profiles.user_id', '=', 'users.id')
                    ->leftJoin('cities', 'cities.id', '=', 'user_profiles.city_id')
                    ->orderBy('users.id', 'desc')->limit($LIMIT)
                    ->get(['users.id', 'user_profiles.name as customer', 'users.mobileno', 'cities.title as city', 'users.created_at', 'users.status']);
                $columns = ['ID', 'Customer', 'Mobile', 'City', 'Registered', 'Status'];
                $rows = $data->map(function ($r) {
                    return [$r->id, $r->customer, $r->mobileno, $r->city, substr((string) $r->created_at, 0, 10), $r->status];
                })->all();
                break;

            default:
                return $this->sendNotOk('Unknown metric', 400);
        }

        return $this->sendOk([
            'key' => $key, 'total' => $total, 'sum' => $sum, 'summary' => $summary, 'extra' => $extra,
            'shown' => count($rows), 'limit' => $LIMIT,
            'columns' => $columns, 'rows' => $rows,
        ], 'ok', 200);
    }

    // GET admin/crm/excluded — who is excluded from every CRM number
    public function excludedList()
    {
        $auto = \DB::table('users')->leftJoin('user_profiles', 'user_profiles.user_id', '=', 'users.id')
            ->whereRaw("(user_profiles.name LIKE '%test%' OR users.email LIKE '%test%')")
            ->orderBy('users.id', 'desc')->limit(500)
            ->get(['users.id', 'user_profiles.name as name', 'users.email']);
        $manual = \Schema::hasTable('crm_excluded_customers')
            ? \DB::table('crm_excluded_customers')->orderBy('id', 'desc')->get() : collect();
        return $this->sendOk([
            'auto_count' => $auto->count(),
            'auto' => $auto->map(function ($u) { return ['id' => $u->id, 'name' => $u->name, 'email' => $u->email]; })->all(),
            'manual' => $manual,
            'total' => count($this->excludedCustomerIds()),
        ], 'ok', 200);
    }

    // POST admin/crm/excluded {customer_id, reason?} — exclude an account by hand
    public function excludeAdd(Request $request)
    {
        $id = (int) $request->input('customer_id');
        if (!$id) { return $this->sendNotOk('customer_id required', 400); }
        $u = User::with('userprofile')->find($id);
        $exists = \DB::table('crm_excluded_customers')->where('customer_id', $id)->exists();
        if (!$exists) {
            \DB::table('crm_excluded_customers')->insert([
                'customer_id' => $id,
                'name' => ($u && $u->userprofile) ? $u->userprofile->name : null,
                'reason' => $request->input('reason'),
                'created_by' => $this->me()->id,
                'created_at' => Carbon::now(),
            ]);
        }
        return $this->sendOk([], 'excluded', 200);
    }

    // DELETE admin/crm/excluded/{id} — put an account back into the numbers
    public function excludeRemove($id)
    {
        \DB::table('crm_excluded_customers')->where('customer_id', (int) $id)->delete();
        return $this->sendOk([], 'removed', 200);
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
        $ex = $this->excludedCustomerIds();
        if (count($ex)) { $q->whereNotIn('customer_id', $ex); }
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
