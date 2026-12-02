<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Organization;
use App\Models\SafeDivisionPic;
use App\Models\SafeDivisionSetting;
use App\Models\SafeQrChannel;
use App\Models\User;
use App\Services\Implement\SafeReportingImplement;
use App\Services\SafeReportingService;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SafePhase1Test extends TestCase
{
    private array $cleanupUserIds = [];
    private array $cleanupPicIds = [];
    private array $cleanupQrIds = [];

    protected function tearDown(): void
    {
        if (!empty($this->cleanupQrIds)) {
            SafeQrChannel::whereIn('id', $this->cleanupQrIds)->delete();
        }
        if (!empty($this->cleanupPicIds)) {
            SafeDivisionPic::whereIn('id', $this->cleanupPicIds)->delete();
        }
        if (!empty($this->cleanupUserIds)) {
            $users = User::whereIn('id', $this->cleanupUserIds)->get();
            foreach ($users as $user) {
                $user->roles()->detach();
                $user->delete();
            }
        }

        parent::tearDown();
    }

    public function test_safe_reporting_service_is_bound(): void
    {
        $service = $this->app->make(SafeReportingService::class);
        $this->assertInstanceOf(SafeReportingImplement::class, $service);
    }

    public function test_non_pic_user_cannot_access_safe_settings(): void
    {
        $regularUser = $this->createTestUser('safe_regular_' . uniqid() . '@example.test');

        $this->actingAs($regularUser)
            ->get(route('safe.settings.index'))
            ->assertStatus(403);
    }

    public function test_admin_can_manage_pic_matrix_and_qr_channels_with_print_poster(): void
    {
        $admin = User::find(1);
        $this->assertNotNull($admin, 'Admin user #1 must exist in database');

        $branch = Branch::where('is_active', true)->first();
        $organization = Organization::first();
        $this->assertNotNull($branch);
        $this->assertNotNull($organization);

        $picUser = $this->createTestUser('safe_pic_' . uniqid() . '@example.test');

        // 1. Access settings page and verify active PIC user list is populated
        $this->actingAs($admin)
            ->get(route('safe.settings.index'))
            ->assertOk()
            ->assertSee('MHIS S.A.F.E. Settings')
            ->assertSee($admin->email);

        // 2. Assign PIC
        $this->actingAs($admin)
            ->post(route('safe.settings.pics.store'), [
                'branch_id' => $branch->id,
                'organization_id' => $organization->id,
                'user_id' => $picUser->id,
                'role_type' => SafeDivisionPic::ROLE_CASE_COORDINATOR,
                'notify_email' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect(route('safe.settings.index'));

        $pic = SafeDivisionPic::where('user_id', $picUser->id)
            ->where('branch_id', $branch->id)
            ->where('organization_id', $organization->id)
            ->first();
        $this->assertNotNull($pic);
        $this->cleanupPicIds[] = $pic->id;
        $this->assertTrue($picUser->fresh()->isSafePic());
        $this->assertTrue($picUser->fresh()->canAccessSafeModule());

        // 3. Update PIC
        $this->actingAs($admin)
            ->put(route('safe.settings.pics.update', $pic), [
                'role_type' => SafeDivisionPic::ROLE_MAIN_PIC,
                'notify_email' => '0',
                'is_active' => '1',
            ])
            ->assertRedirect(route('safe.settings.index'));

        $this->assertSame(SafeDivisionPic::ROLE_MAIN_PIC, $pic->fresh()->role_type);
        $this->assertFalse($pic->fresh()->notify_email);

        // 4. Create QR Channel
        $label = 'Test SAFE Corner ' . uniqid();
        $this->actingAs($admin)
            ->post(route('safe.settings.qr.store'), [
                'branch_id' => $branch->id,
                'organization_id' => $organization->id,
                'location_label' => $label,
                'description' => 'Dekat ruang BK',
            ])
            ->assertRedirect(route('safe.settings.index'));

        $channel = SafeQrChannel::where('location_label', $label)->first();
        $this->assertNotNull($channel);
        $this->cleanupQrIds[] = $channel->id;
        $this->assertTrue($channel->is_active);
        $this->assertSame(32, strlen($channel->token));

        // 5. Print Poster view renders branch, division, location, and public URL
        $this->actingAs($admin)
            ->get(route('safe.settings.qr.print', $channel))
            ->assertOk()
            ->assertSee($branch->name)
            ->assertSee($organization->name)
            ->assertSee($label)
            ->assertSee($channel->publicUrl());

        // 6. Toggle & Regenerate QR token
        $oldToken = $channel->token;
        $this->actingAs($admin)
            ->post(route('safe.settings.qr.toggle', $channel))
            ->assertRedirect(route('safe.settings.index'));
        $this->assertFalse($channel->fresh()->is_active);

        $this->actingAs($admin)
            ->post(route('safe.settings.qr.regenerate', $channel))
            ->assertRedirect(route('safe.settings.index'));
        $this->assertNotSame($oldToken, $channel->fresh()->token);

        // 7. Delete PIC
        $this->actingAs($admin)
            ->delete(route('safe.settings.pics.destroy', $pic))
            ->assertRedirect(route('safe.settings.index'));
        $this->assertNull(SafeDivisionPic::find($pic->id));
    }

    public function test_main_pic_can_only_manage_case_coordinators_and_qr_in_own_branch_and_division(): void
    {
        $branches = Branch::where('is_active', true)->take(2)->get();
        $orgs = Organization::take(2)->get();
        $this->assertGreaterThanOrEqual(2, $branches->count());
        $this->assertGreaterThanOrEqual(2, $orgs->count());

        $branchA = $branches[0];
        $branchB = $branches[1];
        $orgA = $orgs[0];
        $orgB = $orgs[1];

        $mainPic = $this->createTestUser('safe_main_pic_' . uniqid() . '@example.test');
        $candidateCoord = $this->createTestUser('safe_coord_' . uniqid() . '@example.test');

        /** @var SafeReportingService $service */
        $service = $this->app->make(SafeReportingService::class);

        $mainPicRow = $service->assignPic([
            'branch_id' => $branchA->id,
            'organization_id' => $orgA->id,
            'user_id' => $mainPic->id,
            'role_type' => SafeDivisionPic::ROLE_MAIN_PIC,
        ]);
        $this->cleanupPicIds[] = $mainPicRow->id;

        // 1. Main PIC can open settings page and sees PIC Matrix
        $this->actingAs($mainPic)
            ->get(route('safe.settings.index'))
            ->assertOk()
            ->assertSee('Safeguarding Team PIC Matrix');

        // 2. Main PIC CAN assign Case Coordinator in own branch + division
        $this->actingAs($mainPic)
            ->post(route('safe.settings.pics.store'), [
                'branch_id' => $branchA->id,
                'organization_id' => $orgA->id,
                'user_id' => $candidateCoord->id,
                'role_type' => SafeDivisionPic::ROLE_CASE_COORDINATOR,
                'notify_email' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect(route('safe.settings.index'));

        $coordRow = SafeDivisionPic::where('user_id', $candidateCoord->id)->first();
        $this->assertNotNull($coordRow);
        $this->cleanupPicIds[] = $coordRow->id;

        // 3. Main PIC CANNOT assign in other branch, other division, cross-division, or non-coordinator role
        $this->actingAs($mainPic)
            ->post(route('safe.settings.pics.store'), [
                'branch_id' => $branchB->id,
                'organization_id' => $orgA->id,
                'user_id' => $candidateCoord->id,
                'role_type' => SafeDivisionPic::ROLE_CASE_COORDINATOR,
            ])
            ->assertStatus(403);

        $this->actingAs($mainPic)
            ->post(route('safe.settings.pics.store'), [
                'branch_id' => $branchA->id,
                'organization_id' => $orgB->id,
                'user_id' => $candidateCoord->id,
                'role_type' => SafeDivisionPic::ROLE_CASE_COORDINATOR,
            ])
            ->assertStatus(403);

        $this->actingAs($mainPic)
            ->post(route('safe.settings.pics.store'), [
                'branch_id' => $branchA->id,
                'organization_id' => null,
                'user_id' => $candidateCoord->id,
                'role_type' => SafeDivisionPic::ROLE_CASE_COORDINATOR,
            ])
            ->assertStatus(403);

        $this->actingAs($mainPic)
            ->post(route('safe.settings.pics.store'), [
                'branch_id' => $branchA->id,
                'organization_id' => $orgA->id,
                'user_id' => $candidateCoord->id,
                'role_type' => SafeDivisionPic::ROLE_ESCALATION,
            ])
            ->assertStatus(403);

        // Main PIC cannot update or delete own main_pic row either
        $this->actingAs($mainPic)
            ->delete(route('safe.settings.pics.destroy', $mainPicRow))
            ->assertStatus(403);

        // 4. Case Coordinator CAN access settings & create/manage QR in own branch/division, CANNOT manage PICs
        $qrLabel = 'Coord Corner ' . uniqid();
        $this->actingAs($candidateCoord)
            ->get(route('safe.settings.index'))
            ->assertOk()
            ->assertSee('QR Channels per Branch')
            ->assertDontSee('Safeguarding Team PIC Matrix');

        $this->actingAs($candidateCoord)
            ->post(route('safe.settings.qr.store'), [
                'branch_id' => $branchA->id,
                'organization_id' => $orgA->id,
                'location_label' => $qrLabel,
            ])
            ->assertRedirect(route('safe.settings.index'));

        $coordQr = SafeQrChannel::where('location_label', $qrLabel)->first();
        $this->assertNotNull($coordQr);
        $this->cleanupQrIds[] = $coordQr->id;

        // Coordinator cannot create QR for another branch
        $this->actingAs($candidateCoord)
            ->post(route('safe.settings.qr.store'), [
                'branch_id' => $branchB->id,
                'organization_id' => $orgA->id,
                'location_label' => 'Forbidden QR',
            ])
            ->assertStatus(403);

        // Coordinator cannot manage PICs
        $this->actingAs($candidateCoord)
            ->post(route('safe.settings.pics.store'), [
                'branch_id' => $branchA->id,
                'organization_id' => $orgA->id,
                'user_id' => $candidateCoord->id,
                'role_type' => SafeDivisionPic::ROLE_CASE_COORDINATOR,
            ])
            ->assertStatus(403);
    }

    public function test_admin_can_show_and_hide_divisions_on_public_form(): void
    {
        $admin = User::find(1);
        $mainPic = $this->createTestUser('safe_div_pic_' . uniqid() . '@example.test');
        $branches = Branch::where('is_active', true)->take(2)->get();
        $branchA = $branches[0];
        $branchB = $branches[1];
        $orgs = Organization::orderBy('id')->take(2)->get();

        /** @var SafeReportingService $service */
        $service = $this->app->make(SafeReportingService::class);
        $this->cleanupPicIds[] = $service->assignPic([
            'branch_id' => $branchA->id,
            'organization_id' => $orgs[0]->id,
            'user_id' => $mainPic->id,
            'role_type' => SafeDivisionPic::ROLE_MAIN_PIC,
        ])->id;

        $originalVisibility = SafeDivisionSetting::whereIn('branch_id', [$branchA->id, $branchB->id])
            ->get()
            ->mapWithKeys(fn ($row) => [$row->branch_id . ':' . $row->organization_id => $row->is_visible_on_public_form])
            ->all();

        try {
            // Non-admin PIC cannot change public form division visibility
            $this->actingAs($mainPic)
                ->post(route('safe.settings.divisions.update'), [
                    'branch_id' => $branchA->id,
                    'visible_organization_ids' => [$orgs[0]->id],
                ])
                ->assertStatus(403);

            // Admin configures Branch A to show only orgs[0], while Branch B shows both orgs[0] and orgs[1]
            $this->actingAs($admin)
                ->post(route('safe.settings.divisions.update'), [
                    'branch_id' => $branchA->id,
                    'visible_organization_ids' => [$orgs[0]->id],
                ])
                ->assertRedirect(route('safe.settings.index'));

            $this->actingAs($admin)
                ->post(route('safe.settings.divisions.update'), [
                    'branch_id' => $branchB->id,
                    'visible_organization_ids' => [$orgs[0]->id, $orgs[1]->id],
                ])
                ->assertRedirect(route('safe.settings.index'));

            $visibleBranchA = $service->getPublicVisibleOrganizations($branchA->id);
            $this->assertTrue($visibleBranchA->contains('id', $orgs[0]->id));
            $this->assertFalse($visibleBranchA->contains('id', $orgs[1]->id));

            $visibleBranchB = $service->getPublicVisibleOrganizations($branchB->id);
            $this->assertTrue($visibleBranchB->contains('id', $orgs[0]->id));
            $this->assertTrue($visibleBranchB->contains('id', $orgs[1]->id));

            // QR for Branch A renders only orgs[0]
            $qrBranchA = $service->createQrChannel([
                'branch_id' => $branchA->id,
                'location_label' => 'Branch A Visibility Test',
            ]);
            $this->cleanupQrIds[] = $qrBranchA->id;

            $this->get(route('safe.public.qr-report', $qrBranchA->token))
                ->assertOk()
                ->assertSee($orgs[0]->name)
                ->assertDontSee('for="org_' . $orgs[1]->id . '"', false);
        } finally {
            foreach ($originalVisibility as $key => $isVisible) {
                [$bId, $oId] = explode(':', $key);
                SafeDivisionSetting::where('branch_id', (int) $bId)
                    ->where('organization_id', (int) $oId)
                    ->update(['is_visible_on_public_form' => $isVisible]);
            }
        }
    }

    private function createTestUser(string $email): User
    {
        $user = User::create([
            'name' => 'SAFE Test User',
            'email' => $email,
            'password' => Hash::make('password123'),
        ]);
        $this->cleanupUserIds[] = $user->id;

        return $user;
    }
}
