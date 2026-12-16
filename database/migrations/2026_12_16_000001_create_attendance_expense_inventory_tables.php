<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Everyone who clocks in. Not every employee has a login, so this is separate from users.
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('position', 100)->nullable();
            $table->string('phone', 30)->nullable();
            // Face fingerprints (128 numbers each) computed in the browser. No face photo is needed to match.
            $table->json('face_descriptors')->nullable();
            $table->string('face_photo_path')->nullable();
            $table->dateTime('face_enrolled_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // A wrong punch is voided, never deleted, so the time sheet can always be explained.
        Schema::create('attendance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->string('type', 3);
            $table->dateTime('at')->index();
            $table->string('method', 10)->comment('face or manual');
            $table->decimal('match_distance', 5, 4)->nullable()->comment('Lower is a closer face match');
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->unsignedInteger('accuracy_meters')->nullable();
            $table->unsignedInteger('distance_meters')->nullable()->comment('From the clinic');
            $table->string('photo_path')->nullable();
            $table->string('note', 200)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('voided_at')->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'at']);
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->date('date')->index();
            $table->string('category', 30);
            $table->string('description', 200);
            $table->unsignedInteger('amount')->comment('Whole pesos');
            $table->string('payee', 100)->nullable();
            $table->string('method', 20);
            $table->string('reference', 60)->nullable();
            $table->string('receipt_path')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('category', 50)->nullable();
            $table->string('unit', 20)->default('pcs');
            $table->integer('quantity')->default(0);
            $table->unsignedInteger('reorder_level')->default(0);
            $table->unsignedInteger('unit_cost')->nullable()->comment('Whole pesos');
            $table->string('notes', 300)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // The quantity on an item is the sum of these; each change says who and why.
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->integer('change');
            $table->integer('balance');
            $table->string('reason', 20);
            $table->string('note', 200)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        foreach (['stock_movements', 'inventory_items', 'expenses', 'attendance_logs', 'employees'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
