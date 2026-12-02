<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provident_fund_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provident_fund_account_id')
                  ->constrained('provident_fund_accounts')
                  ->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('month', 7);
            $table->decimal('basic_salary', 15, 2)->default(0);
            $table->decimal('employee_amount', 15, 2)->default(0);
            $table->decimal('company_amount', 15, 2)->default(0);
            $table->decimal('interest_amount', 15, 2)->default(0);
            $table->enum('type', ['monthly', 'interest', 'settlement', 'adjustment'])->default('monthly');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'month', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provident_fund_transactions');
    }
};