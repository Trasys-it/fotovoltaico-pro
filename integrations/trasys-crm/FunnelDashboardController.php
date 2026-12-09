<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

final class FunnelDashboardController
{
    public function __invoke(): View
    {
        $owner = (int) config('trasys-intake.owner');
        abort_unless($owner > 0 && (int) auth()->guard('user')->id() === $owner, 403);

        $today = now('UTC')->startOfDay();
        $start = $today->copy()->subDays(29);
        $campaign = config('trasys-intake.campaigns', []);
        $site = DB::table('trasys_funnel_intake')
            ->where('received_at', '>=', $start)
            ->where('received_at', '<', $today->copy()->addDay())
            ->selectRaw('campaign_code, COUNT(*) AS leads')
            ->groupBy('campaign_code')->get();
        $metrics = DB::table('trasys_campaign_daily')
            ->whereBetween('day', [$start->toDateString(), $today->toDateString()])
            ->selectRaw('campaign_code, SUM(impressions) AS impressions, SUM(clicks) AS clicks, SUM(spend_cents) AS spend, MAX(imported_at) AS imported_at')
            ->groupBy('campaign_code')->get()->keyBy('campaign_code');

        $budgets = DB::table('trasys_campaign_budgets')->get()->keyBy('campaign_code');
        $rows = [];
        foreach ($campaign as $code => $label) {
            $leads = (int) $site->firstWhere('campaign_code', $code)?->leads;
            $report = $metrics->get($code);
            $rows[] = [
                'label' => $label,
                'leads' => $leads,
                'budget' => $budgets->get($code),
                'impressions' => $report?->impressions,
                'clicks' => $report?->clicks,
                'spend' => $report === null ? null : (int) $report->spend,
                'cpl' => $report === null || $leads === 0 ? null : (int) round($report->spend / $leads),
                'imported_at' => $report?->imported_at,
            ];
        }
        $unknown = $site->filter(static fn($record): bool => !isset($campaign[$record->campaign_code]))->sum('leads');
        return view('trasys-funnel', ['rows' => $rows, 'unknown' => $unknown, 'start' => $start, 'today' => $today]);
    }
}
