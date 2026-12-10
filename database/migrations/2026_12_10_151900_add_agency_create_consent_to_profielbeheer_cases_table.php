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
            if (! Schema::hasColumn('profielbeheer_cases', 'agency_create_consent_at')) {
                $table->timestamp('agency_create_consent_at')->nullable()->after('terms_confirmed_at');
            }
            if (! Schema::hasColumn('profielbeheer_cases', 'agency_create_consent_text')) {
                $table->text('agency_create_consent_text')->nullable()->after('agency_create_consent_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('profielbeheer_cases', function (Blueprint $table): void {
            if (Schema::hasColumn('profielbeheer_cases', 'agency_create_consent_text')) {
                $table->dropColumn('agency_create_consent_text');
            }
            if (Schema::hasColumn('profielbeheer_cases', 'agency_create_consent_at')) {
                $table->dropColumn('agency_create_consent_at');
            }
        });
    }
};
