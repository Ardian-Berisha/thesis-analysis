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
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
