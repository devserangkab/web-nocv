<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('servers', function (Blueprint $table) {
            $table->timestamp('last_ping_at')->nullable()->after('status');
            $table->unsignedInteger('last_ping_response_ms')->nullable()->after('last_ping_at');
            $table->unsignedTinyInteger('ping_failure_count')->default(0)->after('last_ping_response_ms');
            $table->timestamp('ping_failure_started_at')->nullable()->after('ping_failure_count');
            $table->text('last_ping_error')->nullable()->after('ping_failure_started_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('servers', function (Blueprint $table) {
            $table->dropColumn([
                'last_ping_at',
                'last_ping_response_ms',
                'ping_failure_count',
                'ping_failure_started_at',
                'last_ping_error',
            ]);
        });
    }
};
