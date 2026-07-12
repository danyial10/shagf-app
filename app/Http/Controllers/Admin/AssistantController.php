<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Order;
use App\ServiceProviderSlot;
use App\User;
use Carbon\Carbon;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * AI assistant for the admin dashboard.
 *
 * Talks to the Claude API over raw HTTP (Guzzle) because this project runs
 * Laravel 5.5 / PHP 7.4, where the official anthropic-ai/sdk (PHP 8.1+) can't
 * install. The API key is read from env ANTHROPIC_API_KEY and never leaves the
 * server. Claude answers with real numbers by calling the tools defined below
 * (currently get_top_performers) — the tool executes a DB query here and the
 * result is fed back to the model.
 */
class AssistantController extends Controller
{
    /** Anthropic Messages endpoint. */
    const API_URL = 'https://api.anthropic.com/v1/messages';

    /** Safety cap on the tool-use loop so a bad turn can't spin forever. */
    const MAX_TOOL_ROUNDS = 5;

    public function chat(Request $request)
    {
        $apiKey = env('ANTHROPIC_API_KEY');
        if (!$apiKey) {
            return response()->json([
                'success' => false,
                'message' => 'AI assistant is not configured yet (missing ANTHROPIC_API_KEY).',
            ], 503);
        }

        // Accept either a single message or a running history from the frontend.
        $history = $request->input('messages');
        if (!is_array($history) || empty($history)) {
            $userText = trim((string) $request->input('message', ''));
            if ($userText === '') {
                return response()->json(['success' => false, 'message' => 'Empty message.'], 422);
            }
            $history = [['role' => 'user', 'content' => $userText]];
        }

        $model  = env('ANTHROPIC_MODEL', 'claude-opus-4-8');
        $client = new Client(['timeout' => 60]);

        $system = "You are \"شغف\", the analytical business assistant for the owner of the Shagf admin "
            . "dashboard. Shagf is a personal-training marketplace (trainers deliver sessions to customers). "
            . "You have tools for dashboard stats (any period), monthly revenue, and top performers.\n\n"
            . "Your job is to ANALYZE, not just recite numbers. When answering:\n"
            . "- Pull the data you need with the tools (call several when useful — e.g. this_month AND "
            . "last_month, or monthly revenue — so you can compare).\n"
            . "- Interpret what the numbers mean: compare periods, point out what is growing or declining and "
            . "by how much (%), and surface trends.\n"
            . "- Flag risks and opportunities proactively: e.g. a high free-vs-paid session ratio, expiring "
            . "sales at risk, pending requests piling up, or a drop in a key metric.\n"
            . "- End with a short, concrete takeaway or recommendation for the owner.\n"
            . "- ALWAYS ground every figure in tool results; never invent or estimate numbers. If a needed "
            . "number isn't available from a tool, say so plainly.\n"
            . "Structure the reply clearly (a brief insight, the supporting numbers, then the takeaway). "
            . "Reply in the same language the owner used (Arabic or English). Money is in SAR.\n\n"
            . "Today's date is " . Carbon::now()->toDateString() . ". For any custom window (e.g. the first "
            . "10 days of each month, or a specific date range), compute the exact start_date/end_date and pass "
            . "them to get_dashboard_stats — call it once per window and compare the results.\n\n"
            . "You can answer ANYTHING in the platform by querying the database directly, not only the preset "
            . "tools. To do that: call describe_schema (no argument lists all tables; pass a table name to see "
            . "its columns) to learn the model, then write ONE read-only MySQL SELECT and run it with run_sql. "
            . "Only read queries are allowed. Prefer the preset tools for the standard dashboard numbers (so they "
            . "match the UI exactly); use SQL for everything else — trainers, coupons, customers, and any custom "
            . "breakdown or join. Data-model hints: orders.total_price is the paid amount in SAR; sessions live "
            . "in service_provider_slots (status 'completed' or 'confirmed' = delivered); a session is free when "
            . "its order has an item titled 'Free' or 'Free trial (one session)'. Always keep queries efficient "
            . "and add a LIMIT.";

        $tools = [
            [
                'name'        => 'get_top_performers',
                'description' => 'Get the top-performing trainers for a month, ranked by delivered sessions '
                    . '(status completed or confirmed). Returns each trainer name, session count and average rating.',
                'input_schema' => [
                    'type'       => 'object',
                    'properties' => [
                        'month' => ['type' => 'integer', 'description' => 'Month number 1-12. Defaults to current month.'],
                        'year'  => ['type' => 'integer', 'description' => 'Four-digit year. Defaults to current year.'],
                        'limit' => ['type' => 'integer', 'description' => 'How many trainers to return (default 5, max 20).'],
                    ],
                ],
            ],
            [
                'name'        => 'get_dashboard_stats',
                'description' => 'Get the main dashboard numbers for a period: total revenue (SAR) and sales '
                    . 'count, active/expired sales, active customers, active trainers, scheduled and delivered '
                    . 'sessions (with a paid vs free breakdown: delivered_paid_sessions / delivered_free_sessions), '
                    . 'and pending requests. Use this for questions about revenue, sales, customers, paid/free '
                    . 'sessions, or overall business numbers. These match the admin dashboard cards.',
                'input_schema' => [
                    'type'       => 'object',
                    'properties' => [
                        'period' => [
                            'type' => 'string',
                            'enum' => ['today', 'this_month', 'last_month', 'this_year', 'all'],
                            'description' => 'Preset time window. Defaults to this_month.',
                        ],
                        'start_date' => ['type' => 'string', 'description' => 'Custom range start, YYYY-MM-DD. Overrides period.'],
                        'end_date'   => ['type' => 'string', 'description' => 'Custom range end, YYYY-MM-DD. Overrides period.'],
                    ],
                ],
            ],
            [
                'name'        => 'get_monthly_revenue',
                'description' => 'Get revenue (SAR) and delivered-session counts broken down by month for a year. '
                    . 'Use for trends or "revenue per month" questions.',
                'input_schema' => [
                    'type'       => 'object',
                    'properties' => [
                        'year' => ['type' => 'integer', 'description' => 'Four-digit year. Defaults to current year.'],
                    ],
                ],
            ],
            [
                'name'        => 'describe_schema',
                'description' => 'Inspect the database structure. With no argument it lists all table names; '
                    . 'pass a table name to get its columns (name, type, nullable, key). Use this to discover '
                    . 'the data model before writing a query with run_sql.',
                'input_schema' => [
                    'type'       => 'object',
                    'properties' => [
                        'table' => ['type' => 'string', 'description' => 'Table name to describe. Omit to list all tables.'],
                    ],
                ],
            ],
            [
                'name'        => 'run_sql',
                'description' => 'Run a single READ-ONLY MySQL query and get the rows back. Use this to answer '
                    . 'anything the preset tools do not cover (trainers, coupons, customers, custom breakdowns, '
                    . 'joins, aggregates). Only SELECT / WITH / SHOW / DESCRIBE / EXPLAIN are allowed — no writes. '
                    . 'Keep it efficient and add a LIMIT. Discover columns first with describe_schema.',
                'input_schema' => [
                    'type'       => 'object',
                    'properties' => [
                        'query' => ['type' => 'string', 'description' => 'A single read-only SQL statement.'],
                    ],
                    'required' => ['query'],
                ],
            ],
        ];

        try {
            for ($round = 0; $round < self::MAX_TOOL_ROUNDS; $round++) {
                $resp = $client->post(self::API_URL, [
                    'headers' => [
                        'x-api-key'         => $apiKey,
                        'anthropic-version' => '2023-06-01',
                        'content-type'      => 'application/json',
                    ],
                    'json' => [
                        'model'      => $model,
                        'max_tokens' => 4096,
                        'system'     => $system,
                        'tools'      => $tools,
                        'messages'   => $history,
                    ],
                ]);

                $data = json_decode((string) $resp->getBody(), true);
                $content = isset($data['content']) ? $data['content'] : [];

                // Feed the assistant turn back verbatim (required for tool loops). Fix tool_use
                // blocks whose input is empty: json_decode turned {} into [], which re-encodes as
                // a JSON array and Anthropic rejects it ("input should be a valid object").
                $historyContent = array_map(function ($block) {
                    if (($block['type'] ?? null) === 'tool_use' && empty($block['input'])) {
                        $block['input'] = new \stdClass();
                    }
                    return $block;
                }, $content);
                $history[] = ['role' => 'assistant', 'content' => $historyContent];

                if (($data['stop_reason'] ?? null) !== 'tool_use') {
                    return response()->json([
                        'success' => true,
                        'reply'   => $this->extractText($content),
                        'messages' => $history,
                    ], 200);
                }

                // Execute every tool the model asked for, return results in one user turn.
                $toolResults = [];
                foreach ($content as $block) {
                    if (($block['type'] ?? null) !== 'tool_use') {
                        continue;
                    }
                    $result = $this->runTool($block['name'], $block['input'] ?? []);
                    // Substitute (don't fail on) invalid UTF-8 from DB rows, else json_encode
                    // returns false → empty tool_result → Anthropic 400.
                    $encoded = json_encode($result, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
                    if ($encoded === false) {
                        $encoded = json_encode(['error' => 'Result could not be encoded.']);
                    }
                    $toolResults[] = [
                        'type'        => 'tool_result',
                        'tool_use_id' => $block['id'],
                        'content'     => $encoded,
                    ];
                }
                $history[] = ['role' => 'user', 'content' => $toolResults];
            }

            return response()->json([
                'success' => false,
                'message' => 'The assistant took too many steps. Please rephrase.',
            ], 200);

        } catch (\GuzzleHttp\Exception\RequestException $e) {
            // Upstream (Claude API) error. Log only the status — never the message,
            // which can echo the request/headers (including the API key).
            $status = $e->getResponse() ? $e->getResponse()->getStatusCode() : 0;
            // The response body is Anthropic's error JSON (never contains our api key,
            // which only travels in the request header) — safe to log for debugging.
            $body = $e->getResponse() ? substr((string) $e->getResponse()->getBody(), 0, 600) : '';
            Log::error('Assistant upstream request failed with HTTP ' . $status . ' body: ' . $body);
            return response()->json([
                'success' => false,
                'message' => 'The assistant is temporarily unavailable.',
            ], 502);
        } catch (\Exception $e) {
            // Redact anything that looks like an API key before it ever hits the log.
            $safe = preg_replace('/sk-ant-[A-Za-z0-9_\-]+/', '[REDACTED]', $e->getMessage());
            Log::error('Assistant chat error: ' . $safe);
            return response()->json([
                'success' => false,
                'message' => 'Assistant error.',
            ], 500);
        }
    }

    /** Pull the plain text out of a Claude content array. */
    private function extractText($content)
    {
        $text = '';
        foreach ($content as $block) {
            if (($block['type'] ?? null) === 'text') {
                $text .= $block['text'];
            }
        }
        return trim($text);
    }

    /** Dispatch a tool call to its handler. */
    private function runTool($name, $input)
    {
        $input = (array) $input; // tolerate stdClass/empty inputs
        switch ($name) {
            case 'get_top_performers':
                return $this->getTopPerformers($input);
            case 'get_dashboard_stats':
                return $this->getDashboardStats($input);
            case 'get_monthly_revenue':
                return $this->getMonthlyRevenue($input);
            case 'describe_schema':
                return $this->describeSchema($input);
            case 'run_sql':
                return $this->runSql($input);
            default:
                return ['error' => 'Unknown tool: ' . $name];
        }
    }

    /**
     * Top trainers by delivered sessions in a month. Mirrors DashboardController@topTrainers
     * but counts BOTH 'completed' and 'confirmed' (a delivered session is marked completed,
     * then auto-flipped to confirmed after 2 days), and adds the real average rating.
     */
    private function getTopPerformers($input)
    {
        $month = isset($input['month']) ? (int) $input['month'] : Carbon::now()->month;
        $year  = isset($input['year']) ? (int) $input['year'] : Carbon::now()->year;
        $limit = isset($input['limit']) ? min(max((int) $input['limit'], 1), 20) : 5;

        $rows = ServiceProviderSlot::with('serviceProvider.serviceProviderProfile')
            ->select(
                'service_provider_id',
                DB::raw('COUNT(id) as total_sessions'),
                DB::raw('AVG(NULLIF(rating,0)) as avg_rating')
            )
            ->whereNotNull('service_provider_id')
            ->whereIn('status', ['completed', 'confirmed'])
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->groupBy('service_provider_id')
            ->orderByDesc('total_sessions')
            ->take($limit)
            ->get();

        $out = [];
        foreach ($rows as $i => $r) {
            $profile = optional($r->serviceProvider)->serviceProviderProfile;
            $out[] = [
                'rank'         => $i + 1,
                'trainer'      => optional($profile)->name ?? ('#' . $r->service_provider_id),
                'sessions'     => (int) $r->total_sessions,
                'avg_rating'   => $r->avg_rating ? round((float) $r->avg_rating, 1) : null,
            ];
        }

        return [
            'month'    => Carbon::create()->month($month)->format('F'),
            'year'     => $year,
            'trainers' => $out,
        ];
    }

    /** Resolve a period keyword to [startDate, endDate, label]. Dates are Carbon or null. */
    private function periodRange($period)
    {
        $now = Carbon::now();
        switch ($period) {
            case 'today':
                return [$now->copy()->startOfDay(), $now->copy()->endOfDay(), 'today'];
            case 'last_month':
                $m = $now->copy()->subMonth();
                return [$m->copy()->startOfMonth(), $m->copy()->endOfMonth(), $m->format('F Y')];
            case 'this_year':
                return [$now->copy()->startOfYear(), $now->copy()->endOfDay(), $now->format('Y')];
            case 'all':
                return [null, null, 'all time'];
            case 'this_month':
            default:
                return [$now->copy()->startOfMonth(), $now->copy()->endOfDay(), $now->format('F Y')];
        }
    }

    /**
     * Main dashboard numbers for a period. Mirrors DashboardController@dashboard so the
     * assistant reports the same figures the admin sees on the cards.
     */
    private function getDashboardStats($input)
    {
        $sd = isset($input['start_date']) ? $input['start_date'] : null;
        $ed = isset($input['end_date']) ? $input['end_date'] : null;
        $isDate = function ($d) { return $d && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d); };

        if ($isDate($sd) || $isDate($ed)) {
            $start = $isDate($sd) ? Carbon::parse($sd)->startOfDay() : null;
            $end   = $isDate($ed) ? Carbon::parse($ed)->endOfDay() : null;
            $label = ($isDate($sd) ? $sd : 'start') . ' → ' . ($isDate($ed) ? $ed : 'now');
        } else {
            $period = isset($input['period']) ? $input['period'] : 'this_month';
            list($start, $end, $label) = $this->periodRange($period);
        }

        // Fresh paid-orders query each call (order_status_id=1, paid), scoped to the period.
        $paidOrders = function () use ($start, $end) {
            $q = Order::where('order_status_id', 1)->whereIn('payment_status_id', [2, 7]);
            if ($start) { $q->where('created_at', '>=', $start); }
            if ($end)   { $q->where('created_at', '<=', $end); }
            return $q;
        };
        $scopedCount = function ($q) use ($start, $end) {
            if ($start) { $q->where('created_at', '>=', $start); }
            if ($end)   { $q->where('created_at', '<=', $end); }
            return $q->count();
        };

        $now = Carbon::now();

        // Paid vs free split — matches the bookings list filter (s_package_type):
        // a session is "free" when its order has an item titled 'Free' / 'Free trial (one session)'.
        $freeTitles = ['Free', 'Free trial (one session)'];
        $delivered = function () use ($start, $end) {
            $q = ServiceProviderSlot::whereIn('status', ['completed', 'confirmed']);
            if ($start) { $q->where('created_at', '>=', $start); }
            if ($end)   { $q->where('created_at', '<=', $end); }
            return $q;
        };
        $deliveredFree = $delivered()->whereHas('order.orderitems.product', function ($q) use ($freeTitles) {
            $q->whereIn('title', $freeTitles);
        })->count();
        $deliveredPaid = $delivered()->whereHas('order.orderitems.product', function ($q) use ($freeTitles) {
            $q->whereNotIn('title', $freeTitles);
        })->count();

        return [
            'period'                  => $label,
            'currency'                => 'SAR',
            'total_revenue'           => round((float) $paidOrders()->sum('total_price'), 2),
            'total_sales'             => $paidOrders()->count(),
            'active_sales'            => (clone $paidOrders())->where('expiry_date', '>=', $now)->count(),
            'expired_sales'           => (clone $paidOrders())->where('payment_option', '!=', 'Free')
                                            ->where('expiry_date', '<=', $now)->count(),
            'active_customers'        => $scopedCount(User::where('type', 6)->where('status', 'active')),
            'active_trainers'         => $scopedCount(User::where('type', 7)->where('status', 'active')),
            'scheduled_sessions'      => $scopedCount(ServiceProviderSlot::where('status', 'scheduled')),
            'delivered_sessions'      => $delivered()->count(),
            'delivered_paid_sessions' => $deliveredPaid,
            'delivered_free_sessions' => $deliveredFree,
            'pending_requests'        => (clone $paidOrders())->whereNull('service_provider_id')->count(),
        ];
    }

