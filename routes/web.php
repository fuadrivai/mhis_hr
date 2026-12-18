<?php

use App\Http\Controllers\ApprovalRequestController;
use App\Http\Controllers\ApprovalRuleController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeScheduleController;
use App\Http\Controllers\EmployeeShiftOverrideController;
use App\Http\Controllers\EmploymentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InternalDocumentController;
use App\Http\Controllers\JobLevelController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\PersonalController;
use App\Http\Controllers\PinLocationController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\ReligionController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\SignatureController;
use App\Http\Controllers\SopController;
use App\Http\Controllers\TimeOffController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VisitorInvitationLinkController;
use App\Http\Controllers\KpiTemplateController;
use App\Http\Controllers\EmployeeKpiController;
use App\Http\Controllers\AcademicYearController;
use App\Http\Controllers\AnnouncementCategoryController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\HourlyTimeOffBalanceController;
use App\Http\Controllers\LeaveAllocationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReprimandController;
use App\Http\Controllers\ReprimandTypeController;
use App\Http\Controllers\RecruitmentController;
use App\Http\Controllers\RecruitmentMonitorController;
use App\Http\Controllers\CandidateRegistrationController;
use App\Http\Controllers\RecruitmentAssessmentController;
use App\Http\Controllers\RecruitmentInterviewController;
use App\Http\Controllers\RecruitmentMyInterviewController;
use App\Http\Controllers\RecruitmentCompetencyController;
use App\Http\Controllers\RecruitmentOfferController;
use App\Http\Controllers\RecruitmentApprovalController;
use App\Http\Controllers\RecruitmentOnboardingController;
use App\Http\Controllers\RecruitmentRejectionReasonController;
use App\Http\Controllers\JobOpeningController;
use App\Http\Controllers\JobRequirementController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\WhatsappSettingController;
use App\Http\Controllers\WhatsappChatController;
use App\Http\Controllers\VisitorManagementController;
use App\Http\Controllers\SafePublicController;
use App\Http\Controllers\SafeCaseController;
use App\Http\Controllers\SafeSettingController;
use App\Http\Controllers\ServiceDeskController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::group(['middleware' => 'prevent-back-history'], function () {
    Route::get('/login', [AuthController::class, 'index'])->middleware('guest')->name('login-page');
    Route::get('/password/forgot', [AuthController::class, 'forgotPassword'])->name('password.request');
    Route::post('/password/email', [AuthController::class, 'sendResetLinkEmail'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/password/reset/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');
    Route::post('/password/reset', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:5,1')
        ->name('password.update');
    Route::get('live-attendance', [AttendanceController::class, 'liveAttendance']);
    Route::resource('attendance', AttendanceController::class);
    Route::post('/login', [AuthController::class, 'authenticate']);
    Route::get('/timeoff/action', [ApprovalRequestController::class, 'timeoffAction'])->name('timeoff.action');
    Route::get('careers/candidate-registration', [CandidateRegistrationController::class, 'selfRegistrationForm'])
        ->name('recruitment.self-registration');
    Route::post('careers/candidate-registration', [CandidateRegistrationController::class, 'selfRegister'])
        ->middleware('throttle:5,1')
        ->name('recruitment.self-registration.store');
    Route::get('visitor/register/{token}', [VisitorInvitationLinkController::class, 'registrationForm'])
        ->middleware('throttle:30,1')
        ->name('visitor.public-registration.show');
    Route::post('visitor/register/{token}', [VisitorInvitationLinkController::class, 'submitRegistration'])
        ->middleware('throttle:10,1')
        ->name('visitor.public-registration.submit');
    Route::get('visitor/public-walk-in', [VisitorManagementController::class, 'publicWalkInForm'])
        ->middleware('throttle:30,1')
        ->name('visitor.public-walk-in');
    Route::post('visitor/public-walk-in', [VisitorManagementController::class, 'storePublicWalkIn'])
        ->middleware('throttle:5,1')
        ->name('visitor.public-walk-in.store');
    Route::get('visitor/qr/{token}', [VisitorManagementController::class, 'publicQrCode'])
        ->middleware('throttle:30,1')
        ->name('visitor.public-qr');

    Route::prefix('safe')->name('safe.public.')->group(function () {
        Route::get('r/{token}', [SafePublicController::class, 'showByToken'])
            ->middleware('throttle:60,1')
            ->name('qr-report');
        Route::post('r/{token}', [SafePublicController::class, 'storeByToken'])
            ->middleware('throttle:15,1')
            ->name('qr-report.store');
        Route::get('report', [SafePublicController::class, 'showGeneralForm'])
            ->middleware('throttle:60,1')
            ->name('report');
        Route::post('report', [SafePublicController::class, 'storeGeneral'])
            ->middleware('throttle:15,1')
            ->name('report.store');
        Route::get('submitted', [SafePublicController::class, 'submitted'])
            ->name('submitted');
        Route::get('track', [SafePublicController::class, 'trackForm'])
            ->middleware('throttle:60,1')
            ->name('track');
        Route::post('track', [SafePublicController::class, 'trackLookup'])
            ->middleware('throttle:20,1')
            ->name('track.lookup');
        Route::post('track/reply', [SafePublicController::class, 'trackReply'])
            ->middleware('throttle:20,1')
            ->name('track.reply');
    });

    Route::prefix('service-desk/parent')->name('service-desk.parent.')->group(function () {
        Route::get('/', [ServiceDeskController::class, 'parentForm'])->middleware('throttle:30,1')->name('form');
        Route::post('/', [ServiceDeskController::class, 'parentStore'])->middleware('throttle:5,1')->name('store');
        Route::get('submitted/{token}', [ServiceDeskController::class, 'parentSubmitted'])->middleware('throttle:30,1')->name('submitted');
        Route::get('track', [ServiceDeskController::class, 'parentTrackForm'])->middleware('throttle:30,1')->name('track-form');
        Route::post('track', [ServiceDeskController::class, 'parentTrack'])->middleware('throttle:10,1')->name('track.lookup');
        Route::get('track/{token}', [ServiceDeskController::class, 'parentTrackShow'])->middleware('throttle:30,1')->name('track');
        Route::post('track/{token}/comments', [ServiceDeskController::class, 'parentComment'])->middleware('throttle:10,1')->name('comments.store');
    });

    Route::prefix('service-desk')->name('service-desk.')->group(function () {
        Route::get('api-docs', [ServiceDeskController::class, 'apiDocumentation'])->name('api-docs');
        Route::get('api-docs/openapi.json', [ServiceDeskController::class, 'apiSpecification'])->name('api-docs.specification');
    });

    Route::group(['middleware' => 'auth'], function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/', [HomeController::class, 'index']);
        Route::prefix('visitor')->name('visitor.')->group(function () {
            Route::get('dashboard', [VisitorManagementController::class, 'dashboard'])->name('dashboard');
            Route::get('documentation', [VisitorManagementController::class, 'documentation'])->name('documentation');
            Route::post('list/search', [VisitorManagementController::class, 'searchList'])->name('search-list');
            Route::get('list', [VisitorManagementController::class, 'index'])->name('index');
            Route::get('invitations/create', [VisitorManagementController::class, 'create'])->name('create');
            Route::post('invitations', [VisitorManagementController::class, 'store'])->name('store');
            Route::get('invitation-links', [VisitorInvitationLinkController::class, 'index'])->name('invitation-links.index');
            Route::get('invitation-links/create', [VisitorInvitationLinkController::class, 'create'])->name('invitation-links.create');
            Route::post('invitation-links', [VisitorInvitationLinkController::class, 'store'])->name('invitation-links.store');
            Route::get('invitation-links/{batch}', [VisitorInvitationLinkController::class, 'show'])->whereNumber('batch')->name('invitation-links.show');
            Route::post('invitation-links/{link}/recipient-email', [VisitorInvitationLinkController::class, 'setRecipientEmail'])->whereNumber('link')->name('invitation-links.recipient-email');
            Route::post('invitation-links/{link}/revoke', [VisitorInvitationLinkController::class, 'revoke'])->whereNumber('link')->name('invitation-links.revoke');
            Route::get('approvals', [VisitorManagementController::class, 'approvals'])->name('approvals');
            Route::post('{visit}/approval', [VisitorManagementController::class, 'processApproval'])->whereNumber('visit')->name('approval.process');
            Route::get('security-desk', [VisitorManagementController::class, 'securityDesk'])->name('security-desk');
            Route::post('security-desk/search', [VisitorManagementController::class, 'search'])->name('security-desk.search');
            Route::post('security-desk/walk-in', [VisitorManagementController::class, 'storeWalkIn'])->name('security-desk.walk-in');
            Route::post('{visit}/check-in', [VisitorManagementController::class, 'checkIn'])->whereNumber('visit')->name('check-in');
            Route::post('{visit}/check-out', [VisitorManagementController::class, 'checkOut'])->whereNumber('visit')->name('check-out');
            Route::post('{visit}/correct-check-out', [VisitorManagementController::class, 'correctCheckOut'])->whereNumber('visit')->name('correct-check-out');
            Route::post('{visit}/cancel', [VisitorManagementController::class, 'cancel'])->whereNumber('visit')->name('cancel');
            Route::get('history', [VisitorManagementController::class, 'history'])->name('history');
            Route::get('reports', [VisitorManagementController::class, 'reports'])->name('reports');
            Route::get('reports/export', [VisitorManagementController::class, 'export'])->name('reports.export');
            Route::get('settings', [VisitorManagementController::class, 'settings'])->name('settings');
            Route::post('settings/categories', [VisitorManagementController::class, 'storeCategory'])->name('settings.categories.store');
            Route::put('settings/categories/{category}', [VisitorManagementController::class, 'updateCategory'])->whereNumber('category')->name('settings.categories.update');
            Route::post('settings/purposes', [VisitorManagementController::class, 'storePurpose'])->name('settings.purposes.store');
            Route::put('settings/purposes/{purpose}', [VisitorManagementController::class, 'updatePurpose'])->whereNumber('purpose')->name('settings.purposes.update');
            Route::put('settings/school-visit-pics/{branch}', [VisitorManagementController::class, 'updateSchoolVisitPic'])
                ->whereNumber('branch')->name('settings.school-visit-pics.update');
            Route::delete('settings/school-visit-pics/{branch}', [VisitorManagementController::class, 'deleteSchoolVisitPic'])
                ->whereNumber('branch')->name('settings.school-visit-pics.delete');
        });
        Route::get('clockin', [AttendanceLogController::class, 'clockin']);
                Route::get('recruitment/job-openings', [JobOpeningController::class, 'index'])
            ->name('recruitment.job-openings.index');
        Route::get('recruitment/job-openings/create', [JobOpeningController::class, 'create'])
            ->name('recruitment.job-openings.create');
        Route::post('recruitment/job-openings', [JobOpeningController::class, 'store'])
            ->name('recruitment.job-openings.store');
        Route::get('recruitment/job-openings/{jobOpening}', [JobOpeningController::class, 'show'])
            ->whereNumber('jobOpening')
            ->name('recruitment.job-openings.show');
        Route::get('recruitment/job-openings/{jobOpening}/edit', [JobOpeningController::class, 'edit'])
            ->whereNumber('jobOpening')
            ->name('recruitment.job-openings.edit');
        Route::put('recruitment/job-openings/{jobOpening}', [JobOpeningController::class, 'update'])
            ->whereNumber('jobOpening')
            ->name('recruitment.job-openings.update');
        Route::post('recruitment/job-openings/{jobOpening}/close', [JobOpeningController::class, 'close'])
            ->whereNumber('jobOpening')
            ->name('recruitment.job-openings.close');
        Route::post('recruitment/job-openings/{jobOpening}/reopen', [JobOpeningController::class, 'reopen'])
            ->whereNumber('jobOpening')
            ->name('recruitment.job-openings.reopen');
        Route::post('recruitment/job-openings/{jobOpening}/batch-match', [JobOpeningController::class, 'batchMatch'])
            ->whereNumber('jobOpening')
            ->name('recruitment.job-openings.batch-match');
        Route::get('recruitment/candidates', [CandidateRegistrationController::class, 'index'])
            ->name('recruitment.candidates');
        Route::post('recruitment/candidates/parse-cv', [CandidateRegistrationController::class, 'parseCv'])
            ->name('recruitment.candidates.parse-cv');
        Route::get('recruitment/candidates/export', [CandidateRegistrationController::class, 'export'])
            ->name('recruitment.candidates.export');
        Route::get('recruitment/candidates/form', [CandidateRegistrationController::class, 'form'])
            ->name('recruitment.candidates.form');
        Route::post('recruitment/candidates/bulk-upload', [CandidateRegistrationController::class, 'bulkUpload'])
            ->name('recruitment.candidates.bulk-upload');
        Route::post('recruitment/candidates/bulk-upload-item', [CandidateRegistrationController::class, 'bulkUploadItem'])
            ->name('recruitment.candidates.bulk-upload-item');
        Route::post('recruitment/candidates', [CandidateRegistrationController::class, 'store'])
            ->name('recruitment.candidates.store');
        Route::post('recruitment/candidates/import/preview', [CandidateRegistrationController::class, 'previewImport'])
            ->name('recruitment.candidates.import.preview');
        Route::post('recruitment/candidates/import/commit', [CandidateRegistrationController::class, 'commitImport'])
            ->name('recruitment.candidates.import.commit');
        Route::get('recruitment/candidates/import/template', [CandidateRegistrationController::class, 'downloadImportTemplate'])
            ->name('recruitment.candidates.import.template');
        Route::get('recruitment/candidates/{candidate}/edit', [CandidateRegistrationController::class, 'edit'])
            ->whereNumber('candidate')
            ->name('recruitment.candidates.edit');
        Route::put('recruitment/candidates/{candidate}', [CandidateRegistrationController::class, 'update'])
            ->whereNumber('candidate')
            ->name('recruitment.candidates.update');
        Route::get('recruitment/candidates/{candidate}/applications/create', [CandidateRegistrationController::class, 'addApplication'])
            ->whereNumber('candidate')
            ->name('recruitment.candidates.applications.create');
        Route::patch('recruitment/candidates/{candidate}/applications/{application}/pipeline', [CandidateRegistrationController::class, 'updateApplication'])
            ->whereNumber('candidate')
            ->whereNumber('application')
            ->name('recruitment.candidates.applications.pipeline');
        Route::get('recruitment/candidates/{candidate}/applications/{application}/resume', [CandidateRegistrationController::class, 'resume'])
            ->name('recruitment.candidates.resume');
        Route::get('recruitment/candidates/{candidate}', [CandidateRegistrationController::class, 'show'])
            ->whereNumber('candidate')
            ->name('recruitment.candidates.show');
        Route::post('recruitment/candidates/{candidate}/applications/{application}/match-cv', [CandidateRegistrationController::class, 'matchCv'])
            ->whereNumber('candidate')
            ->whereNumber('application')
            ->name('recruitment.candidates.match-cv');
        Route::post('recruitment/candidates/cv-match/{cvMatchResult}/override', [CandidateRegistrationController::class, 'overrideCvMatch'])
            ->whereNumber('cvMatchResult')
            ->name('recruitment.candidates.cv-match.override');

        // Phase 3: Psychotest Assessments
        Route::post('recruitment/candidates/{candidate}/applications/{application}/assessments', [RecruitmentAssessmentController::class, 'store'])
            ->whereNumber('candidate')
            ->whereNumber('application')
            ->name('recruitment.assessments.store');
        Route::get('recruitment/candidates/{candidate}/applications/{application}/assessments/{assessment}/download', [RecruitmentAssessmentController::class, 'download'])
            ->whereNumber('candidate')
            ->whereNumber('application')
            ->whereNumber('assessment')
            ->name('recruitment.assessments.download');
        Route::delete('recruitment/candidates/{candidate}/applications/{application}/assessments/{assessment}', [RecruitmentAssessmentController::class, 'destroy'])
            ->whereNumber('candidate')
            ->whereNumber('application')
            ->whereNumber('assessment')
            ->name('recruitment.assessments.destroy');

        // Phase 3: Interview Rounds & Evaluations Management (HR)
        Route::post('recruitment/candidates/{candidate}/applications/{application}/interviews', [RecruitmentInterviewController::class, 'storeRound'])
            ->whereNumber('candidate')
            ->whereNumber('application')
            ->name('recruitment.interviews.store-round');
        Route::post('recruitment/interviews/bulk-schedule', [RecruitmentInterviewController::class, 'bulkStoreRounds'])
            ->name('recruitment.interviews.bulk-schedule');
        Route::put('recruitment/candidates/{candidate}/applications/{application}/interviews/{round}', [RecruitmentInterviewController::class, 'updateRound'])
            ->whereNumber('candidate')
            ->whereNumber('application')
            ->whereNumber('round')
            ->name('recruitment.interviews.update-round');
        Route::post('recruitment/candidates/{candidate}/applications/{application}/interviews/{round}/cancel', [RecruitmentInterviewController::class, 'cancelRound'])
            ->whereNumber('candidate')
            ->whereNumber('application')
            ->whereNumber('round')
            ->name('recruitment.interviews.cancel-round');
        Route::post('recruitment/candidates/{candidate}/applications/{application}/interviews/evaluations/{evaluation}/reopen', [RecruitmentInterviewController::class, 'reopenEvaluation'])
            ->whereNumber('candidate')
            ->whereNumber('application')
            ->whereNumber('evaluation')
            ->name('recruitment.interviews.evaluations.reopen');
        Route::post('recruitment/candidates/{candidate}/applications/{application}/interviews/evaluations/{evaluation}/attachment', [RecruitmentInterviewController::class, 'uploadAttachment'])
            ->whereNumber('candidate')
            ->whereNumber('application')
            ->whereNumber('evaluation')
            ->name('recruitment.interviews.evaluations.upload-attachment');
        Route::get('recruitment/candidates/{candidate}/applications/{application}/interviews/evaluations/{evaluation}/attachment', [RecruitmentInterviewController::class, 'downloadAttachment'])
            ->whereNumber('candidate')
            ->whereNumber('application')
            ->whereNumber('evaluation')
            ->name('recruitment.interviews.evaluations.download-attachment');

        // Phase 3: My Interviews (Interviewer Portal)
        Route::get('recruitment/my-interviews', [RecruitmentMyInterviewController::class, 'index'])
            ->name('recruitment.my-interviews.index');
        Route::get('recruitment/my-interviews/{round}', [RecruitmentMyInterviewController::class, 'show'])
            ->whereNumber('round')
            ->name('recruitment.my-interviews.show');
        Route::post('recruitment/my-interviews/{round}/draft', [RecruitmentMyInterviewController::class, 'saveDraft'])
            ->whereNumber('round')
            ->name('recruitment.my-interviews.draft');
        Route::post('recruitment/my-interviews/{round}/submit', [RecruitmentMyInterviewController::class, 'submit'])
            ->whereNumber('round')
            ->name('recruitment.my-interviews.submit');
        Route::get('recruitment/my-interviews/{round}/cv', [RecruitmentMyInterviewController::class, 'downloadCandidateCv'])
            ->whereNumber('round')
            ->name('recruitment.my-interviews.cv');
        Route::get('recruitment/my-interviews/{round}/assessment/{assessment}', [RecruitmentMyInterviewController::class, 'viewCandidateAssessment'])
            ->whereNumber('round')
            ->whereNumber('assessment')
            ->name('recruitment.my-interviews.assessment');

        // Phase 3: Settings > Evaluation Competencies
        Route::get('recruitment/settings/evaluation-competencies', [RecruitmentCompetencyController::class, 'index'])
            ->name('recruitment.settings.evaluation-competencies.index');
        Route::post('recruitment/settings/evaluation-competencies', [RecruitmentCompetencyController::class, 'store'])
            ->name('recruitment.settings.evaluation-competencies.store');
        Route::put('recruitment/settings/evaluation-competencies/{competency}', [RecruitmentCompetencyController::class, 'update'])
            ->whereNumber('competency')
            ->name('recruitment.settings.evaluation-competencies.update');
        Route::patch('recruitment/settings/evaluation-competencies/{competency}/toggle', [RecruitmentCompetencyController::class, 'toggleActive'])
            ->whereNumber('competency')
            ->name('recruitment.settings.evaluation-competencies.toggle');
        Route::delete('recruitment/settings/evaluation-competencies/{competency}', [RecruitmentCompetencyController::class, 'destroy'])
            ->whereNumber('competency')
            ->name('recruitment.settings.evaluation-competencies.destroy');

        // Phase 4: Settings > Rejection Reasons
        Route::get('recruitment/settings/rejection-reasons', [RecruitmentRejectionReasonController::class, 'index'])
            ->name('recruitment.settings.rejection-reasons.index');
        Route::post('recruitment/settings/rejection-reasons', [RecruitmentRejectionReasonController::class, 'store'])
            ->name('recruitment.settings.rejection-reasons.store');
        Route::put('recruitment/settings/rejection-reasons/{reason}', [RecruitmentRejectionReasonController::class, 'update'])
            ->whereNumber('reason')
            ->name('recruitment.settings.rejection-reasons.update');
        Route::patch('recruitment/settings/rejection-reasons/{reason}/toggle', [RecruitmentRejectionReasonController::class, 'toggleActive'])
            ->whereNumber('reason')
            ->name('recruitment.settings.rejection-reasons.toggle');
        Route::delete('recruitment/settings/rejection-reasons/{reason}', [RecruitmentRejectionReasonController::class, 'destroy'])
            ->whereNumber('reason')
            ->name('recruitment.settings.rejection-reasons.destroy');

        // Phase 4: Job Offers Management
        Route::post('recruitment/candidates/{candidate}/applications/{application}/offers', [RecruitmentOfferController::class, 'store'])
            ->whereNumber('candidate')
            ->whereNumber('application')
            ->name('recruitment.offers.store');
        Route::put('recruitment/candidates/{candidate}/applications/{application}/offers/{offer}', [RecruitmentOfferController::class, 'update'])
            ->whereNumber('candidate')
            ->whereNumber('application')
            ->whereNumber('offer')
            ->name('recruitment.offers.update');
        Route::post('recruitment/candidates/{candidate}/applications/{application}/offers/{offer}/submit', [RecruitmentOfferController::class, 'submit'])
            ->whereNumber('candidate')
            ->whereNumber('application')
            ->whereNumber('offer')
            ->name('recruitment.offers.submit');
        Route::post('recruitment/candidates/{candidate}/applications/{application}/offers/{offer}/mark-sent', [RecruitmentOfferController::class, 'markSent'])
            ->whereNumber('candidate')
            ->whereNumber('application')
            ->whereNumber('offer')
            ->name('recruitment.offers.mark-sent');
        Route::post('recruitment/candidates/{candidate}/applications/{application}/offers/{offer}/response', [RecruitmentOfferController::class, 'recordResponse'])
            ->whereNumber('candidate')
            ->whereNumber('application')
            ->whereNumber('offer')
            ->name('recruitment.offers.response');
        Route::post('recruitment/candidates/{candidate}/applications/{application}/offers/{offer}/cancel', [RecruitmentOfferController::class, 'cancel'])
            ->whereNumber('candidate')
            ->whereNumber('application')
            ->whereNumber('offer')
            ->name('recruitment.offers.cancel');
        Route::get('recruitment/candidates/{candidate}/applications/{application}/offers/{offer}/print', [RecruitmentOfferController::class, 'printSummary'])
            ->whereNumber('candidate')
            ->whereNumber('application')
            ->whereNumber('offer')
            ->name('recruitment.offers.print');

        // Phase 4: My Approvals (Approver Portal)
        Route::get('recruitment/my-approvals', [RecruitmentApprovalController::class, 'index'])
            ->name('recruitment.my-approvals.index');
        Route::post('recruitment/my-approvals/{offer}/approve', [RecruitmentApprovalController::class, 'approve'])
            ->whereNumber('offer')
            ->name('recruitment.my-approvals.approve');
        Route::post('recruitment/my-approvals/{offer}/reject', [RecruitmentApprovalController::class, 'reject'])
            ->whereNumber('offer')
            ->name('recruitment.my-approvals.reject');

        // Phase 4: Contract, Onboarding & Employee Draft
        Route::post('recruitment/candidates/{candidate}/applications/{application}/onboarding/contract', [RecruitmentOnboardingController::class, 'updateContract'])
            ->whereNumber('candidate')
            ->whereNumber('application')
            ->name('recruitment.onboarding.contract');
        Route::get('recruitment/candidates/{candidate}/applications/{application}/onboarding/contract/download', [RecruitmentOnboardingController::class, 'downloadContract'])
            ->whereNumber('candidate')
            ->whereNumber('application')
            ->name('recruitment.onboarding.contract.download');
        Route::post('recruitment/candidates/{candidate}/applications/{application}/onboarding/join', [RecruitmentOnboardingController::class, 'updateJoin'])
            ->whereNumber('candidate')
            ->whereNumber('application')
            ->name('recruitment.onboarding.join');
        Route::post('recruitment/candidates/{candidate}/applications/{application}/onboarding/create-draft', [RecruitmentOnboardingController::class, 'createDraft'])
            ->whereNumber('candidate')
            ->whereNumber('application')
            ->name('recruitment.onboarding.create-draft');
        Route::get('recruitment/settings/job-requirements', [JobRequirementController::class, 'index'])
            ->name('recruitment.settings.job-requirements');
        Route::get('setting/recruitment-monitors', [RecruitmentMonitorController::class, 'index'])
            ->name('settings.recruitment-monitors');
        Route::post('setting/recruitment-monitors', [RecruitmentMonitorController::class, 'store'])
            ->name('settings.recruitment-monitors.store');
        Route::delete('setting/recruitment-monitors/{monitor}', [RecruitmentMonitorController::class, 'destroy'])
            ->name('settings.recruitment-monitors.destroy');
        Route::get('recruitment/settings/job-requirements/create', [JobRequirementController::class, 'create'])
            ->name('recruitment.settings.job-requirements.create');
        Route::get('recruitment/settings/job-requirements/{jobRequirement}/edit', [JobRequirementController::class, 'edit'])
            ->name('recruitment.settings.job-requirements.edit');
        Route::post('recruitment/settings/job-requirements', [JobRequirementController::class, 'store'])
            ->name('recruitment.settings.job-requirements.store');
        Route::put('recruitment/settings/job-requirements/{jobRequirement}', [JobRequirementController::class, 'update'])
            ->name('recruitment.settings.job-requirements.update');
        Route::patch('recruitment/settings/job-requirements/{jobRequirement}/status', [JobRequirementController::class, 'updateStatus'])
            ->name('recruitment.settings.job-requirements.status');
        Route::delete('recruitment/settings/job-requirements/{jobRequirement}', [JobRequirementController::class, 'destroy'])
            ->name('recruitment.settings.job-requirements.destroy');
        Route::get('recruitment/reports/export/{type}', [RecruitmentController::class, 'exportReport'])
            ->where('type', 'funnel|time_to_hire|sources|offers|rejections|headcount|ai_scores')
            ->name('recruitment.reports.export');
        Route::get('recruitment/{section?}', [RecruitmentController::class, 'index'])
            ->where('section', 'dashboard|candidates|applications|pipeline|interviews|assessments|final-review|talent-pool|reports|settings')
            ->name('recruitment.index');

        Route::resource('pin-location', PinLocationController::class);
        Route::get('scheduler/calendar', [EmployeeScheduleController::class, 'calendar'])->name('scheduler.calendar');
        Route::get('scheduler/calendar/export', [EmployeeScheduleController::class, 'exportCalendar'])->name('scheduler.calendar.export');
        Route::get('scheduler/override/create', [EmployeeShiftOverrideController::class, 'create'])->name('scheduler.override.create');
        Route::post('scheduler/override', [EmployeeShiftOverrideController::class, 'store'])->name('scheduler.override.store');
        Route::delete('scheduler/override/{override}', [EmployeeShiftOverrideController::class, 'destroy'])->name('scheduler.override.destroy');
        Route::resource('scheduler', EmployeeScheduleController::class);
        Route::get('shift/get', [ShiftController::class, 'get']);

        Route::prefix('user')->name('user.')->group(function () {
            Route::put('/reset', [UserController::class, 'resetPassword']);
            Route::post('/invite/{employeeId}', [UserController::class, 'inviteByEmployeeId'])->name('inviteByEmployeeId');
            Route::get('/i', [RoleController::class, 'get'])->name('getRoles');
            Route::get('/role', [RoleController::class, 'get'])->name('getRoles');
            Route::put('/role', [RoleController::class, 'changeUserRole'])->name('changeUserRole');
            Route::resource('/', UserController::class)->parameters([
                '' => 'user'
            ]);
        });

        Route::group(['prefix' => 'announcement', 'as' => 'announcement.'], function () {
            Route::resource('category', AnnouncementCategoryController::class);
            Route::get('/', [AnnouncementController::class, 'index'])->name('index');
            Route::get('/create', [AnnouncementController::class, 'create'])->name('create');
            Route::post('/', [AnnouncementController::class, 'store'])->name('store');
            Route::get('/{id}/edit', [AnnouncementController::class, 'edit'])->name('edit');
            Route::put('/{id}', [AnnouncementController::class, 'update'])->name('update');
        });
        Route::group(['prefix' => 'employee'], function () {
            Route::get('import-template', [EmployeeController::class, 'download_import_template'])->name('employee.import-template');
            Route::post('import', [EmployeeController::class, 'import_excel']);
            Route::get('export', [EmployeeController::class, 'export'])->name('employee.export');
            Route::get('kpi-monitoring', [EmployeeController::class, 'kpiMonitoring'])->name('employee.kpi-monitoring');
            Route::get('filter', [EmployeeController::class, 'filterLocation']);
            Route::POST('{employeeId}/document/upload', [EmployeeController::class, 'documentUpload']);
            Route::post('deactivate', [EmployeeController::class, 'deactivate']);
            Route::get('active', [EmployeeController::class, 'getActiveEmployees']);
            Route::post('face/register', [EmployeeController::class, 'registerFace'])->name('registerFace');
            Route::resource('reprimand', ReprimandController::class);
            Route::resource('/', EmployeeController::class);
        });
        

        Route::group(['prefix' => 'setting'], function () {
            Route::get('whatsapp', [WhatsappSettingController::class, 'index'])->name('whatsapp.setting.index');
            Route::post('whatsapp', [WhatsappSettingController::class, 'store'])->name('whatsapp.setting.store');
            Route::post('whatsapp/account', [WhatsappSettingController::class, 'storeAccount'])->name('whatsapp.account.store');
            Route::delete('whatsapp/account/{id}', [WhatsappSettingController::class, 'destroyAccount'])->name('whatsapp.account.destroy');
            Route::post('whatsapp/monitor', [WhatsappSettingController::class, 'storeMonitor'])->name('whatsapp.monitor.store');
            Route::delete('whatsapp/monitor/{id}', [WhatsappSettingController::class, 'destroyMonitor'])->name('whatsapp.monitor.destroy');
            Route::post('whatsapp/chatter', [WhatsappSettingController::class, 'storeChatter'])->name('whatsapp.chatter.store');
            Route::delete('whatsapp/chatter/{id}', [WhatsappSettingController::class, 'destroyChatter'])->name('whatsapp.chatter.destroy');
            Route::post('whatsapp/tag', [WhatsappSettingController::class, 'storeTag'])->name('whatsapp.tag.store');
            Route::put('whatsapp/tag/{id}', [WhatsappSettingController::class, 'updateTag'])->name('whatsapp.tag.update');
            Route::delete('whatsapp/tag/{id}', [WhatsappSettingController::class, 'destroyTag'])->name('whatsapp.tag.destroy');
            Route::group(['prefix' => 'company', 'as' => 'setting.company.'], function () {
                Route::resource('sop', SopController::class);
            });
            Route::resource('bank', BankController::class);
            Route::resource('religion', ReligionController::class);
            Route::resource('level', JobLevelController::class);
            Route::resource('position', PositionController::class);
            Route::resource('organization', OrganizationController::class);
            Route::resource('branch', BranchController::class);

            Route::resource('schedule', ScheduleController::class);
            Route::resource('shift', ShiftController::class);

            Route::get('timeoff/datatable', [TimeOffController::class, 'dataTable']);
            Route::get('timeoff/preview', [TimeOffController::class, 'preview']);
            Route::post('timeoff/assignment', [TimeOffController::class, 'employeeAssignment'])->name('timeoff.employeeAssignment');
            Route::get('timeoff/assignment/{timeoffId}', [TimeOffController::class, 'assignment'])->name('timeoff.assignment');
            Route::resource('timeoff', TimeOffController::class);

            Route::get('time/hourly-time-off', [HourlyTimeOffBalanceController::class, 'index'])->name('setting.hourly-time-off.index');
            Route::get('time/hourly-time-off/create', [HourlyTimeOffBalanceController::class, 'create'])->name('setting.hourly-time-off.create');
            Route::post('time/hourly-time-off', [HourlyTimeOffBalanceController::class, 'store'])->name('setting.hourly-time-off.store');
            Route::get('time/hourly-time-off/{groupId}/balances/{employeeId}', [HourlyTimeOffBalanceController::class, 'employeeBalance'])->name('setting.hourly-time-off.employee-balance');
            Route::get('time/hourly-time-off/{groupId}/balances', [HourlyTimeOffBalanceController::class, 'show'])->name('setting.hourly-time-off.show');
            Route::get('time/hourly-time-off/{groupId}/edit', [HourlyTimeOffBalanceController::class, 'edit'])->name('setting.hourly-time-off.edit');
            Route::put('time/hourly-time-off/{groupId}', [HourlyTimeOffBalanceController::class, 'update'])->name('setting.hourly-time-off.update');
            
            Route::get('leave/allocation/{id}/histories', [LeaveAllocationController::class, 'getLeaveAllocationHistories']);
            Route::resource('leave/allocation', LeaveAllocationController::class);
            
            Route::get('location/employee/filter', [LocationController::class, 'filterEmployee']);
            Route::put('location/cutoff/{cutoff}', [LocationController::class, 'updateCutoff'])->name('location.cutoff.update');
            Route::put('live-attendance/face-recognition', [LocationController::class, 'updateFaceRecognitionSetting']);
            Route::resource('location', LocationController::class);

            Route::get('approval/employee/active', [ApprovalRuleController::class, 'getActiveEmployees']);
            Route::resource('approval', ApprovalRuleController::class);

            Route::resource('reprimand-type', ReprimandTypeController::class);
            Route::post('kpi-template/{kpi_template}/copy', [KpiTemplateController::class, 'copy'])->name('kpi-template.copy');
            Route::resource('kpi-template', KpiTemplateController::class)->parameters([
                'kpi-template' => 'kpi_template'
            ]);
            
            Route::put('academic-year/{id}/active', [AcademicYearController::class, 'setActive'])->name('academic-year.active');
            Route::resource('academic-year', AcademicYearController::class)->parameters([
                'academic-year' => 'academic_year'
            ]);

            // Lesson Plan Settings
            Route::get('lesson-plan', [\App\Http\Controllers\LessonPlanSettingController::class, 'index'])->name('lesson-plan-setting.index');
            Route::post('lesson-plan/class', [\App\Http\Controllers\LessonPlanSettingController::class, 'storeClass'])->name('lesson-plan-setting.class.store');
            Route::delete('lesson-plan/class/{id}', [\App\Http\Controllers\LessonPlanSettingController::class, 'destroyClass'])->name('lesson-plan-setting.class.destroy');
            Route::post('lesson-plan/category', [\App\Http\Controllers\LessonPlanSettingController::class, 'storeCategory'])->name('lesson-plan-setting.category.store');
            Route::delete('lesson-plan/category/{id}', [\App\Http\Controllers\LessonPlanSettingController::class, 'destroyCategory'])->name('lesson-plan-setting.category.destroy');
            Route::post('lesson-plan/subject', [\App\Http\Controllers\LessonPlanSettingController::class, 'storeSubject'])->name('lesson-plan-setting.subject.store');
            Route::delete('lesson-plan/subject/{id}', [\App\Http\Controllers\LessonPlanSettingController::class, 'destroySubject'])->name('lesson-plan-setting.subject.destroy');
            Route::post('lesson-plan/approver', [\App\Http\Controllers\LessonPlanSettingController::class, 'storeApprover'])->name('lesson-plan-setting.approver.store');
            Route::delete('lesson-plan/approver/{id}', [\App\Http\Controllers\LessonPlanSettingController::class, 'destroyApprover'])->name('lesson-plan-setting.approver.destroy');
            Route::post('lesson-plan/monitor', [\App\Http\Controllers\LessonPlanSettingController::class, 'storeMonitor'])->name('lesson-plan-setting.monitor.store');
            Route::delete('lesson-plan/monitor/{id}', [\App\Http\Controllers\LessonPlanSettingController::class, 'destroyMonitor'])->name('lesson-plan-setting.monitor.destroy');
            Route::post('lesson-plan/assignment', [\App\Http\Controllers\LessonPlanSettingController::class, 'storeAssignment'])->name('lesson-plan-setting.assignment.store');
            Route::post('lesson-plan/assignment/{id}/employee', [\App\Http\Controllers\LessonPlanSettingController::class, 'updateAssignmentEmployee'])->name('lesson-plan-setting.assignment.employee.update');
            Route::delete('lesson-plan/assignment/{id}', [\App\Http\Controllers\LessonPlanSettingController::class, 'destroyAssignment'])->name('lesson-plan-setting.assignment.destroy');
            
            // Assessment Settings
            Route::get('assessment', [\App\Http\Controllers\AssessmentSettingController::class, 'index'])->name('assessment-setting.index');
            Route::get('assessment/tab/{tab}', [\App\Http\Controllers\AssessmentSettingController::class, 'tab'])->name('assessment-setting.tab');
            Route::post('assessment/class', [\App\Http\Controllers\AssessmentSettingController::class, 'storeClass'])->name('assessment-setting.class.store');
            Route::delete('assessment/class/{id}', [\App\Http\Controllers\AssessmentSettingController::class, 'destroyClass'])->name('assessment-setting.class.destroy');
            Route::post('assessment/category', [\App\Http\Controllers\AssessmentSettingController::class, 'storeCategory'])->name('assessment-setting.category.store');
            Route::delete('assessment/category/{id}', [\App\Http\Controllers\AssessmentSettingController::class, 'destroyCategory'])->name('assessment-setting.category.destroy');
            Route::post('assessment/subject', [\App\Http\Controllers\AssessmentSettingController::class, 'storeSubject'])->name('assessment-setting.subject.store');
            Route::delete('assessment/subject/{id}', [\App\Http\Controllers\AssessmentSettingController::class, 'destroySubject'])->name('assessment-setting.subject.destroy');
            Route::post('assessment/approver', [\App\Http\Controllers\AssessmentSettingController::class, 'storeApprover'])->name('assessment-setting.approver.store');
            Route::put('assessment/approver/{id}', [\App\Http\Controllers\AssessmentSettingController::class, 'updateApprover'])->name('assessment-setting.approver.update');
            Route::delete('assessment/approver/{id}', [\App\Http\Controllers\AssessmentSettingController::class, 'destroyApprover'])->name('assessment-setting.approver.destroy');
            Route::post('assessment/monitor', [\App\Http\Controllers\AssessmentSettingController::class, 'storeMonitor'])->name('assessment-setting.monitor.store');
            Route::delete('assessment/monitor/{id}', [\App\Http\Controllers\AssessmentSettingController::class, 'destroyMonitor'])->name('assessment-setting.monitor.destroy');
            Route::post('assessment/assignment', [\App\Http\Controllers\AssessmentSettingController::class, 'storeAssignment'])->name('assessment-setting.assignment.store');
            Route::post('assessment/assignment/{id}/employee', [\App\Http\Controllers\AssessmentSettingController::class, 'updateAssignmentEmployee'])->name('assessment-setting.assignment.employee.update');
            Route::delete('assessment/assignment/{id}', [\App\Http\Controllers\AssessmentSettingController::class, 'destroyAssignment'])->name('assessment-setting.assignment.destroy');
            
            Route::get('lesson-plan-target', [\App\Http\Controllers\LessonPlanTargetController::class, 'index'])->name('lesson-plan-target.index');
            Route::post('lesson-plan-target', [\App\Http\Controllers\LessonPlanTargetController::class, 'store'])->name('lesson-plan-target.store');
            Route::get('lesson-plan-target/{id}/edit', [\App\Http\Controllers\LessonPlanTargetController::class, 'edit'])->name('lesson-plan-target.edit');
            Route::put('lesson-plan-target/{id}', [\App\Http\Controllers\LessonPlanTargetController::class, 'update'])->name('lesson-plan-target.update');
            Route::delete('lesson-plan-target/{id}', [\App\Http\Controllers\LessonPlanTargetController::class, 'destroy'])->name('lesson-plan-target.destroy');
            Route::get('assessment', [\App\Http\Controllers\AssessmentSettingController::class, 'index'])->name('assessment-setting.index');
            Route::post('assessment/approver', [\App\Http\Controllers\AssessmentSettingController::class, 'storeApprover'])->name('assessment-setting.approver.store');
            Route::put('assessment/approver/{id}', [\App\Http\Controllers\AssessmentSettingController::class, 'updateApprover'])->name('assessment-setting.approver.update');
            Route::delete('assessment/approver/{id}', [\App\Http\Controllers\AssessmentSettingController::class, 'destroyApprover'])->name('assessment-setting.approver.destroy');
            Route::post('assessment/assignment', [\App\Http\Controllers\AssessmentSettingController::class, 'storeAssignment'])->name('assessment-setting.assignment.store');
            Route::delete('assessment/assignment/{id}', [\App\Http\Controllers\AssessmentSettingController::class, 'destroyAssignment'])->name('assessment-setting.assignment.destroy');
            
            Route::get('assessment-target', [\App\Http\Controllers\AssessmentTargetController::class, 'index'])->name('assessment-target.index');
            Route::post('assessment-target', [\App\Http\Controllers\AssessmentTargetController::class, 'store'])->name('assessment-target.store');
            Route::delete('assessment-target/{id}', [\App\Http\Controllers\AssessmentTargetController::class, 'destroy'])->name('assessment-target.destroy');
        });

        Route::group(['prefix' => 'profile'], function () {
            Route::get('personal/{id}', [EmployeeController::class, 'personal']);
            Route::put('personal', [PersonalController::class, 'update']);

            Route::get('employment/{id}', [EmployeeController::class, 'employment']);
            Route::put('employment', [EmploymentController::class, 'update']);

            Route::get('education/{id}', [EmployeeController::class, 'education']);
            Route::get('document/{id}', [EmployeeController::class, 'document']);
            Route::delete('document/{id}', [EmployeeController::class, 'deleteDocument']);
            Route::get('portofolio/{id}', [EmployeeController::class, 'portofolio']);
            Route::get('payrol-info/{id}', [EmployeeController::class, 'payrol_info']);
            Route::get('attendance/{id}', [EmployeeController::class, 'attendance']);
            Route::get('timeoff/{id}', [EmployeeController::class, 'timeoff']);
            Route::post('family', [EmployeeController::class, 'postFamily']);
            Route::delete('family/{id}', [EmployeeController::class, 'deleteFamily']);

            Route::post('emergency', [EmployeeController::class, 'postEcon']);
            Route::delete('emergency/{id}', [EmployeeController::class, 'deleteEcon']);

            Route::get('kpi/{id}', [EmployeeKpiController::class, 'index'])->name('employee.kpi.index');
            Route::post('kpi/{id}', [EmployeeKpiController::class, 'store'])->name('employee.kpi.store');
            Route::get('kpi/edit/{kpi_id}', [EmployeeKpiController::class, 'edit'])->name('employee.kpi.edit');
            Route::put('kpi/{kpi_id}', [EmployeeKpiController::class, 'update'])->name('employee.kpi.update');
            Route::delete('kpi/{kpi_id}', [EmployeeKpiController::class, 'destroy'])->name('employee.kpi.destroy');
            Route::get('kpi/{kpi_id}/calculate', [EmployeeKpiController::class, 'calculate'])->name('employee.kpi.calculate');
            Route::post('kpi/{kpi_id}/save-score', [EmployeeKpiController::class, 'saveScore'])->name('employee.kpi.save-score');
        });
        Route::group(['prefix' => 'time'], function () {
            Route::get('attendance/summary', [AttendanceController::class, 'attendanceSummary']);
            Route::get('attendance/summary/{type}', [AttendanceController::class, 'attendanceSummaryList']);
            Route::get('attendance/{attendance}/logs', [AttendanceController::class, 'attendanceLogs']);
            Route::put('attendance/{attendance}', [AttendanceController::class, 'update']);
            Route::delete('attendance/{attendance}', [AttendanceController::class, 'destroy']);
            Route::post('attendance/{attendance}/lock', [AttendanceController::class, 'lock']);
            Route::post('attendance/{attendance}/unlock', [AttendanceController::class, 'unlock']);
            Route::get('attendance', [AttendanceController::class, 'attendance']);
            Route::get('request/datatable', [ApprovalRequestController::class, 'dataTable']);
            Route::get('request/{id}/history', [ApprovalRequestController::class, 'history']);
            Route::get('request/{id}/approver', [ApprovalRequestController::class, 'approver']);
            Route::post('request/{approvalRequest}/action', [ApprovalRequestController::class, 'processAction'])
            ->name('time.request.action');
            
            Route::get('approval/datatable', [ApprovalRequestController::class, 'approvalDataTable']);
            Route::get('approval', [ApprovalRequestController::class, 'approvalByUser']);

            Route::resource('request', ApprovalRequestController::class);
        });
        Route::resource('setting/holiday', HolidayController::class);
        Route::group(['prefix' => 'report'], function () {
            Route::get('attendance/filter', [ReportController::class, 'filterReport'])->name('report.attendance.filter');
            Route::get('attendance', [ReportController::class, 'attendance'])->name('report.attendance');
            Route::get('attendance/monthly', [ReportController::class, 'monthly'])->name('report.attendance.monthly');
            Route::get('attendance/monthly/{employee}/detail', [ReportController::class, 'monthlyDetail'])->name('report.attendance.monthly.detail');
            Route::get('attendance/monthly/{employee}/logs', [ReportController::class, 'monthlyLogs'])->name('report.attendance.monthly.logs');
            Route::get('attendance/exception', [ReportController::class, 'exceptionReport'])->name('report.attendance.exception');
        });

        Route::group(['prefix' => 'lesson-plan'], function () {
            Route::get('my', [\App\Http\Controllers\EmployeeLessonPlanController::class, 'index'])->name('employee.lesson-plan.index');
            Route::get('my/target/{targetId}/assignment/{assignmentId}', [\App\Http\Controllers\EmployeeLessonPlanController::class, 'showTarget'])->name('employee.lesson-plan.submit-form');
            Route::post('my/target/{targetId}/assignment/{assignmentId}/batch', [\App\Http\Controllers\EmployeeLessonPlanController::class, 'batchSubmit'])->name('employee.lesson-plan.batch-submit');
            Route::post('my/month/{monthId}/assignment/{assignmentId}/week/{week}', [\App\Http\Controllers\EmployeeLessonPlanController::class, 'submit'])->name('employee.lesson-plan.submit');
            
            Route::get('approvals', [\App\Http\Controllers\LessonPlanApprovalController::class, 'index'])->name('lesson-plan.approvals.index');
            Route::post('approvals/bulk-approve', [\App\Http\Controllers\LessonPlanApprovalController::class, 'bulkApprove'])->name('lesson-plan.approvals.bulk-approve');
            Route::post('approvals/{id}', [\App\Http\Controllers\LessonPlanApprovalController::class, 'process'])->name('lesson-plan.approvals.process');

            Route::get('monitoring', [\App\Http\Controllers\LessonPlanMonitoringController::class, 'index'])->name('employee.lesson-plan.monitoring.index');
            Route::get('monitoring/target/{id}', [\App\Http\Controllers\LessonPlanMonitoringController::class, 'showTarget'])->name('employee.lesson-plan.monitoring.show');
            Route::post('monitoring/target/{id}/export', [\App\Http\Controllers\LessonPlanMonitoringController::class, 'exportTarget'])->name('employee.lesson-plan.monitoring.export');
            Route::post('monitoring/target/{id}/print', [\App\Http\Controllers\LessonPlanMonitoringController::class, 'printTarget'])->name('employee.lesson-plan.monitoring.print');
            Route::get('monitoring/target/{id}/subject/{subject_id}', [\App\Http\Controllers\LessonPlanMonitoringController::class, 'showSubject'])->name('employee.lesson-plan.monitoring.subject');
            Route::post('monitoring/target/{id}/notify', [\App\Http\Controllers\LessonPlanMonitoringController::class, 'notifyTarget'])->name('employee.lesson-plan.monitoring.notify');
        });

        Route::group(['prefix' => 'assessment'], function () {
            Route::get('my', [\App\Http\Controllers\EmployeeAssessmentController::class, 'index'])->name('employee.assessment.index');
            Route::get('my/target/{targetId}/assignment/{assignmentId}', [\App\Http\Controllers\EmployeeAssessmentController::class, 'showTarget'])->name('employee.assessment.submit-form');
            Route::post('my/target/{targetId}/assignment/{assignmentId}', [\App\Http\Controllers\EmployeeAssessmentController::class, 'submit'])->name('employee.assessment.submit');

            Route::get('monitoring', [\App\Http\Controllers\AssessmentMonitoringController::class, 'index'])->name('employee.assessment.monitoring.index');
            Route::get('monitoring/target/{id}', [\App\Http\Controllers\AssessmentMonitoringController::class, 'showTarget'])->name('employee.assessment.monitoring.show');
            Route::get('monitoring/target/{id}/subject/{subject_id}', [\App\Http\Controllers\AssessmentMonitoringController::class, 'showSubject'])->name('employee.assessment.monitoring.subject');
            
            Route::get('approvals', [\App\Http\Controllers\AssessmentApprovalController::class, 'index'])->name('assessment.approvals.index');
            Route::post('approvals/{id}', [\App\Http\Controllers\AssessmentApprovalController::class, 'process'])->name('assessment.approvals.process');
        });

        Route::group(['prefix' => 'whatsapp'], function () {
            Route::get('chat', [WhatsappChatController::class, 'index'])->name('whatsapp.chat');
            Route::get('monitoring', [WhatsappChatController::class, 'monitoring'])->name('whatsapp.monitoring');
            Route::get('api/contacts', [WhatsappChatController::class, 'getContacts']);
            Route::get('api/messages', [WhatsappChatController::class, 'getMessages']);
            Route::post('api/send', [WhatsappChatController::class, 'sendMessage']);
            Route::post('api/contacts/tags', [WhatsappChatController::class, 'setContactTag']);
            Route::get('api/check-unread', [WhatsappChatController::class, 'checkUnread']);
            Route::post('api/mark-read', [WhatsappChatController::class, 'markRead']);
        });

        
        Route::resource('signature', SignatureController::class);
        Route::resource('internal-document', InternalDocumentController::class);

        Route::prefix('safe')->name('safe.')->group(function () {
            Route::get('dashboard', [SafeCaseController::class, 'dashboard'])->name('dashboard');
            Route::get('cases', [SafeCaseController::class, 'index'])->name('cases.index');
            Route::get('cases/{report}', [SafeCaseController::class, 'show'])->whereNumber('report')->name('cases.show');
            Route::post('cases/{report}/acknowledge', [SafeCaseController::class, 'acknowledge'])->whereNumber('report')->name('cases.acknowledge');
            Route::post('cases/{report}/classify', [SafeCaseController::class, 'classify'])->whereNumber('report')->name('cases.classify');
            Route::post('cases/{report}/bap', [SafeCaseController::class, 'storeBap'])->whereNumber('report')->name('cases.bap.store');
            Route::get('cases/{report}/bap/{bap}/print', [SafeCaseController::class, 'printBap'])->whereNumber('report')->whereNumber('bap')->name('cases.bap.print');
            Route::get('cases/{report}/print', [SafeCaseController::class, 'printReport'])->whereNumber('report')->name('cases.print');
            Route::post('cases/{report}/decide', [SafeCaseController::class, 'decide'])->whereNumber('report')->name('cases.decide');
            Route::post('cases/{report}/stage-log', [SafeCaseController::class, 'updateStageLog'])->whereNumber('report')->name('cases.stage-log');
            Route::post('cases/{report}/reply', [SafeCaseController::class, 'reply'])->whereNumber('report')->name('cases.reply');
            Route::get('cases/{report}/evidences/{evidence}/download', [SafeCaseController::class, 'downloadEvidence'])->whereNumber('report')->whereNumber('evidence')->name('cases.evidences.download');

            Route::prefix('settings')->name('settings.')->group(function () {
                Route::get('/', [SafeSettingController::class, 'index'])->name('index');
                Route::post('pics', [SafeSettingController::class, 'storePic'])->name('pics.store');
                Route::put('pics/{pic}', [SafeSettingController::class, 'updatePic'])->whereNumber('pic')->name('pics.update');
                Route::delete('pics/{pic}', [SafeSettingController::class, 'destroyPic'])->whereNumber('pic')->name('pics.destroy');
                Route::post('qr', [SafeSettingController::class, 'storeQrChannel'])->name('qr.store');
                Route::post('qr/{qrChannel}/toggle', [SafeSettingController::class, 'toggleQrChannel'])->whereNumber('qrChannel')->name('qr.toggle');
                Route::post('qr/{qrChannel}/regenerate', [SafeSettingController::class, 'regenerateQrToken'])->whereNumber('qrChannel')->name('qr.regenerate');
                Route::get('qr/{qrChannel}/print', [SafeSettingController::class, 'printPoster'])->whereNumber('qrChannel')->name('qr.print');
                Route::post('divisions', [SafeSettingController::class, 'updateDivisions'])->name('divisions.update');
            });
        });
        Route::prefix('service-desk')->name('service-desk.')->group(function () {
            Route::get('/', [ServiceDeskController::class, 'index'])->name('index');
            Route::get('settings', [ServiceDeskController::class, 'settings'])->name('settings');
            Route::post('settings/departments', [ServiceDeskController::class, 'storeDepartment'])->name('settings.departments.store');
            Route::post('settings/departments/{department}/members', [ServiceDeskController::class, 'saveDepartmentMembers'])->whereNumber('department')->name('settings.members.store');
            Route::post('settings/categories', [ServiceDeskController::class, 'storeCategory'])->name('settings.categories.store');
            Route::put('settings/categories/{category}', [ServiceDeskController::class, 'updateCategory'])->whereNumber('category')->name('settings.categories.update');
            Route::post('settings/subcategories', [ServiceDeskController::class, 'storeSubcategory'])->name('settings.subcategories.store');
            Route::post('settings/routing', [ServiceDeskController::class, 'storeRoutingRule'])->name('settings.routing.store');
            Route::delete('settings/routing/{rule}', [ServiceDeskController::class, 'deleteRoutingRule'])->whereNumber('rule')->name('settings.routing.destroy');
            Route::get('requests/create', [ServiceDeskController::class, 'create'])->name('requests.create');
            Route::post('requests', [ServiceDeskController::class, 'store'])->name('requests.store');
            Route::get('requests/{serviceRequest}', [ServiceDeskController::class, 'show'])->whereNumber('serviceRequest')->name('requests.show');
            Route::get('requests/{serviceRequest}/attachments/{attachment}', [ServiceDeskController::class, 'downloadAttachment'])
                ->whereNumber('serviceRequest')
                ->whereNumber('attachment')
                ->name('requests.attachments.show');
            Route::get('inbox', [ServiceDeskController::class, 'inbox'])->name('inbox');
            Route::post('requests/{serviceRequest}/status', [ServiceDeskController::class, 'updateStatus'])->whereNumber('serviceRequest')->name('requests.status');
            Route::post('requests/{serviceRequest}/transfer', [ServiceDeskController::class, 'transfer'])->whereNumber('serviceRequest')->name('requests.transfer');
            Route::post('requests/{serviceRequest}/priority', [ServiceDeskController::class, 'verifyPriority'])->whereNumber('serviceRequest')->name('requests.priority');
            Route::post('requests/{serviceRequest}/comments', [ServiceDeskController::class, 'comment'])->whereNumber('serviceRequest')->name('requests.comments.store');
        });
    });
    
    Route::get('storage/{path}', function ($path) {
        $file = storage_path('app/public/' . $path);

        if (!file_exists($file)) {
            abort(404);
        }

        $mime = mime_content_type($file);

        return response()->file($file, [
            'Content-Type' => $mime,
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Methods' => 'GET, OPTIONS',
            'Access-Control-Allow-Headers' => 'Origin, Content-Type, Accept, Authorization',
        ]);
    })->where('path', '.*');
});

Route::get('/ping', function () {
    return "OK";
});
