<?php

declare(strict_types=1);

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
        Schema::table('users', function (Blueprint $table): void {
            $table->string('area', 100)->nullable();
            $table->boolean('notify_report_updates')->default(true);
            $table->boolean('notify_possible_matches')->default(true);
            $table->boolean('notify_community_notes')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'area',
                'notify_report_updates',
                'notify_possible_matches',
                'notify_community_notes',
            ]);
        });
    }
};
