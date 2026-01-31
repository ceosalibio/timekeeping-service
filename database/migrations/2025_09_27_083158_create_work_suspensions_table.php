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
        Schema::create('work_suspensions', function (Blueprint $table) {
            $table->id();
            $table->date('date_suspended')->nullable()->comment('Date when the work suspension is effective');
            $table->string('name')->nullable()->comment('Name of the work suspension reason');
            $table->string('description')->nullable()->comment('Description of the work suspension reason');
            $table->time('time_suspended')->nullable()->comment('Time In for the work suspension');
            $table->boolean('is_whole_day')->default(false)->comment('Indicates if the suspension is for the full day');
            $table->boolean('is_final')->default(false)->comment('Indicates if the suspension is final');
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
        Schema::dropIfExists('work_suspensions');
    }
};
