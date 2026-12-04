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
        Schema::table('packages', function (Blueprint $table) {
            $table->unsignedInteger('limit_device_wa_gateway')->nullable()->after('device_limit');
            $table->unsignedInteger('limit_auto_reply')->nullable()->after('limit_device_wa_gateway');
            $table->unsignedInteger('limit_broadcast_day')->nullable()->after('limit_auto_reply');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn([
                'limit_device_wa_gateway',
                'limit_auto_reply',
                'limit_broadcast_day',
            ]);
        });
    }
};
