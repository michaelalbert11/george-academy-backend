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
        Schema::create('students_modules', function (Blueprint $table) {
            $table->id();
            $table->char('enrolled_token', 12);
            $table->char('module_token', 12);
            $table->string('module_status', 15);
            $table->json('test_result');
            $table->boolean('active');
            $table->foreign('enrolled_token')->references('enrolled_token')->on('students_enrolled_courses')->onDelete('cascade');
            $table->foreign('module_token')->references('module_token')->on('courses__modules')->onDelete('cascade');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('students_modules');
    }
};
