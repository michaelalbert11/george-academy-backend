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
        Schema::create('courses__notes', function (Blueprint $table) {
            $table->id();
            $table->char('course_token', 12);
            $table->longText('course_notes_url');
            $table->boolean('active');
            $table->softDeletes();
            $table->timestamps();
            $table->foreign('course_token')->references('token')->on('courses');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses_notes');
    }
};
