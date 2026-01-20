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
        Schema::table('safty_triggers', function (Blueprint $table) {
            //
            $table->integer("convey_id")->default(0)->after('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('safty_triggers', function (Blueprint $table) {
            //
            $table->dropColumn('convey_id');
        });
    }
};
