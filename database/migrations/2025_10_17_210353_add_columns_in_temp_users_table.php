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
        Schema::table('temp_users', function (Blueprint $table) {
            $table->timestamp('phone_otp_expires_at')->nullable();
            $table->timestamp('email_otp_expires_at')->nullable();
            $table->unsignedBigInteger('role_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('temp_users', function (Blueprint $table) {
            $table->dropColumn('phone_otp_expires_at');
            $table->dropColumn('email_otp_expires_at');
            $table->dropColumn('role_id');
        });
    }
};
