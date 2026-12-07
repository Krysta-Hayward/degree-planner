<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * One row per degree program with its description. The name matches
     * programs.name (the program's course rows) and users.program.
     */
    public function up(): void
    {
        Schema::create('program_courses', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->foreignId('program')->constrained('programs')->cascadeOnUpdate();
            $table->foreignId('course')->constrained('courses')->cascadeOnUpdate();
            $table->string('requirement_group')->default('Core');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('program_courses');
    }
};
