<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('safe_report_evidences', function (Blueprint $table) {
            $table->string('evidence_url', 1000)->nullable()->after('disk');
            $table->string('file_path', 500)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('safe_report_evidences', function (Blueprint $table) {
            $table->dropColumn('evidence_url');
        });
    }
};
