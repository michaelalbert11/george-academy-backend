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
        Schema::create('courses__modules_tests', function (Blueprint $table) {
            $table->id();
            $table->char('module_test_token', 12)->comment('modules.token');
            $table->longText('questions')->nullable();
            $table->string('option_A', 255)->nullable();
            $table->string('option_B', 255)->nullable();
            $table->string('option_C', 255)->nullable();
            $table->string('option_D', 255)->nullable();
            $table->string('answer', 255)->nullable();
            $table->foreign('module_test_token')->references('module_token')->on('courses__modules')->onDelete('cascade');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses__modules_tests');
    }
};
