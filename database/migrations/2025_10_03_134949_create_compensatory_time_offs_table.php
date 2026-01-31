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
        Schema::create('compensatory_time_offs', function (Blueprint $table) {
            $table->id();
            $table->string('employee_id')->index()->comment('Reference to employees table');
            $table->json('remaining_id')->nullable()->comment('List of related overtime request IDs');
            $table->date('date_filed')->index()->comment('Date of the CTO filing');
            $table->date('date_cto')->index()->comment('Date of the CTO');
            $table->time('time_start')->comment('CTO start time');
            $table->time('time_end')->comment('CTO end time');
            $table->decimal('total_hours', 5, 2)->comment('Total CTO hours');
            $table->string('status')->default('pending')->comment('Approval status of the CTO request');
            $table->string('approver')->nullable()->comment('ID of the approver');
            $table->text('reason')->nullable()->comment('Reason for the CTO request');
            $table->text('remarks')->nullable()->comment('Additional remarks or comments');
            // $table->string('attachment')->nullable()->comment('Attachment for the CTO request');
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
        Schema::dropIfExists('compensatory_time_offs');
    }
};
