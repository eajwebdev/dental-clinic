<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A wrong payment is voided, never deleted, so the day's money can always be explained.
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('amount')->comment('Whole pesos');
            $table->string('method', 20);
            $table->string('reference', 60)->nullable()->comment('E-wallet, card or bank reference');
            $table->dateTime('paid_at')->index();
            $table->dateTime('voided_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
