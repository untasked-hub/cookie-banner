<?php

namespace App\Console\Commands;

use App\Models\CookieSite;
use App\Services\ConsentLogRetentionService;
use Illuminate\Console\Command;

class PurgeConsentEvents extends Command
{
    protected $signature = 'consent-events:purge {--site= : site id}';

    protected $description = 'Delete consent events outside each site’s retention window';

    public function handle(ConsentLogRetentionService $retention): int
    {
        $siteId = $this->option('site');

        if ($siteId !== null || $this->input->hasParameterOption('--site')) {
            $id = filter_var($siteId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $site = $id === false ? null : CookieSite::find($id);

            if ($site === null) {
                $this->error('Provide a valid cookie site ID.');

                return self::FAILURE;
            }

            $this->purgeSite($site, $retention);

            return self::SUCCESS;
        }

        foreach (CookieSite::whereNotNull('consent_log_retention_days')->lazyById() as $site) {
            $this->purgeSite($site, $retention);
        }

        return self::SUCCESS;
    }

    private function purgeSite(CookieSite $site, ConsentLogRetentionService $retention): void
    {
        $deleted = $retention->purge($site);
        $this->info("Site {$site->id}: deleted {$deleted} consent events.");
    }
}
