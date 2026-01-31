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
        Schema::create('leave_managements', function (Blueprint $table) {
            $table->id();
            $table->string('employee_id')->index()->comment('ID of the employee');
            $table->unsignedBigInteger('leave_type_id')->index()->comment('ID of the leave type');
            $table->date('date_filed')->nullable()->comment('Date when the leave was filed');
            $table->date('date_managed')->nullable()->comment('Date of the leave');
            $table->string('operator')->comment('Operator for leave management calculation (e.g., +, -)');
            $table->decimal('no_of_leaves', 5, 2)->comment('Total leave days');
            $table->unsignedBigInteger('earn_id')->index()->nullable()->comment('Reference to leaves table');
            $table->string('remarks')->nullable()->comment('Additional remarks or comments');
            $table->string('status')->default('active')->comment('Status of the leave management record');
            $table->string('created_by')->nullable()->comment('ID of the user who created the record');
            $table->string('updated_by')->nullable()->comment('ID of the user who last updated the record');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leave_managements');
    }
};
