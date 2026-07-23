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
        Schema::create('measurement_assets', function (Blueprint $table) {
            $table->id();
            $table->string('asset_code')->unique();
            $table->string('equipment_name');
            $table->string('equipment_category'); // Dimensional, Pressure, Temperature, Mass, Chemical, Viscosity, Electrical, Hardness, Other
            $table->string('equipment_type'); // Master Reference, Working Equipment, Reference Standard, Inspection Equipment
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete(); // PIC / Responsible Person
            $table->string('location')->nullable();
            $table->string('provider')->nullable();
            $table->string('calibration_method')->nullable(); // External Calibration, Internal Verification, Reference Comparison, Functional Check, Visual Inspection
            $table->integer('calibration_interval_months')->default(12);
            $table->date('last_calibration_date')->nullable();
            $table->date('next_calibration_date')->nullable();
            $table->string('certificate_number')->nullable();
            $table->string('status')->default('Active'); // Active, Under Calibration, Inactive, Retired
            $table->text('remarks')->nullable();
            $table->timestamps();

            // Indexes for lookup optimization
            $table->index('status');
            $table->index('department_id');
            $table->index('next_calibration_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('measurement_assets');
    }
};
