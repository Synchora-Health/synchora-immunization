<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registry_children', function (Blueprint $table) {
            $table->id();
            $table->string('clinic');
            $table->string('name');
            $table->date('birth_date');
        });

        Schema::create('registry_doses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('registry_children');
            $table->string('code');
            $table->date('given_on');
            $table->string('recorded_by');
            $table->unsignedInteger('revision');
            $table->unique(['child_id', 'code']);
        });

        Schema::create('registry_dose_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dose_id')->constrained('registry_doses');
            $table->unsignedInteger('revision');
            $table->date('previous_given_on');
            $table->date('given_on');
            $table->string('reason');
            $table->string('corrected_by');
            $table->timestamp('corrected_at');
            $table->unique(['dose_id', 'revision']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registry_dose_revisions');
        Schema::dropIfExists('registry_doses');
        Schema::dropIfExists('registry_children');
    }
};
