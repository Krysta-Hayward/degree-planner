<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {

        // >>> Scheduling Table! <<<
        Schema::create('histories', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->foreignId('course')->constrained('courses')->cascadeOnUpdate(); // The course taken
            $table->foreignId('student')->constrained('users')->cascadeOnUpdate(); // Student who took the course
            $table->string('letterGrade'); // Letter grade, needed in case of Z or W etc.
            $table->float('gpa'); // Grade as number
            $table->string('completed'); // QuarterYear format plz
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('histories');
    }
};
