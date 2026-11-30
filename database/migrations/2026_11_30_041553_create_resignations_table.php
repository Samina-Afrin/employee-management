<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resignations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();

            $table->date('resignation_date');
            $table->date('proposed_last_working_date');
            $table->date('last_working_date')->nullable();      // manager/HR set kore
            $table->unsignedInteger('notice_period_days')->default(30);
            $table->text('reason');

            // pending_manager -> pending_hr -> approved / rejected / withdrawn
            $table->string('status')->default('pending_manager')->index();
            $table->string('rejected_stage')->nullable();       // manager / hr

            $table->unsignedBigInteger('manager_action_by')->nullable();
            $table->timestamp('manager_action_at')->nullable();
            $table->text('manager_remarks')->nullable();

            $table->unsignedBigInteger('hr_action_by')->nullable();
            $table->timestamp('hr_action_at')->nullable();
            $table->text('hr_remarks')->nullable();

            $table->unsignedBigInteger('exit_id')->nullable();  // employee_exits link
            $table->unsignedBigInteger('submitted_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resignations');
    }
};