<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provident_fund_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->decimal('employee_total', 15, 2)->default(0);
            $table->decimal('company_total', 15, 2)->default(0);
            $table->decimal('interest_total', 15, 2)->default(0);
            $table->enum('status', ['active', 'settled'])->default('active');
            $table->timestamp('settled_at')->nullable();
            $table->decimal('settled_amount', 15, 2)->nullable();
            $table->text('settlement_note')->nullable();
            $table->timestamps();

            $table->unique('employee_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provident_fund_accounts');
    }
};