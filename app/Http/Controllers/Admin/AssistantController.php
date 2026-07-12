<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\ServiceProviderSlot;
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

        $system = "You are the assistant inside the Shagf admin dashboard. "
            . "Shagf is a personal-training marketplace (trainers deliver sessions to customers). "
            . "Answer questions about trainers, sessions, revenue, renewals and ratings. "
            . "When a question needs live numbers, call the provided tools instead of guessing. "
            . "Reply in the same language the admin used (Arabic or English). Be concise and factual.";

        $tools = [[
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
        ]];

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
                        'max_tokens' => 2048,
                        'system'     => $system,
                        'tools'      => $tools,
                        'messages'   => $history,
                    ],
                ]);

                $data = json_decode((string) $resp->getBody(), true);
                $content = isset($data['content']) ? $data['content'] : [];

                // Feed the assistant turn back verbatim (required for tool loops).
                $history[] = ['role' => 'assistant', 'content' => $content];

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
                    $toolResults[] = [
                        'type'        => 'tool_result',
                        'tool_use_id' => $block['id'],
                        'content'     => json_encode($result),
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
            Log::error('Assistant upstream request failed with HTTP ' . $status);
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
        switch ($name) {
            case 'get_top_performers':
                return $this->getTopPerformers($input);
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
}
