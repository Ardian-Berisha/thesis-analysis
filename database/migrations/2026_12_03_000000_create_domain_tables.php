<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->unsignedBigInteger('id')->primary();
            $table->string('email')->unique();
            $table->string('password_hash');
            $table->string('role', 32);
        });

        Schema::create('patients', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->unsignedBigInteger('id')->primary();
            $table->unsignedBigInteger('user_id');
            $table->string('first_name');
            $table->string('last_name');
            $table->date('birth_date');
            $table->string('national_id');
            $table->foreign('user_id')->references('id')->on('users');
        });

        Schema::create('doctors', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->unsignedBigInteger('id')->primary();
            $table->unsignedBigInteger('user_id');
            $table->string('first_name');
            $table->string('last_name');
            $table->string('specialty');
            $table->foreign('user_id')->references('id')->on('users');
        });

        Schema::create('slots', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->unsignedBigInteger('id')->primary();
            $table->unsignedBigInteger('doctor_id');
            $table->date('slot_date');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->boolean('is_reserved')->default(false);
            $table->foreign('doctor_id')->references('id')->on('doctors');
            $table->index(['doctor_id', 'slot_date']);
        });

        Schema::create('appointments', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->id();
            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('doctor_id');
            $table->unsignedBigInteger('slot_id');
            $table->string('status', 32);
            $table->timestamps();
            $table->unique('slot_id');
            $table->foreign('patient_id')->references('id')->on('patients');
            $table->foreign('doctor_id')->references('id')->on('doctors');
            $table->foreign('slot_id')->references('id')->on('slots');
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->id();
            $table->unsignedBigInteger('appointment_id');
            $table->string('message');
            $table->timestamps();
            $table->foreign('appointment_id')->references('id')->on('appointments');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('slots');
        Schema::dropIfExists('doctors');
        Schema::dropIfExists('patients');
        Schema::dropIfExists('users');
    }
};
