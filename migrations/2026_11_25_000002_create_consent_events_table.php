<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consent_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cookie_site_id')->constrained('cookie_sites')->cascadeOnDelete();
            $table->string('action', 32)->index();
            $table->json('accepted_categories');
            $table->json('rejected_categories');
            $table->string('compliance_mode', 32)->default('opt_in');
            $table->string('device_type', 32)->default('desktop');
            $table->string('country_code', 8)->nullable();
            $table->string('page_path', 255)->default('/');
            $table->string('visitor_hash', 64)->nullable();
            $table->unsignedInteger('consent_version')->default(1);
            $table->timestamps();

            $table->index(['cookie_site_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consent_events');
    }
};
