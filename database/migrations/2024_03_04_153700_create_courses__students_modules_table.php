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
        Schema::create('courses__students_modules', function (Blueprint $table) {
            $table->id();
            $table->char('course_token', 12);
            $table->char('module_token', 12);
            $table->char('student_token', 12);
            $table->string('module_status', 15);
            $table->json('test_result');
            $table->foreign('course_token')->references('token')->on('courses')->onDelete('cascade');
            $table->foreign('module_token')->references('module_token')->on('courses__modules')->onDelete('cascade');
            $table->foreign('student_token')->references('student_token')->on('courses__students')->onDelete('cascade');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses__students_modules');
    }
};
