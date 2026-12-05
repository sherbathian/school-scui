<?php

use App\Http\Controllers\Api\AdminBranchModuleController;
use App\Http\Controllers\Api\AdminCommunityController;
use App\Http\Controllers\Api\AdminDirectoryController;
use App\Http\Controllers\Api\AdminListingController;
use App\Http\Controllers\Api\AdminLocationController;
use App\Http\Controllers\Api\AdminPlatformController;
use App\Http\Controllers\Api\AdminServicesController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\BranchAccountingPeriodController;
use App\Http\Controllers\Api\BranchFinanceAuditController;
use App\Http\Controllers\Api\BranchFinanceReconciliationReportController;
use App\Http\Controllers\Api\V4DefaultersController;
use App\Http\Controllers\Api\BranchNoticeController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\FamilyFeeReceiptController;
use App\Http\Controllers\Api\FeeDiscountController;
use App\Http\Controllers\Api\FeeGroupController;
use App\Http\Controllers\Api\FeeInvoiceController;
use App\Http\Controllers\Api\FeeMasterController;
use App\Http\Controllers\Api\FeeTypeController;
use App\Http\Controllers\Api\GradeController;
use App\Http\Controllers\Api\GuardianController;
use App\Http\Controllers\Api\GuardianResultAccessController;
use App\Http\Controllers\Api\LegacyFeeTypeController;
use App\Http\Controllers\Api\PostedFamilyReceiptController;
use App\Http\Controllers\Api\SchoolRoleController;
use App\Http\Controllers\Api\SchoolSessionController;
use App\Http\Controllers\Api\SectionController;
use App\Http\Controllers\Api\StaffController;
use App\Http\Controllers\Api\StaffAttendanceController;
use App\Http\Controllers\Api\TeachingAssignmentController;
use App\Http\Controllers\Api\ExamController;
use App\Http\Controllers\Api\ExamMarkController;
use App\Http\Controllers\Api\ExamResultReleaseController;
use App\Http\Controllers\Api\StaffLookupController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\StudentInquiryController;
use App\Http\Controllers\Api\SubjectController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\InstituteClaimController;
use App\Http\Controllers\SchoolController;
use App\Http\Controllers\SchoolUserController;
use App\Http\Middleware\AuthorizeAdminServices;
use App\Http\Middleware\RequireBranchModule;
use App\Http\Middleware\RequireSchoolPermission;
use App\Http\Middleware\ResolveSchoolPermissionTeam;
use App\Http\Middleware\RestrictPersonalAccessToken;
use App\Models\School;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
Route::post('/admin/login', [AuthController::class, 'adminLogin'])->middleware('throttle:6,1');

Route::prefix('admin/services')->middleware(['auth:sanctum', RestrictPersonalAccessToken::class, AuthorizeAdminServices::class])->whereIn('resource', array_keys(AdminServicesController::RESOURCES))->group(function () {
    Route::get('{resource}', [AdminServicesController::class, 'index']);
    Route::get('{resource}/options', [AdminServicesController::class, 'options']);
    Route::post('{resource}/preview', [AdminServicesController::class, 'previewPage'])->where('resource', 'school-pages');
    Route::post('{resource}', [AdminServicesController::class, 'store']);
    Route::patch('{resource}/{record}', [AdminServicesController::class, 'update']);
    Route::delete('{resource}/{record}', [AdminServicesController::class, 'destroy']);
});

