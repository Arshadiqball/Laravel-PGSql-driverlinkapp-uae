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
        Schema::create('convoy_music', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('convoy_id');
            $table->unsignedBigInteger('uploaded_by');
            $table->string('title');
            $table->string('file_path');
            $table->string('file_size')->nullable();
            $table->string('duration')->nullable();
            $table->tinyInteger('is_playing')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('convoy_id')->references('id')->on('convoys')->onDelete('cascade');
            $table->foreign('uploaded_by')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('convoy_music');
    }
};
