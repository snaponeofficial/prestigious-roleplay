<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 160);
            $table->text('caption')->nullable();
            $table->string('media_type', 20)->default('image')->index();
            $table->string('media_url', 2048);
            $table->string('thumbnail_url', 2048)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_media');
    }
};
