<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cookie_sites', function (Blueprint $table): void {
            $table->timestamp('install_ping_at')->nullable();
            $table->timestamp('install_check_at')->nullable();
            $table->string('install_check_status', 32)->nullable();
            $table->integer('install_check_http_status')->nullable();
            $table->text('install_check_detail')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cookie_sites', function (Blueprint $table): void {
            $table->dropColumn([
                'install_ping_at',
                'install_check_at',
                'install_check_status',
                'install_check_http_status',
                'install_check_detail',
            ]);
        });
    }
};
