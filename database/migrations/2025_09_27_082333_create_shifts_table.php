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
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->time('time_in')->nullable()->comment('Time In');
            $table->time('time_out')->nullable()->comment('Time Out');
            $table->boolean('is_remote')->default(false)->comment('when staff is working remotely');
            $table->boolean('is_traverse')->default(false)->comment('when staff is working in a different location');
            $table->time('max_time_in')->nullable()->comment('Max Time In');
            $table->boolean('is_no_break')->default(false)->comment('No Break');
            $table->time('break_out')->nullable()->comment('Break End');
            $table->time('break_in')->nullable()->comment('Break Start');
            $table->string('description')->nullable()->comment('Description');
            $table->decimal('min_work_hours', 10, 2)->default(0)->comment('minimum required work hours');
            $table->decimal('total_days', 5, 2)->default(0)->comment('Total days equivalent based on min_work_hours / 8');
            $table->boolean('is_overnight')->default(false)->comment('Indicates if the shift spans overnight');
            $table->boolean('is_gliding')->default(false)->comment('Indicates if the shift has flexible hours');
            $table->string('color')->default('#000000')->comment('Color legend for shift');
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
        Schema::dropIfExists('shifts');
    }
};