Route::prefix('admin')->middleware(['auth:sanctum', RestrictPersonalAccessToken::class, 'can:moderateListings,'.School::class])->group(function () {
    Route::get('community/{resource}/{record}/download', [AdminCommunityController::class, 'download'])
        ->whereIn('resource', ['books', 'study-resources'])->whereNumber('record');
    Route::prefix('community')->whereIn('resource', array_keys(AdminCommunityController::RESOURCES))->group(function () {
        Route::get('{resource}', [AdminCommunityController::class, 'index']);
        Route::get('{resource}/options', [AdminCommunityController::class, 'options']);
        Route::post('{resource}', [AdminCommunityController::class, 'store']);
        Route::patch('{resource}/{record}', [AdminCommunityController::class, 'update']);
        Route::delete('{resource}/{record}', [AdminCommunityController::class, 'destroy']);
    });
    Route::prefix('platform')->whereIn('resource', array_keys(AdminPlatformController::RESOURCES))->group(function () {
        Route::get('{resource}', [AdminPlatformController::class, 'index']);
        Route::get('{resource}/options', [AdminPlatformController::class, 'options']);
        Route::post('{resource}', [AdminPlatformController::class, 'store']);
        Route::patch('{resource}/{record}', [AdminPlatformController::class, 'update']);
        Route::delete('{resource}/{record}', [AdminPlatformController::class, 'destroy']);
    });
    Route::prefix('directory')->whereIn('resource', array_keys(AdminDirectoryController::RESOURCES))->group(function () {
        Route::get('{resource}', [AdminDirectoryController::class, 'index']);
        Route::get('{resource}/options', [AdminDirectoryController::class, 'options']);
        Route::post('{resource}', [AdminDirectoryController::class, 'store']);
        Route::patch('{resource}/{record}', [AdminDirectoryController::class, 'update'])->whereNumber('record');
        Route::delete('{resource}/{record}', [AdminDirectoryController::class, 'destroy'])->whereNumber('record');
    });
    Route::get('directory/school-media/{record}/download', [AdminDirectoryController::class, 'downloadMedia'])->whereNumber('record');
    Route::put('directory/school-groups/{group}/branches/{branch}', [AdminDirectoryController::class, 'attachBranch'])
        ->whereNumber(['group', 'branch']);
    Route::get('listings/{branch}/assignments/{assignment}', [AdminDirectoryController::class, 'assignments'])
        ->whereNumber('branch')->whereIn('assignment', array_keys(AdminDirectoryController::ASSIGNMENTS));
    Route::put('listings/{branch}/assignments/{assignment}', [AdminDirectoryController::class, 'syncAssignments'])
        ->whereNumber('branch')->whereIn('assignment', array_keys(AdminDirectoryController::ASSIGNMENTS));
    Route::get('branches/{branch}/modules', [AdminBranchModuleController::class, 'index']);
    Route::patch('branches/{branch}/modules/{module}', [AdminBranchModuleController::class, 'update']);
    Route::delete('branches/{branch}/modules/{module}', [AdminBranchModuleController::class, 'reset']);
    Route::get('permissions', [UserController::class, 'permissionCatalogue']);
    Route::get('claims', [InstituteClaimController::class, 'queue']);
    Route::patch('claims/{claim}', [InstituteClaimController::class, 'review'])->whereNumber('claim');
    Route::get('cities', [AdminLocationController::class, 'cities']);
    Route::post('cities', [AdminLocationController::class, 'storeCity']);
    Route::patch('cities/{city}', [AdminLocationController::class, 'updateCity'])->whereNumber('city');
    Route::delete('cities/{city}', [AdminLocationController::class, 'deleteCity'])->whereNumber('city');
    Route::get('areas', [AdminLocationController::class, 'allAreas']);
    Route::patch('areas/{area}', [AdminLocationController::class, 'updateArea'])->whereNumber('area');
    Route::delete('areas/{area}', [AdminLocationController::class, 'deleteArea'])->whereNumber('area');
    Route::get('cities/{city}/areas', [AdminLocationController::class, 'areas'])->whereNumber('city');
    Route::post('cities/{city}/areas', [AdminLocationController::class, 'storeArea'])->whereNumber('city');
    Route::apiResource('listings', AdminListingController::class)->only(['index', 'store', 'show', 'update']);
    Route::post('listings/{listing}/verify', [AdminListingController::class, 'verify']);
    Route::post('listings/{listing}/publish', [AdminListingController::class, 'publish']);
    Route::post('listings/{listing}/suspend', [AdminListingController::class, 'suspend']);
});

