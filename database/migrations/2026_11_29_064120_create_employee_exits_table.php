<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_exits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();

            // 1. Separation & notice
            $table->string('type')->default('resignation');
            $table->date('notice_date');
            $table->unsignedInteger('notice_period_days')->default(30);
            $table->unsignedInteger('notice_served_days')->default(0);
            $table->date('last_working_date');
            $table->string('reason')->nullable();
            $table->string('status')->default('open'); // open, completed, cancelled

            // 2. Checklist
            $table->boolean('assets_returned')->default(false);
            $table->boolean('dues_cleared')->default(false);
            $table->boolean('final_salary_paid')->default(false);
            $table->string('clearance_remarks')->nullable();

            // 3. Settlement
            $table->decimal('basic_salary', 12, 2)->default(0);
            $table->decimal('gross_salary', 12, 2)->default(0);
            $table->decimal('per_day_salary', 12, 2)->default(0);
            $table->unsignedInteger('pending_salary_days')->default(0);
            $table->decimal('service_years', 5, 2)->default(0);

            $table->decimal('pending_salary', 12, 2)->default(0);
            $table->decimal('leave_encashment', 12, 2)->default(0);
            $table->decimal('gratuity', 12, 2)->default(0);
            $table->decimal('notice_pay', 12, 2)->default(0);
            $table->decimal('other_additions', 12, 2)->default(0);

            $table->decimal('notice_recovery', 12, 2)->default(0);
            $table->decimal('loan_recovery', 12, 2)->default(0);
            $table->decimal('asset_recovery', 12, 2)->default(0);
            $table->decimal('other_deductions', 12, 2)->default(0);
            $table->decimal('net_payable', 12, 2)->default(0);

            $table->string('payment_method')->nullable();
            $table->timestamp('paid_at')->nullable();

            // 4. Exit interview
            $table->date('interview_date')->nullable();
            $table->unsignedTinyInteger('rating_environment')->nullable();
            $table->unsignedTinyInteger('rating_management')->nullable();
            $table->unsignedTinyInteger('rating_salary')->nullable();
            $table->boolean('would_rejoin')->nullable();
            $table->text('feedback')->nullable();

            $table->text('notes')->nullable();
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_exits');
    }
};