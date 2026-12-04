<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('integrations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->string('slug', 255)->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('integration_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('integration_id')->constrained('integrations')->onDelete('cascade');
            $table->string('key', 255);
            $table->text('value')->nullable();
            $table->timestamps();

            $table->unique(['integration_id', 'key']);
        });

        $now = now();
        DB::table('integrations')->insert([
            [
                'name' => 'Telegram Bot',
                'slug' => 'telegram-bot',
                'description' => 'Integrasi bot Telegram untuk topup saldo atau notifikasi.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'WhatsApp',
                'slug' => 'whatsapp',
                'description' => 'Integrasi WhatsApp untuk pengiriman pesan atau layanan pelanggan.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Payment Gateway',
                'slug' => 'payment-gateway',
                'description' => 'Integrasi payment gateway untuk pembayaran/topup.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('integration_settings');
        Schema::dropIfExists('integrations');
    }
};
