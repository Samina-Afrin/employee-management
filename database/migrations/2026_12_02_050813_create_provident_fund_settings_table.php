<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provident_fund_settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('employee_contribution_percent', 5, 2)->default(10.00);
            $table->decimal('company_contribution_percent', 5, 2)->default(10.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provident_fund_settings');
    }
};