Route::middleware(['auth:sanctum', RestrictPersonalAccessToken::class, ResolveSchoolPermissionTeam::class, RequireSchoolPermission::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/notifications', [AdminPlatformController::class, 'inbox']);
    Route::patch('/notifications/{record}', [AdminPlatformController::class, 'updateInbox']);
    Route::delete('/notifications/{record}', [AdminPlatformController::class, 'deleteInbox']);
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');
    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::patch('/users/{user}', [UserController::class, 'update']);
    Route::delete('/users/{user}', [UserController::class, 'destroy']);
    Route::get('/schools', [SchoolController::class, 'index']);
    Route::post('/schools', [SchoolController::class, 'store']);
    Route::get('/schools/{school}', [SchoolController::class, 'show']);
    Route::patch('/schools/{school}', [SchoolController::class, 'update']);
    Route::delete('/schools/{school}', [SchoolController::class, 'destroy']);
    Route::get('/schools/{school}/users', [SchoolUserController::class, 'index']);
    Route::post('/schools/{school}/users', [SchoolUserController::class, 'store']);
    Route::patch('/schools/{school}/users/{user}', [SchoolUserController::class, 'update']);
    Route::delete('/schools/{school}/users/{user}', [SchoolUserController::class, 'destroy']);
    Route::get('/schools/{school}/roles', [SchoolRoleController::class, 'index']);
    Route::get('/schools/{school}/roles/{role}/assigned-users', [SchoolRoleController::class, 'assignedUsers'])->whereNumber('role');
    Route::post('/schools/{school}/roles', [SchoolRoleController::class, 'store']);
    Route::patch('/schools/{school}/roles/{role}', [SchoolRoleController::class, 'update']);
    Route::delete('/schools/{school}/roles/{role}', [SchoolRoleController::class, 'destroy']);
    Route::apiResource('schools.grades', GradeController::class);
    Route::apiResource('schools.sessions', SchoolSessionController::class);
    Route::apiResource('schools.fee-discounts', FeeDiscountController::class);
    Route::apiResource('schools.fee-groups', FeeGroupController::class);
    Route::get('schools/{school}/fee-masters/{feeMaster}/assignments', [FeeMasterController::class, 'assignments']);
    Route::post('schools/{school}/fee-masters/{feeMaster}/assignments', [FeeMasterController::class, 'assignStudents']);
    Route::apiResource('schools.fee-masters', FeeMasterController::class);
    Route::get('/schools/{school}/expense-heads', [ExpenseController::class, 'heads']);
    Route::post('/schools/{school}/expense-heads', [ExpenseController::class, 'storeHead']);
    Route::patch('/schools/{school}/expense-heads/{head}', [ExpenseController::class, 'updateHead']);
    Route::delete('/schools/{school}/expense-heads/{head}', [ExpenseController::class, 'destroyHead']);
    Route::get('/schools/{school}/expenses', [ExpenseController::class, 'index']);
    Route::post('/schools/{school}/expenses', [ExpenseController::class, 'store']);
    Route::patch('/schools/{school}/expenses/{expense}', [ExpenseController::class, 'update']);
    Route::delete('/schools/{school}/expenses/{expense}', [ExpenseController::class, 'destroy']);
    Route::post('/schools/{school}/expenses/{expense}/settlement', [ExpenseController::class, 'settle'])->whereNumber('expense');
    Route::post('/schools/{school}/expenses/{expense}/journal-reversal', [ExpenseController::class, 'reverse'])->whereNumber('expense');
    Route::get('/schools/{school}/staff-lookups/{lookupType}', [StaffLookupController::class, 'index']);
    Route::post('/schools/{school}/staff-lookups/{lookupType}', [StaffLookupController::class, 'store']);
    Route::patch('/schools/{school}/staff-lookups/{lookupType}/{lookup}', [StaffLookupController::class, 'update']);
    Route::delete('/schools/{school}/staff-lookups/{lookupType}/{lookup}', [StaffLookupController::class, 'destroy']);
    Route::get('/schools/{school}/staff', [StaffController::class, 'index']);
    Route::post('/schools/{school}/staff', [StaffController::class, 'store']);
    Route::get('/schools/{school}/staff/{staff}', [StaffController::class, 'show']);
    Route::patch('/schools/{school}/staff/{staff}', [StaffController::class, 'update']);
    Route::delete('/schools/{school}/staff/{staff}', [StaffController::class, 'destroy']);
    Route::get('/schools/{school}/staff/{staff}/leave-balances', [StaffController::class, 'leaveBalances']);
    Route::post('/schools/{school}/staff/{staff}/leave-balances', [StaffController::class, 'storeLeaveBalance']);
    Route::patch('/schools/{school}/staff/{staff}/leave-balances/{balance}', [StaffController::class, 'updateLeaveBalance']);
    Route::delete('/schools/{school}/staff/{staff}/leave-balances/{balance}', [StaffController::class, 'destroyLeaveBalance']);
    Route::put('/schools/{school}/grades/{grade}/sections', [GradeController::class, 'syncSections']);
    Route::apiResource('schools.sections', SectionController::class);
    Route::apiResource('schools.subjects', SubjectController::class);
    Route::apiResource('schools.students', StudentController::class);
    Route::get('/schools/{school}/student-inquiries', [StudentInquiryController::class, 'index']);
    Route::post('/schools/{school}/student-inquiries', [StudentInquiryController::class, 'store']);
    Route::patch('/schools/{school}/student-inquiries/{inquiry}', [StudentInquiryController::class, 'update']);
    Route::delete('/schools/{school}/student-inquiries/{inquiry}', [StudentInquiryController::class, 'destroy']);
    Route::post('/schools/{school}/students/{student}/withdraw', [StudentController::class, 'withdraw']);
    Route::post('/schools/{school}/students/{student}/rejoin', [StudentController::class, 'rejoin']);
    Route::get('/schools/{school}/guardians', [GuardianController::class, 'index']);
    Route::post('/schools/{school}/guardians', [GuardianController::class, 'store']);
    Route::post('/schools/{school}/guardians/{guardian}/result-access', [GuardianResultAccessController::class, 'store'])->whereNumber('guardian');
    Route::delete('/schools/{school}/guardians/{guardian}/result-access/{link}', [GuardianResultAccessController::class, 'destroy'])->whereNumber(['guardian', 'link']);
    Route::get('/schools/{school}/guardians/{guardian}', [GuardianController::class, 'show']);
    Route::patch('/schools/{school}/guardians/{guardian}', [GuardianController::class, 'update']);
    Route::delete('/schools/{school}/guardians/{guardian}', [GuardianController::class, 'destroy']);
    Route::post('/schools/{school}/students/{student}/enrollments', [StudentController::class, 'enroll']);
    Route::get('/schools/{school}/attendance', [AttendanceController::class, 'index']);
    Route::put('/schools/{school}/attendance', [AttendanceController::class, 'update']);
    Route::get('/schools/{school}/timetable', [\App\Http\Controllers\Api\TimetableController::class, 'index'])->whereNumber('school');
    Route::put('/schools/{school}/timetable', [\App\Http\Controllers\Api\TimetableController::class, 'update'])->whereNumber('school');
    Route::get('/schools/{school}/timetable/setup', [\App\Http\Controllers\Api\TimetableSetupController::class, 'show'])->whereNumber('school');
    Route::put('/schools/{school}/timetable/setup', [\App\Http\Controllers\Api\TimetableSetupController::class, 'update'])->whereNumber('school');
    Route::get('/schools/{school}/teaching-assignments', [TeachingAssignmentController::class, 'index'])->whereNumber('school');
    Route::put('/schools/{school}/teaching-assignments', [TeachingAssignmentController::class, 'update'])->whereNumber('school');
    Route::apiResource('schools.exams', ExamController::class);
    Route::get('/schools/{school}/exams/{exam}/release', [ExamResultReleaseController::class, 'show'])->whereNumber('exam');
    Route::post('/schools/{school}/exams/{exam}/release', [ExamResultReleaseController::class, 'store'])->whereNumber('exam');
    Route::post('/schools/{school}/exams/{exam}/release/withdraw', [ExamResultReleaseController::class, 'withdraw'])->whereNumber('exam');
    Route::get('/schools/{school}/exams/{exam}/marks', [ExamMarkController::class, 'index'])->whereNumber('exam');
    Route::get('/schools/{school}/exams/{exam}/results', [ExamMarkController::class, 'results'])->whereNumber('exam');
    Route::put('/schools/{school}/exams/{exam}/marks', [ExamMarkController::class, 'update'])->whereNumber('exam');
    Route::post('/schools/{school}/exams/{exam}/archive', [ExamController::class, 'archive'])->whereNumber('exam');
    Route::post('/schools/{school}/exams/{exam}/unarchive', [ExamController::class, 'unarchive'])->whereNumber('exam');
    Route::get('/schools/{school}/staff-attendance', [StaffAttendanceController::class, 'index']);
    Route::put('/schools/{school}/staff-attendance', [StaffAttendanceController::class, 'update']);
    Route::get('/schools/{school}/fee-types', [FeeTypeController::class, 'index']);
    Route::post('/schools/{school}/fee-types', [FeeTypeController::class, 'store']);
    Route::get('/schools/{school}/fee-types/{feeType}', [FeeTypeController::class, 'show']);
    Route::patch('/schools/{school}/fee-types/{feeType}', [FeeTypeController::class, 'update']);
    Route::delete('/schools/{school}/fee-types/{feeType}', [FeeTypeController::class, 'destroy']);
    Route::get('/schools/{school}/legacy-fee-types', [LegacyFeeTypeController::class, 'index']);
    Route::post('/schools/{school}/legacy-fee-types', [LegacyFeeTypeController::class, 'store']);
    Route::patch('/schools/{school}/legacy-fee-types/{feeType}', [LegacyFeeTypeController::class, 'update']);
    Route::delete('/schools/{school}/legacy-fee-types/{feeType}', [LegacyFeeTypeController::class, 'destroy']);
    Route::get('/schools/{school}/fee-years', [FeeInvoiceController::class, 'years']);
    Route::get('/schools/{school}/fee-students', [FeeInvoiceController::class, 'students']);
    Route::get('/schools/{school}/fee-invoices', [FeeInvoiceController::class, 'index']);
    Route::post('/schools/{school}/fee-invoices', [FeeInvoiceController::class, 'store']);
    Route::delete('/schools/{school}/fee-invoices/{feeInvoice}', [FeeInvoiceController::class, 'destroy']);
    Route::post('/schools/{school}/fee-invoices/{feeInvoice}/payments', [FeeInvoiceController::class, 'recordPayment']);
    Route::get('/schools/{school}/family-fee-receipts', [FamilyFeeReceiptController::class, 'index']);
    Route::post('/schools/{school}/family-fee-receipts', [FamilyFeeReceiptController::class, 'store']);
});

