<?php

use App\Models\CookieSite;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banner_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cookie_site_id')->index()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->json('config');
            $table->string('change_note')->nullable();
            $table->timestamps();
            $table->unique(['cookie_site_id', 'version']);
        });

        DB::table('cookie_sites')->where('consent_version', 0)->update(['consent_version' => 1]);

        $capturedAt = now();
        DB::table('cookie_sites')->chunkById(200, function ($rows) use ($capturedAt): void {
            $snapshots = $rows->map(function (object $row) use ($capturedAt): array {
                $site = (new CookieSite)->newFromBuilder((array) $row);

                return [
                    'cookie_site_id' => $site->id,
                    'version' => $site->consent_version,
                    'config' => json_encode($site->toEmbedConfig(), JSON_THROW_ON_ERROR),
                    'created_at' => $capturedAt,
                    'updated_at' => $capturedAt,
                ];
            });

            DB::table('banner_snapshots')->insert($snapshots->all());
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banner_snapshots');
    }
};
