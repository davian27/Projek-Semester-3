<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('verification_tokens', function (Blueprint $table) {
            $table->unsignedTinyInteger('face_attempts')->default(0)->after('used');
        });
    }

    public function down(): void
    {
        Schema::table('verification_tokens', function (Blueprint $table) {
            $table->dropColumn('face_attempts');
        });
    }
};
