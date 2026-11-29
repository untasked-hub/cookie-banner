<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cookie_sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('owner_token', 64)->nullable()->index();
            $table->string('public_key', 32)->unique();
            $table->string('name', 120);
            $table->string('domain', 255);
            $table->string('compliance_mode', 32)->default('opt_in');
            $table->string('position', 32)->default('bottom_right');
            $table->string('theme', 32)->default('light');
            $table->string('accent_color', 16)->default('#059669');
            $table->string('heading', 160);
            $table->text('message');
            $table->string('accept_all_label', 64)->default('Accept all');
            $table->string('reject_all_label', 64)->default('Reject non-essential');
            $table->string('customize_label', 64)->default('Customize');
            $table->string('save_preferences_label', 64)->default('Save preferences');
            $table->string('privacy_policy_url', 255)->nullable();
            $table->boolean('show_reject_all')->default(true);
            $table->boolean('show_close_button')->default(true);
            $table->boolean('respect_dnt')->default(true);
            $table->boolean('respect_gpc')->default(true);
            $table->boolean('auto_block_scripts')->default(true);
            $table->unsignedInteger('consent_expiry_days')->default(180);
            $table->json('categories');
            $table->boolean('is_demo')->default(false)->index();
            $table->unsignedInteger('consent_version')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cookie_sites');
    }
};
