<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->integer('balance')->default(0);
            $table->integer('points')->default(0);
            $table->string('wallet_number')->unique()->nullable();
            $table->timestamps();
        });

        if (Schema::hasTable('users')) {
            DB::table('users')
                ->orderBy('id')
                ->select('id')
                ->chunk(100, function ($users) {
                    $now = now();
                    $payload = [];

                    foreach ($users as $user) {
                        $payload[] = [
                            'user_id' => $user->id,
                            'balance' => 0,
                            'points' => 0,
                            'wallet_number' => 'WLT-'.Str::upper(Str::uuid()->toString()),
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    if (! empty($payload)) {
                        DB::table('wallets')->insert($payload);
                    }
                });
        }

        Schema::create('wallet_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('wallet_id')->constrained('wallets')->cascadeOnDelete();
            $table->enum('type', [
                'topup',
                'deduct',
                'addpoint',
                'spendpoint',
                'transfer',
                'transfer_in',
                'transfer_out',
            ]);
            $table->integer('amount');
            $table->string('description')->nullable();
            $table->text('remark')->nullable();
            $table
                ->foreignId('executed_by_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_histories');
        Schema::dropIfExists('wallets');
    }
};
