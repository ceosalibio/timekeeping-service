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
        Schema::create('compensatory_time_off_lists', function (Blueprint $table) {
            $table->id();
            $table->string('employee_id')->index()->comment('Reference to employees table');
            $table->string('operator')->default('+')->comment('Operator for CTO calculation, either + or -');
            $table->decimal('hours', 5, 2)->comment('Number of CTO hours to add or subtract');
            $table->decimal('remaining_hours', 5, 2)->default(0)->comment('Remaining CTO hours after this entry');
            $table->unsignedBigInteger('overtime_id')->nullable()->comment('Reference to the related overtime request, if applicable');
            $table->unsignedBigInteger('overtime_id_deduct')->nullable()->comment('Reference to the related overtime request for payable hours, if applicable');
            $table->unsignedBigInteger('cto_id')->nullable()->comment('Reference to the related CTO request, if applicable');
            $table->boolean('is_adjustment')->default(false)->comment('Indicates if this entry is an adjustment');
            $table->string('reason')->nullable()->comment('Reason for the CTO adjustment');
            $table->string('remarks')->nullable()->comment('Additional remarks for the CTO entry');
            $table->date('date_expiry')->nullable()->comment('Expiry date for the CTO hours, if applicable');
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
        Schema::dropIfExists('compensatory_time_off_lists');
    }
};
