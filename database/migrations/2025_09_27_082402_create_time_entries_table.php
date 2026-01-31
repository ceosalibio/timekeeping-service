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
        Schema::create('time_entries', function (Blueprint $table) {
            $table->id();
            $table->string('employee_id')->index()->comment('Reference to users table');
            $table->unsignedBigInteger('schedule_id')->index()->nullable()->comment('Reference to schedules table');
            $table->string('biometric_id')->index()->nullable()->comment('Reference to biometric table');
            $table->datetime('time_in')->nullable()->comment('Actual Time In');
            $table->time('break_out')->nullable()->comment('Actual Break End');
            $table->time('break_in')->nullable()->comment('Actual Break Start');
            $table->datetime('time_out')->nullable()->comment('Actual Time Out');
            $table->float('total_hours')->default(0)->comment('Total hours worked');
            $table->float('total_days')->default(0)->comment('Total days worked');
            $table->unsignedBigInteger('accomplishment_report')->default(0)->comment('References accomplishment_reports');
            $table->unsignedBigInteger('holiday_id')->nullable()->index()->comment('Reference to holiday table');
            $table->unsignedBigInteger('work_suspension_id')->nullable()->index()->comment('Reference to work suspension table');
            $table->unsignedBigInteger('overtime_id')->nullable()->index()->comment('Reference to overtime table');
            $table->unsignedBigInteger('cto_id')->nullable()->index()->comment('Reference to compensatory time off table');
            $table->unsignedBigInteger('leave_id')->nullable()->index()->comment('Reference to leave table');
            $table->unsignedBigInteger('dtr_id')->nullable()->index()->comment('Reference to dtr table');
            $table->unsignedBigInteger('pass_slip_id')->nullable()->index()->comment('Reference to pass slip table');
            $table->unsignedBigInteger('official_business_id')->nullable()->index()->comment('Reference to official business table');
            $table->unsignedBigInteger('travel_order_id')->nullable()->index()->comment('Reference to travel order table');
            $table->unsignedBigInteger('training_id')->nullable()->index()->comment('Reference to training table');
            $table->float('training_hours')->default(0)->comment('Total training hours');
            $table->string('remarks')->nullable()->comment('Additional remarks for the time entry');
            $table->string('status')->nullable()->comment('Status of the time entry (e.g., pending, approved, rejected)');
            $table->string('created_by')->nullable()->comment('Created By');
            $table->string('updated_by')->nullable()->comment('Updated By');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('time_entries');
    }
};
