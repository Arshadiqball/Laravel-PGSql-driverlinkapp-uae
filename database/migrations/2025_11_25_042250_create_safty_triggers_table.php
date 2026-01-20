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
        Schema::create('safty_triggers', function (Blueprint $table) {
            $table->id();
            $table->integer("user_id")->default(0);
            $table->string("latitude")->nullable();
            $table->string("longitude")->nullable();
            $table->string("type")->nullable();
            $table->integer("alert_id")->default(0);
            $table->integer("status")->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('safty_triggers');
    }
};
