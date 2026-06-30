<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_releases', function (Blueprint $table) {
            $table->id();
            $table->string('version');
            $table->string('channel')->default('stable');
            $table->text('changelog')->nullable();
            $table->json('metadata')->nullable();
            $table->string('mac_path')->nullable();
            $table->string('linux_path')->nullable();
            $table->string('windows_path')->nullable();
            $table->string('mac_checksum')->nullable();
            $table->string('linux_checksum')->nullable();
            $table->string('windows_checksum')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_releases');
    }
};
