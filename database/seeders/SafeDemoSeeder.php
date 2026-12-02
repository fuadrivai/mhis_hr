<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Organization;
use App\Models\SafeCaseLog;
use App\Models\SafeCaseMessage;
use App\Models\SafeDivisionPic;
use App\Models\SafeInvestigationRecord;
use App\Models\SafeQrChannel;
use App\Models\SafeReport;
use App\Models\SafeReportEvidence;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SafeDemoSeeder extends Seeder
{
    public function run(): void
    {
        $bangka = Branch::find(1) ?? Branch::where('is_active', true)->firstOrFail();
        $bintaro = Branch::find(2) ?? $bangka;
        $headOffice = Branch::find(3) ?? $bintaro;
        $semarang = Branch::find(4) ?? $bintaro;

        $juniorHigh = Organization::find(1) ?? Organization::firstOrFail();
        $primary = Organization::find(2) ?? $juniorHigh;
        $kindergarten = Organization::find(3) ?? $juniorHigh;
        $preschool = Organization::find(5) ?? $juniorHigh;
        $secondary = Organization::find(6) ?? $juniorHigh;

        $adminUser = User::find(1) ?? User::firstOrFail();
        $salludin = User::find(2) ?? $adminUser;
        $rollando = User::find(128) ?? $adminUser;
        $nadya = User::find(130) ?? $adminUser;
        $dea = User::find(131) ?? $adminUser;
        $imelda = User::find(224) ?? $adminUser;

        // 1. Demo QR Channels per Branch
        $qrChannels = [
            [
                'code' => 'QR-BAN-DEMO1',
                'branch_id' => $bangka->id,
                'organization_id' => null,
                'location_label' => 'S.A.F.E. Corner Main Lobby (Bangka)',
                'description' => 'Demo QR poster at Bangka main entrance',
            ],
            [
                'code' => 'QR-BIN-DEMO1',
                'branch_id' => $bintaro->id,
                'organization_id' => $secondary->id,
                'location_label' => 'S.A.F.E. Corner Secondary Hallway (Bintaro)',
                'description' => 'Demo QR poster for Bintaro Secondary',
            ],
            [
                'code' => 'QR-SEM-DEMO1',
                'branch_id' => $semarang->id,
                'organization_id' => null,
                'location_label' => 'S.A.F.E. Corner Library (Semarang)',
                'description' => 'Demo QR poster at Semarang library',
            ],
        ];

        $seededChannels = [];
        foreach ($qrChannels as $qrData) {
            $seededChannels[$qrData['code']] = SafeQrChannel::firstOrCreate(
                ['code' => $qrData['code']],
                [
                    'branch_id' => $qrData['branch_id'],
                    'organization_id' => $qrData['organization_id'],
                    'token' => Str::random(32),
                    'location_label' => $qrData['location_label'],
                    'description' => $qrData['description'],
                    'is_active' => true,
                    'created_by' => $adminUser->id,
                ]
            );
        }

        // 2. Demo PIC Matrix
        $picAssignments = [
            [$headOffice->id, null, $imelda->id, SafeDivisionPic::ROLE_ESCALATION],
            [$headOffice->id, null, $salludin->id, SafeDivisionPic::ROLE_ESCALATION],
            [$bintaro->id, $primary->id, $dea->id, SafeDivisionPic::ROLE_MAIN_PIC],
            [$bintaro->id, $secondary->id, $nadya->id, SafeDivisionPic::ROLE_CASE_COORDINATOR],
            [$bangka->id, $kindergarten->id, $rollando->id, SafeDivisionPic::ROLE_MAIN_PIC],
            [$semarang->id, $juniorHigh->id, $adminUser->id, SafeDivisionPic::ROLE_CASE_COORDINATOR],
        ];

        foreach ($picAssignments as [$branchId, $orgId, $userId, $roleType]) {
            SafeDivisionPic::updateOrCreate(
                [
                    'branch_id' => $branchId,
                    'organization_id' => $orgId,
                    'user_id' => $userId,
                    'role_type' => $roleType,
                ],
                [
                    'notify_email' => true,
                    'is_active' => true,
                ]
            );
        }

        $demoPinHash = Hash::make('123456');

        // 3. Demo Cases covering ALL 6 SOP Stages + Closed
        $cases = [
            // Stage 1: Submitted (Urgent + 24h SLA Breached)
            [
                'ticket_code' => 'SAFE-DEMO-STG1',
                'branch_id' => $bintaro->id,
                'organization_ids' => [$primary->id],
                'qr_channel_id' => $seededChannels['QR-BIN-DEMO1']->id,
                'is_anonymous' => true,
                'reporter_status' => 'student',
                'reporter_name' => null,
                'reporter_contact' => null,
                'incident_at' => now()->subHours(32),
                'location_type' => 'sports_area',
                'location_detail' => 'Outdoor Basketball Court',
                'has_urgent_injury' => true,
                'impacted_initial' => 'A.R.',
                'impacted_class' => 'Grade 5A',
                'reported_name' => 'Student K.M.',
                'reported_type' => 'student',
                'reported_detail' => 'Grade 6B',
                'witnesses' => ['Student B.S.', 'Coach Dani'],
                'has_conflict_of_interest' => false,
                'chronology' => 'During PE break, Student K.M. pushed A.R. near the court bench causing a bruised elbow and knee scrape.',
                'evidence_types' => ['photo_video'],
                'evidence_links' => ['https://drive.google.com/file/d/demo_stage1_photo_evidence/view'],
                'current_stage' => 1,
                'status' => 'submitted',
                'created_at' => now()->subHours(30),
                'logs' => [
                    ['action' => 'report_submitted', 'user_id' => null, 'notes' => 'Report submitted anonymously via S.A.F.E. form (Urgent Flag).'],
                ],
            ],

            // Stage 2: Acknowledged (Pending Classification)
            [
                'ticket_code' => 'SAFE-DEMO-STG2',
                'branch_id' => $bangka->id,
                'organization_ids' => [$kindergarten->id],
                'qr_channel_id' => $seededChannels['QR-BAN-DEMO1']->id,
                'is_anonymous' => false,
                'reporter_status' => 'parent',
                'reporter_name' => 'Mrs. Ratna Wijaya',
                'reporter_contact' => 'ratna.wijaya@example.test',
                'incident_at' => now()->subDays(2),
                'location_type' => 'cafeteria',
                'location_detail' => 'Lunch Area Table 3',
                'has_urgent_injury' => false,
                'impacted_initial' => 'N.W.',
                'impacted_class' => 'KG B',
                'reported_name' => 'Classmate R.T.',
                'reported_type' => 'student',
                'reported_detail' => 'KG B',
                'witnesses' => ['Ms. Siti (Assistant)'],
                'has_conflict_of_interest' => false,
                'chronology' => 'My child came home upset saying another student repeatedly took their lunch box and mocked them in front of classmates.',
                'evidence_types' => ['no_physical_evidence'],
                'current_stage' => 2,
                'status' => 'acknowledged',
                'acknowledged_by' => $salludin->id,
                'acknowledged_at' => now()->subHours(14),
                'created_at' => now()->subDays(2),
                'messages' => [
                    ['sender_type' => 'pic', 'user_id' => $salludin->id, 'is_internal_note' => false, 'message' => 'Thank you Mrs. Ratna. We have received your report and our Counselor will speak with N.W. gently tomorrow morning.'],
                    ['sender_type' => 'reporter', 'user_id' => null, 'is_internal_note' => false, 'message' => 'Thank you for the quick response. Please keep us updated after the session.'],
                ],
                'logs' => [
                    ['action' => 'report_submitted', 'user_id' => null, 'notes' => 'Report submitted by parent.'],
                    ['action' => 'acknowledged', 'user_id' => $salludin->id, 'notes' => 'Report acknowledged by Safeguarding Team (Phase 1).'],
                ],
            ],

            // Stage 3: Investigating + Cross-Division + Conflict of Interest + BAP (OIR)
            [
                'ticket_code' => 'SAFE-DEMO-STG3',
                'branch_id' => $bintaro->id,
                'organization_ids' => [$primary->id, $secondary->id],
                'qr_channel_id' => $seededChannels['QR-BIN-DEMO1']->id,
                'is_anonymous' => true,
                'reporter_status' => 'staff',
                'reporter_name' => null,
                'reporter_contact' => null,
                'incident_at' => now()->subDays(5),
                'location_type' => 'hallway',
                'location_detail' => '2nd Floor Connecting Corridor',
                'has_urgent_injury' => false,
                'impacted_initial' => 'F.H.',
                'impacted_class' => 'Grade 6A',
                'reported_name' => 'Mr. R.S. (Staff)',
                'reported_type' => 'staff',
                'reported_detail' => 'After-School Club Coach',
                'witnesses' => ['Student L.P. (Secondary)', 'Security Post B'],
                'has_conflict_of_interest' => true,
                'chronology' => 'Observed staff member yelling loudly and using demeaning labels ("lazy", "useless") toward a Primary student and a Secondary student helper during transition.',
                'evidence_types' => ['chat_screenshot', 'document_notes'],
                'evidence_links' => [
                    'https://drive.google.com/file/d/demo_stage3_cctv_timestamp_note/view',
                    'https://docs.google.com/document/d/demo_stage3_witness_statement/edit',
                ],
                'violation_form' => 'verbal_emotional',
                'severity_level' => 'moderate',
                'handling_track' => 'internal_collaborative',
                'current_stage' => 3,
                'status' => 'investigating',
                'acknowledged_by' => $imelda->id,
                'acknowledged_at' => now()->subDays(4),
                'created_at' => now()->subDays(5),
                'baps' => [
                    [
                        'investigated_at' => now()->subDays(3),
                        'room' => 'Counseling Room A (Transparent Glass)',
                        'investigator_1_name' => 'Imelda Triana (Chief of Secretariat)',
                        'investigator_2_name' => 'Nadya Diva (Counselor)',
                        'subject_initial' => 'F.H.',
                        'subject_role' => 'impacted',
                        'subject_class_or_position' => 'Grade 6A',
                        'companion_name' => 'Parent of F.H.',
                        'companion_relation' => 'Mother',
                        'q1_whereabouts' => 'Walking through the 2nd floor corridor heading to club room.',
                        'q2_actions' => 'Reported party yelled loudly in front of passing students and used negative labels.',
                        'q3_witnesses' => 'Student L.P. from Grade 8 and Security Guard near stairwell.',
                    ],
                    [
                        'investigated_at' => now()->subDays(2),
                        'room' => 'Meeting Room 2 (Door Open)',
                        'investigator_1_name' => 'Imelda Triana (Chief of Secretariat)',
                        'investigator_2_name' => 'Salludin Gozali (Escalation PIC)',
                        'subject_initial' => 'L.P.',
                        'subject_role' => 'witness',
                        'subject_class_or_position' => 'Grade 8C (Secondary)',
                        'companion_name' => 'Ms. Nadya',
                        'companion_relation' => 'School Counselor',
                        'q1_whereabouts' => 'Standing 4 meters away organizing club equipment.',
                        'q2_actions' => 'Heard the yelling clearly and saw F.H. looking visibly shaken.',
                        'q3_witnesses' => 'Security officer at East Stairwell.',
                    ],
                ],
                'messages' => [
                    ['sender_type' => 'pic', 'user_id' => $imelda->id, 'is_internal_note' => false, 'message' => 'Your report has been escalated to Secretariat. Separate interviews with the impacted student and witnesses are underway.'],
                    ['sender_type' => 'pic', 'user_id' => $salludin->id, 'is_internal_note' => true, 'message' => 'Internal Note: Staff member scheduled for separate OIR interview tomorrow at 10:00 AM.'],
                ],
                'logs' => [
                    ['action' => 'report_submitted', 'user_id' => null, 'notes' => 'Cross-division staff report submitted anonymously (Auto-escalated).'],
                    ['action' => 'acknowledged', 'user_id' => $imelda->id, 'notes' => 'Acknowledged within 24h SLA.'],
                    ['action' => 'classified', 'user_id' => $imelda->id, 'notes' => 'Classified as Verbal/Emotional Violence (Moderate) - Internal Collaborative.'],
                    ['action' => 'bap_created', 'user_id' => $imelda->id, 'notes' => 'Separate OIR/BAP records completed for Impacted & Witness.'],
                ],
            ],

            // Stage 4: Decided (Decision & Sanctions)
            [
                'ticket_code' => 'SAFE-DEMO-STG4',
                'branch_id' => $semarang->id,
                'organization_ids' => [$juniorHigh->id],
                'qr_channel_id' => $seededChannels['QR-SEM-DEMO1']->id,
                'is_anonymous' => true,
                'reporter_status' => 'student',
                'reporter_name' => null,
                'reporter_contact' => null,
                'incident_at' => now()->subDays(12),
                'location_type' => 'digital_space',
                'location_detail' => 'Grade 8 Unofficial Class Group Chat',
                'has_urgent_injury' => false,
                'impacted_initial' => 'D.P.',
                'impacted_class' => 'Grade 8B',
                'reported_name' => 'Student V.N. & Group',
                'reported_type' => 'student',
                'reported_detail' => 'Grade 8B',
                'witnesses' => ['Student T.A.'],
                'has_conflict_of_interest' => false,
                'chronology' => 'Repeated social exclusion and mocking memes shared in the chat group over 2 weeks targeting D.P.',
                'evidence_types' => ['chat_screenshot'],
                'evidence_links' => ['https://drive.google.com/drive/folders/demo_stage4_chat_screenshots'],
                'violation_form' => 'bullying',
                'severity_level' => 'moderate',
                'handling_track' => 'internal_collaborative',
                'current_stage' => 4,
                'status' => 'decided',
                'acknowledged_by' => $adminUser->id,
                'acknowledged_at' => now()->subDays(11),
                'sanction_type' => 'Written reprimand, mandatory counseling (4 sessions), & parent conference',
                'decision_summary' => 'Following separate OIR interviews and screenshot verification, the Safeguarding Team issued a formal written warning, required 4 counseling sessions on digital civility, and held a restorative parent meeting.',
                'created_at' => now()->subDays(12),
                'baps' => [
                    [
                        'investigated_at' => now()->subDays(8),
                        'room' => 'Semarang Counselor Office',
                        'investigator_1_name' => 'Principal Semarang',
                        'investigator_2_name' => 'School Counselor',
                        'subject_initial' => 'D.P.',
                        'subject_role' => 'impacted',
                        'subject_class_or_position' => 'Grade 8B',
                        'companion_name' => 'Father of D.P.',
                        'companion_relation' => 'Parent',
                        'q1_whereabouts' => 'At home when chat messages were posted.',
                        'q2_actions' => 'Received repeated mocking memes and was removed from study group chat.',
                        'q3_witnesses' => 'Student T.A. who forwarded the screenshots.',
                    ],
                ],
                'logs' => [
                    ['action' => 'report_submitted', 'user_id' => null, 'notes' => 'Cyberbullying report submitted.'],
                    ['action' => 'acknowledged', 'user_id' => $adminUser->id, 'notes' => 'Acknowledged Day 1.'],
                    ['action' => 'classified', 'user_id' => $adminUser->id, 'notes' => 'Bullying | Moderate | Internal Collaborative.'],
                    ['action' => 'decided', 'user_id' => $adminUser->id, 'notes' => 'Phase 4 Decision & Sanctions finalized.'],
                ],
            ],

            // Stage 5: Recovering (1-3 Months Recovery & Reintegration)
            [
                'ticket_code' => 'SAFE-DEMO-STG5',
                'branch_id' => $bintaro->id,
                'organization_ids' => [$secondary->id],
                'qr_channel_id' => $seededChannels['QR-BIN-DEMO1']->id,
                'is_anonymous' => false,
                'reporter_status' => 'student',
                'reporter_name' => 'Alya Zahra',
                'reporter_contact' => 'alya.z@student.mutiaraharapan.sch.id',
                'incident_at' => now()->subDays(35),
                'location_type' => 'classroom',
                'location_detail' => 'Room S-204',
                'has_urgent_injury' => false,
                'impacted_initial' => 'A.Z.',
                'impacted_class' => 'Grade 10A',
                'reported_name' => 'Group Leader M.R.',
                'reported_type' => 'student',
                'reported_detail' => 'Grade 10A',
                'witnesses' => ['Class Rep Z.N.'],
                'has_conflict_of_interest' => false,
                'chronology' => 'Student was deliberately excluded from group project roles based on personal background.',
                'evidence_types' => ['document_notes'],
                'violation_form' => 'discrimination',
                'severity_level' => 'minor',
                'handling_track' => 'internal_collaborative',
                'current_stage' => 5,
                'status' => 'recovering',
                'acknowledged_by' => $nadya->id,
                'acknowledged_at' => now()->subDays(34),
                'sanction_type' => 'Verbal reprimand & structured inclusive class agreement review',
                'decision_summary' => 'Facilitated restorative class discussion, updated Class Agreement on inclusivity, and initiated 1-month emotional support check-ins.',
                'created_at' => now()->subDays(35),
                'logs' => [
                    ['action' => 'report_submitted', 'user_id' => null, 'notes' => 'Report received.'],
                    ['action' => 'decided', 'user_id' => $nadya->id, 'notes' => 'Verbal reprimand & class agreement refresh completed.'],
                    ['action' => 'recovery_logged', 'user_id' => $nadya->id, 'notes' => 'Month 1 recovery session: student feels comfortable and reintegrated into study group.'],
                ],
            ],

            // Stage 6: Monitoring (6 Months Monitoring + External Referral)
            [
                'ticket_code' => 'SAFE-DEMO-STG6',
                'branch_id' => $bangka->id,
                'organization_ids' => [$secondary->id],
                'qr_channel_id' => $seededChannels['QR-BAN-DEMO1']->id,
                'is_anonymous' => false,
                'reporter_status' => 'staff',
                'reporter_name' => 'Homeroom Teacher B',
                'reporter_contact' => 'teacher.b@mutiaraharapan.sch.id',
                'incident_at' => now()->subDays(75),
                'location_type' => 'outside_school',
                'location_detail' => 'School Bus Route #2',
                'has_urgent_injury' => true,
                'impacted_initial' => 'H.R.',
                'impacted_class' => 'Grade 9A',
                'reported_name' => 'External Bus Attendant',
                'reported_type' => 'partner',
                'reported_detail' => 'Vendor Transport Team',
                'witnesses' => ['Student P.D.', 'Student Q.A.'],
                'has_conflict_of_interest' => false,
                'chronology' => 'Physical altercation and safety negligence involving external transport personnel after dismissal.',
                'evidence_types' => ['photo_video', 'document_notes'],
                'evidence_links' => ['https://drive.google.com/file/d/demo_stage6_incident_report_pdf/view'],
                'violation_form' => 'physical',
                'severity_level' => 'severe',
                'handling_track' => 'external_referral',
                'current_stage' => 6,
                'status' => 'monitoring',
                'acknowledged_by' => $salludin->id,
                'acknowledged_at' => now()->subDays(74),
                'sanction_type' => 'Vendor contract personnel termination & referral to Local Working Group (POKJA)',
                'decision_summary' => 'Severe violation escalated via External Referral Mechanism to Local POKJA. Vendor personnel immediately suspended and replaced; continuous counseling provided.',
                'created_at' => now()->subDays(75),
                'logs' => [
                    ['action' => 'report_submitted', 'user_id' => null, 'notes' => 'Urgent report filed by homeroom teacher.'],
                    ['action' => 'classified', 'user_id' => $salludin->id, 'notes' => 'Physical Violence | Severe | External Referral (POKJA).'],
                    ['action' => 'recovery_logged', 'user_id' => $salludin->id, 'notes' => 'Ongoing psychological support provided for student and family.'],
                    ['action' => 'monitoring_logged', 'user_id' => $salludin->id, 'notes' => 'Month 3 evaluation: transport vendor audited, zero retaliation or lingering safety risks.'],
                ],
            ],

            // Stage 6 Closed: Full lifecycle completed
            [
                'ticket_code' => 'SAFE-DEMO-CLOSED',
                'branch_id' => $semarang->id,
                'organization_ids' => [$preschool->id],
                'qr_channel_id' => $seededChannels['QR-SEM-DEMO1']->id,
                'is_anonymous' => true,
                'reporter_status' => 'parent',
                'reporter_name' => null,
                'reporter_contact' => null,
                'incident_at' => now()->subMonths(6)->subDays(5),
                'location_type' => 'classroom',
                'location_detail' => 'Playground Gate',
                'has_urgent_injury' => false,
                'impacted_initial' => 'E.S.',
                'impacted_class' => 'Preschool A',
                'reported_name' => 'Duty Roster Shift 2',
                'reported_type' => 'staff',
                'reported_detail' => 'Playground Supervision',
                'witnesses' => ['Parent Pick-up Volunteer'],
                'has_conflict_of_interest' => true,
                'chronology' => 'Child was briefly left unsupervised near playground gate during transition between break time and classroom return (near-miss).',
                'evidence_types' => ['document_notes'],
                'violation_form' => 'neglect',
                'severity_level' => 'moderate',
                'handling_track' => 'internal_collaborative',
                'current_stage' => 6,
                'status' => 'closed',
                'acknowledged_by' => $imelda->id,
                'acknowledged_at' => now()->subMonths(6)->subDays(4),
                'sanction_type' => 'Written reprimand & mandatory duty roster handover protocol retraining',
                'decision_summary' => 'Supervision checklist revised with mandatory two-teacher headcount during gate transition.',
                'closed_at' => now()->subDays(2),
                'created_at' => now()->subMonths(6)->subDays(5),
                'logs' => [
                    ['action' => 'report_submitted', 'user_id' => null, 'notes' => 'Near-miss supervision report submitted.'],
                    ['action' => 'acknowledged', 'user_id' => $imelda->id, 'notes' => 'Acknowledged within 24 hours.'],
                    ['action' => 'classified', 'user_id' => $imelda->id, 'notes' => 'Neglect | Moderate | Internal Collaborative.'],
                    ['action' => 'decided', 'user_id' => $imelda->id, 'notes' => 'Duty roster SOP reinforced and written warning issued.'],
                    ['action' => 'recovery_logged', 'user_id' => $imelda->id, 'notes' => 'Parents briefed on new double-headcount gate protocol.'],
                    ['action' => 'case_closed', 'user_id' => $imelda->id, 'notes' => '6-month monitoring completed with 100% gate compliance. Case closed.'],
                ],
            ],
        ];

        foreach ($cases as $item) {
            $report = SafeReport::where('ticket_code', $item['ticket_code'])->first();
            if ($report) {
                continue;
            }

            $orgIds = $item['organization_ids'];
            $evidenceLinks = $item['evidence_links'] ?? [];
            $baps = $item['baps'] ?? [];
            $messages = $item['messages'] ?? [];
            $logs = $item['logs'] ?? [];
            $createdAt = $item['created_at'] ?? now();

            $report = new SafeReport([
                'ticket_code' => $item['ticket_code'],
                'pin_hash' => $demoPinHash,
                'qr_channel_id' => $item['qr_channel_id'],
                'branch_id' => $item['branch_id'],
                'organization_id' => $orgIds[0] ?? null,
                'is_anonymous' => $item['is_anonymous'],
                'reporter_status' => $item['reporter_status'],
                'reporter_name' => $item['reporter_name'],
                'reporter_contact' => $item['reporter_contact'],
                'incident_at' => $item['incident_at'],
                'location_type' => $item['location_type'],
                'location_detail' => $item['location_detail'],
                'has_urgent_injury' => $item['has_urgent_injury'],
                'impacted_initial' => $item['impacted_initial'],
                'impacted_class' => $item['impacted_class'],
                'reported_name' => $item['reported_name'],
                'reported_type' => $item['reported_type'],
                'reported_detail' => $item['reported_detail'],
                'witnesses' => $item['witnesses'],
                'has_conflict_of_interest' => $item['has_conflict_of_interest'],
                'chronology' => $item['chronology'],
                'evidence_types' => $item['evidence_types'],
                'violation_form' => $item['violation_form'] ?? null,
                'severity_level' => $item['severity_level'] ?? null,
                'handling_track' => $item['handling_track'] ?? null,
                'current_stage' => $item['current_stage'],
                'status' => $item['status'],
                'acknowledged_by' => $item['acknowledged_by'] ?? null,
                'acknowledged_at' => $item['acknowledged_at'] ?? null,
                'sanction_type' => $item['sanction_type'] ?? null,
                'decision_summary' => $item['decision_summary'] ?? null,
                'closed_at' => $item['closed_at'] ?? null,
            ]);
            $report->created_at = $createdAt;
            $report->updated_at = $createdAt;
            $report->save();

            $report->organizations()->sync($orgIds);

            foreach ($evidenceLinks as $idx => $url) {
                SafeReportEvidence::create([
                    'safe_report_id' => $report->id,
                    'disk' => 'external',
                    'evidence_url' => $url,
                    'file_path' => null,
                    'original_name' => 'Google Drive Evidence #' . ($idx + 1),
                    'mime_type' => 'text/uri-list',
                    'file_size' => 0,
                ]);
            }

            foreach ($baps as $bapData) {
                SafeInvestigationRecord::create([
                    ...$bapData,
                    'safe_report_id' => $report->id,
                    'created_by' => $item['acknowledged_by'] ?? $adminUser->id,
                ]);
            }

            foreach ($messages as $msgData) {
                SafeCaseMessage::create([
                    ...$msgData,
                    'safe_report_id' => $report->id,
                ]);
            }

            foreach ($logs as $logData) {
                SafeCaseLog::create([
                    ...$logData,
                    'safe_report_id' => $report->id,
                ]);
            }
        }
    }
}
