<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('remox_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('uuid', 36)->unique();   // client-side UUID
            $table->string('name');
            $table->string('type', 16)->default('ssh'); // ssh | rdp | telnet
            $table->string('host');
            $table->unsignedSmallInteger('port')->default(22);
            $table->string('username')->nullable();
            $table->text('password')->nullable();    // stored encrypted
            $table->text('private_key')->nullable(); // stored encrypted
            $table->string('group')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'uuid']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('remox_connections');
    }
};
