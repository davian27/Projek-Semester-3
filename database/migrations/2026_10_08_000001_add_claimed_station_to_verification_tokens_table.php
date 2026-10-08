<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('verification_tokens', function (Blueprint $table) {
            $table->string('claimed_by', 36)->nullable()->index()->after('face_attempts');
        });
    }

    public function down(): void
    {
        Schema::table('verification_tokens', function (Blueprint $table) {
            $table->dropIndex(['claimed_by']);
            $table->dropColumn('claimed_by');
        });
    }
};
