<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * This migration creates a local students table for systems where a separate
 * student database is not configured. When using an existing student database,
 * set STUDENT_DB_CONNECTION in .env and this table acts as a fallback/cache.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('student_id')->unique();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('middle_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('course')->nullable();
            $table->string('program')->nullable();
            $table->unsignedTinyInteger('year_level')->nullable();
            $table->enum('enrollment_status', ['active', 'inactive', 'graduated', 'dropped'])->default('active');
            $table->string('section')->nullable();
            $table->string('photo')->nullable();
            $table->timestamps();

            $table->index(['first_name', 'last_name']);
            $table->index('enrollment_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
