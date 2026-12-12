<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIsNoLessonToLessonPlanSubmissionsTable extends Migration
{
    public function up()
    {
        Schema::table('lesson_plan_submissions', function (Blueprint $table) {
            if (!Schema::hasColumn('lesson_plan_submissions', 'is_no_lesson')) {
                $table->boolean('is_no_lesson')->default(false)->after('file_link');
            }
        });
    }

    public function down()
    {
        Schema::table('lesson_plan_submissions', function (Blueprint $table) {
            if (Schema::hasColumn('lesson_plan_submissions', 'is_no_lesson')) {
                $table->dropColumn('is_no_lesson');
            }
        });
    }
}
