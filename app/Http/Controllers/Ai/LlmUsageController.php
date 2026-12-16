<?php

namespace App\Http\Controllers\Ai;

use App\Http\Controllers\Controller;
use App\Models\LlmCall;
use App\Services\Llm\LlmGateway;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

class LlmUsageController extends Controller
{
    public function __invoke(LlmGateway $gateway): Response
    {
        $monthStart = CarbonImmutable::now()->startOfMonth();

        $byFeature = LlmCall::query()
            ->where('created_at', '>=', $monthStart)
            ->groupBy('feature')
            ->select('feature')
            ->selectRaw('COUNT(*) as calls, SUM(input_tokens) as input_tokens, SUM(output_tokens) as output_tokens')
            ->selectRaw('SUM(cache_read_tokens) as cache_read_tokens, SUM(cost_usd) as cost_usd, AVG(latency_ms) as avg_latency_ms')
            ->selectRaw("SUM(CASE WHEN status = 'ok' THEN 0 ELSE 1 END) as failed")
            ->orderByDesc('cost_usd')
            ->get()
            ->map(fn (LlmCall $row) => [
                'feature' => $row->feature,
                'calls' => (int) $row->getAttribute('calls'),
                'input_tokens' => (int) $row->getAttribute('input_tokens'),
                'output_tokens' => (int) $row->getAttribute('output_tokens'),
                'cache_read_tokens' => (int) $row->getAttribute('cache_read_tokens'),
                'cost_usd' => round((float) $row->getAttribute('cost_usd'), 4),
                'avg_latency_ms' => (int) round((float) $row->getAttribute('avg_latency_ms')),
                'failed' => (int) $row->getAttribute('failed'),
            ]);

        $daily = LlmCall::query()
            ->where('created_at', '>=', CarbonImmutable::today()->subDays(29))
            ->get(['created_at', 'cost_usd'])
            ->groupBy(fn (LlmCall $c) => (string) $c->created_at?->toDateString())
            ->map(fn ($calls) => round((float) $calls->sum('cost_usd'), 4));

        return Inertia::render('ai/Usage', [
            'budget' => $gateway->monthlyBudget(),
            'spent' => round($gateway->spentThisMonth(), 4),
            'model' => config('llm.model'),
            'fallback_model' => config('llm.fallback_model'),
            'by_feature' => $byFeature,
            'daily' => collect(range(29, 0))->map(function (int $ago) use ($daily) {
                $date = CarbonImmutable::today()->subDays($ago)->toDateString();

                return ['date' => $date, 'cost_usd' => $daily[$date] ?? 0];
            })->values(),
            'recent' => LlmCall::query()->latest('id')->limit(25)->get()->map(fn (LlmCall $c) => [
                'id' => $c->id,
                'feature' => $c->feature,
                'model' => $c->model,
                'status' => $c->status,
                'tokens' => $c->input_tokens + $c->output_tokens + $c->cache_read_tokens,
                'cost_usd' => $c->cost_usd,
                'latency_ms' => $c->latency_ms,
                'error' => $c->error,
                'created_at' => $c->created_at?->toIso8601String(),
            ]),
            'driver' => config('llm.driver'),
            'metered' => $gateway->isMetered(),
            'configured' => ! $gateway->isMetered() || filled(config('services.anthropic.key')),
        ]);
    }
}
