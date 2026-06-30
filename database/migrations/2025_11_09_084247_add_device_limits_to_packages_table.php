<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->unsignedInteger('device_limit')->nullable()->after('billing_cycle');
            $table->boolean('is_device_limit_unlimited')->default(false)->after('device_limit');
            $table->string('price_display')->nullable()->after('price');
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn(['device_limit', 'is_device_limit_unlimited', 'price_display']);
        });
    }
};
