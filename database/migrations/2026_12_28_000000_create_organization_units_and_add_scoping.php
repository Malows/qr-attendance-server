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
        Schema::create('organization_units', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignUuid('organization_unit_id')
                ->nullable()
                ->constrained('organization_units')
                ->cascadeOnDelete();
        });

        Schema::table('locations', function (Blueprint $table) {
            $table->foreignUuid('organization_unit_id')
                ->constrained('organization_units')
                ->cascadeOnDelete();
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->foreignUuid('organization_unit_id')
                ->constrained('organization_units')
                ->cascadeOnDelete();
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->foreignUuid('organization_unit_id')
                ->constrained('organization_units')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organization_unit_id');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organization_unit_id');
        });

        Schema::table('locations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organization_unit_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organization_unit_id');
        });

        Schema::dropIfExists('organization_units');
    }
};
