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
        Schema::create('leave_earn_minute_master_lists', function (Blueprint $table) {
             $table->id();
            $table->integer('minutes')->comment('Number of leave earn minutes');
            $table->decimal('equivalent_days', 5, 2)->comment('Equivalent leave days for the minutes');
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
        Schema::dropIfExists('leave_earn_minute_master_lists');
    }
};
