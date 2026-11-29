<?php

namespace App\Services;

use App\Models\ConsentEvent;
use App\Models\CookieSite;
use Symfony\Component\HttpFoundation\Response;

class ConsentEventExportService
{
    private const COLUMNS = [
        'created_at',
        'consent_version',
        'action',
        'accepted_categories',
        'rejected_categories',
        'compliance_mode',
        'device_type',
        'country_code',
        'page_path',
    ];

    private const LIMIT = 5000;

    public function export(CookieSite $site, array $query, bool $download = false): Response
    {
        $days = filter_var($query['days'] ?? null, FILTER_VALIDATE_INT);
        $days = $days === false ? 90 : max(1, min(365, $days));
        $action = $query['action'] ?? null;
        $action = in_array($action, ConsentEvent::ACTIONS, true) ? $action : null;
        $version = filter_var($query['consent_version'] ?? null, FILTER_VALIDATE_INT);
        $version = $version === false ? null : $version;

        $events = $site->consentEvents()
            ->where('created_at', '>=', now()->subDays($days))
            ->when($action !== null, fn ($events) => $events->where('action', $action))
            ->when($version !== null, fn ($events) => $events->where('consent_version', $version))
            ->latest()
            ->orderByDesc('id')
            ->limit(self::LIMIT)
            ->get(self::COLUMNS);

        $snapshotDates = $site->snapshots()
            ->whereIntegerInRaw('version', $events->pluck('consent_version')->unique())
            ->get(['version', 'created_at'])
            ->keyBy('version');

        $events = $events->map(fn (ConsentEvent $event) => [
            'created_at' => $event->created_at?->toISOString(),
            'consent_version' => $event->consent_version,
            'action' => $event->action,
            'accepted_categories' => $event->accepted_categories,
            'rejected_categories' => $event->rejected_categories,
            'compliance_mode' => $event->compliance_mode,
            'device_type' => $event->device_type,
            'country_code' => $event->country_code,
            'page_path' => $event->page_path,
            'snapshot_created_at' => $snapshotDates->get($event->consent_version)?->created_at?->toISOString(),
        ]);

        $filename = 'cookiebanner-'.$site->public_key.'-events';
        $headers = ['Cache-Control' => 'no-store'];

        if (($query['format'] ?? null) === 'csv') {
            $columns = [...self::COLUMNS, 'snapshot_created_at'];

            return response()->streamDownload(function () use ($events, $columns): void {
                $output = fopen('php://output', 'w');
                fputcsv($output, $columns, escape: '');

                foreach ($events as $event) {
                    $cells = [];
                    foreach ($columns as $column) {
                        $value = $event[$column];
                        $cell = is_array($value) ? json_encode($value, JSON_THROW_ON_ERROR) : (string) $value;
                        $cells[] = preg_match('/^[=+@-]/', $cell) ? "'".$cell : $cell;
                    }
                    fputcsv($output, $cells, escape: '');
                }

                fclose($output);
            }, $filename.'.csv', [...$headers, 'Content-Type' => 'text/csv; charset=UTF-8']);
        }

        if ($download) {
            $headers['Content-Disposition'] = 'attachment; filename="'.$filename.'.json"';
        }

        return response()->json([
            'schema' => 'cookiebanner/v1',
            'metadata' => [
                'filters' => [
                    'days' => $days,
                    'action' => $action,
                    'consent_version' => $version,
                ],
            ],
            'events' => $events,
        ], 200, $headers);
    }
}
