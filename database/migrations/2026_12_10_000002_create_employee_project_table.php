<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pivot table: one row = one employee assigned to one project.
        Schema::create('employee_project', function (Blueprint $table) {
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();

            // Extra pivot fields
            $table->date('assigned_date');
            $table->string('project_role', 100);
            $table->string('status', 20)->default('active');

            $table->timestamps();

            // The same employee cannot be on the same project twice.
            $table->primary(['employee_id', 'project_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_project');
    }
};
