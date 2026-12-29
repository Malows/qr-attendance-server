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
        Schema::create('employee_location', function (Blueprint $table) {
            $table->foreignUuid('employee_id')->constrained()->onDelete('cascade');
            $table->foreignUuid('location_id')->constrained()->onDelete('cascade');
            $table->timestamps();

            $table->primary(['employee_id', 'location_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_location');
    }
};
