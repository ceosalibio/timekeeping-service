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
        Schema::create('overtimes', function (Blueprint $table) {
            $table->id();
            $table->string('employee_id')->index()->comment('Reference to employees table');
            $table->date('date_filed')->index()->comment('Date of the overtime filing');
            $table->date('date_overtime')->index()->comment('Date of the overtime');
            $table->time('time_start')->comment('Overtime start time');
            $table->time('time_end')->comment('Overtime end time');
            $table->decimal('total_hours', 5, 2)->default(0)->comment('Total overtime hours');
            $table->decimal('payable_hours', 5, 2)->default(0)->comment('Total payable overtime hours');
            $table->boolean('is_payable')->default(false)->comment('Indicates if the overtime is payable');
            $table->boolean('with_authorization')->default(false)->comment('Indicates if the overtime has authorization');
            $table->string('authorization_status')->nullable()->comment('Status of the overtime authorization');
            $table->string('status')->default('pending')->comment('Approval status of the overtime request');
            $table->string('approver')->nullable()->comment('ID of the approver');
            $table->text('reason')->nullable()->comment('Reason for the overtime request');
            $table->text('remarks')->nullable()->comment('Additional remarks or comments');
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
        Schema::dropIfExists('overtimes');
    }
};
