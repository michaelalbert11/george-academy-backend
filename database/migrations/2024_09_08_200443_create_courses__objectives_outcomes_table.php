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
        Schema::create('courses__objectives_outcomes', function (Blueprint $table) {
            $table->id();
            $table->char('course_token', 12)->comment('courses.token');
            $table->text('objectives_title')->nullable();
            $table->longText('objectives')->nullable();
            $table->text('outcomes_title')->nullable();
            $table->longText('outcomes')->nullable();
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
        Schema::dropIfExists('courses__objectives_outcomes');
    }
};
