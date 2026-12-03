<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('safe_division_settings', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('id')->constrained('branches')->cascadeOnDelete();
            $table->dropForeign(['organization_id']);
            $table->dropUnique('safe_division_settings_organization_id_unique');
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();
            $table->unique(['branch_id', 'organization_id'], 'safe_div_branch_org_unique');
        });

        // Clone existing global defaults into each active branch so every branch can customize independently
        $globalSettings = DB::table('safe_division_settings')->whereNull('branch_id')->get();
        $branches = DB::table('branches')->where('is_active', true)->pluck('id');
        $now = now();

        foreach ($branches as $branchId) {
            foreach ($globalSettings as $setting) {
                DB::table('safe_division_settings')->insertOrIgnore([
                    'branch_id' => $branchId,
                    'organization_id' => $setting->organization_id,
                    'is_visible_on_public_form' => $setting->is_visible_on_public_form,
                    'sort_order' => $setting->sort_order,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('safe_division_settings', function (Blueprint $table) {
            $table->dropForeign(['branch_id']);
            $table->dropForeign(['organization_id']);
            $table->dropUnique('safe_div_branch_org_unique');
            $table->dropColumn('branch_id');
            $table->unique('organization_id', 'safe_division_settings_organization_id_unique');
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();
        });
    }
};
