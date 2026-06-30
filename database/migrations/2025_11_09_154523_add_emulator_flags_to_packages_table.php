<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->boolean('allows_android_emulator')
                ->default(false)
                ->after('allows_private_service');
            $table->boolean('allows_ios_simulator')
                ->default(false)
                ->after('allows_android_emulator');
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn(['allows_android_emulator', 'allows_ios_simulator']);
        });
    }
};
