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
        Schema::create('leave_earn_day_master_lists', function (Blueprint $table) {
            $table->id();
            $table->integer('days')->comment('Number of leave earn days');
            $table->decimal('earn', 5, 2)->comment('Leave earn rate');
            $table->integer('days_absent')->comment('Number of days absent corresponding to the leave earn days');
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
        Schema::dropIfExists('leave_earn_day_master_lists');
    }
};
