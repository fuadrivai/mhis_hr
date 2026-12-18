<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ServiceCategory;
use App\Models\ServiceDepartment;
use App\Models\ServiceDepartmentMember;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestAttachment;
use App\Models\ServiceRoutingRule;
use App\Models\ServiceSubcategory;
use App\Http\Controllers\ServiceDeskController;
use App\Models\User;
use App\Services\ServiceDeskService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ServiceDeskPhase1Test extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => true,
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->timestamps();
        });
        Schema::create('sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->string('token');
        });
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('role_user', function (Blueprint $table) {
            $table->foreignId('user_id');
            $table->foreignId('role_id');
        });
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true);
        });
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('job_levels', function (Blueprint $table) {
            $table->id();
        });
        Schema::create('positions', function (Blueprint $table) {
            $table->id();
        });
        Schema::create('employments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable();
            $table->foreignId('organization_id')->nullable();
            $table->foreignId('job_level_id')->nullable();
            $table->foreignId('job_position_id')->nullable();
        });
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->foreignId('employment_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('recruitment_monitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id');
        });
        Schema::create('whatsapp_chatters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id');
        });
        Schema::create('whatsapp_monitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id');
        });
        Schema::create('subject_category_monitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id');
        });
        Schema::create('assessment_monitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id');
        });

        $migration = require database_path('migrations/2026_12_07_000001_create_service_desk_tables.php');
        $migration->up();
        $attachmentMigration = require database_path('migrations/2026_12_07_000002_create_service_request_attachments_table.php');
        $attachmentMigration->up();
        $assigneesMigration = require database_path('migrations/2026_12_08_000002_create_service_request_assignees_table.php');
        $assigneesMigration->up();
        $employeeCategoriesMigration = require database_path('migrations/2026_12_12_000001_add_allow_employee_to_service_categories.php');
        $employeeCategoriesMigration->up();
        $portalUsernameMigration = require database_path('migrations/2026_12_12_000002_add_portal_username_to_service_requests.php');
        $portalUsernameMigration->up();
        $categoryMigration = require database_path('migrations/2026_12_18_000001_restructure_service_desk_categories.php');
        $categoryMigration->up();

        $department = ServiceDepartment::create(['name' => 'General Queue', 'code' => 'GENERAL', 'is_active' => true]);
        foreach ([
            ['Infrastructure', false],
            ['Maintenance & General Affairs', false],
            ['IT & System', false],
            ['Parent & Student Support', true],
        ] as [$name, $allowParent]) {
            $category = ServiceCategory::create(['name' => $name, 'is_active' => true]);
            $category->audience()->create(['allow_employee' => true, 'allow_parent' => $allowParent]);
            $subcategory = $category->subcategories()->create(['name' => 'General']);
            ServiceRoutingRule::create(['service_subcategory_id' => $subcategory->id, 'service_department_id' => $department->id]);
        }
    }

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');
        parent::tearDown();
    }

    public function test_interactive_api_documentation_is_public_and_serves_the_specification(): void
    {
        $this->get('/service-desk')->assertRedirect('/login');

        $this->get('/service-desk/api-docs')
            ->assertOk()
            ->assertSee('swagger-ui-bundle.js')
            ->assertSee('validatorUrl: null')
            ->assertSee(json_encode(route('service-desk.api-docs.specification')), false);
        $this->getJson('/service-desk/api-docs/openapi.json')
            ->assertOk()
            ->assertJsonPath('openapi', '3.0.3')
            ->assertJsonPath('servers.0.url', url('/'))
            ->assertJsonPath('paths./api/service-desk/form-options.get.summary', 'Get mobile form options and inbox access')
            ->assertJsonPath('paths./api/service-desk/public/requests.post.summary', 'Create a parent request');
        $this->assertFileExists(public_path('plugins/swagger-ui/swagger-ui-bundle.js'));
        $this->assertFileExists(public_path('plugins/swagger-ui/swagger-ui.css'));
    }

    public function test_category_schema_and_routing_use_separate_subcategories(): void
    {
        $this->assertSame(
            ['id', 'name', 'is_active', 'order', 'description'],
            Schema::getColumnListing('service_categories')
        );
        $this->assertSame(
            ['id', 'service_category_id', 'name', 'order', 'description'],
            Schema::getColumnListing('service_subcategories')
        );
        $this->assertTrue(Schema::hasColumn('service_routing_rules', 'service_subcategory_id'));
        $this->assertFalse(Schema::hasColumn('service_routing_rules', 'service_category_id'));
        $this->assertTrue(Schema::hasColumn('service_requests', 'service_subcategory_id'));
    }

    public function test_restructure_refuses_to_delete_existing_service_desk_data(): void
    {
        $migration = require database_path('migrations/2026_12_18_000001_restructure_service_desk_categories.php');
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Clear Service Desk service_routing_rules');
        $migration->up();
    }

    public function test_request_rejects_mismatched_subcategory_and_missing_routing(): void
    {
        $user = User::create(['name' => 'Routing User', 'email' => 'routing-errors@example.test']);
        Employee::create(['user_id' => $user->id, 'is_active' => true]);
        DB::table('sessions')->insert(['user_id' => $user->id, 'token' => 'bearer routing-errors']);
        $category = ServiceCategory::where('name', 'IT & System')->firstOrFail();
        $other = ServiceCategory::where('name', 'Infrastructure')->firstOrFail();
        $unrouted = $category->subcategories()->create(['name' => 'Unrouted']);
        $payload = [
            'service_category_id' => $category->id,
            'service_subcategory_id' => $other->subcategories()->firstOrFail()->id,
            'subject' => 'Routing test',
            'description' => 'A request requiring a route.',
            'requested_priority' => 'medium',
        ];
        $headers = ['Authorization' => 'bearer routing-errors'];
        $this->postJson('/api/service-desk/requests', $payload, $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('service_subcategory_id');
        $payload['service_subcategory_id'] = $unrouted->id;
        $this->postJson('/api/service-desk/requests', $payload, $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('service_subcategory_id');
        $routed = $category->subcategories()->where('id', '!=', $unrouted->id)->firstOrFail();
        $departmentId = DB::table('service_routing_rules')->where('service_subcategory_id', $routed->id)->value('service_department_id');
        ServiceDepartment::whereKey($departmentId)->update(['is_active' => false]);
        $payload['service_subcategory_id'] = $routed->id;
        $this->postJson('/api/service-desk/requests', $payload, $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('service_subcategory_id');
        $this->assertDatabaseMissing('service_requests', ['requester_user_id' => $user->id]);
    }

    public function test_parent_request_rejects_a_subcategory_from_another_category(): void
    {
        $branchId = DB::table('branches')->insertGetId(['name' => 'Bintaro', 'is_active' => true]);
        $category = ServiceCategory::whereHas('audience', fn ($query) => $query->where('allow_parent', true))->firstOrFail();
        $otherSubcategory = ServiceSubcategory::where('service_category_id', '!=', $category->id)->firstOrFail();

        $this->postJson('/api/service-desk/public/requests', [
            'requester_name' => 'Parent API User',
            'requester_phone' => '+62000000000',
            'branch_id' => $branchId,
            'service_category_id' => $category->id,
            'service_subcategory_id' => $otherSubcategory->id,
            'subject' => 'Invalid subcategory',
            'description' => 'The subcategory belongs to another category.',
        ])->assertUnprocessable()->assertJsonValidationErrors('service_subcategory_id');
        $this->assertDatabaseMissing('service_requests', ['subject' => 'Invalid subcategory']);
    }

    public function test_employee_request_uses_category_routing_and_keeps_requested_priority_separate(): void
    {
        $branchId = DB::table('branches')->insertGetId(['name' => 'Bintaro', 'is_active' => true]);
        $organizationId = DB::table('organizations')->insertGetId(['name' => 'Primary']);
        $employmentId = DB::table('employments')->insertGetId([
            'branch_id' => $branchId,
            'organization_id' => $organizationId,
        ]);
        $user = User::create(['name' => 'Teacher One', 'email' => 'teacher@example.test']);
        Employee::create(['user_id' => $user->id, 'employment_id' => $employmentId, 'is_active' => true]);
        $category = ServiceCategory::where('name', 'IT & System')->firstOrFail();

        $request = app(ServiceDeskService::class)->createEmployeeRequest($user, [
            'service_category_id' => $category->id,
            'service_subcategory_id' => $category->subcategories()->firstOrFail()->id,
            'subject' => 'Unable to access attendance',
            'description' => 'The attendance page shows an error.',
            'requested_priority' => 'high',
        ]);

        $this->assertSame('employee', $request->requester_type);
        $this->assertSame('SD-' . now()->format('Y') . '-' . str_pad((string) $request->id, 6, '0', STR_PAD_LEFT), $request->ticket_number);
        $this->assertSame('high', $request->requested_priority);
        $this->assertSame('high', $request->priority);
        $this->assertFalse($request->priority_verified);
        $this->assertSame('General Queue', $request->department->name);
        $this->assertSame($branchId, $request->branch_id);

        $staff = User::create(['name' => 'Triage Staff', 'email' => 'triage@example.test']);
        ServiceDepartmentMember::create([
            'service_department_id' => $request->service_department_id,
            'user_id' => $staff->id,
            'role' => 'staff',
            'is_active' => true,
        ]);
        $verified = app(ServiceDeskService::class)->verifyPriority($request, $staff, 'critical');
        $this->assertSame('high', $verified->requested_priority);
        $this->assertSame('critical', $verified->priority);
        $this->assertTrue($verified->priority_verified);
    }

    public function test_employee_subcategory_is_available_and_routes_by_its_own_rule(): void
    {
        Schema::create('safe_division_pics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->boolean('is_active')->default(true);
        });
        Schema::create('interview_round_interviewers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id');
        });
        Schema::create('offer_approval_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approver_employee_id');
        });
        $branch = DB::table('branches')->insertGetId(['name' => 'Bangka', 'is_active' => true]);
        $employment = DB::table('employments')->insertGetId(['branch_id' => $branch]);
        $user = User::create(['name' => 'Category Requester', 'email' => 'subcategory@example.test']);
        Employee::create(['user_id' => $user->id, 'employment_id' => $employment, 'is_active' => true]);
        DB::table('sessions')->insert(['user_id' => $user->id, 'token' => 'bearer category-session']);
        $parent = ServiceCategory::where('name', 'IT & System')->firstOrFail();
        $subcategory = ServiceSubcategory::create([
            'name' => 'MHIS Portal',
            'service_category_id' => $parent->id,
        ]);
        $department = ServiceDepartment::create(['name' => 'Portal Bangka', 'code' => 'PORTAL-BANGKA', 'is_active' => true]);
        ServiceRoutingRule::create([
            'service_subcategory_id' => $subcategory->id,
            'branch_id' => $branch,
            'service_department_id' => $department->id,
        ]);

        $this->actingAs($user)->get(route('service-desk.requests.create'))
            ->assertOk()
            ->assertSee('id="service_subcategory_id"', false)
            ->assertSee('data-category-id="' . $parent->id . '"', false)
            ->assertDontSee('How urgent is it?')
            ->assertDontSee('name="requested_priority"', false);
        $payload = [
            'service_category_id' => $parent->id,
            'service_subcategory_id' => $subcategory->id,
            'subject' => 'Portal issue',
            'description' => 'Need support.',
        ];
        $this->actingAs($user)->from(route('service-desk.requests.create'))
            ->post(route('service-desk.requests.store'), array_merge($payload, ['subject' => '']))
            ->assertSessionHasErrors('subject');
        $this->actingAs($user)->get(route('service-desk.requests.create'))
            ->assertSee('data-category-id="' . $parent->id . '" selected', false);
        $this->actingAs($user)->post(route('service-desk.requests.store'), $payload)->assertRedirect();
        $request = ServiceRequest::where('subject', 'Portal issue')->firstOrFail();
        $this->assertSame($parent->id, $request->service_category_id);
        $this->assertSame($subcategory->id, $request->service_subcategory_id);
        $this->assertSame($branch, $request->branch_id);
        $this->assertSame($department->id, $request->service_department_id);
        $this->assertSame('medium', $request->requested_priority);
        $this->assertSame('medium', $request->priority);
        $this->actingAs($user)->post(route('service-desk.requests.store'), array_merge($payload, [
            'subject' => 'Forged urgency',
            'requested_priority' => 'critical',
        ]))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('service_requests', [
            'subject' => 'Forged urgency',
            'requested_priority' => 'medium',
            'priority' => 'medium',
        ]);

        $headers = ['Authorization' => 'bearer category-session'];
        $this->getJson('/api/service-desk/categories', $headers)
            ->assertOk()->assertJsonFragment(['id' => $subcategory->id, 'service_category_id' => $parent->id]);
        $this->postJson('/api/service-desk/requests', array_merge($payload, ['requested_priority' => 'high']), $headers)
            ->assertCreated()->assertJsonPath('data.service_category_id', $parent->id)
            ->assertJsonPath('data.service_subcategory_id', $subcategory->id)
            ->assertJsonPath('data.branch_id', $branch)
            ->assertJsonPath('data.service_department_id', $department->id)
            ->assertJsonPath('data.requested_priority', 'high');
    }

    public function test_employee_can_select_a_destination_branch_and_routing_uses_it(): void
    {
        Schema::create('safe_division_pics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->boolean('is_active')->default(true);
        });
        Schema::create('interview_round_interviewers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id');
        });
        Schema::create('offer_approval_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approver_employee_id');
        });
        $bangka = DB::table('branches')->insertGetId(['name' => 'Bangka', 'is_active' => true]);
        $bintaro = DB::table('branches')->insertGetId(['name' => 'Bintaro', 'is_active' => true]);
        $inactive = DB::table('branches')->insertGetId(['name' => 'Inactive', 'is_active' => false]);
        $organization = DB::table('organizations')->insertGetId(['name' => 'Primary']);
        $employment = DB::table('employments')->insertGetId(['branch_id' => $bangka, 'organization_id' => $organization]);
        $user = User::create(['name' => 'Branch Employee', 'email' => 'branch-employee@example.test']);
        Employee::create(['user_id' => $user->id, 'employment_id' => $employment, 'is_active' => true]);
        $category = ServiceCategory::where('name', 'IT & System')->firstOrFail();
        $department = ServiceDepartment::create(['name' => 'IT Bintaro', 'code' => 'IT-BINTARO', 'is_active' => true]);
        ServiceRoutingRule::create([
            'service_subcategory_id' => $category->subcategories()->firstOrFail()->id,
            'branch_id' => $bintaro,
            'organization_id' => $organization,
            'service_department_id' => $department->id,
        ]);
        $payload = [
            'service_category_id' => $category->id,
            'service_subcategory_id' => $category->subcategories()->firstOrFail()->id,
            'branch_id' => $bintaro,
            'subject' => 'Bintaro support',
            'description' => 'Help at another branch.',
            'location_label' => 'Room 201',
            'requested_priority' => 'medium',
        ];
        $this->actingAs($user)->get(route('service-desk.requests.create'))
            ->assertOk()
            ->assertSee('<option value="' . $bangka . '" selected>Bangka</option>', false)
            ->assertDontSee('>Inactive</option>', false);
        $this->actingAs($user)->from(route('service-desk.requests.create'))->post(route('service-desk.requests.store'), array_merge($payload, ['subject' => '']))
            ->assertSessionHasErrors('subject');
        $this->actingAs($user)->get(route('service-desk.requests.create'))
            ->assertSee('<option value="' . $bintaro . '" selected>Bintaro</option>', false);
        $this->actingAs($user)->post(route('service-desk.requests.store'), array_merge($payload, ['branch_id' => $inactive]))
            ->assertSessionHasErrors('branch_id');
        $response = $this->actingAs($user)->post(route('service-desk.requests.store'), $payload);
        $ticket = ServiceRequest::where('subject', 'Bintaro support')->firstOrFail();
        $response->assertRedirect(route('service-desk.requests.show', $ticket));
        $this->assertSame($bintaro, $ticket->branch_id);
        $this->assertSame($organization, $ticket->organization_id);
        $this->assertSame($department->id, $ticket->service_department_id);
        $staff = User::create(['name' => 'Status Staff', 'email' => 'status-staff@example.test']);
        $department->members()->create(['user_id' => $staff->id, 'role' => 'staff', 'is_active' => true]);
        $ticket = app(ServiceDeskService::class)->changeStatus($ticket, $staff, 'in_progress', 'Internal status note');
        $ticket = app(ServiceDeskService::class)->changeStatus($ticket, $staff, 'on_hold');
        app(ServiceDeskService::class)->addStaffComment($ticket, $staff, 'Public history comment.', false);
        app(ServiceDeskService::class)->addStaffComment($ticket, $staff, 'Private history note.', true);
        $this->actingAs($user)->get(route('service-desk.requests.show', $ticket))
            ->assertOk()->assertSee('Destination branch')->assertSee('Bintaro')->assertSee('Room 201')
            ->assertSee('Open → In Progress')->assertSee('In Progress → On Hold')
            ->assertSee('Public history comment.')
            ->assertSee('history-comment-', false)
            ->assertDontSee('Internal status note')
            ->assertDontSee('Private history note.');
        $this->actingAs($staff)->get(route('service-desk.requests.show', $ticket))
            ->assertOk()->assertSee('Open → In Progress')->assertSee('Internal status note')
            ->assertSee('Public history comment.')
            ->assertSee('Private history note.')
            ->assertSee('Comment — Internal note');
    }

    public function test_mobile_employee_can_choose_an_active_destination_or_use_employment_branch(): void
    {
        $bangka = DB::table('branches')->insertGetId(['name' => 'Bangka', 'is_active' => true]);
        $bintaro = DB::table('branches')->insertGetId(['name' => 'Bintaro', 'is_active' => true]);
        $inactive = DB::table('branches')->insertGetId(['name' => 'Inactive', 'is_active' => false]);
        $employment = DB::table('employments')->insertGetId(['branch_id' => $bangka]);
        $user = User::create(['name' => 'Mobile Branch', 'email' => 'mobile-branch@example.test']);
        Employee::create(['user_id' => $user->id, 'employment_id' => $employment, 'is_active' => true]);
        DB::table('sessions')->insert(['user_id' => $user->id, 'token' => 'bearer branch-session']);
        $category = ServiceCategory::where('name', 'IT & System')->firstOrFail();
        $department = ServiceDepartment::create(['name' => 'IT Bintaro', 'code' => 'IT-BINTARO', 'is_active' => true]);
        ServiceRoutingRule::create([
            'service_subcategory_id' => $category->subcategories()->firstOrFail()->id,
            'branch_id' => $bintaro,
            'service_department_id' => $department->id,
        ]);
        $payload = [
            'service_category_id' => $category->id,
            'service_subcategory_id' => $category->subcategories()->firstOrFail()->id,
            'subject' => 'Mobile branch request',
            'description' => 'A request from mobile.',
            'requested_priority' => 'medium',
        ];
        $headers = ['Authorization' => 'bearer branch-session'];
        $this->postJson('/api/service-desk/requests', $payload, $headers)
            ->assertCreated()->assertJsonPath('data.branch_id', $bangka);
        $this->postJson('/api/service-desk/requests', array_merge($payload, ['branch_id' => $bintaro]), $headers)
            ->assertCreated()->assertJsonPath('data.branch_id', $bintaro)
            ->assertJsonPath('data.service_department_id', $department->id);
        foreach ([$inactive, 99999] as $invalidBranch) {
            $this->postJson('/api/service-desk/requests', array_merge($payload, ['branch_id' => $invalidBranch]), $headers)
                ->assertUnprocessable()->assertJsonValidationErrors('branch_id');
        }
    }

    public function test_parent_tracking_uses_secret_token_and_never_exposes_internal_comments(): void
    {
        $branchId = DB::table('branches')->insertGetId(['name' => 'Bintaro', 'is_active' => true]);
        $category = ServiceCategory::whereHas('audience', fn ($query) => $query->where('allow_parent', true))->firstOrFail();
        $service = app(ServiceDeskService::class);
        $result = $service->createParentRequest([
            'requester_name' => 'Parent One',
            'requester_email' => 'parent@example.test',
            'branch_id' => $branchId,
            'service_category_id' => $category->id,
            'service_subcategory_id' => $category->subcategories()->firstOrFail()->id,
            'subject' => 'Question about school event',
            'description' => 'Please share the event schedule.',
        ]);

        $request = $result['request'];
        $token = $result['tracking_token'];
        $this->assertNull($service->publicTracking(str_repeat('x', 48)));
        $this->assertArrayNotHasKey('tracking_token_hash', $request->toArray());

        $staff = User::create(['name' => 'Support Staff', 'email' => 'staff@example.test']);
        ServiceDepartmentMember::create([
            'service_department_id' => $request->service_department_id,
            'user_id' => $staff->id,
            'role' => 'staff',
            'is_active' => true,
        ]);
        $service->addStaffComment($request, $staff, 'Private handling note.', true);
        $service->addStaffComment($request, $staff, 'We are checking this for you.', false);

        $tracked = $service->publicTracking($token);
        $this->assertNotNull($tracked);
        $this->assertSame(1, $tracked->comments->count());
        $this->assertSame('We are checking this for you.', $tracked->comments->first()->body);
        $this->assertArrayNotHasKey('requester_email', $tracked->toArray());
    }

    public function test_branch_and_organization_routing_rule_overrides_category_default(): void
    {
        $branchId = DB::table('branches')->insertGetId(['name' => 'Secondary', 'is_active' => true]);
        $organizationId = DB::table('organizations')->insertGetId(['name' => 'Secondary School']);
        $employmentId = DB::table('employments')->insertGetId([
            'branch_id' => $branchId,
            'organization_id' => $organizationId,
        ]);
        $user = User::create(['name' => 'Teacher Two', 'email' => 'teacher2@example.test']);
        Employee::create(['user_id' => $user->id, 'employment_id' => $employmentId, 'is_active' => true]);
        $category = ServiceCategory::where('name', 'IT & System')->firstOrFail();
        $departmentId = DB::table('service_departments')->insertGetId([
            'name' => 'Academic Admin Secondary',
            'code' => 'ACADEMICS-SECONDARY',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        ServiceRoutingRule::create([
            'service_subcategory_id' => $category->subcategories()->firstOrFail()->id,
            'branch_id' => $branchId,
            'organization_id' => $organizationId,
            'service_department_id' => $departmentId,
        ]);

        $request = app(ServiceDeskService::class)->createEmployeeRequest($user, [
            'service_category_id' => $category->id,
            'service_subcategory_id' => $category->subcategories()->firstOrFail()->id,
            'subject' => 'Report setup question',
            'description' => 'Please check the class report settings.',
            'requested_priority' => 'medium',
        ]);

        $this->assertSame($departmentId, $request->service_department_id);
        $this->assertSame('Academic Admin Secondary', $request->department->name);
    }

    public function test_public_parent_api_returns_only_the_secret_tracking_token_for_follow_up(): void
    {
        $branchId = DB::table('branches')->insertGetId(['name' => 'Bintaro', 'is_active' => true]);
        $category = ServiceCategory::whereHas('audience', fn ($query) => $query->where('allow_parent', true))->firstOrFail();

        $response = $this->postJson('/api/service-desk/public/requests', [
            'requester_name' => 'Parent API User',
            'requester_phone' => '+62000000000',
            'branch_id' => $branchId,
            'service_category_id' => $category->id,
            'service_subcategory_id' => $category->subcategories()->firstOrFail()->id,
            'subject' => 'Question about school',
            'description' => 'Please share more information.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonMissingPath('data.tracking_token_hash');
        $token = $response->json('data.tracking_token');
        $this->assertIsString($token);
        $this->assertGreaterThanOrEqual(40, strlen($token));

        $this->getJson('/api/service-desk/public/requests/' . $token)
            ->assertOk()
            ->assertJsonPath('data.subject', 'Question about school')
            ->assertJsonMissingPath('data.requester_email');
    }

    public function test_parent_web_request_form_renders_without_login(): void
    {
        DB::table('branches')->insert(['name' => 'Bintaro', 'is_active' => true]);

        $this->get('/service-desk/parent')
            ->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('Request Support')
            ->assertSee('parents and guardians')
            ->assertSee('Submit request');
    }

    public function test_parent_portal_lookup_requires_tracking_tokens_for_each_request(): void
    {
        $branchId = DB::table('branches')->insertGetId(['name' => 'Bintaro', 'is_active' => true]);
        $category = ServiceCategory::whereHas('audience', fn ($query) => $query->where('allow_parent', true))->firstOrFail();
        $payload = [
            'portal_username' => 'parent-one',
            'requester_name' => 'Parent',
            'requester_email' => 'parent@example.test',
            'branch_id' => $branchId,
            'service_category_id' => $category->id,
            'service_subcategory_id' => $category->subcategories()->firstOrFail()->id,
            'subject' => 'First request',
            'description' => 'Please help.',
        ];
        $first = $this->postJson('/api/service-desk/public/requests', $payload)->assertCreated();
        $second = $this->postJson('/api/service-desk/public/requests', array_merge($payload, [
            'subject' => 'Second request',
        ]))->assertCreated();
        $firstToken = $first->json('data.tracking_token');
        $secondToken = $second->json('data.tracking_token');

        $this->assertDatabaseHas('service_requests', [
            'ticket_number' => $first->json('data.ticket_number'),
            'portal_username' => 'parent-one',
        ]);
        $this->postJson('/api/service-desk/public/requests/lookup', [
            'portal_username' => 'parent-one',
            'tracking_tokens' => [$firstToken],
        ])->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.subject', 'First request')
            ->assertJsonMissingPath('data.0.tracking_token_hash')
            ->assertJsonMissing(['subject' => 'Second request']);

        $this->postJson('/api/service-desk/public/requests/lookup', [
            'portal_username' => 'another-parent',
            'tracking_tokens' => [$firstToken, $secondToken],
        ])->assertOk()->assertJsonCount(0, 'data');
        $this->postJson('/api/service-desk/public/requests/lookup', [
            'portal_username' => 'parent-one',
            'tracking_tokens' => [str_repeat('x', 64)],
        ])->assertOk()->assertJsonCount(0, 'data');
        $this->postJson('/api/service-desk/public/requests/lookup', [
            'portal_username' => 'parent-one',
        ])->assertUnprocessable();
        $this->postJson('/api/service-desk/public/requests/lookup', [
            'portal_username' => 'parent-one',
            'tracking_tokens' => [$firstToken, $secondToken],
        ])->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/service-desk/public/requests/' . $firstToken)
            ->assertOk()->assertJsonPath('data.subject', 'First request');
    }

    public function test_mobile_employee_session_can_create_list_and_view_only_authorized_requests(): void
    {
        $user = User::create(['name' => 'Mobile Employee', 'email' => 'mobile-employee@example.test']);
        $other = User::create(['name' => 'Other Employee', 'email' => 'other-mobile@example.test']);
        Employee::create(['user_id' => $user->id, 'is_active' => true]);
        Employee::create(['user_id' => $other->id, 'is_active' => true]);
        DB::table('sessions')->insert([
            ['user_id' => $user->id, 'token' => 'bearer mobile-session'],
            ['user_id' => $other->id, 'token' => 'bearer other-session'],
        ]);
        $category = ServiceCategory::where('name', 'IT & System')->firstOrFail();
        $headers = ['Authorization' => 'bearer mobile-session'];

        $created = $this->postJson('/api/service-desk/requests', [
            'service_category_id' => $category->id,
            'service_subcategory_id' => $category->subcategories()->firstOrFail()->id,
            'subject' => 'Mobile request',
            'description' => 'Request from the mobile app.',
            'requested_priority' => 'medium',
        ], $headers)->assertCreated()->assertJsonPath('data.subject', 'Mobile request');
        $id = $created->json('data.id');

        $this->getJson('/api/service-desk/requests', $headers)
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $id);
        $this->getJson('/api/service-desk/requests/' . $id, $headers)
            ->assertOk()->assertJsonPath('data.id', $id);
        $this->getJson('/api/service-desk/requests/' . $id, ['Authorization' => 'bearer other-session'])
            ->assertForbidden();
        $this->getJson('/api/service-desk/requests', ['Authorization' => 'bearer invalid-session'])
            ->assertForbidden();
        $this->getJson('/api/service-desk/requests')->assertForbidden();
    }

    public function test_mobile_form_options_include_default_branch_categories_and_inbox_access(): void
    {
        $branchId = DB::table('branches')->insertGetId(['name' => 'Bangka', 'is_active' => true]);
        DB::table('branches')->insert(['name' => 'Inactive Branch', 'is_active' => false]);
        $employmentId = DB::table('employments')->insertGetId(['branch_id' => $branchId]);
        $user = User::create(['name' => 'Mobile Staff', 'email' => 'mobile-options@example.test']);
        Employee::create(['user_id' => $user->id, 'employment_id' => $employmentId, 'is_active' => true]);
        DB::table('sessions')->insert(['user_id' => $user->id, 'token' => 'bearer options-session']);
        $headers = ['Authorization' => 'bearer options-session'];
        $category = ServiceCategory::where('name', 'IT & System')->firstOrFail();

        $this->getJson('/api/service-desk/form-options', $headers)
            ->assertOk()->assertJsonPath('data.default_branch_id', $branchId)
            ->assertJsonPath('data.can_access_inbox', false)
            ->assertJsonFragment(['id' => $branchId, 'name' => 'Bangka'])
            ->assertJsonFragment(['id' => $category->subcategories()->firstOrFail()->id, 'service_category_id' => $category->id])
            ->assertJsonMissing(['name' => 'Inactive Branch']);

        ServiceDepartment::firstOrFail()->members()->create(['user_id' => $user->id, 'role' => 'staff', 'is_active' => true]);
        $this->getJson('/api/service-desk/form-options', $headers)
            ->assertOk()->assertJsonPath('data.can_access_inbox', true);
        DB::table('employments')->where('id', $employmentId)->update(['branch_id' => null]);
        $this->getJson('/api/service-desk/form-options', $headers)
            ->assertOk()->assertJsonPath('data.default_branch_id', null);
        $user->employee->update(['is_active' => false]);
        $this->getJson('/api/service-desk/form-options', $headers)->assertForbidden();
        $this->getJson('/api/service-desk/form-options')->assertForbidden();
    }

    public function test_mobile_request_can_be_transferred_between_authorized_staff_inboxes(): void
    {
        $requester = User::create(['name' => 'Requester', 'email' => 'mobile-flow-requester@example.test']);
        $staff = User::create(['name' => 'Original Staff', 'email' => 'mobile-flow-staff@example.test']);
        $destinationStaff = User::create(['name' => 'Destination Staff', 'email' => 'mobile-flow-destination@example.test']);
        foreach ([$requester, $staff, $destinationStaff] as $user) {
            Employee::create(['user_id' => $user->id, 'is_active' => true]);
            DB::table('sessions')->insert(['user_id' => $user->id, 'token' => 'bearer flow-'.$user->id]);
        }
        $requesterHeaders = ['Authorization' => 'bearer flow-'.$requester->id];
        $staffHeaders = ['Authorization' => 'bearer flow-'.$staff->id];
        $destinationHeaders = ['Authorization' => 'bearer flow-'.$destinationStaff->id];
        $original = ServiceDepartment::firstOrFail();
        $destination = ServiceDepartment::create(['name' => 'IT Team', 'code' => 'IT-FLOW', 'is_active' => true]);
        $original->members()->create(['user_id' => $staff->id, 'role' => 'staff', 'is_active' => true]);
        $destination->members()->create(['user_id' => $destinationStaff->id, 'role' => 'staff', 'is_active' => true]);
        $category = ServiceCategory::where('name', 'IT & System')->firstOrFail();

        $response = $this->postJson('/api/service-desk/requests', [
            'service_category_id' => $category->id,
            'service_subcategory_id' => $category->subcategories()->firstOrFail()->id,
            'subject' => 'Mobile transfer',
            'description' => 'Please route this to the IT team.',
            'requested_priority' => 'medium',
        ], $requesterHeaders)->assertCreated();
        $id = $response->json('data.id');
        $transfer = ['service_department_id' => $destination->id, 'assigned_user_ids' => [$destinationStaff->id], 'reason' => 'Handled by IT'];

        $this->getJson('/api/service-desk/requests', $requesterHeaders)->assertOk()->assertJsonPath('data.0.id', $id);
        $this->getJson('/api/service-desk/inbox', $requesterHeaders)->assertForbidden();
        $this->getJson('/api/service-desk/inbox', $staffHeaders)->assertOk()->assertJsonPath('data.0.id', $id);
        $this->getJson('/api/service-desk/inbox', $destinationHeaders)->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/service-desk/departments', $staffHeaders)->assertOk()->assertJsonFragment(['id' => $destination->id, 'name' => 'IT Team']);
        $this->getJson('/api/service-desk/departments/'.$destination->id.'/members', $staffHeaders)
            ->assertOk()->assertJsonFragment(['user_id' => $destinationStaff->id, 'name' => $destinationStaff->name]);
        $this->postJson('/api/service-desk/requests/'.$id.'/transfer', $transfer, $requesterHeaders)->assertForbidden();
        $this->postJson('/api/service-desk/requests/'.$id.'/transfer', ['service_department_id' => $destination->id], $staffHeaders)
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->postJson('/api/service-desk/requests/'.$id.'/transfer', array_merge($transfer, ['assigned_user_ids' => [$requester->id]]), $staffHeaders)
            ->assertUnprocessable();
        $this->postJson('/api/service-desk/requests/'.$id.'/transfer', $transfer, $staffHeaders)
            ->assertOk()->assertJsonPath('data.service_department_id', $destination->id)
            ->assertJsonPath('data.assigned_users.0.id', $destinationStaff->id);
        $this->getJson('/api/service-desk/inbox', $staffHeaders)->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/service-desk/requests/'.$id, $staffHeaders)->assertForbidden();
        $this->getJson('/api/service-desk/inbox', $destinationHeaders)->assertOk()->assertJsonPath('data.0.id', $id);
        $this->getJson('/api/service-desk/requests/'.$id, $requesterHeaders)->assertOk()->assertJsonPath('data.service_department_id', $destination->id);
        $this->assertDatabaseHas('service_request_assignments', [
            'service_request_id' => $id,
            'from_department_id' => $original->id,
            'to_department_id' => $destination->id,
            'reason' => 'Handled by IT',
        ]);
        ServiceRequest::whereKey($id)->update(['status' => 'resolved']);
        $this->getJson('/api/service-desk/inbox', $destinationHeaders)->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/service-desk/requests', $requesterHeaders)->assertOk()->assertJsonPath('data.0.id', $id);
    }

    public function test_mobile_request_detail_status_history_is_sanitized_by_viewer_type(): void
    {
        $requester = User::create(['name' => 'History Requester', 'email' => 'mobile-history-requester@example.test']);
        $staff = User::create(['name' => 'History Staff', 'email' => 'mobile-history-staff@example.test']);
        Employee::create(['user_id' => $requester->id, 'is_active' => true]);
        Employee::create(['user_id' => $staff->id, 'is_active' => true]);
        DB::table('sessions')->insert([
            ['user_id' => $requester->id, 'token' => 'bearer history-requester'],
            ['user_id' => $staff->id, 'token' => 'bearer history-staff'],
        ]);
        $department = ServiceDepartment::firstOrFail();
        $department->members()->create(['user_id' => $staff->id, 'role' => 'staff', 'is_active' => true]);
        $category = ServiceCategory::where('name', 'IT & System')->firstOrFail();

        $created = $this->postJson('/api/service-desk/requests', [
            'service_category_id' => $category->id,
            'service_subcategory_id' => $category->subcategories()->firstOrFail()->id,
            'subject' => 'History mobile request',
            'description' => 'Check history visibility.',
            'requested_priority' => 'medium',
        ], ['Authorization' => 'bearer history-requester'])->assertCreated();
        $id = $created->json('data.id');
        $serviceRequest = ServiceRequest::findOrFail($id);
        app(ServiceDeskService::class)->changeStatus($serviceRequest, $staff, 'in_progress', 'Internal status reason');

        $requesterDetail = $this->getJson('/api/service-desk/requests/'.$id, ['Authorization' => 'bearer history-requester'])
            ->assertOk()->assertJsonFragment(['event' => 'status_changed', 'from_value' => 'open', 'to_value' => 'in_progress']);
        $requesterHistories = collect($requesterDetail->json('data.histories'));
        $this->assertFalse($requesterHistories->contains(fn ($history) => array_key_exists('note', $history)));
        $this->assertFalse($requesterHistories->contains(fn ($history) => array_key_exists('user_id', $history)));

        $this->getJson('/api/service-desk/requests/'.$id, ['Authorization' => 'bearer history-staff'])
            ->assertOk()->assertJsonFragment([
                'event' => 'status_changed',
                'from_value' => 'open',
                'to_value' => 'in_progress',
                'note' => 'Internal status reason',
            ]);
    }

    public function test_parent_form_menu_is_hidden_from_regular_users_but_remains_available_to_admins(): void
    {
        Schema::create('safe_division_pics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->boolean('is_active')->default(true);
        });

        $legacyAdminRoleId = DB::table('roles')->insertGetId(['name' => 'legacy-admin']);
        $adminRoleId = DB::table('roles')->insertGetId(['name' => 'admin']);
        $userRoleId = DB::table('roles')->insertGetId(['name' => 'user']);
        $user = User::create(['name' => 'Regular User', 'email' => 'regular-menu@example.test']);
        $user->roles()->attach($userRoleId);
        $admin = User::create(['name' => 'Admin User', 'email' => 'admin-menu@example.test']);
        $admin->roles()->attach([$adminRoleId, $userRoleId]);
        $legacyAdmin = User::create(['name' => 'Legacy Admin', 'email' => 'legacy-admin-menu@example.test']);
        $legacyAdmin->roles()->attach($legacyAdminRoleId);

        $this->actingAs($user)
            ->get(route('service-desk.requests.create'))
            ->assertOk()
            ->assertDontSee('>Parent Form</a>', false)
            ->assertDontSee(route('service-desk.api-docs'), false)
            ->assertSee('>New Request</a>', false);

        $this->actingAs($admin)
            ->get(route('service-desk.requests.create'))
            ->assertOk()
            ->assertSee('>Parent Form</a>', false)
            ->assertSee(route('service-desk.api-docs'), false)
            ->assertSee('>API Documentation</a>', false);

        $this->actingAs($legacyAdmin)
            ->get(route('service-desk.requests.create'))
            ->assertOk()
            ->assertSee(route('service-desk.api-docs'), false);
    }

    public function test_service_desk_validation_messages_are_in_english(): void
    {
        $this->postJson('/api/service-desk/public/requests', [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.requester_name.0', 'The requester name field is required.');
    }

    public function test_employee_create_view_receives_the_layout_title(): void
    {
        $view = app(ServiceDeskController::class)->create();

        $this->assertSame('Service Desk - New Request', $view->getData()['title']);
    }

    public function test_request_details_use_select2_for_pic_selector(): void
    {
        $admin = User::create(['name' => 'PIC Select Admin', 'email' => 'pic-select-admin@example.test']);
        $adminRoleId = DB::table('roles')->insertGetId(['name' => 'admin']);
        $admin->roles()->attach($adminRoleId);
        $category = ServiceCategory::where('name', 'IT & System')->firstOrFail();
        $requester = User::create(['name' => 'PIC Select Requester', 'email' => 'pic-select-requester@example.test']);
        Employee::create(['user_id' => $requester->id, 'is_active' => true]);
        $serviceRequest = app(ServiceDeskService::class)->createEmployeeRequest($requester, [
            'service_category_id' => $category->id,
            'service_subcategory_id' => $category->subcategories()->firstOrFail()->id,
            'subject' => 'PIC selector test',
            'description' => 'Test the PIC selector on the request detail page.',
            'requested_priority' => 'medium',
        ]);

        $this->actingAs($admin)
            ->get(route('service-desk.requests.show', $serviceRequest))
            ->assertOk()
            ->assertSee('class="form-control sd-pic-select"', false)
            ->assertSee('id="assigned_user_ids"', false)
            ->assertSee('name="assigned_user_ids[]" multiple="multiple"', false)
            ->assertSee('data-placeholder="Search for a PIC"', false)
            ->assertSee('Request details')
            ->assertSee('Staff actions');
    }

    public function test_service_desk_settings_uses_searchable_multi_select_for_department_members(): void
    {
        $admin = User::create(['name' => 'Settings Admin', 'email' => 'settings-admin@example.test']);
        $adminRoleId = DB::table('roles')->insertGetId(['name' => 'admin']);
        $admin->roles()->attach($adminRoleId);

        $branchId = DB::table('branches')->insertGetId(['name' => 'MHIS Bangka', 'is_active' => true]);
        $organizationId = DB::table('organizations')->insertGetId(['name' => 'Secondary']);
        $employmentId = DB::table('employments')->insertGetId([
            'branch_id' => $branchId,
            'organization_id' => $organizationId,
        ]);
        $employeeUser = User::create(['name' => 'Agus', 'email' => 'searchable@example.test']);
        Employee::create(['user_id' => $employeeUser->id, 'employment_id' => $employmentId, 'is_active' => true]);
        $department = \App\Models\ServiceDepartment::where('code', 'GENERAL')->firstOrFail();

        $response = $this->actingAs($admin)
            ->get(route('service-desk.settings'))
            ->assertOk()
            ->assertSee('class="form-control sd-member-select"', false)
            ->assertSee('multiple="multiple"', false)
            ->assertSee('Departments and staff')
            ->assertSee('<th>Department</th>', false)
            ->assertSee('Add department and staff')
            ->assertSee('id="add-service-category"', false)
            ->assertSee('id="service-category-modal"', false)
            ->assertSee('3. Subcategories')
            ->assertSee('4. Routing rules')
            ->assertSee('name="service_subcategory_ids[]" multiple="multiple"', false)
            ->assertSee('name="allow_employee" value="1" checked', false)
            ->assertSee('All staff in a department have equal access')
            ->assertDontSee('Supervisor')
            ->assertSee('Agus - Secondary - MHIS Bangka')
            ->assertDontSee('searchable@example.test');

        $previousLibxmlErrorSetting = libxml_use_internal_errors(true);
        $document = new \DOMDocument();
        $document->loadHTML($response->getContent());
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxmlErrorSetting);
        $xpath = new \DOMXPath($document);

        $this->assertSame(0, $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " sd-page ")]//*[contains(concat(" ", normalize-space(@class), " "), " sd-hero ")]')->length);
        $this->assertSame(0, $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " sd-page ")]//a[contains(@href, "/service-desk/requests/create")]')->length);
        $this->assertSame(
            0,
            $xpath->query('//*[@id="service-routing-modal"]/ancestor::*[@id="service-category-modal"]')->length
        );
    }

    public function test_settings_create_category_subcategory_and_branch_routing_in_order(): void
    {
        $admin = User::create(['name' => 'Category Admin', 'email' => 'category-admin@example.test']);
        $adminRoleId = DB::table('roles')->insertGetId(['name' => 'admin']);
        $admin->roles()->attach($adminRoleId);

        $department = ServiceDepartment::create([
            'name' => 'Parent Support',
            'code' => 'PARENT',
            'is_active' => true,
        ]);
        $department->members()->create(['user_id' => $admin->id, 'role' => 'staff', 'is_active' => true]);
        $branchId = DB::table('branches')->insertGetId(['name' => 'MHIS Bangka', 'is_active' => true]);
        $organizationId = DB::table('organizations')->insertGetId(['name' => 'Primary']);

        $this->actingAs($admin)
            ->post(route('service-desk.settings.categories.store'), [
                'name' => 'School Payment',
                'description' => 'Questions about school payments',
                'order' => 1,
                'allow_parent' => true,
            ])
            ->assertRedirect();

        $category = ServiceCategory::where('name', 'School Payment')->firstOrFail();
        $this->assertDatabaseHas('service_categories', [
            'id' => $category->id,
            'order' => 1,
        ]);
        $this->assertDatabaseHas('service_category_audiences', [
            'service_category_id' => $category->id,
            'allow_parent' => true,
            'allow_employee' => true,
        ]);
        $this->actingAs($admin)->post(route('service-desk.settings.subcategories.store'), [
            'service_category_id' => $category->id,
            'name' => 'Payment question',
            'order' => 2,
        ])->assertRedirect();
        $subcategory = ServiceSubcategory::where('name', 'Payment question')->firstOrFail();
        $this->actingAs($admin)->post(route('service-desk.settings.routing.store'), [
            'service_subcategory_ids' => [$subcategory->id],
            'branch_id' => $branchId,
            'organization_id' => $organizationId,
            'service_department_id' => $department->id,
        ])->assertRedirect();
        $this->assertDatabaseHas('service_routing_rules', [
            'service_subcategory_id' => $subcategory->id,
            'branch_id' => $branchId,
            'organization_id' => $organizationId,
            'service_department_id' => $department->id,
        ]);
    }

    public function test_settings_wizard_selects_steps_and_keeps_routing_controls_in_their_panel(): void
    {
        $admin = User::create(['name' => 'Wizard Admin', 'email' => 'settings-wizard@example.test']);
        $roleId = DB::table('roles')->insertGetId(['name' => 'admin']);
        $admin->roles()->attach($roleId);

        foreach (['departments', 'categories', 'subcategories', 'routing'] as $step) {
            $response = $this->actingAs($admin)->get(route('service-desk.settings', ['step' => $step]))->assertOk();
            $previous = libxml_use_internal_errors(true);
            $document = new \DOMDocument();
            $document->loadHTML($response->getContent());
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
            $xpath = new \DOMXPath($document);

            $this->assertSame(4, $xpath->query('//*[@id="settings-wizard-tabs"]//*[@role="tab"]')->length);
            $this->assertSame(1, $xpath->query('//section[@role="tabpanel" and contains(concat(" ", normalize-space(@class), " "), " active ")]')->length);
            $this->assertSame(1, $xpath->query('//section[@id="settings-'.$step.'" and contains(concat(" ", normalize-space(@class), " "), " active ")]')->length);
            $this->assertSame(1, $xpath->query('//*[@id="settings-routing"]//*[@id="routing-rules-table" and count(thead/tr/th) = 5]')->length);
            $this->assertSame(1, $xpath->query('//*[@id="settings-routing"]//*[@id="routing-search"]')->length);
            $this->assertSame(0, $xpath->query('//*[@id="settings-subcategories"]//*[@id="routing-rules-table" or @id="routing-search"]')->length);
            $this->assertSame(1, $xpath->query('//*[@id="service-routing-modal"]//form[@id="service-routing-form"]//button[@type="submit"]')->length);
            $this->assertSame(4, $xpath->query('//section[@role="tabpanel"]/*[contains(concat(" ", normalize-space(@class), " "), " sd-wizard-actions ")]')->length);
        }

        $this->actingAs($admin)->get(route('service-desk.settings', ['step' => 'invalid']))
            ->assertSee('class="tab-pane active" id="settings-departments"', false);
        $referer = route('service-desk.settings', ['step' => 'routing']);
        $subcategory = ServiceSubcategory::firstOrFail();
        $department = ServiceDepartment::firstOrFail();
        $this->actingAs($admin)->from($referer)->post(route('service-desk.settings.routing.store'), [
            'service_subcategory_ids' => [$subcategory->id],
            'service_department_id' => $department->id,
        ])->assertRedirect($referer)->assertSessionHasNoErrors();
    }

    public function test_routing_table_exposes_search_filters_and_inactive_destinations(): void
    {
        $admin = User::create(['name' => 'Routing Admin', 'email' => 'routing-filters@example.test']);
        $roleId = DB::table('roles')->insertGetId(['name' => 'admin']);
        $admin->roles()->attach($roleId);
        $branchId = DB::table('branches')->insertGetId(['name' => 'Old Branch', 'is_active' => false]);
        $department = ServiceDepartment::create(['name' => 'Old Department', 'code' => 'OLD', 'is_active' => false]);
        ServiceRoutingRule::create([
            'service_subcategory_id' => ServiceSubcategory::firstOrFail()->id,
            'branch_id' => $branchId,
            'service_department_id' => $department->id,
        ]);

        $this->actingAs($admin)->get(route('service-desk.settings'))
            ->assertOk()
            ->assertSee('id="routing-search"', false)
            ->assertSee('id="routing-branch-filter"', false)
            ->assertSee('id="routing-department-filter"', false)
            ->assertSee('All-branch rules only')
            ->assertSee('data-branch-id="'.$branchId.'" data-department-id="'.$department->id.'"', false)
            ->assertSee('<option value="'.$branchId.'">Old Branch</option>', false)
            ->assertSee('<option value="'.$department->id.'">Old Department</option>', false);
    }

    public function test_a_department_with_staff_is_required_before_creating_a_category(): void
    {
        $admin = User::create(['name' => 'Setup Admin', 'email' => 'setup-admin@example.test']);
        $roleId = DB::table('roles')->insertGetId(['name' => 'admin']);
        $admin->roles()->attach($roleId);

        $this->actingAs($admin)->get(route('service-desk.settings'))
            ->assertSee('First add an active department and assign staff.')
            ->assertSee('id="add-service-category" disabled', false);
        $this->actingAs($admin)->post(route('service-desk.settings.categories.store'), [
            'name' => 'Blocked category',
        ])->assertSessionHasErrors('setup');
        $this->assertDatabaseMissing('service_categories', ['name' => 'Blocked category']);
    }

    public function test_multiple_subcategories_can_share_a_routing_destination(): void
    {
        $admin = User::create(['name' => 'Routing Admin', 'email' => 'bulk-routing@example.test']);
        $roleId = DB::table('roles')->insertGetId(['name' => 'admin']);
        $admin->roles()->attach($roleId);
        $category = ServiceCategory::where('name', 'IT & System')->firstOrFail();
        $existing = $category->subcategories()->firstOrFail();
        $new = $category->subcategories()->create(['name' => 'Internet']);
        $department = ServiceDepartment::create(['name' => 'IT', 'code' => 'IT', 'is_active' => true]);
        $branchId = DB::table('branches')->insertGetId(['name' => 'Bintaro', 'is_active' => true]);
        $organizationId = DB::table('organizations')->insertGetId(['name' => 'Primary']);

        $payload = [
            'service_subcategory_ids' => [$existing->id, $new->id],
            'branch_id' => $branchId,
            'organization_id' => $organizationId,
            'service_department_id' => $department->id,
        ];
        $this->actingAs($admin)->post(route('service-desk.settings.routing.store'), $payload)
            ->assertRedirect()->assertSessionHasNoErrors();
        foreach ([$existing, $new] as $subcategory) {
            $this->assertDatabaseHas('service_routing_rules', [
                'service_subcategory_id' => $subcategory->id,
                'branch_id' => $branchId,
                'organization_id' => $organizationId,
                'service_department_id' => $department->id,
            ]);
        }

        $otherDepartment = ServiceDepartment::create(['name' => 'Support', 'code' => 'SUPPORT', 'is_active' => true]);
        $payload['service_department_id'] = $otherDepartment->id;
        $this->actingAs($admin)->post(route('service-desk.settings.routing.store'), $payload)
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(2, DB::table('service_routing_rules')
            ->whereIn('service_subcategory_id', [$existing->id, $new->id])
            ->where('branch_id', $branchId)->where('organization_id', $organizationId)
            ->where('service_department_id', $otherDepartment->id)->count());
    }

    public function test_bulk_routing_rejects_empty_duplicate_or_invalid_subcategories_without_saving(): void
    {
        $admin = User::create(['name' => 'Routing Admin', 'email' => 'invalid-bulk-routing@example.test']);
        $roleId = DB::table('roles')->insertGetId(['name' => 'admin']);
        $admin->roles()->attach($roleId);
        $subcategory = ServiceSubcategory::firstOrFail();
        $department = ServiceDepartment::firstOrFail();
        $payload = ['service_department_id' => $department->id];
        $initialCount = DB::table('service_routing_rules')->count();

        $this->actingAs($admin)->post(route('service-desk.settings.routing.store'), $payload)
            ->assertSessionHasErrors('service_subcategory_ids');
        $this->actingAs($admin)->post(route('service-desk.settings.routing.store'), $payload + [
            'service_subcategory_ids' => [$subcategory->id, $subcategory->id],
        ])->assertSessionHasErrors('service_subcategory_ids.0');
        $this->actingAs($admin)->post(route('service-desk.settings.routing.store'), $payload + [
            'service_subcategory_ids' => [$subcategory->id, 999999],
        ])->assertSessionHasErrors('service_subcategory_ids.1');
        $this->assertSame($initialCount, DB::table('service_routing_rules')->count());
    }

    public function test_category_employee_availability_can_be_changed_independently_of_parent_availability(): void
    {
        $admin = User::create(['name' => 'Category Admin', 'email' => 'category-audience-admin@example.test']);
        $roleId = DB::table('roles')->insertGetId(['name' => 'admin']);
        $admin->roles()->attach($roleId);
        $category = ServiceCategory::where('name', 'IT & System')->firstOrFail();

        $this->assertTrue($category->audience->allow_employee);

        $this->actingAs($admin)
            ->put(route('service-desk.settings.categories.update', $category), [
                'order' => 1,
                'allow_parent' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect();

        $category->refresh();
        $this->assertFalse($category->audience->allow_employee);
        $this->assertTrue($category->audience->allow_parent);
        $this->assertFalse(app(ServiceDeskService::class)->categories()->contains('id', $category->id));
        $this->assertTrue(app(ServiceDeskService::class)->categories('parent')->contains('id', $category->id));

        $this->actingAs($admin)
            ->get(route('service-desk.requests.create'))
            ->assertOk()
            ->assertDontSee('IT &amp; System', false);
        $this->get(route('service-desk.parent.form'))
            ->assertOk()
            ->assertSee('IT &amp; System', false);

        $this->actingAs($admin)
            ->put(route('service-desk.settings.categories.update', $category), [
                'order' => 1,
                'allow_employee' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect();
        $category->refresh();
        $this->assertTrue($category->audience->allow_employee);
        $this->assertFalse($category->audience->allow_parent);
        $this->assertTrue(app(ServiceDeskService::class)->categories()->contains('id', $category->id));
        $this->assertFalse(app(ServiceDeskService::class)->categories('parent')->contains('id', $category->id));
    }

    public function test_employee_cannot_submit_a_category_disabled_for_employees(): void
    {
        $employee = User::create(['name' => 'Employee', 'email' => 'category-employee@example.test']);
        Employee::create(['user_id' => $employee->id, 'is_active' => true]);
        $category = ServiceCategory::where('name', 'IT & System')->firstOrFail();
        $category->audience()->update(['allow_employee' => false, 'allow_parent' => true]);

        $this->actingAs($employee)
            ->post(route('service-desk.requests.store'), [
                'service_category_id' => $category->id,
                'service_subcategory_id' => $category->subcategories()->firstOrFail()->id,
                'subject' => 'Unavailable category',
                'description' => 'This category is not available to employees.',
                'requested_priority' => 'medium',
            ])
            ->assertNotFound();

        $this->withoutMiddleware([\App\Http\Middleware\AuthMiddleware::class, \App\Http\Middleware\ResolveVisitorApiUser::class])
            ->actingAs($employee)
            ->getJson(route('api.service-desk.categories'))
            ->assertOk()
            ->assertJsonMissing(['id' => $category->id]);

        $this->postJson(route('api.service-desk.requests.store'), [
            'service_category_id' => $category->id,
            'service_subcategory_id' => $category->subcategories()->firstOrFail()->id,
            'subject' => 'Unavailable category',
            'description' => 'This category is not available to employees.',
            'requested_priority' => 'medium',
        ])->assertNotFound();

        $this->getJson('/api/service-desk/public/categories')
            ->assertOk()
            ->assertJsonFragment(['id' => $category->id]);

        $this->assertDatabaseMissing('service_requests', ['requester_user_id' => $employee->id]);
    }

    public function test_category_can_be_created_for_parents_without_employee_access(): void
    {
        $admin = User::create(['name' => 'Category Admin', 'email' => 'parent-only-admin@example.test']);
        $roleId = DB::table('roles')->insertGetId(['name' => 'admin']);
        $admin->roles()->attach($roleId);
        ServiceDepartment::firstOrFail()->members()->create([
            'user_id' => $admin->id,
            'role' => 'staff',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('service-desk.settings.categories.store'), [
                'name' => 'Parent Only',
                'allow_parent' => 1,
                'allow_employee' => 0,
            ])
            ->assertRedirect();

        $category = ServiceCategory::where('name', 'Parent Only')->firstOrFail();
        $this->assertDatabaseHas('service_category_audiences', [
            'service_category_id' => $category->id,
            'allow_parent' => true,
            'allow_employee' => false,
        ]);
    }

    public function test_new_department_and_selected_members_are_created_together_from_settings_modal(): void
    {
        $admin = User::create(['name' => 'Department Admin', 'email' => 'department-admin@example.test']);
        $adminRoleId = DB::table('roles')->insertGetId(['name' => 'admin']);
        $admin->roles()->attach($adminRoleId);

        $employeeUser = User::create(['name' => 'New Department Staff', 'email' => 'new-staff@example.test']);
        Employee::create(['user_id' => $employeeUser->id, 'is_active' => true]);

        $this->actingAs($admin)
            ->post(route('service-desk.settings.departments.store'), [
                'name' => 'Academic Admin Primary',
                'code' => 'academic-primary',
                'user_ids' => [$employeeUser->id],
            ])
            ->assertRedirect();

        $department = \App\Models\ServiceDepartment::where('code', 'ACADEMIC-PRIMARY')->firstOrFail();
        $this->assertDatabaseHas('service_department_members', [
            'service_department_id' => $department->id,
            'user_id' => $employeeUser->id,
            'role' => 'staff',
        ]);
    }

    public function test_transfer_keeps_ticket_number_and_records_assignment_history(): void
    {
        $category = ServiceCategory::where('name', 'IT & System')->firstOrFail();
        $requester = User::create(['name' => 'Requester', 'email' => 'requester@example.test']);
        Employee::create(['user_id' => $requester->id, 'is_active' => true]);
        $service = app(ServiceDeskService::class);
        $request = $service->createEmployeeRequest($requester, [
            'service_category_id' => $category->id,
            'service_subcategory_id' => $category->subcategories()->firstOrFail()->id,
            'subject' => 'Needs correct department',
            'description' => 'This should be handled by another team.',
            'requested_priority' => 'medium',
        ]);
        $staff = User::create(['name' => 'IT Staff', 'email' => 'itstaff@example.test']);
        ServiceDepartmentMember::create([
            'service_department_id' => $request->service_department_id,
            'user_id' => $staff->id,
            'role' => 'staff',
            'is_active' => true,
        ]);
        $destinationId = DB::table('service_departments')->insertGetId([
            'name' => 'Academic Admin',
            'code' => 'ACADEMIC-ADMIN',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $originalTicketNumber = $request->ticket_number;

        $transferred = $service->transfer($request, $staff, $destinationId, [], 'The issue is caused by academic configuration.');

        $this->assertSame($originalTicketNumber, $transferred->ticket_number);
        $this->assertSame($destinationId, $transferred->service_department_id);
        $this->assertSame(2, $transferred->assignments()->count());
        $this->assertSame('transferred', $transferred->histories()->latest('id')->value('event'));
    }

    public function test_transfer_redirects_to_inbox_if_actor_loses_access_to_request(): void
    {
        $category = ServiceCategory::where('name', 'IT & System')->firstOrFail();
        $requester = User::create(['name' => 'Requester', 'email' => 'requester-redirect@example.test']);
        Employee::create(['user_id' => $requester->id, 'is_active' => true]);
        $service = app(ServiceDeskService::class);
        $serviceRequest = $service->createEmployeeRequest($requester, [
            'service_category_id' => $category->id,
            'service_subcategory_id' => $category->subcategories()->firstOrFail()->id,
            'subject' => 'Request requiring transfer',
            'description' => 'This request will move to another team.',
            'requested_priority' => 'medium',
        ]);

        $staff = User::create(['name' => 'Current Department Staff', 'email' => 'transfer-redirect@example.test']);
        ServiceDepartmentMember::create([
            'service_department_id' => $serviceRequest->service_department_id,
            'user_id' => $staff->id,
            'role' => 'staff',
            'is_active' => true,
        ]);
        $destinationId = DB::table('service_departments')->insertGetId([
            'name' => 'Destination Team',
            'code' => 'DESTINATION-TEAM',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $picIds = [];
        foreach (['First Destination PIC', 'Second Destination PIC'] as $index => $name) {
            $pic = User::create(['name' => $name, 'email' => 'destination-pic-' . $index . '@example.test']);
            $picIds[] = $pic->id;
            ServiceDepartmentMember::create([
                'service_department_id' => $destinationId,
                'user_id' => $pic->id,
                'role' => 'staff',
                'is_active' => true,
            ]);
        }

        $this->actingAs($staff)
            ->post(route('service-desk.requests.transfer', $serviceRequest), [
                'service_department_id' => $destinationId,
                'assigned_user_ids' => $picIds,
                'reason' => 'This request belongs to another team.',
            ])
            ->assertRedirect(route('service-desk.inbox'))
            ->assertSessionHas('success', 'Request assigned or transferred successfully.');

        $serviceRequest->refresh();
        $this->assertSame($destinationId, $serviceRequest->service_department_id);
        $this->assertSame($picIds[0], $serviceRequest->assigned_user_id);
        $this->assertSame($picIds, $serviceRequest->assignedUsers()->orderBy('users.id')->pluck('users.id')->all());
        $this->assertFalse($service->canView($staff, $serviceRequest));
    }

    public function test_employee_can_attach_multiple_private_images_and_pdfs_to_a_request(): void
    {
        Storage::fake('local');
        Schema::create('safe_division_pics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->boolean('is_active')->default(true);
        });
        Schema::create('interview_round_interviewers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id');
        });
        Schema::create('offer_approval_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approver_employee_id');
        });
        $user = User::create(['name' => 'Photo Requester', 'email' => 'photos@example.test']);
        Employee::create(['user_id' => $user->id, 'is_active' => true]);
        $category = ServiceCategory::where('name', 'Maintenance & General Affairs')->firstOrFail();

        $response = $this->actingAs($user)->post(route('service-desk.requests.store'), [
            'service_category_id' => $category->id,
            'service_subcategory_id' => $category->subcategories()->firstOrFail()->id,
            'subject' => 'Broken classroom equipment',
            'description' => 'The equipment is damaged; see the attached photos.',
            'requested_priority' => 'medium',
            'attachments' => [
                UploadedFile::fake()->image('damage-one.jpg'),
                UploadedFile::fake()->image('damage-two.png'),
                UploadedFile::fake()->create('inspection.pdf', 20, 'application/pdf'),
            ],
        ]);

        $serviceRequest = ServiceRequest::where('requester_user_id', $user->id)->firstOrFail();
        $response->assertRedirect(route('service-desk.requests.show', $serviceRequest));
        $attachments = ServiceRequestAttachment::where('service_request_id', $serviceRequest->id)->get();

        $this->assertCount(3, $attachments);
        foreach ($attachments as $attachment) {
            Storage::disk('local')->assertExists($attachment->file_path);
            $this->assertSame('local', $attachment->disk);
        }
        $pdf = $attachments->firstWhere('mime_type', 'application/pdf');
        $this->assertNotNull($pdf);
        $this->actingAs($user)->get(route('service-desk.requests.attachments.show', [$serviceRequest, $pdf]))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename=inspection.pdf');
        $this->actingAs($user)->get(route('service-desk.requests.show', $serviceRequest))
            ->assertOk()->assertSee('inspection.pdf')->assertSee('fa-file-pdf-o')
            ->assertDontSee('<img src="' . route('service-desk.requests.attachments.show', [$serviceRequest, $pdf]) . '"', false);
    }

    public function test_mobile_can_upload_multiple_files_and_only_authorized_users_can_download_them(): void
    {
        Storage::fake('local');
        $user = User::create(['name' => 'Mobile File User', 'email' => 'mobile-files@example.test']);
        $other = User::create(['name' => 'Other File User', 'email' => 'other-files@example.test']);
        Employee::create(['user_id' => $user->id, 'is_active' => true]);
        Employee::create(['user_id' => $other->id, 'is_active' => true]);
        DB::table('sessions')->insert([
            ['user_id' => $user->id, 'token' => 'bearer file-owner'],
            ['user_id' => $other->id, 'token' => 'bearer file-other'],
        ]);
        $category = ServiceCategory::where('name', 'IT & System')->firstOrFail();
        $headers = ['Authorization' => 'bearer file-owner', 'Accept' => 'application/json'];
        $payload = [
            'service_category_id' => $category->id,
            'service_subcategory_id' => $category->subcategories()->firstOrFail()->id,
            'subject' => 'Attachments from mobile',
            'description' => 'A screenshot and a document.',
            'requested_priority' => 'medium',
        ];
        $response = $this->post('/api/service-desk/requests', array_merge($payload, [
            'attachments' => [
                UploadedFile::fake()->image('screen.png'),
                UploadedFile::fake()->create('document.pdf', 20, 'application/pdf'),
            ],
        ]), $headers)->assertCreated()->assertJsonCount(2, 'data.attachments');
        $requestId = $response->json('data.id');
        $pdf = ServiceRequestAttachment::where('service_request_id', $requestId)->where('mime_type', 'application/pdf')->firstOrFail();
        Storage::disk('local')->assertExists($pdf->file_path);
        $url = '/api/service-desk/requests/' . $requestId . '/attachments/' . $pdf->id;
        $this->get($url, $headers)->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename=document.pdf');
        $this->get($url, ['Authorization' => 'bearer file-other'])->assertForbidden();
        $this->post('/api/service-desk/requests', array_merge($payload, [
            'attachments' => [UploadedFile::fake()->create('unsupported.txt', 1, 'text/plain')],
        ]), $headers)->assertUnprocessable()->assertJsonValidationErrors('attachments.0');
        $this->post('/api/service-desk/requests', array_merge($payload, [
            'attachments' => [UploadedFile::fake()->create('large.pdf', 5121, 'application/pdf')],
        ]), $headers)->assertUnprocessable()->assertJsonValidationErrors('attachments.0');
    }

    public function test_employee_attachment_over_5mb_is_rejected(): void
    {
        $user = User::create(['name' => 'Large Photo Requester', 'email' => 'large-photo@example.test']);
        Employee::create(['user_id' => $user->id, 'is_active' => true]);
        $category = ServiceCategory::where('name', 'Maintenance & General Affairs')->firstOrFail();

        $this->actingAs($user)->from(route('service-desk.requests.create'))->post(route('service-desk.requests.store'), [
            'service_category_id' => $category->id,
            'service_subcategory_id' => $category->subcategories()->firstOrFail()->id,
            'subject' => 'Large attachment test',
            'description' => 'This upload should fail validation.',
            'requested_priority' => 'medium',
            'attachments' => [UploadedFile::fake()->image('too-large.jpg')->size(5121)],
        ])->assertSessionHasErrors('attachments.0');

        $this->assertDatabaseMissing('service_requests', ['requester_user_id' => $user->id]);
    }
}
