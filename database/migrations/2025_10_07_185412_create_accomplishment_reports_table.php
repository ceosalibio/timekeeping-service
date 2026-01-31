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
        Schema::create('accomplishment_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('time_entry_id')->index()->comment('References time_entries.id');
            $table->string('employee_id')->index()->comment('References users.employee_id');
            $table->date('schedule_date')->comment('The date of the schedule this report is for');
            $table->text('report')->nullable()->comment('Details of the accomplishment report');
            $table->time('duration')->nullable()->comment('Duration spent on the tasks reported');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accomplishment_reports');
    }
};
