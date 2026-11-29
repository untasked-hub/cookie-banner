<?php

namespace App\Services;

use App\Models\ConsentEvent;
use App\Models\CookieSite;
use Illuminate\Support\Carbon;

class ConsentAnalyticsService
{
    /**
     * @return array<string, mixed>
     */
    public function summarize(CookieSite $site, int $days = 14): array
    {
        $events = $site->consentEvents()
            ->orderByDesc('created_at')
            ->get();

        $total = $events->count();

        $actionCounts = [
            'accept_all' => 0,
            'reject_all' => 0,
            'custom' => 0,
            'dismiss' => 0,
            'gpc_auto' => 0,
        ];

        $deviceCounts = [
            'desktop' => 0,
            'mobile' => 0,
            'tablet' => 0,
        ];

        $categories = $site->categories ?? [];
        $categoryTotals = [];
        foreach ($categories as $category) {
            $key = (string) ($category['key'] ?? '');
            if ($key !== '') {
                $categoryTotals[$key] = [
                    'key' => $key,
                    'name' => (string) ($category['name'] ?? $key),
                    'required' => (bool) ($category['required'] ?? false),
                    'accepted' => 0,
                    'rate' => 0.0,
                ];
            }
        }

        foreach ($events as $event) {
            $action = $event->action;
            if (array_key_exists($action, $actionCounts)) {
                $actionCounts[$action]++;
            }

            $device = $event->device_type;
            if (array_key_exists($device, $deviceCounts)) {
                $deviceCounts[$device]++;
            }

            $accepted = is_array($event->accepted_categories) ? $event->accepted_categories : [];
            foreach ($accepted as $catKey) {
                if (isset($categoryTotals[$catKey])) {
                    $categoryTotals[$catKey]['accepted']++;
                }
            }
        }

        foreach ($categoryTotals as $key => $row) {
            $categoryTotals[$key]['rate'] = $total > 0
                ? round(($row['accepted'] / $total) * 100, 1)
                : 0.0;
        }

        $since = Carbon::now()->subDays($days - 1)->startOfDay();
        $dailyBuckets = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $since->copy()->addDays($i)->format('Y-m-d');
            $dailyBuckets[$day] = [
                'date' => $day,
                'label' => $since->copy()->addDays($i)->format('M j'),
                'accept_all' => 0,
                'reject_all' => 0,
                'custom' => 0,
                'other' => 0,
                'total' => 0,
            ];
        }

        foreach ($events as $event) {
            $dateKey = $event->created_at?->format('Y-m-d');
            if ($dateKey !== null && isset($dailyBuckets[$dateKey])) {
                $dailyBuckets[$dateKey]['total']++;
                if (in_array($event->action, ['accept_all', 'reject_all', 'custom'], true)) {
                    $dailyBuckets[$dateKey][$event->action]++;
                } else {
                    $dailyBuckets[$dateKey]['other']++;
                }
            }
        }

        $acceptRate = $total > 0 ? round(($actionCounts['accept_all'] / $total) * 100, 1) : 0.0;
        $rejectRate = $total > 0 ? round((($actionCounts['reject_all'] + $actionCounts['gpc_auto']) / $total) * 100, 1) : 0.0;
        $customRate = $total > 0 ? round(($actionCounts['custom'] / $total) * 100, 1) : 0.0;

        $recent = $events->take(12)->map(fn (ConsentEvent $event) => [
            'id' => $event->id,
            'action' => $event->action,
            'accepted_categories' => $event->accepted_categories ?? [],
            'compliance_mode' => $event->compliance_mode,
            'device_type' => $event->device_type,
            'country_code' => $event->country_code ?? '—',
            'page_path' => $event->page_path,
            'created_at' => $event->created_at?->toIso8601String(),
        ])->values()->all();

        return [
            'total_events' => $total,
            'accept_rate' => $acceptRate,
            'reject_rate' => $rejectRate,
            'custom_rate' => $customRate,
            'actions' => $actionCounts,
            'devices' => $deviceCounts,
            'categories' => array_values($categoryTotals),
            'daily' => array_values($dailyBuckets),
            'recent' => $recent,
        ];
    }
}
