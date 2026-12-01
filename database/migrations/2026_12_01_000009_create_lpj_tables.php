<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lpj_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained()->cascadeOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('file_path');
            $table->string('original_file_name');
            $table->string('status', 20)->default('draft');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['period_id', 'status']);
        });

        Schema::create('lpj_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lpj_document_id')->constrained('lpj_documents')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note');
            $table->timestamps();

            $table->index(['lpj_document_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lpj_reviews');
        Schema::dropIfExists('lpj_documents');
    }
};
