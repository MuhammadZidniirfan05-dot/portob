<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_media_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kerja_konkrit_id')
                ->constrained('kerja_konkrit')
                ->cascadeOnDelete();
            $table->foreignId('social_media_account_id')
                ->nullable()
                ->constrained('social_media_accounts')
                ->nullOnDelete();
            $table->string('platform', 32)->index();
            $table->text('caption')->nullable();
            $table->string('media_url')->nullable();
            $table->string('external_post_id')->nullable();
            $table->string('permalink')->nullable();
            $table->string('status', 32)->default('pending')->index();
            $table->text('error_message')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_media_posts');
    }
};
