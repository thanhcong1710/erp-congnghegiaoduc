<?php

use Illuminate\Http\Request;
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

Route::group(['middleware' => 'api'], function ($router) {
    Route::post('partner/payment/info', 'PartnerController@getDataCreverse');
    Route::prefix('auth')->group(function () {
        Route::post('login', 'AuthController@login');
        Route::post('register', 'AuthController@register');
        Route::post('forgot-password', 'AuthController@forgotPassword');
        Route::post('reset-password', 'AuthController@resetPassword');
    });
    Route::get('test-auto/{student_id}', 'JobsController@testAuto');
    // Báo cáo buổi học gửi phụ huynh (public, truy cập bằng token)
    Route::get('public/lesson-report/{token}', 'LessonReportsController@publicReport');
    // Zalo OA (public): webhook sự kiện + callback cấp quyền OA – chỉ hoạt động khi .env có ZALO_APP_ID/ZALO_APP_SECRET
    Route::post('zalo/webhook', 'Zalo\\ZaloWebhookController@handle');
    Route::get('zalo/oauth/callback', 'Zalo\\ZaloOaController@oauthCallback');
    Route::group(['middleware' => ['jwt.auth', 'track.activity']], function ($router) {
        Route::post('revoke-token', 'AuthController@revokeToken');
        // Tải kết quả import (mở tab mới kèm ?token=, chỉ người tạo được tải)
        Route::get('export/import/{import_id}', 'ExportsController@import');
        Route::get('menu', 'MenuController@index');
        Route::post('auth/logout', 'AuthController@logout');
        Route::post('auth/switch-role', 'AuthController@switchRole'); // đổi vai trò (tài khoản nhiều role)
        Route::prefix('zalo')->namespace('Zalo')->group(function () {
            Route::get('status', 'ZaloOaController@status');
            Route::get('settings', 'ZaloOaController@settings');
            Route::post('settings/save', 'ZaloOaController@saveSettings');
            Route::get('oauth/url', 'ZaloOaController@oauthUrl');
            Route::post('oauth/manual-token', 'ZaloOaController@manualToken');
            Route::post('oauth/refresh', 'ZaloOaController@refreshNow');
            Route::post('oauth/disconnect', 'ZaloOaController@disconnect');
            Route::post('zns/test', 'ZaloOaController@testZns');
            Route::post('followers', 'ZaloOaController@followers');
            Route::get('followers/{id}/messages', 'ZaloOaController@messages');
            Route::post('followers/reply', 'ZaloOaController@reply');
            Route::post('followers/request-info', 'ZaloOaController@requestInfo');
            Route::post('followers/link', 'ZaloOaController@link');
            Route::post('followers/unlink', 'ZaloOaController@unlink');
            Route::post('followers/assign', 'ZaloOaController@assign');
            Route::post('followers/sync', 'ZaloOaController@sync');
            Route::post('parents/search', 'ZaloOaController@searchParents');
            Route::get('parents/{parent_id}/card', 'ZaloOaController@parentCard');
            Route::post('parents/code', 'ZaloOaController@parentCode');
            Route::get('members', 'ZaloOaController@members');
            Route::post('members/users', 'ZaloOaController@searchUsers');
            Route::post('members/save', 'ZaloOaController@saveMember');
            Route::post('members/revoke', 'ZaloOaController@revokeMember');
            Route::post('handover', 'ZaloOaController@handover');
            Route::get('handovers', 'ZaloOaController@handovers');
        });
        Route::prefix('system')->group(function () {
            Route::get('branches', 'SystemController@getAllBranches');
            Route::get('roles', 'SystemController@getRoles');
            Route::get('sources', 'SystemController@getSources');
            Route::get('source_detail', 'SystemController@getSourceDetail');
            Route::get('provinces', 'SystemController@getProvinces');
            Route::get('jobs', 'SystemController@getJobs');
            Route::get('methods', 'SystemController@getMethods');
            Route::get('/provinces/{province_id}/districts', 'SystemController@getDistrictsByProvice');
            Route::get('branches-has-user', 'SystemController@getBranchesHasUser');
            Route::get('products', 'SystemController@getProducts');
            Route::get('subjects', 'SystemController@getSubjects');
            Route::get('shifts', 'SystemController@getShifts');
            Route::get('rooms/{branch_id}', 'SystemController@getRooms');
            Route::get('cms/{branch_id}', 'SystemController@getCMs');
            Route::get('ecs/{branch_id}', 'SystemController@getECs');
            Route::get('teachers/{branch_id}', 'SystemController@getTeachers');
            Route::post('get-enddate-in-class', 'SystemController@getEndDateInClass');
            Route::post('get-class-active-by-branch-product', 'SystemController@getClassesActiveByBranchProduct');
            Route::get('programs/{product_id}', 'SystemController@getProgramsByProduct');
            Route::get('program-subs/{product_id}', 'SystemController@getProgramSubsByProduct');
            Route::get('tuition-fees', 'SystemController@getTuitionFees');
            Route::get('b2b/sources', 'SystemController@getB2BSources');
            Route::get('ta/{branch_id}', 'SystemController@getTAs');
            Route::get('get-class-by-cm/{cm_id}', 'SystemController@getClassByCM');
        });
        Route::prefix('user')->group(function () {
            Route::post('update-info', 'UserController@updateInfo');
            Route::post('change-password', 'UserController@changePassword');
            Route::post('upload-avatar', 'UserController@uploadAvatar');
        });
        Route::prefix('roles')->group(function () {
            Route::get('{id}', 'RolesController@info');
            Route::post('create', 'RolesController@create');
            Route::post('delete', 'RolesController@delete');
            Route::post('list', 'RolesController@list');
            Route::post('permissions', 'RolesController@permissions');
        });
        Route::prefix('permissions')->group(function () {
            Route::post('list', 'PermissionsController@list');
            Route::get('show/{id}', 'PermissionsController@show');
            Route::post('add', 'PermissionsController@add');
            Route::post('update', 'PermissionsController@update');
            Route::post('delete', 'PermissionsController@delete');
            Route::get('groups', 'PermissionsController@getGroups');
        });
        Route::prefix('permission-groups')->group(function () {
            Route::post('list', 'PermissionGroupsController@list');
            Route::get('show/{id}', 'PermissionGroupsController@show');
            Route::post('add', 'PermissionGroupsController@add');
            Route::post('update', 'PermissionGroupsController@update');
            Route::post('delete', 'PermissionGroupsController@delete');
        });
        Route::prefix('users')->group(function () {
            Route::post('list', 'UserController@list');
            Route::post('add', 'UserController@add');
            Route::get('{user_id}', 'UserController@info');
            Route::post('update/{user_id}', 'UserController@update');
            Route::get('get-data/users-manager', 'UserController@getUsersManager');
            Route::get('get-data/all', 'UserController@getAllUsers');
        });
        Route::prefix('crm')->group(function () {
            Route::post('imports/list', 'ImportsController@list');
            Route::post('imports/upload', 'ImportsController@upload');
            Route::post('imports/assign', 'ImportsController@assign');
            Route::post('imports/detail', 'ImportsController@detail');
            Route::post('parents/list', 'ParentsController@list');
            Route::post('parents/detail-list', 'ParentsController@detailList');
            Route::post('parents/validate_phone', 'ParentsController@validatePhone');
            Route::post('parents/overwrite', 'ParentsController@overwrite');
            Route::post('parents/validate_c2c_phone', 'ParentsController@validateC2CPhone');
            Route::post('parents/add', 'ParentsController@add');
            Route::get('parents/show/{parent_id}', 'ParentsController@show');
            Route::post('parents/update', 'ParentsController@update');
            Route::post('parents/change_status', 'ParentsController@changeStatus');
            Route::post('parents/change_level', 'ParentsController@changeLevel');
            Route::post('parents/assign', 'ParentsController@assign');
            Route::post('parents/update_next_care_date', 'ParentsController@updateNextCareDate');
            Route::get('parents/get_logs/{parent_id}', 'ParentsController@getLogs');
            Route::post('care/list', 'ParentCareController@list');
            Route::get('care/users', 'ParentCareController@getCareUsers');
            Route::get('care/get_all_data/{parent_id}', 'ParentCareController@getAllDataByParent');
            Route::post('care/add', 'ParentCareController@add');
            Route::post('parents/send_sms', 'ParentsController@sendSms');
            Route::post('students/add', 'StudentsController@add');
            Route::get('students/get_all_data/{parent_id}', 'StudentsController@getAllDataByParent');
            Route::post('students/checkin', 'StudentsController@checkin');
            Route::post('parents/assign_list', 'ParentsController@assignList');
            // QL bàn giao data: thống kê data mình tạo đã bàn giao + gợi ý chia đều data mới cho Sale
            Route::post('handovers/data', 'ParentHandoversController@data');
            Route::post('handovers/assign', 'ParentHandoversController@assign');
            // Đội Sale: Trưởng nhóm KD tạo tài khoản + bật/khoá Sale cấp dưới
            Route::get('sale-team/list', 'SaleTeamController@list');
            Route::post('sale-team/add', 'SaleTeamController@add');
            Route::post('sale-team/status', 'SaleTeamController@updateStatus');
            Route::get('ticket/get_all_data/{parent_id}', 'ParentsController@getAllDataTicketByParent');
            Route::post('ticket/add', 'ParentsController@addTicket');
            Route::post('ticket/update', 'ParentsController@updateTicket');
            Route::post('parents/upload-avatar', 'ParentsController@uploadAvatar');
            Route::get('parents/get_vouchers/{parent_id}', 'ParentsController@getVouchers');
        });

        Route::prefix('lms')->group(function () {
            Route::post('checkin/list', 'CheckinController@list');
            Route::post('checkin/add', 'CheckinController@add');
            Route::post('checkin/student/checked', 'CheckinController@studentChecked');
            Route::post('checkin/upgrade', 'CheckinController@studentUpgrade');
            Route::prefix('students')->group(function () {
                Route::post('list', 'StudentsController@list');
                Route::match(['get', 'post'], 'show/{student_id}', 'StudentsController@show');
                Route::match(['get', 'post'], '{student_id}/detail', 'StudentsController@show');
                Route::post('update', 'StudentsController@update');
                Route::post('search-contract', 'StudentsController@searchContract');
                Route::post('logs', 'StudentsController@logs');
                Route::post('contracts', 'StudentsController@contracts');
                Route::post('sessions', 'StudentsController@sessions');
                Route::post('assessments', 'StudentsController@assessments');
                Route::post('operating', 'StudentsController@operating');
                Route::post('transfers', 'StudentsController@operating');
                Route::post('upload-avatar', 'StudentsController@uploadAvatar');
                Route::post('upload-file', 'StudentsController@uploadFile');
                Route::post('upload_files', 'StudentsController@uploadFile');
                Route::post('get-files', 'StudentsController@getFile');
                Route::post('files', 'StudentsController@getFile');
                Route::post('delete-file', 'StudentsController@deleteFile');
                Route::post('update-birthday', 'StudentsController@updateBirthday');
                Route::post('delete_files', 'StudentsController@deleteFile');
                Route::post('validate_lms', 'StudentsController@validateLMS');
                Route::post('cares', 'StudentCaresController@list');
                Route::post('cares/add', 'StudentCaresController@add');
                Route::post('cares/delete', 'StudentCaresController@delete');
            });

            Route::post('contracts/load-tuition-fee', 'ContractsController@loadTuitionFee');
            Route::post('contracts/load-materials', 'ContractsController@loadMaterials');
            Route::post('contracts/load-discount-code', 'ContractsController@loadDiscountCode');
            Route::post('contracts/check-coupon', 'ContractsController@checkCoupon');
            Route::post('contracts/add', 'ContractsController@add');
            Route::post('contracts/list', 'ContractsController@list');
            Route::post('contracts/delete', 'ContractsController@delete');
            Route::post('contracts/exit-depost', 'ContractsController@exitDepost');
            Route::get('contracts/show/{contract_id}', 'ContractsController@show');
            Route::post('contracts/estimate-end-date', 'ContractsController@estimateEndDate');
            Route::post('contracts/update', 'ContractsController@update');
            Route::post('contracts/add-receipt', 'ContractsController@addReceipt');
            Route::get('contracts/receipts/{contract_id}', 'ContractsController@getReceipts');
            Route::get('contracts/print/{contract_id}', 'ContractsController@print');
            Route::get('tuition_transfer/print/{contract_id}', 'TuitionTransfersController@print');
            Route::post('accounting/charges/list', 'ChargesController@list');
            Route::post('accounting/waitcharges/list', 'ChargesController@waitchargesList');
            Route::post('accounting/charges/add', 'ChargesController@add');
            Route::post('accounting/charges/update', 'ChargesController@update');
            Route::post('accounting/waitcharge-approve/list', 'ChargesController@waitchargeApproveList');
            Route::get('accounting/waitcharge-approve/{id}', 'ChargesController@getWaitchargeApproveInfo');
            Route::post('accounting/waitcharge-approve/update', 'ChargesController@approve');
            Route::get('accounting/waitcharge-print/{id}', 'ChargesController@printWaitcharge');
            Route::post('enrolments/load-classes', 'EnrolmentsController@loadClasses');
            Route::get('enrolments/info-class/{class_id}', 'EnrolmentsController@getClassInfo');
            Route::post('enrolments/get-students-add', 'EnrolmentsController@getStudentsAdd');
            Route::post('enrolments/add-student', 'EnrolmentsController@addStudent');
            Route::post('enrolments/withdraw', 'EnrolmentsController@withdraw');
            Route::post('enrolments/get-contract-join', 'EnrolmentsController@getContractJoin');

            // Evaluations & Tests (UCREA & IG.BH)
            Route::prefix('evaluations')->group(function () {
                Route::get('tests', 'Lms\LmsTestConfigController@index');
                Route::get('configs/{testSeq}', 'Lms\LmsTestConfigController@getConfig');
                Route::post('configs/{testSeq}', 'Lms\LmsTestConfigController@updateConfig');

                // UCREA
                Route::prefix('ucrea')->group(function () {
                    Route::get('results', 'Lms\UcreaEvaluationController@getResults');
                    Route::get('init-data', 'Lms\UcreaEvaluationController@getInitData');
                    Route::get('results/{id}', 'Lms\UcreaEvaluationController@getResultDetail');
                    Route::post('results', 'Lms\UcreaEvaluationController@createResult');
                    Route::post('results/{id}/grade', 'Lms\UcreaEvaluationController@saveGrade');
                    Route::delete('results/{id}', 'Lms\UcreaEvaluationController@deleteResult');
                });

                // IG.BH Diagnostic
                Route::prefix('igbh')->group(function () {
                    Route::get('results', 'Lms\IgbhEvaluationController@getResults');
                    Route::get('init-data', 'Lms\IgbhEvaluationController@getInitData');
                    Route::get('results/{id}', 'Lms\IgbhEvaluationController@getResultDetail');
                    Route::post('results', 'Lms\IgbhEvaluationController@createResult');
                    Route::post('results/{id}/grade', 'Lms\IgbhEvaluationController@saveGrade');
                    Route::delete('results/{id}', 'Lms\IgbhEvaluationController@deleteResult');
                });

                // IG.BH Weekly
                Route::prefix('weekly')->group(function () {
                    Route::get('results', 'Lms\IgbhWeeklyEvaluationController@getResults');
                    Route::get('init-data', 'Lms\IgbhWeeklyEvaluationController@getInitData');
                    Route::post('existing-weeks', 'Lms\IgbhWeeklyEvaluationController@getExistingWeeks');
                    Route::post('results', 'Lms\IgbhWeeklyEvaluationController@createResult');
                    Route::get('results/{id}', 'Lms\IgbhWeeklyEvaluationController@getResultDetail');
                    Route::post('results/{id}/grade', 'Lms\IgbhWeeklyEvaluationController@saveGrade');
                    Route::post('results/{id}/status', 'Lms\IgbhWeeklyEvaluationController@updateStatus');
                    Route::delete('results/{id}', 'Lms\IgbhWeeklyEvaluationController@deleteResult');
                });

                // IG.BH Summative
                Route::prefix('summative')->group(function () {
                    Route::get('classes', 'Lms\IgbhClassSummativeEvaluationController@getResults');
                    Route::get('classes/init-data', 'Lms\IgbhClassSummativeEvaluationController@getInitData');
                    Route::post('classes', 'Lms\IgbhClassSummativeEvaluationController@createResult');
                    Route::get('classes/{id}', 'Lms\IgbhClassSummativeEvaluationController@getClassData');
                    Route::post('classes/{id}/status', 'Lms\IgbhClassSummativeEvaluationController@updateStatus');
                    Route::delete('classes/{id}', 'Lms\IgbhClassSummativeEvaluationController@deleteResult');

                    Route::get('results', 'Lms\IgbhSummativeEvaluationController@getResults');
                    Route::get('results/{id}/report', 'Lms\IgbhSummativeEvaluationController@getReport');
                    Route::get('results/{id}/form', 'Lms\IgbhSummativeEvaluationController@getFormData');
                    Route::post('results/{id}/grade', 'Lms\IgbhSummativeEvaluationController@saveFormData');
                    Route::delete('results/{id}', 'Lms\IgbhSummativeEvaluationController@deleteResult');
                });
            });
            Route::post('enrolments/contract-join', 'EnrolmentsController@contractJoin');

            Route::post('reserves/list', 'ReservesController@list');
            Route::post('reserves/search-student', 'ReservesController@searchStudent');
            Route::post('reserves/add', 'ReservesController@add');
            Route::post('reserves/delete', 'ReservesController@delete');
            Route::post('reserves/list-multi', 'ReservesController@listMulti');
            Route::post('reserves/delete-multi', 'ReservesController@deleteMulti');
            Route::post('reserves/add-multi', 'ReservesController@addMulti');
            Route::get('reserves/show/{reserve_id}', 'ReservesController@show');
            Route::get('reserves-multi/show/{reserve_id}', 'ReservesController@showMulti');
            Route::post('reserves/approve', 'ReservesController@approve');
            Route::post('reserves/approve-multi', 'ReservesController@approveMulti');
            Route::get('reserves/logs/{student_id}', 'ReservesController@getLogsByStudent');
            Route::get('reserves/print/{id}', 'ReservesController@print');

            Route::post('class_transfers/list', 'ClassTransfersController@list');
            Route::post('class_transfers/search-student', 'ClassTransfersController@searchStudent');
            Route::post('class_transfers/get-left-sessions', 'ClassTransfersController@getLeftSessions');
            Route::post('class_transfers/add', 'ClassTransfersController@add');
            Route::get('class_transfers/show/{class_transfer_id}', 'ClassTransfersController@show');
            Route::get('class_transfers/logs/{student_id}', 'ClassTransfersController@getLogsByStudent');
            Route::post('class_transfers/add-semester', 'ClassTransfersController@addSemester');

            Route::post('branch_transfers/list', 'BranchTransfersController@list');
            Route::post('branch_transfers/search-student', 'BranchTransfersController@searchStudent');
            Route::post('branch_transfers/get-data-from-contract', 'BranchTransfersController@getDataFromContractActive');
            Route::post('branch_transfers/get-data-to-contract', 'BranchTransfersController@getDataContractActiveByTransferDate');
            Route::post('branch_transfers/add', 'BranchTransfersController@add');
            Route::get('branch_transfers/show/{reserve_id}', 'BranchTransfersController@show');
            Route::post('branch_transfers/approve', 'BranchTransfersController@approve');
            Route::get('branch_transfers/logs/{student_id}', 'BranchTransfersController@getLogsByStudent');

            Route::post('tuition_transfers/list', 'TuitionTransfersController@list');
            Route::post('tuition_transfers/search-student', 'TuitionTransfersController@searchStudent');
            Route::post('tuition_transfers/get-data-contract', 'TuitionTransfersController@getDataContractActive');
            Route::post('tuition_transfers/prepare-transfer-data', 'TuitionTransfersController@prepareTransferData');
            Route::post('tuition_transfers/add', 'TuitionTransfersController@add');
            Route::get('tuition_transfers/show/{reserve_id}', 'TuitionTransfersController@show');
            Route::post('tuition_transfers/approve', 'TuitionTransfersController@approve');

            Route::prefix('exchanges')->group(function () {
                Route::post('list', 'ExchangesController@list');
                Route::post('search-student', 'ExchangesController@searchStudent');
                Route::post('get-data-from-contract', 'ExchangesController@getDataFromContractActive');
                Route::post('get-data-to-contract', 'ExchangesController@getDataContractExchange');
                Route::post('add', 'ExchangesController@add');
            });

            Route::prefix('refunds')->group(function () {
                Route::post('list', 'RefundsController@list');
                Route::post('search-student', 'RefundsController@searchStudent');
                Route::post('student-contracts', 'RefundsController@studentContracts');
                Route::post('add', 'RefundsController@add');
                Route::post('approve', 'RefundsController@approve');
                Route::post('delete', 'RefundsController@delete');
            });

            Route::prefix('attendances')->group(function () {
                Route::post('search-students', 'AttendancesController@searchStudents');
                Route::post('session-students', 'AttendancesController@sessionStudents');
                Route::post('load-classes', 'AttendancesController@loadClasses');
                Route::post('load-students', 'AttendancesController@loadStudents');
                Route::post('save', 'AttendancesController@save');
                Route::get('loadReSessions/{class_id}', 'AttendancesController@loadReSessions');
                Route::post('addReSession', 'AttendancesController@addReSession');
                Route::post('updateReSession', 'AttendancesController@updateReSession');
                Route::prefix('extra')->group(function () {
                    Route::post('list', 'ExtraSessionsController@list');
                    Route::post('search-students', 'ExtraSessionsController@searchStudents');
                    Route::get('teachers', 'ExtraSessionsController@teachers');
                    Route::post('save', 'ExtraSessionsController@save');
                    Route::post('delete', 'ExtraSessionsController@delete');
                });
            });
            Route::prefix('lesson-reports')->group(function () {
                Route::get('filters', 'LessonReportsController@filters');
                Route::post('sessions', 'LessonReportsController@sessions');
                Route::get('show/{schedule_id}', 'LessonReportsController@show');
                Route::post('save', 'LessonReportsController@save');
                Route::post('status', 'LessonReportsController@updateStatus');
                Route::get('copy-sources/{schedule_id}', 'LessonReportsController@copySources');
                Route::post('teacher-timetable', 'LessonReportsController@teacherTimetable');
                Route::get('plans/products', 'LessonReportsController@planProducts');
                Route::post('plans/list', 'LessonReportsController@planList');
                Route::post('plans/save', 'LessonReportsController@planSave');
                Route::post('plans/delete', 'LessonReportsController@planDelete');
                Route::get('zalo-recipients/{schedule_id}', 'LessonReportsController@zaloRecipients');
                Route::post('zalo-send', 'LessonReportsController@zaloSend');
                Route::post('images/upload', 'LessonReportsController@uploadImage');
                Route::post('images/delete', 'LessonReportsController@deleteImage');
                Route::post('images/upload-video', 'LessonReportsController@uploadVideoChunk');
                Route::post('images/status', 'LessonReportsController@mediaStatus');
            });
            Route::prefix('assessments')->group(function () {
                Route::post('add', 'AssessmentsController@add');
                Route::post('list', 'AssessmentsController@list');
                Route::post('delete', 'AssessmentsController@delete');
                Route::get('show/{id}', 'AssessmentsController@show');
                Route::post('update', 'AssessmentsController@update');
                Route::post('search-student', 'AssessmentsController@searchStudent');
            });
            Route::prefix('teachers')->group(function () {
                Route::post('list', 'TeachersController@list');
                Route::get('show/{id}', 'TeachersController@show');
                Route::post('update', 'TeachersController@update');
            });
            Route::prefix('reports')->group(function () {
                Route::get('init-filters', 'ReportsController@initFilters');
                Route::post('init-filters', 'ReportsController@initFilters');
                Route::post('overview', 'ReportsController@overviewReport');
                Route::post('overview-contracts', 'ReportsController@overviewContracts');
                Route::post('overview-debt-payments', 'ReportsController@overviewDebtPayments');
                Route::post('business', 'ReportsController@businessReport');
                Route::post('save-targets', 'ReportsController@saveTargets');
                // Báo cáo theo vai trò (05+) – phân quyền tại App\Services\ReportAccess
                Route::get('catalog', 'RoleReportsController@init');
                Route::post('role-data', 'RoleReportsController@data');

                Route::post('01', 'ReportsController@report01');
                Route::post('02a', 'ReportsController@report02a');
                Route::post('02b', 'ReportsController@report02b');
                Route::post('02c', 'ReportsController@report02c');
                Route::post('05', 'ReportsController@report05');
                Route::post('06', 'ReportsController@report06');
                Route::post('07', 'ReportsController@report07');
                Route::post('08', 'ReportsController@report08');
                Route::post('09', 'ReportsController@report09');
                Route::post('10', 'ReportsController@report10');
                Route::post('11', 'ReportsController@report11');

                Route::post('101', 'ReportsController@report101');
                Route::post('102', 'ReportsController@report102');
                Route::post('103', 'ReportsController@report103');
                Route::post('104', 'ReportsController@report104');

                Route::post('202', 'ReportsController@report202');
                Route::post('203', 'ReportsController@report203');
            });
            Route::prefix('exports')->group(function () {
                Route::get('report01/{key}/{value}', 'ExportsController@report01');
                Route::get('report02a/{key}/{value}', 'ExportsController@report02a');
                Route::get('report02b/{key}/{value}', 'ExportsController@report02b');
                Route::get('report02c/{key}/{value}', 'ExportsController@report02c');
                Route::get('report05/{key}/{value}', 'ExportsController@report05');
                Route::get('report06/{key}/{value}', 'ExportsController@report06');
                Route::get('report07/{key}/{value}', 'ExportsController@report07');
                Route::get('report08/{key}/{value}', 'ExportsController@report08');
                Route::get('report09/{key}/{value}', 'ExportsController@report09');
                Route::get('report10/{key}/{value}', 'ExportsController@report10');
                Route::get('report11/{key}/{value}', 'ExportsController@report11');

                Route::get('report101/{key}/{value}', 'ExportsController@report101');
                Route::get('report102/{key}/{value}', 'ExportsController@report102');
                Route::get('report103/{key}/{value}', 'ExportsController@report103');
                Route::get('report104/{key}/{value}', 'ExportsController@report104');

                Route::get('report202/{key}/{value}', 'ExportsController@report202');
                Route::get('report203/{key}/{value}', 'ExportsController@report203');
            });
        });

        Route::prefix('settings')->group(function () {
            Route::prefix('classes')->group(function () {
                Route::post('load-classes', 'ClassesController@loadClasses');
                Route::post('save', 'ClassesController@save');
                Route::post('calc-end-date', 'ClassesController@calcEndDate');
                Route::get('info-config/{class_id}', 'ClassesController@infoConfig');
                Route::post('sessions', 'ClassesController@listSessions');
                Route::post('update-schedule', 'ClassesController@updateSchedule');
            });
            Route::prefix('tuition-fees')->group(function () {
                Route::post('add', 'TuitionFeesController@add');
                Route::post('list', 'TuitionFeesController@list');
                Route::post('delete', 'TuitionFeesController@delete');
                Route::get('show/{id}', 'TuitionFeesController@show');
                Route::post('update', 'TuitionFeesController@update');
            });
            Route::prefix('branches')->group(function () {
                Route::post('add', 'BranchesController@add');
                Route::post('list', 'BranchesController@list');
                Route::post('delete', 'BranchesController@delete');
                Route::get('show/{id}', 'BranchesController@show');
                Route::post('update', 'BranchesController@update');
            });
            Route::prefix('products')->group(function () {
                Route::post('add', 'ProductsController@add');
                Route::post('list', 'ProductsController@list');
                Route::get('groups', 'ProductsController@groups');
                Route::post('delete', 'ProductsController@delete');
                Route::get('show/{id}', 'ProductsController@show');
                Route::post('update', 'ProductsController@update');
            });
            Route::prefix('programs')->group(function () {
                Route::post('add', 'ProgramsController@add');
                Route::post('list', 'ProgramsController@list');
                Route::post('delete', 'ProgramsController@delete');
                Route::get('show/{id}', 'ProgramsController@show');
                Route::post('update', 'ProgramsController@update');
            });
            Route::prefix('rooms')->group(function () {
                Route::post('add', 'RoomsController@add');
                Route::post('list', 'RoomsController@list');
                Route::post('delete', 'RoomsController@delete');
                Route::get('show/{id}', 'RoomsController@show');
                Route::post('update', 'RoomsController@update');
            });
            Route::prefix('shifts')->group(function () {
                Route::post('add', 'ShiftsController@add');
                Route::post('list', 'ShiftsController@list');
                Route::post('delete', 'ShiftsController@delete');
                Route::get('show/{id}', 'ShiftsController@show');
                Route::post('update', 'ShiftsController@update');
            });
            Route::prefix('holidays')->group(function () {
                Route::post('add', 'HolidaysController@add');
                Route::post('list', 'HolidaysController@list');
                Route::post('delete', 'HolidaysController@delete');
                Route::get('show/{id}', 'HolidaysController@show');
                Route::post('update', 'HolidaysController@update');
                Route::post('update-enrolment-last-date', 'HolidaysController@updateEnrolmentLastDate');
            });
            Route::prefix('subjects')->group(function () {
                Route::post('add', 'SubjectsController@add');
                Route::post('list', 'SubjectsController@list');
                Route::post('delete', 'SubjectsController@delete');
                Route::get('show/{id}', 'SubjectsController@show');
                Route::post('update', 'SubjectsController@update');
            });
            Route::prefix('sources')->group(function () {
                Route::get('list', 'SourcesController@listSources');
                Route::post('save', 'SourcesController@saveSource');
                Route::post('delete', 'SourcesController@deleteSource');
                Route::post('details', 'SourcesController@listDetails');
                Route::post('details/save', 'SourcesController@saveDetail');
                Route::post('details/toggle', 'SourcesController@toggleDetail');
                Route::post('details/delete', 'SourcesController@deleteDetail');
            });
            Route::prefix('discount-codes')->group(function () {
                Route::post('add', 'DiscountCodesController@add');
                Route::post('list', 'DiscountCodesController@list');
                Route::post('delete', 'DiscountCodesController@delete');
                Route::get('show/{id}', 'DiscountCodesController@show');
                Route::post('update', 'DiscountCodesController@update');
            });
        });

        Route::prefix('marketing')->group(function () {
            Route::prefix('campaigns')->group(function () {
                Route::post('list', 'CampaignsController@list');
                Route::post('add', 'CampaignsController@add');
                Route::get('show/{id}', 'CampaignsController@show');
                Route::post('update', 'CampaignsController@update');
            });
            Route::prefix('coupons')->group(function () {
                Route::post('list', 'CouponsController@list');
                Route::post('update', 'CouponsController@update');
            });
            Route::prefix('b2b/sources')->group(function () {
                Route::post('add', 'B2BSourcesController@add');
                Route::post('list', 'B2BSourcesController@list');
                Route::post('delete', 'B2BSourcesController@delete');
                Route::get('show/{id}', 'B2BSourcesController@show');
                Route::post('update', 'B2BSourcesController@update');
            });
            Route::prefix('b2b/campaigns')->group(function () {
                Route::post('list', 'B2BCampaignsController@list');
                Route::post('add', 'B2BCampaignsController@add');
                Route::get('show/{id}', 'B2BCampaignsController@show');
                Route::post('update', 'B2BCampaignsController@update');
                Route::post('load-b2b-campaign', 'B2BCampaignsController@loadB2BCampaign');
            });
            Route::prefix('c2c/campaigns')->group(function () {
                Route::post('list', 'C2CCampaignsController@list');
                Route::post('add', 'C2CCampaignsController@add');
                Route::get('show/{id}', 'C2CCampaignsController@show');
                Route::post('update', 'C2CCampaignsController@update');
            });
        });

        // HRM – hồ sơ nhân sự
        Route::prefix('hrm')->namespace('Hrm')->group(function () {
            Route::get('init', 'CatalogsController@init');
            Route::prefix('catalogs')->group(function () {
                Route::post('list', 'CatalogsController@list');
                Route::post('save', 'CatalogsController@save');
                Route::post('delete', 'CatalogsController@delete');
                Route::get('signers', 'CatalogsController@signers');
                Route::post('signers/save', 'CatalogsController@saveSigner');
            });
            Route::prefix('employees')->group(function () {
                Route::post('list', 'EmployeesController@list');
                Route::get('show/{id}', 'EmployeesController@show');
                Route::post('save', 'EmployeesController@save');
                Route::post('delete', 'EmployeesController@delete');
                Route::post('checklist', 'EmployeesController@checklist');
                Route::get('users', 'EmployeesController@users');
                Route::post('import-users', 'EmployeesController@importUsers');
            });
            Route::prefix('contracts')->group(function () {
                Route::post('list', 'ContractsController@list');
                Route::get('form', 'ContractsController@form');
                Route::post('save', 'ContractsController@save');
                Route::post('delete', 'ContractsController@delete');
                Route::get('print/{id}', 'ContractsController@printView');
                Route::post('print-confirm', 'ContractsController@printConfirm');
            });
            Route::prefix('documents')->group(function () {
                Route::post('upload', 'DocumentsController@upload');
                Route::get('download/{id}', 'DocumentsController@download');
                Route::post('delete', 'DocumentsController@delete');
            });
        });

        Route::post('dashboard', 'DashboardController@index');
        Route::prefix('dashboard')->group(function () {
            Route::get('role/init', 'RoleDashboardController@init');
            Route::post('role/data', 'RoleDashboardController@data');
            Route::post('01', 'DashboardController@dashboard01');
            Route::post('02', 'DashboardController@dashboard02');
            Route::post('03', 'DashboardController@dashboard03');
            Route::post('04', 'DashboardController@dashboard04');
            Route::post('05', 'DashboardController@dashboard05');
            Route::post('06', 'DashboardController@dashboard06');
            Route::post('07', 'DashboardController@dashboard07');
            Route::post('08', 'DashboardController@dashboard08');
            Route::post('09', 'DashboardController@dashboard09');
            Route::post('10', 'DashboardController@dashboard10');
            Route::post('11', 'DashboardController@dashboard11');
            Route::post('12', 'DashboardController@dashboard12');
            Route::post('13', 'DashboardController@dashboard13');
            Route::post('14', 'DashboardController@dashboard14');
            Route::post('15', 'DashboardController@dashboard15');
            Route::post('16', 'DashboardController@dashboard16');
            Route::post('17', 'DashboardController@dashboard17');
            Route::post('18', 'DashboardController@dashboard18');
            Route::post('19', 'DashboardController@dashboard19');
            Route::post('20', 'DashboardController@dashboard20');
            Route::post('branch-targets', 'DashboardController@getBranchTargets');
            Route::get('branch-targets', 'DashboardController@getBranchTargets');
        });

        // AI Chatbot Routes
        Route::prefix('ai')->group(function () {
            Route::post('chat', 'AI\ChatController@chat');
            Route::post('new-conversation', 'AI\ChatController@newConversation');
            Route::get('conversations', 'AI\ChatController@getConversations');
            Route::get('conversations/{sessionId}', 'AI\ChatController@getConversation');
            Route::delete('conversations/{sessionId}', 'AI\ChatController@deleteConversation');
            Route::get('quota', 'AI\ChatController@getQuota');

            // Admin routes
            Route::prefix('admin')->group(function () {
                Route::get('users', 'AI\AdminController@getUsers');
                Route::post('users/{userId}/permission', 'AI\AdminController@updateUserPermission');
                Route::get('statistics', 'AI\AdminController@getStatistics');

                Route::get('knowledge', 'AI\AdminController@getKnowledge');
                Route::post('knowledge', 'AI\AdminController@createKnowledge');
                Route::put('knowledge/{id}', 'AI\AdminController@updateKnowledge');
                Route::delete('knowledge/{id}', 'AI\AdminController@deleteKnowledge');
            });
        });
    });
});
