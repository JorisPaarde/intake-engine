<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profielbeheer_cases', function (Blueprint $table): void {
            if (! Schema::hasColumn('profielbeheer_cases', 'gbp_location_id')) {
                $table->string('gbp_location_id', 64)->nullable()->after('place_id')->index();
            }
            if (! Schema::hasColumn('profielbeheer_cases', 'gbp_performance_cache')) {
                $table->json('gbp_performance_cache')->nullable()->after('gbp_location_id');
            }
            if (! Schema::hasColumn('profielbeheer_cases', 'gbp_performance_fetched_at')) {
                $table->timestamp('gbp_performance_fetched_at')->nullable()->after('gbp_performance_cache');
            }
        });

        if (! Schema::hasTable('profielbeheer_gbp_oauth_credentials')) {
            Schema::create('profielbeheer_gbp_oauth_credentials', function (Blueprint $table): void {
                $table->id();
                $table->string('label', 64)->default('agency')->unique();
                $table->string('google_account_email')->nullable();
                $table->text('access_token')->nullable();
                $table->text('refresh_token')->nullable();
                $table->timestamp('access_token_expires_at')->nullable();
                $table->string('scopes')->nullable();
                $table->timestamp('connected_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('profielbeheer_gbp_oauth_credentials');

        Schema::table('profielbeheer_cases', function (Blueprint $table): void {
            if (Schema::hasColumn('profielbeheer_cases', 'gbp_performance_fetched_at')) {
                $table->dropColumn('gbp_performance_fetched_at');
            }
            if (Schema::hasColumn('profielbeheer_cases', 'gbp_performance_cache')) {
                $table->dropColumn('gbp_performance_cache');
            }
            if (Schema::hasColumn('profielbeheer_cases', 'gbp_location_id')) {
                $table->dropColumn('gbp_location_id');
            }
        });
    }
};
