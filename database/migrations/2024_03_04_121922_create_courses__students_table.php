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
        Schema::create('courses__students', function (Blueprint $table) {
            $table->id();
            $table->char('institution_token', 12);
            // $table->char('course_token', 12);
            $table->char('student_token', 12)->unique();
            $table->string('student_id', 20);
            $table->string('student_name', 255);
            $table->string('student_mobile_number', 50)->nullable();
            $table->string('student_email_id', 255)->nullable();
            $table->string('otp', 10)->nullable();
            $table->timestamp('course_started')->nullable();
            $table->string('course_duration', 30)->nullable();
            $table->date('course_expiry_date');
            $table->string('course_status')->nullable();
            $table->boolean('active');
            $table->foreign('institution_token')->references('institution_token')->on('courses__institutions')->onDelete('cascade');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses__students');
    }
};
