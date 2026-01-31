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
        Schema::create('holiday_works', function (Blueprint $table) {
            $table->id();
            $table->string('employee_id')->index()->comment('Reference to employees table');
            $table->date('date_filed')->index()->comment('Date of the leave filing');
            $table->date('holiday_date')->index()->comment('Reference to holidays table');
            $table->text('reason')->nullable()->comment('Reason for the leave request');
            $table->text('remarks')->nullable()->comment('Additional remarks or comments');
            $table->string('approver')->nullable()->comment('ID of the approver');
            $table->string('status')->default('pending')->comment('Approval status of the leave request');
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
        Schema::dropIfExists('holiday_works');
    }
};
