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
        Schema::create('pass_slips', function (Blueprint $table) {
            $table->id();
            $table->string('employee_id')->index()->comment('Reference to users table');
            $table->date('date_filed')->index()->comment('Date of the pass slip filing');
            $table->date('date_pass_slip')->index()->comment('Date of the pass slip');
            $table->time('time_start')->comment('Pass slip start time');
            $table->time('time_end')->comment('Pass slip end time');
            $table->decimal('total_hours', 5, 2)->comment('Total pass slip hours');
            $table->string('status')->default('pending')->comment('Approval status of the pass slip request');
            $table->string('approver')->nullable()->comment('ID of the approver');
            $table->text('reason')->nullable()->comment('Reason for the pass slip request');
            $table->text('remarks')->nullable()->comment('Additional remarks or comments');
            // $table->text('attachment')->nullable()->comment('Attachment for the leave request');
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
        Schema::dropIfExists('pass_slips');
    }
};