Route::middleware(['auth:sanctum', RestrictPersonalAccessToken::class, ResolveSchoolPermissionTeam::class])->group(function (): void {
    Route::get('/schools/{school}/notices', [BranchNoticeController::class, 'index'])->whereNumber('school');
    Route::post('/schools/{school}/notices', [BranchNoticeController::class, 'store'])->whereNumber('school');
    Route::patch('/schools/{school}/notices/{notice}', [BranchNoticeController::class, 'update'])->whereNumber(['school', 'notice']);
    Route::get('/schools/{school}/v4-defaulters', V4DefaultersController::class)->whereNumber('school');
    Route::get('/schools/{school}/finance-reconciliation', [BranchFinanceReconciliationReportController::class, 'index'])->whereNumber('school');
    Route::get('/schools/{school}/finance-reader', [BranchFinanceReconciliationReportController::class, 'index'])->whereNumber('school')->name('finance.pilot.reader');
    Route::get('/schools/{school}/finance-audit', [BranchFinanceAuditController::class, 'index'])->whereNumber('school');
    Route::prefix('/schools/{school}/accounting-periods')->where(['school' => '[0-9]+'])->group(function (): void {
        Route::get('/', [BranchAccountingPeriodController::class, 'index']);
        Route::get('/overview', [BranchAccountingPeriodController::class, 'overview']);
        Route::patch('/timezone', [BranchAccountingPeriodController::class, 'configureTimezone']);
        Route::post('/opening-balances', [BranchAccountingPeriodController::class, 'openingBalances']);
        Route::post('/', [BranchAccountingPeriodController::class, 'store']);
        Route::post('/{period}/close', [BranchAccountingPeriodController::class, 'close'])->whereNumber('period');
    });

    Route::get('/schools/{school}/posted-family-receipts', [PostedFamilyReceiptController::class, 'index'])->whereNumber('school');
    Route::get('/schools/{school}/posted-family-receipts/charges', [PostedFamilyReceiptController::class, 'charges'])->whereNumber('school');
    Route::post('/schools/{school}/posted-family-receipts', [PostedFamilyReceiptController::class, 'store'])
        ->whereNumber('school');
    Route::post('/schools/{school}/posted-family-receipts/{receipt}/reversal', [PostedFamilyReceiptController::class, 'reverse'])
        ->whereNumber(['school', 'receipt']);
});

Route::get('/schools/{school}/students/{student}/media/{kind}', [StudentController::class, 'media'])
    ->where('kind', 'photo|document')
    ->middleware(['signed:relative', RequireBranchModule::class.':students'])
    ->name('students.media');

Route::get('/schools/{school}/guardians/{guardian}/media/{kind}', [GuardianController::class, 'media'])
    ->where('kind', 'father|mother|guardian')
    ->middleware(['signed:relative', RequireBranchModule::class.':guardians'])
    ->name('guardians.media');

Route::get('/schools/{school}/expenses/{expense}/attachment', [ExpenseController::class, 'attachment'])
    ->middleware(['signed:relative', RequireBranchModule::class.':expenses'])
    ->name('expenses.attachment');
