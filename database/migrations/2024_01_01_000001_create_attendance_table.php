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
        Schema::create('attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('rfid_uid');
            $table->date('date');
            $table->time('time');
            $table->enum('type', ['masuk', 'istirahat', 'pulang'])->default('masuk');
            $table->boolean('rfid_verified')->default(true);
            $table->boolean('face_verified')->default(false);
            $table->decimal('face_confidence', 5, 2)->nullable();
            $table->enum('status', ['hadir', 'terlambat', 'ditolak'])->default('hadir');
            $table->string('device_name')->default('ABSEN-01');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance');
    }
};
