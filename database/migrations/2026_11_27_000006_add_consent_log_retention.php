<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cookie_sites', function (Blueprint $table) {
            $table->unsignedInteger('consent_log_retention_days')->nullable();
        });

        Schema::table('consent_events', function (Blueprint $table) {
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('consent_events', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
        });

        Schema::table('cookie_sites', function (Blueprint $table) {
            $table->dropColumn('consent_log_retention_days');
        });
    }
};
