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
            if (! Schema::hasColumn('profielbeheer_cases', 'tasks')) {
                $table->json('tasks')->nullable()->after('callback_payload');
            }
        });
    }

    public function down(): void
    {
        Schema::table('profielbeheer_cases', function (Blueprint $table): void {
            if (Schema::hasColumn('profielbeheer_cases', 'tasks')) {
                $table->dropColumn('tasks');
            }
        });
    }
};
