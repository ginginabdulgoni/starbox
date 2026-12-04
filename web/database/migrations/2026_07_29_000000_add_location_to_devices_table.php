<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('devices_payload');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->unsignedInteger('location_accuracy_m')->nullable()->after('longitude');
            $table->timestamp('location_updated_at')->nullable()->after('location_accuracy_m')->index();
            $table->boolean('location_visible')->default(true)->after('location_updated_at');
            $table->index(['latitude', 'longitude']);
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropIndex(['latitude', 'longitude']);
            $table->dropColumn([
                'latitude',
                'longitude',
                'location_accuracy_m',
                'location_updated_at',
                'location_visible',
            ]);
        });
    }
};
