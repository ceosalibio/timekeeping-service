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
        Schema::create('dtr_corrections', function (Blueprint $table) {
            $table->id();
            $table->string('employee_id')->index()->comment('Reference to users table');
            $table->datetime('date_correction')->comment('Date of the DTR correction');
            $table->date('schedule_date')->comment('The date of the schedule being corrected');
            $table->datetime('time_in')->nullable()->comment('Corrected Time In');
            $table->datetime('break_in')->nullable()->comment('Corrected Break Start');
            $table->datetime('break_out')->nullable()->comment('Corrected Break End');
            $table->datetime('time_out')->nullable()->comment('Corrected Time Out');
            $table->string('reason')->nullable()->comment('Reason for the correction');
            $table->string('remarks')->nullable()->comment('Additional remarks for the correction');
            $table->boolean('is_final')->default(false)->comment('Indicates if this correction is final');
            $table->boolean('is_absent')->default(false)->comment('Indicates if the employee was absent on this date');
            $table->string('status')->default('pending')->comment('Status of the correction (e.g., pending, approved, rejected)');
            // $table->text('attachment')->nullable()->comment('Attachment for the official business request');
            // $table->string('attachment_filename')->nullable()->comment('Original filename of the attachment');
            // $table->datetime('attachment_date')->nullable()->comment('Date and time of the attachment upload');
            // $table->string('attachment_uploaded_by')->nullable()->comment('ID of the user who uploaded the attachment');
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
        Schema::dropIfExists('dtr_corrections');
    }
};
