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
        Schema::create('leaves', function (Blueprint $table) {
            $table->id();
            $table->string('leave_id_group')->index()->comment('Group ID for related leave requests');
            $table->string('employee_id')->index()->comment('Reference to employees table');
            $table->unsignedBigInteger('leave_type_id')->index()->comment('Reference to leave types table');
            $table->date('date_filed')->index()->comment('Date of the leave filing');
            $table->date('date_leave')->index()->comment('Date of the leave');
            $table->decimal('total_days', 5, 2)->default(1)->comment('Total leave days');
            $table->decimal('total_hours', 5, 2)->nullable()->comment('Total leave hours (if applicable)');
            $table->boolean('is_half_day')->default(false)->comment('Indicates if the leave is for half a day');
            $table->boolean('is_with_pay')->default(true)->comment('Indicates if the leave is with pay');
            $table->text('reason')->nullable()->comment('Reason for the leave request');
            $table->text('remarks')->nullable()->comment('Additional remarks or comments');
            $table->string('status')->default('pending')->comment('Approval status of the leave request');
            $table->boolean('is_final')->default(false)->comment('Indicates if the leave request is final');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leaves');
    }
};
