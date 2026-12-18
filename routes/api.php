<?php

use App\Http\Controllers\Api\AnnouncementApiController;
use App\Http\Controllers\Api\AnnouncementCategoryApiController;
use App\Http\Controllers\Api\ApprovalRequestApiController;
use App\Http\Controllers\Api\AttendanceApiController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SopApiController;
use App\Http\Controllers\Api\BranchApiController;
use App\Http\Controllers\Api\EmployeeApiController;
use App\Http\Controllers\Api\GsheetLinkApiController;
use App\Http\Controllers\Api\JobLevelApiController;
use App\Http\Controllers\Api\LeaveAllocationApiController;
use App\Http\Controllers\Api\LiveAbsentApiController;
use App\Http\Controllers\Api\OrganizationApiController;
use App\Http\Controllers\Api\PayslipApiController;
use App\Http\Controllers\Api\PersonApiController;
use App\Http\Controllers\Api\PinLocationApiController;
use App\Http\Controllers\Api\PositionApiController;
use App\Http\Controllers\Api\PushNotificationApiController;
use App\Http\Controllers\Api\ReligionApiController;
use App\Http\Controllers\Api\TimeOffApiController;
use App\Http\Controllers\Api\VisitorInvitationApiController;
use App\Http\Controllers\Api\ServiceDeskApiController;
use App\Http\Controllers\VisitorInvitationLinkController;
use App\Http\Middleware\ResolveVisitorApiUser;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::name('api.')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('guest')->name('login');
    Route::post('/password/forgot', [AuthController::class, 'sendResetLinkEmail'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::post('/password/reset', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:5,1')
        ->name('password.reset');
    Route::post('/payslip/post', [PayslipApiController::class, 'post']);
    Route::post('/push/notif', [PushNotificationApiController::class, 'sendMessage']);
    Route::get('attendance/summary', [AttendanceApiController::class, 'getSummaryReport']);
    Route::get('attendance/auth', [AttendanceApiController::class, 'mekariOauth2']);

    Route::get('employee/job-level', [EmployeeApiController::class, 'getByJobLevel']);

    Route::post('post/attendance/ga', [AttendanceApiController::class, 'liveAttendanceGa']);

    Route::post('ga/employee/face', [EmployeeApiController::class, 'registerFace']);

    Route::get('action/time/request',[ApprovalRequestApiController::class, 'nonAuthAction'])->middleware('signed')->name('time.request.email-action');

    Route::prefix('service-desk/public')->name('service-desk.public.')->group(function () {
        Route::get('categories', [ServiceDeskApiController::class, 'publicCategories'])->middleware('throttle:60,1');
        Route::get('branches', [ServiceDeskApiController::class, 'publicBranches'])->middleware('throttle:60,1');
        Route::post('requests', [ServiceDeskApiController::class, 'publicStore'])->middleware('throttle:5,1');
        Route::post('requests/lookup', [ServiceDeskApiController::class, 'publicLookup'])->middleware('throttle:10,1');
        Route::get('requests/{token}', [ServiceDeskApiController::class, 'publicTrack'])->middleware('throttle:30,1');
        Route::post('requests/{token}/comments', [ServiceDeskApiController::class, 'publicComment'])->middleware('throttle:10,1');
    });

    Route::group(['middleware' => 'auth_login'], function () {
        Route::post('refresh', [AuthController::class, 'refresh']);
        Route::post('register', [AuthController::class, 'register']);
        Route::delete('logout', [AuthController::class, 'logout']);
        Route::post('password/change', [AuthController::class, 'changePassword']);
        Route::prefix('visitor')->middleware(ResolveVisitorApiUser::class)->group(function () {
            Route::get('form-options', [VisitorInvitationApiController::class, 'formOptions']);
            Route::get('hosts', [VisitorInvitationApiController::class, 'hosts']);
            Route::get('home', [VisitorInvitationApiController::class, 'home'])
                ->name('visitor.home');
            Route::get('invitations', [VisitorInvitationApiController::class, 'index']);
            Route::get('monitoring', [VisitorInvitationApiController::class, 'monitoring']);
            Route::get('invitation-links', [VisitorInvitationLinkController::class, 'indexApi'])
                ->name('visitor.invitation-links.index');
            Route::get('invitation-links/{batch}', [VisitorInvitationLinkController::class, 'showApi'])
                ->whereNumber('batch')
                ->name('visitor.invitation-links.show');
            Route::post('invitations', [VisitorInvitationApiController::class, 'store'])
                ->name('visitor.invitations.store');
            Route::post('invitation-links', [VisitorInvitationLinkController::class, 'storeApi'])
                ->name('visitor.invitation-links.store');
            Route::get('invitations/{visit}', [VisitorInvitationApiController::class, 'show'])->whereNumber('visit');
            Route::post('invitations/{visit}/cancel', [VisitorInvitationApiController::class, 'cancel'])->whereNumber('visit');
            Route::post('invitations/{visit}/approval', [VisitorInvitationApiController::class, 'processApproval'])
                ->whereNumber('visit')
                ->name('visitor.invitations.approval');
        });

        Route::get('school/calendar', [GsheetLinkApiController::class, 'getSchoolCalendar']);
        Route::get('newsletter', [GsheetLinkApiController::class, 'getNewsletter']);
        Route::get('kpi', [GsheetLinkApiController::class, 'kpi']);

        Route::get('person/email/{email}', [PersonApiController::class, 'byEmail']);
        Route::get('person/personal/{companyId}', [PersonApiController::class, 'getPersonalData']);
        Route::resource('person', PersonApiController::class);

        Route::get('attendance/schedule/{user_id}', [AttendanceApiController::class, 'getUserScheduleById']);
        Route::get('attendance/history', [AttendanceApiController::class, 'getHistory']);
        Route::get('attendance/list', [AttendanceApiController::class, 'liveAttendanceList']);

        Route::prefix('attendance')->name('attendance.')->group(function () {
            Route::post('clockin', [AttendanceApiController::class, 'clockIn'])->name('clockin');
            Route::post('clockout', [AttendanceApiController::class, 'clockOut'])->name('clockout');
            Route::post('live', [AttendanceApiController::class, 'liveAttendanceGa'])->name('live');
            Route::get('history', [AttendanceApiController::class, 'getAttendaceHistory'])->name('getAttendaceHistory');
            Route::get('summary/totals', [AttendanceApiController::class, 'getAttendanceSummary'])->name('summary-totals');
            Route::get('history/current', [AttendanceApiController::class, 'getCurrent'])->name('getCurrent');
            Route::get('all', [AttendanceApiController::class, 'attendance'])->name('attendance');
            Route::get('cutoff', [AttendanceApiController::class, 'getCutoffDate'])->name('cutoff-date');
            Route::resource('/', AttendanceApiController::class)->parameters(['' => 'attendance']);
        });

        Route::prefix('service-desk')->middleware(ResolveVisitorApiUser::class)->name('service-desk.')->group(function () {
            Route::get('form-options', [ServiceDeskApiController::class, 'formOptions'])->name('form-options');
            Route::get('categories', [ServiceDeskApiController::class, 'categories'])->name('categories');
            Route::get('requests', [ServiceDeskApiController::class, 'index'])->name('requests.index');
            Route::post('requests', [ServiceDeskApiController::class, 'store'])->name('requests.store');
            Route::get('inbox', [ServiceDeskApiController::class, 'inbox'])->name('inbox');
            Route::get('departments', [ServiceDeskApiController::class, 'departments'])->name('departments');
            Route::get('departments/{department}/members', [ServiceDeskApiController::class, 'departmentMembers'])->whereNumber('department')->name('departments.members');
            Route::get('requests/{serviceRequest}', [ServiceDeskApiController::class, 'show'])->whereNumber('serviceRequest')->name('requests.show');
            Route::get('requests/{serviceRequest}/attachments/{attachment}', [ServiceDeskApiController::class, 'attachment'])
                ->whereNumber('serviceRequest')
                ->whereNumber('attachment')
                ->name('requests.attachments.show');
            Route::post('requests/{serviceRequest}/status', [ServiceDeskApiController::class, 'status'])->whereNumber('serviceRequest')->name('requests.status');
            Route::post('requests/{serviceRequest}/priority', [ServiceDeskApiController::class, 'priority'])->whereNumber('serviceRequest')->name('requests.priority');
            Route::post('requests/{serviceRequest}/transfer', [ServiceDeskApiController::class, 'transfer'])->whereNumber('serviceRequest')->name('requests.transfer');
            Route::post('requests/{serviceRequest}/comments', [ServiceDeskApiController::class, 'comment'])->whereNumber('serviceRequest')->name('requests.comments.store');
        });

        Route::get('absent/filter', [LiveAbsentApiController::class, 'filterByUser']);
        Route::get('absent/city/{city}', [LiveAbsentApiController::class, 'getCity']);
        Route::resource('absent', LiveAbsentApiController::class);

        Route::resource('payslip', PayslipApiController::class);

        Route::resource('category', AnnouncementCategoryApiController::class);

        Route::resource('branch', BranchApiController::class);

        Route::resource('organization', OrganizationApiController::class);

        Route::resource('position', PositionApiController::class);

        Route::resource('level', JobLevelApiController::class);

        Route::resource('announcement', AnnouncementApiController::class);

        Route::resource('sop', SopApiController::class);

        Route::resource('location', PinLocationApiController::class);

        Route::resource('religion', ReligionApiController::class);

        Route::resource('timeoff', TimeOffApiController::class);

        Route::prefix('employee')->name('employee.')->group(function () {
            Route::get('user/{id}', [EmployeeApiController::class, 'getByuserId'])->name('getByuserId');
            Route::get('schedule/active', [EmployeeApiController::class, 'getActiveSchedule'])->name('getActiveSchedule');
            Route::get('profile', [EmployeeApiController::class, 'profile'])->name('profile');
            Route::post('face/register', [EmployeeApiController::class, 'registerFace'])->name('registerFace');
            Route::get('datatable', [EmployeeApiController::class, 'paginate'])->name('datatable');
            Route::resource('/', EmployeeApiController::class)->parameters(['' => 'employee']);
        });

        Route::group(['prefix' => 'time'], function () {
                Route::get('request/pagination', [ApprovalRequestApiController::class, 'getAllRequest']);
                Route::get('request/datatable', [ApprovalRequestApiController::class, 'dataTable']);
                Route::get('request/{id}/history', [ApprovalRequestApiController::class, 'history']);
                Route::get('request/{id}/approver', [ApprovalRequestApiController::class, 'approver']);
                Route::get('request/user', [ApprovalRequestApiController::class, 'getRequestByUser']);
                Route::get('request/approval', [ApprovalRequestApiController::class, 'getApprovalByUser']);
                Route::get('request/approval/{approvalId}/next', [ApprovalRequestApiController::class, 'getNextApprovalByUser'])
                    ->whereNumber('approvalId');
                Route::get('request/approval/{approvalId}/previous', [ApprovalRequestApiController::class, 'getPreviousApprovalByUser'])
                    ->whereNumber('approvalId');
                Route::post('request/action', [ApprovalRequestApiController::class, 'action']);
                Route::post('request/cancel/{id}', [ApprovalRequestApiController::class, 'cancel']);
                Route::get('leave/balance/employee/{employeeId}', [LeaveAllocationApiController::class, 'getActiveByEmployeeId'])->name('leave.balance.employee');
                Route::resource('request', ApprovalRequestApiController::class);
            });
    });
});
