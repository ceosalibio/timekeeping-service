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
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->string('model_type')->index()->comment('Type of the model (e.g., Overtime, Leave, TravelOrder)');
            $table->unsignedBigInteger('model_id')->index()->comment('ID of the associated model');
            $table->text('attachment')->nullable()->comment('Attachment for the official business request');
            $table->string('attachment_filename')->nullable()->comment('Original filename of the attachment');
            $table->datetime('attachment_date')->nullable()->comment('Date and time of the attachment upload');
            $table->string('attachment_uploaded_by')->nullable()->comment('ID of the user who uploaded the attachment');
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
        Schema::dropIfExists('attachments');
    }
};
