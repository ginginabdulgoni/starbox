<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('reported_at')->nullable()->index();
            $table->string('app_version')->nullable();
            $table->text('user_agent')->nullable();
            $table->string('platform')->nullable();
            $table->string('release')->nullable();
            $table->string('hostname')->nullable();
            $table->string('username')->nullable();
            $table->string('arch')->nullable();
            $table->string('cpu')->nullable();
            $table->unsignedInteger('cpu_cores')->nullable();
            $table->unsignedBigInteger('total_mem')->nullable();
            $table->unsignedBigInteger('free_mem')->nullable();
            $table->unsignedBigInteger('uptime_seconds')->nullable();
            $table->string('machine_id')->nullable()->unique();
            $table->string('locale')->nullable();
            $table->string('time_zone')->nullable();
            $table->json('ip_addresses')->nullable();
            $table->json('mac_addresses')->nullable();
            $table->unsignedInteger('devices_total')->nullable();
            $table->json('basic_payload')->nullable();
            $table->json('network_payload')->nullable();
            $table->json('devices_payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
