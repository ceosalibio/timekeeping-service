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
        Schema::create('leave_earnings', function (Blueprint $table) {
            $table->id();
            $table->string('employee_id')->index()->comment('ID of the employee');
            $table->unsignedBigInteger('leave_type_id')->index()->comment('ID of the leave type');
            $table->string('operator')->comment('Operator for leave earning calculation (e.g., +, -)');
            $table->decimal('earn', 5, 2)->comment('Value associated with leave earning');
            $table->date('date_earned')->nullable()->comment('Date when the leave was earned');
            $table->string('remarks')->nullable()->comment('Additional remarks or comments');
            $table->string('status')->default('active')->index()->comment('Status of the leave earning record');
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
        Schema::dropIfExists('leave_earnings');
    }
};
