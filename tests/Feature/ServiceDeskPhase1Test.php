<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ServiceCategory;
use App\Models\ServiceDepartment;
use App\Models\ServiceDepartmentMember;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestAttachment;
use App\Models\ServiceRoutingRule;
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
    }

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');
        parent::tearDown();
    }

    public function test_interactive_api_documentation_requires_web_login_and_serves_the_specification(): void
    {
        $this->get('/service-desk/api-docs')->assertRedirect('/login');
        $this->get('/service-desk/api-docs/openapi.json')->assertRedirect('/login');

        $user = User::create(['name' => 'API Developer', 'email' => 'api-developer@example.test']);
        $this->actingAs($user)->get('/service-desk/api-docs')
            ->assertOk()
            ->assertSee('swagger-ui-bundle.js')
            ->assertSee('validatorUrl: null')
            ->assertSee(json_encode(route('service-desk.api-docs.specification')), false);
        $this->actingAs($user)->getJson('/service-desk/api-docs/openapi.json')
            ->assertOk()
            ->assertJsonPath('openapi', '3.0.3')
            ->assertJsonPath('servers.0.url', url('/'))
            ->assertJsonPath('paths./api/service-desk/public/requests.post.summary', 'Create a parent request');
        $this->assertFileExists(public_path('plugins/swagger-ui/swagger-ui-bundle.js'));
        $this->assertFileExists(public_path('plugins/swagger-ui/swagger-ui.css'));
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

    public function test_parent_tracking_uses_secret_token_and_never_exposes_internal_comments(): void
    {
        $branchId = DB::table('branches')->insertGetId(['name' => 'Bintaro', 'is_active' => true]);
        $category = ServiceCategory::where('allow_parent', true)->firstOrFail();
        $service = app(ServiceDeskService::class);
        $result = $service->createParentRequest([
            'requester_name' => 'Parent One',
            'requester_email' => 'parent@example.test',
            'branch_id' => $branchId,
            'service_category_id' => $category->id,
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
            'service_category_id' => $category->id,
            'branch_id' => $branchId,
            'organization_id' => $organizationId,
            'service_department_id' => $departmentId,
        ]);

        $request = app(ServiceDeskService::class)->createEmployeeRequest($user, [
            'service_category_id' => $category->id,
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
        $category = ServiceCategory::where('allow_parent', true)->firstOrFail();

        $response = $this->postJson('/api/service-desk/public/requests', [
            'requester_name' => 'Parent API User',
            'requester_phone' => '+62000000000',
            'branch_id' => $branchId,
            'service_category_id' => $category->id,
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
        $category = ServiceCategory::where('allow_parent', true)->firstOrFail();
        $payload = [
            'portal_username' => 'parent-one',
            'requester_name' => 'Parent',
            'requester_email' => 'parent@example.test',
            'branch_id' => $branchId,
            'service_category_id' => $category->id,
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
            ->assertSee('<th>Custom routing rules</th>', false)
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

        $this->assertSame(
            0,
            $xpath->query('//*[@id="service-routing-modal"]/ancestor::*[@id="service-category-modal"]')->length
        );
    }

    public function test_category_modal_creates_category_and_optional_branch_routing_together(): void
    {
        $admin = User::create(['name' => 'Category Admin', 'email' => 'category-admin@example.test']);
        $adminRoleId = DB::table('roles')->insertGetId(['name' => 'admin']);
        $admin->roles()->attach($adminRoleId);

        $department = ServiceDepartment::create([
            'name' => 'Parent Support',
            'code' => 'PARENT',
            'is_active' => true,
        ]);
        $branchId = DB::table('branches')->insertGetId(['name' => 'MHIS Bangka', 'is_active' => true]);
        $organizationId = DB::table('organizations')->insertGetId(['name' => 'Primary']);

        $this->actingAs($admin)
            ->post(route('service-desk.settings.categories.store'), [
                'name' => 'School Payment',
                'description' => 'Questions about school payments',
                'default_department_id' => $department->id,
                'sort_order' => 1,
                'allow_parent' => true,
                'route_branch_id' => $branchId,
                'route_organization_id' => $organizationId,
                'route_department_id' => $department->id,
            ])
            ->assertRedirect();

        $category = ServiceCategory::where('name', 'School Payment')->firstOrFail();
        $this->assertDatabaseHas('service_categories', [
            'id' => $category->id,
            'default_department_id' => $department->id,
            'allow_parent' => true,
            'allow_employee' => true,
        ]);
        $this->assertDatabaseHas('service_routing_rules', [
            'service_category_id' => $category->id,
            'branch_id' => $branchId,
            'organization_id' => $organizationId,
            'service_department_id' => $department->id,
        ]);
    }

    public function test_category_employee_availability_can_be_changed_independently_of_parent_availability(): void
    {
        $admin = User::create(['name' => 'Category Admin', 'email' => 'category-audience-admin@example.test']);
        $roleId = DB::table('roles')->insertGetId(['name' => 'admin']);
        $admin->roles()->attach($roleId);
        $category = ServiceCategory::where('name', 'IT & System')->firstOrFail();

        $this->assertTrue($category->allow_employee);

        $this->actingAs($admin)
            ->put(route('service-desk.settings.categories.update', $category), [
                'sort_order' => 1,
                'allow_parent' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect();

        $category->refresh();
        $this->assertFalse($category->allow_employee);
        $this->assertTrue($category->allow_parent);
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
                'sort_order' => 1,
                'allow_employee' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect();
        $category->refresh();
        $this->assertTrue($category->allow_employee);
        $this->assertFalse($category->allow_parent);
        $this->assertTrue(app(ServiceDeskService::class)->categories()->contains('id', $category->id));
        $this->assertFalse(app(ServiceDeskService::class)->categories('parent')->contains('id', $category->id));
    }

    public function test_employee_cannot_submit_a_category_disabled_for_employees(): void
    {
        $employee = User::create(['name' => 'Employee', 'email' => 'category-employee@example.test']);
        Employee::create(['user_id' => $employee->id, 'is_active' => true]);
        $category = ServiceCategory::where('name', 'IT & System')->firstOrFail();
        $category->update(['allow_employee' => false, 'allow_parent' => true]);

        $this->actingAs($employee)
            ->post(route('service-desk.requests.store'), [
                'service_category_id' => $category->id,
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

        $this->actingAs($admin)
            ->post(route('service-desk.settings.categories.store'), [
                'name' => 'Parent Only',
                'allow_parent' => 1,
                'allow_employee' => 0,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('service_categories', [
            'name' => 'Parent Only',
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

    public function test_employee_can_attach_multiple_private_images_to_a_request(): void
    {
        Storage::fake('local');
        $user = User::create(['name' => 'Photo Requester', 'email' => 'photos@example.test']);
        Employee::create(['user_id' => $user->id, 'is_active' => true]);
        $category = ServiceCategory::where('name', 'Maintenance & General Affairs')->firstOrFail();

        $response = $this->actingAs($user)->post(route('service-desk.requests.store'), [
            'service_category_id' => $category->id,
            'subject' => 'Broken classroom equipment',
            'description' => 'The equipment is damaged; see the attached photos.',
            'requested_priority' => 'medium',
            'attachments' => [
                UploadedFile::fake()->image('damage-one.jpg'),
                UploadedFile::fake()->image('damage-two.png'),
            ],
        ]);

        $serviceRequest = ServiceRequest::where('requester_user_id', $user->id)->firstOrFail();
        $response->assertRedirect(route('service-desk.requests.show', $serviceRequest));
        $attachments = ServiceRequestAttachment::where('service_request_id', $serviceRequest->id)->get();

        $this->assertCount(2, $attachments);
        foreach ($attachments as $attachment) {
            Storage::disk('local')->assertExists($attachment->file_path);
            $this->assertSame('local', $attachment->disk);
        }
    }

    public function test_employee_attachment_over_5mb_is_rejected(): void
    {
        $user = User::create(['name' => 'Large Photo Requester', 'email' => 'large-photo@example.test']);
        Employee::create(['user_id' => $user->id, 'is_active' => true]);
        $category = ServiceCategory::where('name', 'Maintenance & General Affairs')->firstOrFail();

        $this->actingAs($user)->from(route('service-desk.requests.create'))->post(route('service-desk.requests.store'), [
            'service_category_id' => $category->id,
            'subject' => 'Large attachment test',
            'description' => 'This upload should fail validation.',
            'requested_priority' => 'medium',
            'attachments' => [UploadedFile::fake()->image('too-large.jpg')->size(5121)],
        ])->assertSessionHasErrors('attachments.0');

        $this->assertDatabaseMissing('service_requests', ['requester_user_id' => $user->id]);
    }
}
