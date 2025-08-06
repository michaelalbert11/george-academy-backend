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
        Schema::create('courses__modules', function (Blueprint $table) {
            $table->id();
            $table->char('course_token', 12)->comment('courses.token');
            $table->char('unit_token', 12)->nullable();
            $table->char('module_token', 12)->unique();
            $table->string('module_name');
            $table->longText('module_description');
            $table->longText('module_url');
            $table->longText('video_url');
            $table->bigInteger('video_duration');
            $table->longText('notes_description')->nullable();
            $table->longText('notes_url')->nullable();
            $table->longText('test_url');
            $table->boolean('active');
            $table->string('module_status', 30)->nullable();
            $table->foreign('course_token')->references('token')->on('courses')->onDelete('cascade');
            $table->foreign('unit_token')->references('token')->on('courses__units')->onDelete('cascade');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses__modules');
    }
};
