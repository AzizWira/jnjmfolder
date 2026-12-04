<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('upload_batches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('title', 120);
            $table->unsignedInteger('version')->default(0);
            $table->string('status')->default('draft');
            $table->unsignedInteger('published_count')->default(0);
            $table->timestamps();
        });
        Schema::create('item_drafts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('upload_batch_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150)->nullable();
            $table->foreignId('era_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('member')->nullable();
            $table->string('category')->nullable();
            $table->string('benefit')->nullable();
            $table->string('image')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_drafts');
        Schema::dropIfExists('upload_batches');
    }
};
