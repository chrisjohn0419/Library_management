<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->onDelete('restrict');
            $table->foreignId('author_id')->constrained()->onDelete('restrict');
            $table->string('title');
            $table->string('isbn')->unique()->nullable();
            $table->string('publisher')->nullable();
            $table->year('publication_year')->nullable();
            $table->text('description')->nullable();
            $table->string('cover_image')->nullable();
            $table->string('barcode')->unique()->nullable();
            $table->unsignedInteger('total_copies')->default(1);
            $table->unsignedInteger('available_copies')->default(1);
            $table->enum('status', ['available', 'unavailable'])->default('available');
            $table->string('location')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['title', 'isbn']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
