<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_departments', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('code', 40)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('service_department_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_department_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role')->default('staff');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['service_department_id', 'user_id']);
        });

        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('service_categories')->nullOnDelete();
            $table->foreignId('default_department_id')->nullable()->constrained('service_departments')->nullOnDelete();
            $table->string('name', 120);
            $table->string('description', 500)->nullable();
            $table->boolean('allow_parent')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'allow_parent']);
        });

        Schema::create('service_routing_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->cascadeOnDelete();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('service_department_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->index(['service_category_id', 'branch_id', 'organization_id'], 'service_route_match_idx');
        });

        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number', 32)->nullable()->unique();
            $table->string('requester_type', 20);
            $table->foreignId('requester_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('requester_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('requester_name', 150);
            $table->string('requester_email', 190)->nullable();
            $table->string('requester_phone', 50)->nullable();
            $table->string('student_name', 150)->nullable();
            $table->string('student_class', 100)->nullable();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->foreignId('service_category_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject', 180);
            $table->text('description');
            $table->string('location_label', 180)->nullable();
            $table->string('requested_priority', 20)->default('medium');
            $table->string('priority', 20)->default('medium');
            $table->boolean('priority_verified')->default(false);
            $table->string('status', 30)->default('open');
            $table->string('tracking_token_hash', 64)->nullable()->unique();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['requester_user_id', 'created_at']);
            $table->index(['service_department_id', 'status', 'priority']);
            $table->index(['requester_type', 'branch_id']);
        });

        Schema::create('service_request_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_department_id')->nullable()->constrained('service_departments')->nullOnDelete();
            $table->foreignId('to_department_id')->nullable()->constrained('service_departments')->nullOnDelete();
            $table->foreignId('from_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason')->nullable();
            $table->timestamps();
            $table->index(['service_request_id', 'created_at']);
        });

        Schema::create('service_request_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('author_type', 20);
            $table->string('author_name', 150);
            $table->boolean('is_internal')->default(false);
            $table->text('body');
            $table->timestamps();
            $table->index(['service_request_id', 'is_internal', 'created_at'], 'service_comment_visibility_idx');
        });

        Schema::create('service_request_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 50);
            $table->string('from_value', 180)->nullable();
            $table->string('to_value', 180)->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['service_request_id', 'created_at']);
        });

        $departmentId = DB::table('service_departments')->insertGetId([
            'name' => 'General Queue',
            'code' => 'GENERAL',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ([
            ['Infrastructure', 'Network, internet, and building infrastructure support.', false],
            ['Maintenance & General Affairs', 'Facilities, furniture, electrical, and maintenance requests.', false],
            ['IT & System', 'Email, attendance, MHIS HUB, and other system support.', false],
            ['Parent & Student Support', 'Questions and support requests from parents and guardians.', true],
        ] as [$name, $description, $allowParent]) {
            DB::table('service_categories')->insert([
                'name' => $name,
                'description' => $description,
                'default_department_id' => $departmentId,
                'allow_parent' => $allowParent,
                'is_active' => true,
                'sort_order' => DB::table('service_categories')->count() + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('service_request_histories');
        Schema::dropIfExists('service_request_comments');
        Schema::dropIfExists('service_request_assignments');
        Schema::dropIfExists('service_requests');
        Schema::dropIfExists('service_routing_rules');
        Schema::dropIfExists('service_categories');
        Schema::dropIfExists('service_department_members');
        Schema::dropIfExists('service_departments');
    }
};
