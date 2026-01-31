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
        Schema::create('biometrics', function (Blueprint $table) {
            $table->id();
            $table->string('biometric_id')->index()->comment('Biometric Identifier');
            $table->datetime('time')->index()->comment('Timestamp of the biometric entry');
            $table->string('device_name')->nullable()->comment('Device Name');
            $table->string('device_ip')->nullable()->comment('Device IP Address');
            $table->integer('sync_status')->default(0)->comment('Sync Status: 0 = Not Synced, 1 = Synced');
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
        Schema::dropIfExists('biometrics');
    }
};
