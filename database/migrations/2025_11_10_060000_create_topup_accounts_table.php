<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('topup_accounts', function (Blueprint $table) {
            $table->id();
            $table->enum('channel', ['bank', 'ewallet', 'paypal']);
            $table->string('provider_name');
            $table->string('account_name');
            $table->string('account_number')->nullable();
            $table->string('logo_path')->nullable();
            $table->text('instructions')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topup_accounts');
    }
};
