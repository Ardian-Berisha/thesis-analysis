<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slots', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->unsignedBigInteger('id')->primary();
            $table->unsignedBigInteger('doctor_id');
            $table->date('slot_date');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->boolean('is_reserved')->default(false);
            $table->string('reserved_by')->nullable();
            $table->foreign('doctor_id')->references('id')->on('doctors');
            $table->index(['doctor_id', 'slot_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slots');
    }
};
