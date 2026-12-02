<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('safe_qr_channels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->string('code', 50)->unique();
            $table->string('token', 64)->unique();
            $table->string('location_label', 150);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('scan_count')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['branch_id', 'is_active'], 'safe_qr_branch_active_idx');
        });

        Schema::create('safe_division_pics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role_type', 40)->default('case_coordinator');
            $table->boolean('notify_email')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['branch_id', 'organization_id', 'is_active'], 'safe_pic_scope_idx');
            $table->unique(['branch_id', 'organization_id', 'user_id', 'role_type'], 'safe_pic_unique_assignment');
        });

        Schema::create('safe_reports', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_code', 40)->unique();
            $table->string('pin_hash', 255);
            $table->foreignId('qr_channel_id')->nullable()->constrained('safe_qr_channels')->nullOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->nullOnDelete();

            // Section A: Reporter Information (strictly nullable for anonymous mode)
            $table->boolean('is_anonymous')->default(false);
            $table->string('reporter_status', 40);
            $table->string('reporter_status_other', 120)->nullable();
            $table->string('reporter_name', 150)->nullable();
            $table->string('reporter_contact', 150)->nullable();

            // Section B: Incident Information
            $table->dateTime('incident_at');
            $table->string('location_type', 60);
            $table->string('location_detail', 255)->nullable();
            $table->boolean('has_urgent_injury')->default(false);

            // Section C: Involved Parties
            $table->string('impacted_initial', 100);
            $table->string('impacted_class', 100)->nullable();
            $table->string('reported_name', 150);
            $table->string('reported_type', 40);
            $table->string('reported_detail', 255)->nullable();
            $table->json('witnesses')->nullable();
            $table->boolean('has_conflict_of_interest')->default(false);

            // Section D & E: Chronology & Evidence checklist
            $table->text('chronology');
            $table->json('evidence_types')->nullable();

            // SOP 6-Stage Workflow & Classification
            $table->string('violation_form', 60)->nullable();
            $table->string('severity_level', 30)->nullable();
            $table->string('handling_track', 40)->nullable();
            $table->unsignedTinyInteger('current_stage')->default(1);
            $table->string('status', 40)->default('submitted')->index('safe_report_status_idx');
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('acknowledged_at')->nullable();
            $table->text('decision_summary')->nullable();
            $table->string('sanction_type', 150)->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->timestamps();

            $table->index(['branch_id', 'organization_id', 'status'], 'safe_report_routing_idx');
            $table->index(['current_stage', 'created_at'], 'safe_report_stage_idx');
        });

        Schema::create('safe_report_evidences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('safe_report_id')->constrained('safe_reports')->cascadeOnDelete();
            $table->string('disk', 40)->default('local');
            $table->string('file_path', 500);
            $table->string('original_name', 255);
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->timestamps();
        });

        Schema::create('safe_investigation_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('safe_report_id')->constrained('safe_reports')->cascadeOnDelete();
            $table->dateTime('investigated_at');
            $table->string('room', 150);
            $table->string('investigator_1_name', 150);
            $table->string('investigator_2_name', 150)->nullable();
            $table->string('subject_initial', 100);
            $table->string('subject_role', 30);
            $table->string('subject_class_or_position', 150)->nullable();
            $table->string('companion_name', 150)->nullable();
            $table->string('companion_relation', 150)->nullable();
            $table->text('q1_whereabouts');
            $table->text('q2_actions');
            $table->text('q3_witnesses')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['safe_report_id', 'subject_role'], 'safe_bap_report_role_idx');
        });

        Schema::create('safe_case_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('safe_report_id')->constrained('safe_reports')->cascadeOnDelete();
            $table->string('sender_type', 20);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_internal_note')->default(false);
            $table->text('message');
            $table->timestamps();

            $table->index(['safe_report_id', 'is_internal_note'], 'safe_msg_visibility_idx');
        });

        Schema::create('safe_case_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('safe_report_id')->constrained('safe_reports')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['safe_report_id', 'action'], 'safe_log_report_action_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('safe_case_logs');
        Schema::dropIfExists('safe_case_messages');
        Schema::dropIfExists('safe_investigation_records');
        Schema::dropIfExists('safe_report_evidences');
        Schema::dropIfExists('safe_reports');
        Schema::dropIfExists('safe_division_pics');
        Schema::dropIfExists('safe_qr_channels');
    }
};