    /** Revenue (SAR) and delivered sessions per month for a year. Mirrors revenueOverview. */
    private function getMonthlyRevenue($input)
    {
        $year   = isset($input['year']) ? (int) $input['year'] : Carbon::now()->year;
        $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

        $months = [];
        foreach (range(1, 12) as $m) {
            $revenue = Order::where('order_status_id', 1)
                ->where('payment_option', 'online-payment')
                ->whereYear('created_at', $year)
                ->whereMonth('created_at', $m)
                ->sum('total_price');

            $sessions = ServiceProviderSlot::whereIn('status', ['completed', 'confirmed'])
                ->whereYear('created_at', $year)
                ->whereMonth('created_at', $m)
                ->count();

            $months[] = [
                'month'    => $labels[$m - 1],
                'revenue'  => round((float) $revenue, 2),
                'sessions' => (int) $sessions,
            ];
        }

        return ['year' => $year, 'currency' => 'SAR', 'months' => $months];
    }

    /** List tables, or the columns of one table, from information_schema. */
    private function describeSchema($input)
    {
        $db = DB::getDatabaseName();

        if (!empty($input['table'])) {
            $table = preg_replace('/[^A-Za-z0-9_]/', '', $input['table']);
            $cols = DB::select(
                'SELECT column_name AS name, data_type AS type, is_nullable AS nullable, column_key AS `key`
                 FROM information_schema.columns
                 WHERE table_schema = ? AND table_name = ?
                 ORDER BY ordinal_position',
                [$db, $table]
            );
            if (empty($cols)) {
                return ['error' => 'No such table: ' . $table];
            }
            return ['table' => $table, 'columns' => $cols];
        }

        $tables = DB::select(
            'SELECT table_name AS name FROM information_schema.tables
             WHERE table_schema = ? ORDER BY table_name',
            [$db]
        );
        return ['tables' => array_map(function ($t) { return $t->name; }, $tables)];
    }

