<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->unsignedInteger('android_emulators_total')->nullable()->after('devices_total');
            $table->json('android_emulators_payload')->nullable()->after('devices_payload');
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn(['android_emulators_total', 'android_emulators_payload']);
        });
    }
};
