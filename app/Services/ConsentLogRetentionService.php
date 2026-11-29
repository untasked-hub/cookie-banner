<?php

namespace App\Services;

use App\Models\CookieSite;
use Illuminate\Support\Carbon;

class ConsentLogRetentionService
{
    /**
     * @return array{total_events: int, oldest_event_at: ?string, events_older_than_window: int, retention_days: ?int}
     */
    public function historySummary(CookieSite $site): array
    {
        $days = $site->consent_log_retention_days;
        $events = $site->consentEvents();
        $history = $events->selectRaw('count(*) as total_events, min(created_at) as oldest_event_at')
            ->toBase()->first();

        return [
            'total_events' => (int) $history->total_events,
            'oldest_event_at' => $history->oldest_event_at === null
                ? null
                : Carbon::parse($history->oldest_event_at)->toIso8601String(),
            'events_older_than_window' => $days === null ? 0 : $site->consentEvents()
                ->where('created_at', '<', now()->subDays($days))->count(),
            'retention_days' => $days,
        ];
    }

    public function purge(CookieSite $site, int $batchSize = 500): int
    {
        $days = $site->consent_log_retention_days;

        if ($days === null) {
            return 0;
        }

        $expired = $site->consentEvents()->where('created_at', '<', now()->subDays($days));
        $deleted = 0;

        (clone $expired)->select('id')->chunkById($batchSize, function ($events) use ($expired, &$deleted): void {
            $deleted += (clone $expired)->whereKey($events->modelKeys())->delete();
        });

        return $deleted;
    }
}
