<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->unsignedSmallInteger('start_year');
            $table->unsignedSmallInteger('end_year');
            $table->string('status', 16)->default('draft');
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('active_slot')
                ->nullable()
                ->storedAs("CASE WHEN status = 'active' THEN 1 ELSE NULL END");
            $table->timestamps();

            $table->unique('active_slot');
            $table->index(['start_year', 'end_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('periods');
    }
};
