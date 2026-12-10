<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profielbeheer_cases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('intake_id')->unique()->constrained('intakes')->cascadeOnDelete();
            $table->string('code', 64)->unique();
            $table->string('slug', 191)->nullable()->unique();
            $table->string('company_name');
            $table->string('website_url')->nullable();
            $table->string('kvk_number', 32)->nullable();
            $table->string('place_id')->nullable()->index();
            $table->string('entry', 16)->default('mail');
            $table->string('case_status', 32)->default('intake');
            $table->string('profile_presence', 32)->default('geen_profiel');
            $table->boolean('is_claimed')->nullable();
            $table->string('verification_status', 32)->default('unknown');
            $table->string('access_route', 64)->nullable();
            $table->unsignedTinyInteger('trial_months')->nullable()->default(0);
            $table->timestamp('accepted_at')->nullable();
            $table->string('accepted_via', 32)->nullable();
            $table->timestamp('terms_confirmed_at')->nullable();
            $table->json('aanvraag')->nullable();
            $table->json('fact_sheet')->nullable();
            $table->json('confirmed_fields')->nullable();
            $table->json('access_status')->nullable();
            $table->json('website_pages')->nullable();
            $table->json('extraction_sources')->nullable();
            $table->json('profile_lookup_raw')->nullable();
            $table->boolean('has_search_console')->nullable();
            $table->boolean('has_analytics')->nullable();
            $table->timestamp('callback_requested_at')->nullable();
            $table->json('callback_payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profielbeheer_cases');
    }
};
