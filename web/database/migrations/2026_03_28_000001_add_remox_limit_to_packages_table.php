<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            // null = unlimited cloud remox connections; integer = max saved to cloud
            $table->unsignedInteger('limit_remox_connections')->nullable()->after('limit_broadcast_day');
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn('limit_remox_connections');
        });
    }
};
