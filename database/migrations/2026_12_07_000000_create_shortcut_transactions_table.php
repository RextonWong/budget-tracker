<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shortcut_transactions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('event_id')->unique();
            $table->char('payload_hash', 64);
            $table->string('source', 20);
            $table->string('type', 20);
            $table->unsignedBigInteger('amount_sen');
            $table->char('currency', 3);
            $table->string('payee');
            $table->boolean('counts_as_expense');
            $table->boolean('needs_review');
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shortcut_transactions');
    }
};
