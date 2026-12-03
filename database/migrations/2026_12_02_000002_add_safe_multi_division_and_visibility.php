<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('safe_division_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->unique()->constrained('organizations')->cascadeOnDelete();
            $table->boolean('is_visible_on_public_form')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('safe_report_organizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('safe_report_id')->constrained('safe_reports')->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['safe_report_id', 'organization_id'], 'safe_report_org_unique');
        });

        $hiddenByDefault = ['finance', 'hrd', 'it', 'legal', 'ga', 'management', 'operational'];
        $now = now();

        $organizations = DB::table('organizations')->orderBy('id')->get();
        foreach ($organizations as $index => $org) {
            $isHidden = in_array(strtolower(trim($org->name)), $hiddenByDefault, true);
            DB::table('safe_division_settings')->insert([
                'organization_id' => $org->id,
                'is_visible_on_public_form' => !$isHidden,
                'sort_order' => $index + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Backfill existing reports into pivot table
        $existingReports = DB::table('safe_reports')->whereNotNull('organization_id')->get(['id', 'organization_id']);
        foreach ($existingReports as $rep) {
            DB::table('safe_report_organizations')->insertOrIgnore([
                'safe_report_id' => $rep->id,
                'organization_id' => $rep->organization_id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('safe_report_organizations');
        Schema::dropIfExists('safe_division_settings');
    }
};
