<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('tagline')->nullable();
            $table->text('hero_summary')->nullable();
            $table->string('hero_image_path')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->longText('biography')->nullable();
            $table->text('vision')->nullable();
            $table->json('missions')->nullable();
            $table->json('track_records')->nullable();
            $table->string('youtube_embed_url')->nullable();
            $table->text('maps_embed_url')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
