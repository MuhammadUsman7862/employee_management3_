<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('employment_status', 20)->default('active')->after('is_active');

            // Indexes on the columns we filter and sort by.
            $table->index('employment_status');
            $table->index('hire_date');
            $table->index(['first_name', 'last_name']);
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropIndex(['employment_status']);
            $table->dropIndex(['hire_date']);
            $table->dropIndex(['first_name', 'last_name']);
            $table->dropColumn('employment_status');
        });
    }
};
