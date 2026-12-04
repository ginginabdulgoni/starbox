<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mikrotik_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('client_id', 128);          // remote_client_id StarBox Electron
            $table->string('device_id', 128);          // id unik per device dari Electron
            $table->string('name', 191)->nullable();
            $table->string('host', 191);
            $table->unsignedSmallInteger('ssh_port')->default(22);
            $table->unsignedSmallInteger('web_port')->default(80);
            $table->unsignedSmallInteger('winbox_port')->default(8291);
            $table->string('username', 100)->nullable();
            $table->text('password')->nullable();       // encrypted
            $table->text('note')->nullable();
            $table->string('hostname', 191)->nullable();
            $table->string('platform', 64)->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['client_id', 'device_id']);
            $table->index('user_id');
            $table->index('client_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mikrotik_devices');
    }
};
