<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddFirstSubmittedAtToLessonPlanSubmissionsTable extends Migration
{
    public function up()
    {
        Schema::table('lesson_plan_submissions', function (Blueprint $table) {
            if (!Schema::hasColumn('lesson_plan_submissions', 'first_submitted_at')) {
                $table->timestamp('first_submitted_at')->nullable()->after('current_approval_level');
            }
        });

        // Backfill existing submissions from created_at since all prior submissions were created directly on first submit.
        DB::table('lesson_plan_submissions')
            ->whereNull('first_submitted_at')
            ->where('status', '!=', 'draft')
            ->update([
                'first_submitted_at' => DB::raw('created_at'),
            ]);
    }

    public function down()
    {
        Schema::table('lesson_plan_submissions', function (Blueprint $table) {
            if (Schema::hasColumn('lesson_plan_submissions', 'first_submitted_at')) {
                $table->dropColumn('first_submitted_at');
            }
        });
    }
}
