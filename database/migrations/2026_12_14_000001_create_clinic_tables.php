<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('staff')->after('password');
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('short_name', 50);
            $table->string('title')->nullable();
            $table->text('bio')->nullable();
            $table->text('credentials')->nullable();
            $table->string('photo_path')->nullable();
            $table->json('working_days');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->default(60);
            $table->unsignedInteger('price_from')->nullable()->comment('Whole pesos');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_key')->comment('Normalised name; families often share one phone');
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['phone', 'name_key']);
        });

        // Times are stored as "HH:MM" so they compare the same on every database.
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->foreignId('patient_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->string('start_time', 5);
            $table->string('end_time', 5);
            $table->string('status', 20)->default('pending');
            $table->string('source', 20)->default('online');
            $table->string('patient_name');
            $table->string('patient_phone', 20);
            $table->string('patient_email')->nullable();
            $table->boolean('is_new_patient')->default(true);
            $table->text('notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamp('consent_at')->nullable();
            $table->string('cancel_token', 64)->unique();
            $table->string('cancelled_reason')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['date', 'status']);
            $table->index(['patient_phone', 'date']);
        });

        Schema::create('weekly_hours', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('weekday')->unique()->comment('0 = Sunday, 6 = Saturday');
            $table->boolean('is_open')->default(true);
            $table->string('start', 5);
            $table->string('end', 5);
            $table->string('break_start', 5)->nullable();
            $table->string('break_end', 5)->nullable();
            $table->timestamps();
        });

        Schema::create('schedule_overrides', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('type', 20);
            $table->string('start', 5)->nullable();
            $table->string('end', 5)->nullable();
            $table->unsignedSmallInteger('max_bookings')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('schedule_override_doctor', function (Blueprint $table) {
            $table->foreignId('schedule_override_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->primary(['schedule_override_id', 'doctor_id']);
        });

        // One row per date. Locked while booking so requests for a date run one at a time.
        Schema::create('daily_capacities', function (Blueprint $table) {
            $table->date('date')->primary();
            $table->unsignedInteger('last_sequence')->default(0);
        });

        Schema::create('gallery_images', function (Blueprint $table) {
            $table->id();
            $table->string('path');
            $table->string('caption')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('activity_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('action', 50);
            $table->json('changes')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        foreach (['activity_log', 'gallery_images', 'daily_capacities', 'schedule_override_doctor', 'schedule_overrides', 'weekly_hours', 'bookings', 'patients', 'services', 'doctors', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('role'));
    }
};
