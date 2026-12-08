<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('service_department_members')->update(['role' => 'staff']);
    }

    public function down(): void
    {
        // All department members share the same permissions; previous role values are intentionally not restored.
    }
};
