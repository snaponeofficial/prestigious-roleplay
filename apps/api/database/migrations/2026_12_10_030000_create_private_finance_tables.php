<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donation_packages', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('category')->default('community_support')->index();
            $table->text('description');
            $table->string('image_url')->nullable();
            $table->unsignedBigInteger('price_cents');
            $table->string('currency', 3)->default('PHP');
            $table->json('included_benefits')->nullable();
            $table->text('terms')->nullable();
            $table->unsignedInteger('slot_limit')->nullable();
            $table->unsignedInteger('slots_fulfilled')->default(0);
            $table->enum('status', ['draft', 'active', 'sold_out', 'archived'])->default('draft')->index();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('donations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('donation_package_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('donor_name');
            $table->string('donor_email')->nullable();
            $table->string('donor_discord')->nullable();
            $table->unsignedBigInteger('amount_cents');
            $table->string('currency', 3)->default('PHP');
            $table->string('provider')->default('manual');
            $table->string('provider_reference')->nullable()->unique();
            $table->enum('status', ['pending', 'paid', 'processing', 'fulfilled', 'failed', 'refunded', 'expired'])->default('pending')->index();
            $table->timestamp('paid_at')->nullable()->index();
            $table->timestamp('fulfilled_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category')->index();
            $table->string('vendor')->nullable();
            $table->string('description');
            $table->unsignedBigInteger('amount_cents');
            $table->string('currency', 3)->default('PHP');
            $table->date('spent_at')->index();
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('donations');
        Schema::dropIfExists('donation_packages');
    }
};
