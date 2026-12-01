<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('musycabs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained()->cascadeOnDelete();
            $table->string('name', 180);
            $table->text('description')->nullable();
            $table->string('venue', 180)->nullable();
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->string('status', 20)->default('planned');
            $table->timestamps();

            $table->index(['period_id', 'status']);
        });

        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('musycab_id')->constrained()->cascadeOnDelete();
            $table->string('name', 180);
            $table->string('origin_name', 180);
            $table->text('biography')->nullable();
            $table->unsignedSmallInteger('candidate_number')->nullable();
            $table->timestamps();

            $table->unique(['musycab_id', 'candidate_number']);
        });

        Schema::create('elections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('musycab_id')->constrained()->cascadeOnDelete();
            $table->string('name', 180);
            $table->unsignedTinyInteger('max_selections');
            $table->unsignedTinyInteger('winner_count');
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('results_published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['musycab_id', 'status']);
        });

        Schema::create('election_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['election_id', 'candidate_id']);
        });

        Schema::create('election_ballots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->foreignId('participant_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('cast_at');

            $table->unique(['election_id', 'participant_id']);
        });

        Schema::create('election_ballot_choices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_ballot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('election_candidate_id')->constrained()->cascadeOnDelete();

            $table->unique(
                ['election_ballot_id', 'election_candidate_id'],
                'ballot_choice_unique'
            );
        });

        Schema::create('election_tie_resolutions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason');
            $table->timestamps();
        });

        Schema::create('election_tie_resolution_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_tie_resolution_id')
                ->constrained(
                    'election_tie_resolutions',
                    indexName: 'tie_resolution_candidate_resolution_fk'
                )
                ->cascadeOnDelete();
            $table->foreignId('candidate_id')
                ->constrained(indexName: 'tie_resolution_candidate_candidate_fk')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['election_tie_resolution_id', 'candidate_id'], 'tie_resolution_candidate_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('election_tie_resolution_candidates');
        Schema::dropIfExists('election_tie_resolutions');
        Schema::dropIfExists('election_ballot_choices');
        Schema::dropIfExists('election_ballots');
        Schema::dropIfExists('election_candidates');
        Schema::dropIfExists('elections');
        Schema::dropIfExists('candidates');
        Schema::dropIfExists('musycabs');
    }
};
