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
        Schema::create('students_enrolled_courses', function (Blueprint $table) {
            $table->id();
            $table->char('enrolled_token', 12)->unique();
            $table->char('institution_token', 12);
            $table->char('course_token', 12);
            $table->char('student_token', 12);
            $table->string('student_id', 20);
            $table->timestamp('course_started')->nullable();
            $table->string('course_duration', 30)->nullable();
            $table->string('course_status', 50)->nullable();
            $table->date('course_expiry_date');
            $table->foreign('institution_token')->references('institution_token')->on('courses__institutions')->onDelete('cascade');
            $table->foreign('course_token')->references('token')->on('courses')->onDelete('cascade');
            $table->foreign('student_token')->references('student_token')->on('students_details')->onDelete('cascade');
            $table->boolean('active');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('students_enrolled_courses');
    }
};
