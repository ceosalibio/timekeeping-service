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
        Schema::create('travel_orders', function (Blueprint $table) {
            $table->id();
            $table->string('employee_id')->index()->comment('Reference to users table');
            $table->date('date_issue')->index()->comment('Date of the travel order issuance');
            $table->date('date_filed')->index()->comment('Date of the travel order filing');
            $table->string('travel_order_no')->index()->comment('Travel order number');
            $table->date('date_travel')->index()->comment('Start date of travel');
            // $table->date('date_end')->index()->comment('End date of travel');
            $table->decimal('total_days', 5, 2)->nullable()->comment('Total number of travel days');
            $table->decimal('total_hours', 5, 2)->nullable()->comment('Total number of travel hours (if applicable)');
            $table->string('destination')->comment('Travel destination');
            $table->text('purpose')->comment('Purpose of the travel');
            $table->boolean('with_authorization')->default(false)->comment('Indicates if the travel order has authorization');
            $table->string('authorization_status')->nullable()->comment('Status of the travel order authorization');
            $table->string('status')->default('pending')->comment('Approval status of the travel order request');
            $table->string('approver')->nullable()->comment('ID of the approver');
            $table->text('remarks')->nullable()->comment('Additional remarks or comments');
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
        Schema::dropIfExists('travel_orders');
    }
};
