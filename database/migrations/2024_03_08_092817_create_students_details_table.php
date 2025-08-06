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
        Schema::create('students_details', function (Blueprint $table) {
            $table->id();
            $table->char('student_token', 12)->unique();
            $table->string('student_name', 255);
            $table->string('student_mobile_number', 50)->nullable();
            $table->string('student_email_id', 255)->nullable();
            $table->string('otp', 10)->nullable();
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
        Schema::dropIfExists('students');
    }
};
