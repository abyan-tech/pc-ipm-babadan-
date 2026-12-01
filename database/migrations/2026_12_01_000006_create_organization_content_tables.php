<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bidangs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['period_id', 'name']);
            $table->unique(['period_id', 'id']);
            $table->index(['period_id', 'sort_order']);
        });

        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('bidang_id');
            $table->string('name', 150);
            $table->string('position', 120);
            $table->string('photo_path')->nullable();
            $table->text('short_description')->nullable();
            $table->string('instagram_url')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->foreign(['period_id', 'bidang_id'])
                ->references(['period_id', 'id'])
                ->on('bidangs')
                ->restrictOnDelete();
            $table->index(['period_id', 'sort_order']);
            $table->index(['bidang_id', 'sort_order']);
        });

        Schema::create('program_kerjas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('bidang_id');
            $table->string('name', 180);
            $table->text('description');
            $table->text('goals')->nullable();
            $table->date('date');
            $table->string('status', 32)->default('planned');
            $table->string('documentation_path')->nullable();
            $table->boolean('published')->default(false);
            $table->timestamps();

            $table->foreign(['period_id', 'bidang_id'])
                ->references(['period_id', 'id'])
                ->on('bidangs')
                ->restrictOnDelete();
            $table->index(['period_id', 'published', 'date']);
            $table->index(['bidang_id', 'date']);
        });

        Schema::create('website_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('singleton')->default(1)->unique();
            $table->string('organization_name', 150)->default('PC IPM Babadan');
            $table->text('about')->nullable();
            $table->text('history')->nullable();
            $table->text('vision')->nullable();
            $table->text('mission')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_whatsapp', 32)->nullable();
            $table->string('instagram_url')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_settings');
        Schema::dropIfExists('program_kerjas');
        Schema::dropIfExists('members');
        Schema::dropIfExists('bidangs');
    }
};
