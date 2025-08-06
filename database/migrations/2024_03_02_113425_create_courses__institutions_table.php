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
        Schema::create('courses__institutions', function (Blueprint $table) {
            $table->id();
            $table->char('institution_token', 12)->unique();
            $table->string('institution_name');
            $table->string('email_id', 225)->nullable();
            $table->string('contact_number', 50)->nullable();
            $table->string('contact_person_name', 50)->nullable();
            $table->string('address_line_1', 255)->nullable();
            $table->string('address_line_2', 255)->nullable();
            $table->string('city', 50)->nullable();
            $table->string('pincode', 20)->nullable();
            $table->longText('institution_logo');
            $table->char('notation', 2)->nullable();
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
        Schema::dropIfExists('courses__institutions');
    }
};
