<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Organization;
use App\Models\SafeDivisionPic;
use App\Models\SafeInvestigationRecord;
use App\Models\SafeReport;
use App\Models\User;
use App\Services\SafeReportingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SafePhase3Test extends TestCase
{
    private array $cleanupReportIds = [];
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

    public function test_strict_access_isolation_across_branches_and_divisions(): void
    {
        Mail::fake();

        $branches = Branch::where('is_active', true)->take(2)->get();
        $orgs = Organization::take(2)->get();
        $this->assertGreaterThanOrEqual(2, $branches->count());
        $this->assertGreaterThanOrEqual(2, $orgs->count());

        $branchA = $branches[0];
        $branchB = $branches[1];
        $orgA = $orgs[0];
        $orgB = $orgs[1];

        $regularUser = $this->createTestUser('safe_p3_reg_' . uniqid() . '@example.test');
        $picA = $this->createTestUser('safe_p3_pica_' . uniqid() . '@example.test');
        $picB = $this->createTestUser('safe_p3_picb_' . uniqid() . '@example.test');
        $escalationPic = $this->createTestUser('safe_p3_esc_' . uniqid() . '@example.test');

        /** @var SafeReportingService $service */
        $service = $this->app->make(SafeReportingService::class);

        $this->cleanupPicIds[] = $service->assignPic([
            'branch_id' => $branchA->id,
            'organization_id' => $orgA->id,
            'user_id' => $picA->id,
            'role_type' => SafeDivisionPic::ROLE_CASE_COORDINATOR,
        ])->id;

        $this->cleanupPicIds[] = $service->assignPic([
            'branch_id' => $branchB->id,
            'organization_id' => $orgB->id,
            'user_id' => $picB->id,
            'role_type' => SafeDivisionPic::ROLE_CASE_COORDINATOR,
        ])->id;

        $this->cleanupPicIds[] = $service->assignPic([
            'branch_id' => $branchA->id,
            'organization_id' => null,
            'user_id' => $escalationPic->id,
            'role_type' => SafeDivisionPic::ROLE_ESCALATION,
        ])->id;

        $driveUrl = 'https://drive.google.com/file/d/safe_p3_evidence_123/view';
        $result = $service->submitPublicReport([
            'branch_id' => $branchA->id,
            'organization_id' => $orgA->id,
            'is_anonymous' => true,
            'reporter_status' => 'student',
            'incident_at' => now()->subHours(2)->format('Y-m-d H:i:s'),
            'location_type' => 'classroom',
            'impacted_initial' => 'R.S.',
            'reported_name' => 'Terlapor A',
            'reported_type' => 'student',
            'chronology' => 'Kronologi kasus rahasia di Cabang A Divisi A.',
        ], [$driveUrl]);

        /** @var SafeReport $reportA */
        $reportA = $result['report'];
        $this->cleanupReportIds[] = $reportA->id;
        $evidenceRecord = $reportA->evidences->first();

        // Regular user cannot access SAFE module
        $this->actingAs($regularUser)->get(route('safe.dashboard'))->assertStatus(403);
        $this->actingAs($regularUser)->get(route('safe.cases.index'))->assertStatus(403);
        $this->actingAs($regularUser)->get(route('safe.cases.show', $reportA))->assertStatus(403);

        // PIC from Branch B / Org B cannot access Branch A / Org A case or open evidence link
        $this->actingAs($picB)->get(route('safe.cases.show', $reportA))->assertStatus(403);
        $this->actingAs($picB)->get(route('safe.cases.evidences.download', [$reportA, $evidenceRecord]))->assertStatus(403);
        $this->actingAs($picB)->get(route('safe.cases.index'))->assertOk()->assertDontSee($reportA->ticket_code);

        // PIC A can view case, open Drive evidence link, and audit logs record both actions
        $this->actingAs($picA)->get(route('safe.cases.index'))->assertOk()->assertSee($reportA->ticket_code);
        $this->actingAs($picA)->get(route('safe.cases.show', $reportA))->assertOk()->assertSee($reportA->ticket_code);
        $this->actingAs($picA)->get(route('safe.cases.evidences.download', [$reportA, $evidenceRecord]))->assertRedirect($driveUrl);

        $this->assertDatabaseHas('safe_case_logs', [
            'safe_report_id' => $reportA->id,
            'user_id' => $picA->id,
            'action' => 'viewed_case',
        ]);
        $this->assertDatabaseHas('safe_case_logs', [
            'safe_report_id' => $reportA->id,
            'user_id' => $picA->id,
            'action' => 'downloaded_evidence',
        ]);

        // Escalation PIC can also access
        $this->actingAs($escalationPic)->get(route('safe.cases.show', $reportA))->assertOk();
    }

    public function test_full_six_stage_sop_workflow_and_bap_printing(): void
    {
        Mail::fake();

        $branch = Branch::where('is_active', true)->firstOrFail();
        $org = Organization::firstOrFail();
        $pic = $this->createTestUser('safe_p3_flow_' . uniqid() . '@example.test');

        /** @var SafeReportingService $service */
        $service = $this->app->make(SafeReportingService::class);

        $this->cleanupPicIds[] = $service->assignPic([
            'branch_id' => $branch->id,
            'organization_id' => $org->id,
            'user_id' => $pic->id,
            'role_type' => SafeDivisionPic::ROLE_MAIN_PIC,
        ])->id;

        $result = $service->submitPublicReport([
            'branch_id' => $branch->id,
            'organization_id' => $org->id,
            'is_anonymous' => true,
            'reporter_status' => 'student',
            'incident_at' => now()->subHours(3)->format('Y-m-d H:i:s'),
            'location_type' => 'digital_space',
            'location_detail' => 'Grup Kelas WA',
            'impacted_initial' => 'D.A.',
            'reported_name' => 'Siswa X',
            'reported_type' => 'student',
            'chronology' => 'Perundungan verbal berulang di grup chat.',
        ]);

        /** @var SafeReport $report */
        $report = $result['report'];
        $plainPin = $result['plain_pin'];
        $this->cleanupReportIds[] = $report->id;

        // Stage 1: Acknowledge
        $this->actingAs($pic)
            ->post(route('safe.cases.acknowledge', $report))
            ->assertRedirect(route('safe.cases.show', $report));
        $this->assertSame('acknowledged', $report->fresh()->status);
        $this->assertSame($pic->id, $report->fresh()->acknowledged_by);

        // Stage 2: Classify
        $this->actingAs($pic)
            ->post(route('safe.cases.classify', $report), [
                'violation_form' => 'bullying',
                'severity_level' => 'moderate',
                'handling_track' => 'internal_collaborative',
            ])
            ->assertRedirect(route('safe.cases.show', $report));
        $this->assertSame('investigating', $report->fresh()->status);
        $this->assertSame(3, $report->fresh()->current_stage);

        // Stage 3: Create BAP (Lampiran 2) & Print BAP + Print Lampiran 1
        $this->actingAs($pic)
            ->post(route('safe.cases.bap.store', $report), [
                'investigated_at' => now()->format('Y-m-d\TH:i'),
                'room' => 'Ruang Konseling Kaca',
                'investigator_1_name' => $pic->name . ' (Kepala Sekolah)',
                'investigator_2_name' => 'Guru BK',
                'subject_initial' => 'D.A.',
                'subject_role' => 'impacted',
                'subject_class_or_position' => 'Grade 8A',
                'companion_name' => 'Ibu D.A.',
                'companion_relation' => 'Orang Tua',
                'q1_whereabouts' => 'Di rumah saat pesan grup masuk.',
                'q2_actions' => 'Menerima ejekan berulang dari terlapor.',
                'q3_witnesses' => 'Teman sekelas di grup.',
            ])
            ->assertRedirect(route('safe.cases.show', $report));

        $bap = SafeInvestigationRecord::where('safe_report_id', $report->id)->first();
        $this->assertNotNull($bap);

        $this->actingAs($pic)
            ->get(route('safe.cases.bap.print', [$report, $bap]))
            ->assertOk()
            ->assertSee('OFFICIAL INVESTIGATION REPORT (OIR / BAP)')
            ->assertSee('Ruang Konseling Kaca')
            ->assertSee('D.A.');

        $this->actingAs($pic)
            ->get(route('safe.cases.print', $report))
            ->assertOk()
            ->assertSee('REPORTING FORM OF ALLEGED CHILD PROTECTION VIOLATION');

        // Stage 4: Decision & Sanction
        $this->actingAs($pic)
            ->post(route('safe.cases.decide', $report), [
                'sanction_type' => 'Teguran tertulis dan konseling wajib',
                'decision_summary' => 'Pembinaan terstruktur dan mediasi dengan orang tua.',
            ])
            ->assertRedirect(route('safe.cases.show', $report));
        $this->assertSame('decided', $report->fresh()->status);
        $this->assertSame(4, $report->fresh()->current_stage);

        // Stage 5 & 6: Recovery -> Monitoring -> Closed
        $this->actingAs($pic)
            ->post(route('safe.cases.stage-log', $report), [
                'target_status' => 'recovering',
                'notes' => 'Pendampingan psikologis bulan ke-1 berjalan baik.',
            ])
            ->assertRedirect(route('safe.cases.show', $report));
        $this->assertSame(5, $report->fresh()->current_stage);

        $this->actingAs($pic)
            ->post(route('safe.cases.stage-log', $report), [
                'target_status' => 'closed',
                'notes' => 'Evaluasi 6 bulan selesai, tidak ada balas dendam.',
            ])
            ->assertRedirect(route('safe.cases.show', $report));
        $this->assertSame('closed', $report->fresh()->status);
        $this->assertNotNull($report->fresh()->closed_at);

        // Two-way messaging & internal note privacy
        $this->actingAs($pic)
            ->post(route('safe.cases.reply', $report), [
                'message' => 'Kasus telah selesai ditindaklanjuti dan dalam pemantauan.',
                'is_internal_note' => '0',
            ])
            ->assertRedirect(route('safe.cases.show', $report));

        $this->actingAs($pic)
            ->post(route('safe.cases.reply', $report), [
                'message' => 'INTERNAL-ONLY-NOTE-DO-NOT-SHOW',
                'is_internal_note' => '1',
            ])
            ->assertRedirect(route('safe.cases.show', $report));

        $this->post(route('safe.public.track.lookup'), [
            'ticket_code' => $report->ticket_code,
            'pin' => $plainPin,
        ])->assertOk()
            ->assertSee('Kasus telah selesai ditindaklanjuti dan dalam pemantauan.')
            ->assertDontSee('INTERNAL-ONLY-NOTE-DO-NOT-SHOW');

        // Dashboard renders aggregate summary
        $this->actingAs($pic)
            ->get(route('safe.dashboard'))
            ->assertOk()
            ->assertSee('MHIS S.A.F.E. Dashboard')
            ->assertSee($report->ticket_code);
    }

    public function test_pics_from_either_involved_division_can_access_cross_division_case(): void
    {
        Mail::fake();

        $branch = Branch::where('is_active', true)->firstOrFail();
        $orgs = Organization::take(3)->get();
        $this->assertGreaterThanOrEqual(3, $orgs->count());

        $picDiv1 = $this->createTestUser('safe_p3_cross1_' . uniqid() . '@example.test');
        $picDiv2 = $this->createTestUser('safe_p3_cross2_' . uniqid() . '@example.test');
        $picDiv3 = $this->createTestUser('safe_p3_cross3_' . uniqid() . '@example.test');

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

        $result = $service->submitPublicReport([
            'branch_id' => $branch->id,
            'organization_ids' => [$orgs[0]->id, $orgs[1]->id],
            'is_anonymous' => true,
            'reporter_status' => 'student',
            'incident_at' => now()->subHour()->format('Y-m-d H:i:s'),
            'location_type' => 'hallway',
            'impacted_initial' => 'A.B.',
            'reported_name' => 'Student Cross',
            'reported_type' => 'student',
            'chronology' => 'Cross-division incident between two units.',
        ]);

        /** @var SafeReport $report */
        $report = $result['report'];
        $this->cleanupReportIds[] = $report->id;

        $this->actingAs($picDiv1)->get(route('safe.cases.show', $report))->assertOk();
        $this->actingAs($picDiv2)->get(route('safe.cases.show', $report))->assertOk();
        $this->actingAs($picDiv3)->get(route('safe.cases.show', $report))->assertStatus(403);
    }

    private function createTestUser(string $email): User
    {
        $user = User::create([
            'name' => 'SAFE P3 Test User',
            'email' => $email,
            'password' => Hash::make('password123'),
        ]);
        $this->cleanupUserIds[] = $user->id;

        return $user;
    }
}
