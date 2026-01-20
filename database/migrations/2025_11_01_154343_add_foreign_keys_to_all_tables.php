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
        Schema::table('vehicle_models', function (Blueprint $table) {
            $table->foreign('manufacturer_id')
                ->references('id')->on('manufacturers')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        Schema::table('user_vehicles', function (Blueprint $table) {
            $table->foreign('user_id')
                ->references('id')->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        Schema::table('user_vehicles', function (Blueprint $table) {
            $table->foreign('make_id')
                ->references('id')->on('manufacturers')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        Schema::table('user_vehicles', function (Blueprint $table) {
            $table->foreign('model_id')
                ->references('id')->on('vehicle_models')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        Schema::table('user_vehicles', function (Blueprint $table) {
            $table->foreign('color_id')
                ->references('id')->on('color_hex_codes')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        Schema::table('convoys', function (Blueprint $table) {
            $table->foreign('user_id')
                ->references('id')->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        Schema::table('stories', function (Blueprint $table) {
            $table->foreign('user_id')
                ->references('id')->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->foreign('user_id')
                ->references('id')->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->foreign('vehicle_id')
                ->references('id')->on('user_vehicles')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        Schema::table('tows', function (Blueprint $table) {
            $table->foreign('vehicle_id')
                ->references('id')->on('user_vehicles')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        Schema::table('tows', function (Blueprint $table) {
            $table->foreign('user_id')
                ->references('id')->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        Schema::table('helps', function (Blueprint $table) {
            $table->foreign('user_id')
                ->references('id')->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        Schema::table('sale_attributes', function (Blueprint $table) {
            $table->foreign('sale_id')
                ->references('id')->on('sales')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        Schema::table('alerts', function (Blueprint $table) {
            $table->foreign('parent_id')
                ->references('id')->on('alerts')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        Schema::table('story_likes', function (Blueprint $table) {
            $table->foreign('user_id')
                ->references('id')->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        Schema::table('story_likes', function (Blueprint $table) {
            $table->foreign('story_id')
                ->references('id')->on('stories')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        Schema::table('temp_emails', function (Blueprint $table) {
            $table->foreign('user_id')
                ->references('id')->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        Schema::table('temp_phones', function (Blueprint $table) {
            $table->foreign('user_id')
                ->references('id')->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        Schema::table('convoy_members', function (Blueprint $table) {
            $table->foreign('user_id')
                ->references('id')->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        Schema::table('convoy_members', function (Blueprint $table) {
            $table->foreign('convoy_id')
                ->references('id')->on('convoys')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicle_models', function (Blueprint $table) {
            $table->dropForeign(['manufacturer_id']);
        });

        Schema::table('user_vehicles', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['make_id']);
            $table->dropForeign(['model_id']);
            $table->dropForeign(['color_id']);
        });

        Schema::table('convoys', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('stories', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['vehicle_id']);
        });

        Schema::table('tows', function (Blueprint $table) {
            $table->dropForeign(['vehicle_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('helps', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('sale_attributes', function (Blueprint $table) {
            $table->dropForeign(['sale_id']);
        });

        Schema::table('alerts', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
        });

        Schema::table('story_likes', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['story_id']);
        });

        Schema::table('temp_emails', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('temp_phones', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('convoy_members', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['convoy_id']);
        });
    }
};