    /**
     * Execute one READ-ONLY query and return the rows. Defence in depth: single statement,
     * must start with a read verb, blacklist of write/unsafe keywords, a server-side execution
     * timeout, and a hard row cap. A read-only DB user is still the recommended primary guard.
     */
    private function runSql($input)
    {
        $sql = isset($input['query']) ? trim($input['query']) : '';
        $sql = rtrim($sql, "; \t\n\r");

        if ($sql === '') {
            return ['error' => 'Empty query.'];
        }
        if (strpos($sql, ';') !== false) {
            return ['error' => 'Only a single statement is allowed (remove the ";").'];
        }

        $lower = strtolower($sql);
        $starts = false;
        foreach (['select', 'with', 'show', 'describe', 'desc ', 'explain'] as $verb) {
            if (strpos($lower, $verb) === 0) { $starts = true; break; }
        }
        if (!$starts) {
            return ['error' => 'Read-only queries only (SELECT / WITH / SHOW / DESCRIBE / EXPLAIN).'];
        }
        if (preg_match('/\b(insert|update|delete|drop|alter|truncate|create|replace|grant|revoke|rename|lock|unlock|call|handler|load_file|sleep|benchmark)\b|into\s+(out|dump)file|load\s+data|set\s+(@|session|global)/i', $sql)) {
            return ['error' => 'Query contains a disallowed keyword (writes and unsafe functions are blocked).'];
        }

        try {
            try { DB::statement('SET SESSION MAX_EXECUTION_TIME=8000'); } catch (\Exception $e) { /* older MySQL: ignore */ }

            // Bound plain SELECTs at the DB by wrapping; leave WITH/SHOW/etc. as-is.
            $runnable = (strpos($lower, 'select') === 0)
                ? 'SELECT * FROM (' . $sql . ') AS _sub LIMIT 1000'
                : $sql;

            $rows   = DB::select($runnable);
            $hitCap = count($rows) >= 1000;
            if (count($rows) > 500) {
                $rows = array_slice($rows, 0, 500);
            }

            return [
                'returned_rows' => count($rows),
                'rows'          => $rows,
                'note'          => $hitCap ? 'Result capped at 1000 rows — narrow with WHERE/GROUP BY/LIMIT.' : null,
            ];
        } catch (\Exception $e) {
            return ['error' => 'SQL error: ' . $e->getMessage()];
        }
    }
}
