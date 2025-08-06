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
        Schema::create('courses__units', function (Blueprint $table) {
            $table->id();
            $table->char('course_token', 12)->comment('courses.token');
            $table->char('token', 12)->unique();
            $table->string('unit_number', 30)->nullable();
            $table->text('unit_name');
            $table->longText('unit_description')->nullable();
            $table->longText('unit_url')->nullable();
            $table->string('unit_hours', 50)->nullable();
            $table->string('project_name')->nullable();
            $table->boolean('active');
            $table->foreign('course_token')->references('token')->on('courses')->onDelete('cascade');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses__units');
    }
};
