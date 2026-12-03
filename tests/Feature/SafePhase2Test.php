<?php

namespace Tests\Feature;

use App\Mail\SafeReportSubmittedMail;
use App\Models\Branch;
use App\Models\Organization;
use App\Models\SafeCaseMessage;
use App\Models\SafeDivisionPic;
use App\Models\SafeQrChannel;
use App\Models\SafeReport;
use App\Models\User;
use App\Services\SafeReportingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SafePhase2Test extends TestCase
{
    private array $cleanupReportIds = [];
    private array $cleanupQrIds = [];
    private array $cleanupPicIds = [];
    private array $cleanupUserIds = [];

    protected function tearDown(): void
    {
        if (!empty($this->cleanupReportIds)) {
            foreach ($this->cleanupReportIds as $reportId) {
                Storage::disk('local')->deleteDirectory('private/safe_evidence/' . $reportId);
            }
            SafeReport::whereIn('id', $this->cleanupReportIds)->delete();
        }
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

    public function test_qr_token_route_and_inactive_qr_handling(): void
    {
        $branch = Branch::where('is_active', true)->firstOrFail();
        /** @var SafeReportingService $service */
        $service = $this->app->make(SafeReportingService::class);

        $channel = $service->createQrChannel([
            'branch_id' => $branch->id,
            'location_label' => 'Phase2 Lobby Corner',
        ]);
        $this->cleanupQrIds[] = $channel->id;

        $this->get(route('safe.public.qr-report', $channel->token))
            ->assertOk()
            ->assertSee($branch->name)
            ->assertSee('Phase2 Lobby Corner')
            ->assertDontSee('has_conflict_of_interest');

        $this->assertSame(1, $channel->fresh()->scan_count);

        $service->toggleQrChannel($channel);

        $this->get(route('safe.public.qr-report', $channel->token))
            ->assertStatus(404)
            ->assertSee('QR Link Unavailable');

        $this->get(route('safe.public.qr-report', 'nonexistent-token-xyz'))
            ->assertStatus(404);
    }

    public function test_anonymous_submission_with_evidence_routes_to_division_pic_and_redacts_email(): void
    {
        Mail::fake();

        $branches = Branch::where('is_active', true)->take(2)->get();
        $orgs = Organization::take(2)->get();
        $this->assertGreaterThanOrEqual(2, $branches->count());
        $this->assertGreaterThanOrEqual(2, $orgs->count());

        $targetBranch = $branches[0];
        $otherBranch = $branches[1];
        $targetOrg = $orgs[0];
        $otherOrg = $orgs[1];

        $picTarget = $this->createTestUser('safe_p2_target_' . uniqid() . '@example.test');
        $picOtherOrg = $this->createTestUser('safe_p2_other_org_' . uniqid() . '@example.test');
        $picOtherBranch = $this->createTestUser('safe_p2_other_branch_' . uniqid() . '@example.test');
        $picEscalation = $this->createTestUser('safe_p2_escalation_' . uniqid() . '@example.test');

        /** @var SafeReportingService $service */
        $service = $this->app->make(SafeReportingService::class);

        $this->cleanupPicIds[] = $service->assignPic([
            'branch_id' => $targetBranch->id,
            'organization_id' => $targetOrg->id,
            'user_id' => $picTarget->id,
            'role_type' => SafeDivisionPic::ROLE_CASE_COORDINATOR,
        ])->id;

        $this->cleanupPicIds[] = $service->assignPic([
            'branch_id' => $targetBranch->id,
            'organization_id' => $otherOrg->id,
            'user_id' => $picOtherOrg->id,
            'role_type' => SafeDivisionPic::ROLE_CASE_COORDINATOR,
        ])->id;

        $this->cleanupPicIds[] = $service->assignPic([
            'branch_id' => $otherBranch->id,
            'organization_id' => $targetOrg->id,
            'user_id' => $picOtherBranch->id,
            'role_type' => SafeDivisionPic::ROLE_CASE_COORDINATOR,
        ])->id;

        $this->cleanupPicIds[] = $service->assignPic([
            'branch_id' => $targetBranch->id,
            'organization_id' => null,
            'user_id' => $picEscalation->id,
            'role_type' => SafeDivisionPic::ROLE_ESCALATION,
        ])->id;

        $channel = $service->createQrChannel([
            'branch_id' => $targetBranch->id,
            'organization_id' => $targetOrg->id,
            'location_label' => 'Kantin Target',
        ]);
        $this->cleanupQrIds[] = $channel->id;

        $secretChronology = 'RAHASIA-KRONOLOGI-TIDAK-BOLEH-DI-EMAIL-' . uniqid();
        $driveUrl = 'https://drive.google.com/file/d/1AbCdEfGhIjKlMnOp/view?usp=sharing';

        // Reject non-Google Drive URL
        $this->post(route('safe.public.qr-report.store', $channel->token), [
            'is_anonymous' => '1',
            'reporter_status' => 'student',
            'incident_at' => now()->subHour()->format('Y-m-d\TH:i'),
            'location_type' => 'cafeteria',
            'impacted_initial' => 'M.N.',
            'reported_type' => 'student',
            'reported_name' => 'Student X',
            'chronology' => 'Validation check for non-Drive URL.',
            'evidence_links' => ['https://evil.example.com/file.exe'],
        ])->assertSessionHasErrors('evidence_links.0');

        $response = $this->post(route('safe.public.qr-report.store', $channel->token), [
            'is_anonymous' => '1',
            'reporter_status' => 'student',
            'reporter_name' => 'Harus Terhapus Karena Anonim',
            'reporter_contact' => '08123456789',
            'incident_at' => now()->subHour()->format('Y-m-d\TH:i'),
            'location_type' => 'cafeteria',
            'location_detail' => 'Dekat meja makan',
            'has_urgent_injury' => '0',
            'impacted_initial' => 'M.N.',
            'impacted_class' => 'Grade 7B',
            'reported_type' => 'staff',
            'reported_name' => 'Oknum Terlapor Test',
            'reported_detail' => 'Staf Lab',
            'witnesses' => ['Saksi A', ''],
            'chronology' => $secretChronology,
            'evidence_types' => ['document_notes'],
            'evidence_links' => [$driveUrl, ''],
        ]);

        $response->assertRedirect(route('safe.public.submitted'));

        $report = SafeReport::with('evidences')->where('qr_channel_id', $channel->id)->latest('id')->first();
        $this->assertNotNull($report);
        $this->cleanupReportIds[] = $report->id;

        // Verify strict anonymity
        $this->assertTrue($report->is_anonymous);
        $this->assertNull($report->reporter_name);
        $this->assertNull($report->reporter_contact);
        $this->assertTrue($report->has_conflict_of_interest);
        $this->assertSame(['Saksi A'], $report->witnesses);

        // Verify Google Drive evidence link stored
        $this->assertCount(1, $report->evidences);
        $evidence = $report->evidences->first();
        $this->assertSame('external', $evidence->disk);
        $this->assertSame($driveUrl, $evidence->evidence_url);

        // Verify routed emails: sent to target PIC + escalation PIC (because reported_type = staff), NOT to other org or branch
        Mail::assertSent(SafeReportSubmittedMail::class, fn ($mail) => $mail->hasTo($picTarget->email));
        Mail::assertSent(SafeReportSubmittedMail::class, fn ($mail) => $mail->hasTo($picEscalation->email));
        Mail::assertNotSent(SafeReportSubmittedMail::class, fn ($mail) => $mail->hasTo($picOtherOrg->email));
        Mail::assertNotSent(SafeReportSubmittedMail::class, fn ($mail) => $mail->hasTo($picOtherBranch->email));

        // Verify email body never leaks chronology or impacted/reported names
        Mail::assertSent(SafeReportSubmittedMail::class, function (SafeReportSubmittedMail $mail) use ($secretChronology) {
            $html = $mail->render();
            return str_contains($html, $mail->report->ticket_code)
                && !str_contains($html, $secretChronology)
                && !str_contains($html, 'Oknum Terlapor Test');
        });
    }

    public function test_anonymous_ticket_tracking_and_two_way_reply(): void
    {
        Mail::fake();

        $branch = Branch::where('is_active', true)->firstOrFail();
        $org = Organization::firstOrFail();

        /** @var SafeReportingService $service */
        $service = $this->app->make(SafeReportingService::class);
        $result = $service->submitPublicReport([
            'branch_id' => $branch->id,
            'organization_id' => $org->id,
            'is_anonymous' => true,
            'reporter_status' => 'parent',
            'incident_at' => now()->subDay()->format('Y-m-d H:i:s'),
            'location_type' => 'hallway',
            'impacted_initial' => 'K.L.',
            'reported_name' => 'Siswa Z',
            'reported_type' => 'student',
            'chronology' => 'Terjadi dorong-mendorong berulang di koridor lantai 2.',
        ]);

        /** @var SafeReport $report */
        $report = $result['report'];
        $plainPin = $result['plain_pin'];
        $this->cleanupReportIds[] = $report->id;

        // Add one public PIC message and one internal PIC note
        SafeCaseMessage::create([
            'safe_report_id' => $report->id,
            'sender_type' => 'pic',
            'user_id' => null,
            'is_internal_note' => false,
            'message' => 'Pesan resmi untuk pelapor.',
        ]);
        SafeCaseMessage::create([
            'safe_report_id' => $report->id,
            'sender_type' => 'pic',
            'user_id' => null,
            'is_internal_note' => true,
            'message' => 'CATATAN-INTERNAL-RAHASIA',
        ]);

        // Wrong PIN rejected
        $this->post(route('safe.public.track.lookup'), [
            'ticket_code' => $report->ticket_code,
            'pin' => '000000',
        ])->assertSessionHasErrors('pin');

        // Correct Ticket + PIN displays public message but hides internal note
        $this->post(route('safe.public.track.lookup'), [
            'ticket_code' => $report->ticket_code,
            'pin' => $plainPin,
        ])->assertOk()
            ->assertSee($report->ticket_code)
            ->assertSee('Pesan resmi untuk pelapor.')
            ->assertDontSee('CATATAN-INTERNAL-RAHASIA');

        // Reporter submits follow-up message
        $this->post(route('safe.public.track.reply'), [
            'ticket_code' => $report->ticket_code,
            'pin' => $plainPin,
            'message' => 'Kejadian terjadi lagi tadi pagi jam 08.00.',
        ])->assertOk()
            ->assertSee('Kejadian terjadi lagi tadi pagi jam 08.00.');

        $this->assertDatabaseHas('safe_case_messages', [
            'safe_report_id' => $report->id,
            'sender_type' => 'reporter',
            'is_internal_note' => false,
            'message' => 'Kejadian terjadi lagi tadi pagi jam 08.00.',
        ]);
    }

    public function test_cross_division_report_notifies_all_selected_division_pics(): void
    {
        Mail::fake();

        $branch = Branch::where('is_active', true)->firstOrFail();
        $orgs = Organization::take(3)->get();
        $this->assertGreaterThanOrEqual(3, $orgs->count());

        $picDiv1 = $this->createTestUser('safe_cross_div1_' . uniqid() . '@example.test');
        $picDiv2 = $this->createTestUser('safe_cross_div2_' . uniqid() . '@example.test');
        $picDiv3 = $this->createTestUser('safe_cross_div3_' . uniqid() . '@example.test');

        /** @var SafeReportingService $service */
        $service = $this->app->make(SafeReportingService::class);

        $this->cleanupPicIds[] = $service->assignPic([
            'branch_id' => $branch->id,
            'organization_id' => $orgs[0]->id,
            'user_id' => $picDiv1->id,
            'role_type' => SafeDivisionPic::ROLE_CASE_COORDINATOR,
        ])->id;
        $this->cleanupPicIds[] = $service->assignPic([
            'branch_id' => $branch->id,
            'organization_id' => $orgs[1]->id,
            'user_id' => $picDiv2->id,
            'role_type' => SafeDivisionPic::ROLE_CASE_COORDINATOR,
        ])->id;
        $this->cleanupPicIds[] = $service->assignPic([
            'branch_id' => $branch->id,
            'organization_id' => $orgs[2]->id,
            'user_id' => $picDiv3->id,
            'role_type' => SafeDivisionPic::ROLE_CASE_COORDINATOR,
        ])->id;

        $this->post(route('safe.public.report.store'), [
            'branch_id' => $branch->id,
            'organization_ids' => [$orgs[0]->id, $orgs[1]->id],
            'is_anonymous' => '1',
            'reporter_status' => 'student',
            'incident_at' => now()->subHour()->format('Y-m-d\TH:i'),
            'location_type' => 'sports_area',
            'impacted_initial' => 'X.Y.',
            'reported_name' => 'Student Cross',
            'reported_type' => 'student',
            'chronology' => 'Cross-division incident involving two school divisions.',
        ])->assertRedirect(route('safe.public.submitted'));

        $report = SafeReport::with('organizations')->latest('id')->first();
        $this->assertNotNull($report);
        $this->cleanupReportIds[] = $report->id;

        $this->assertCount(2, $report->organizations);
        $this->assertStringContainsString($orgs[0]->name, $report->divisionLabels());
        $this->assertStringContainsString($orgs[1]->name, $report->divisionLabels());

        Mail::assertSent(SafeReportSubmittedMail::class, fn ($mail) => $mail->hasTo($picDiv1->email));
        Mail::assertSent(SafeReportSubmittedMail::class, fn ($mail) => $mail->hasTo($picDiv2->email));
        Mail::assertNotSent(SafeReportSubmittedMail::class, fn ($mail) => $mail->hasTo($picDiv3->email));
    }

    private function createTestUser(string $email): User
    {
        $user = User::create([
            'name' => 'SAFE P2 Test User',
            'email' => $email,
            'password' => Hash::make('password123'),
        ]);
        $this->cleanupUserIds[] = $user->id;

        return $user;
    }
}
