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
    Route::prefix('auth')->group(function () {
        Route::post('login', 'AuthController@login');
        Route::post('register', 'AuthController@register');
        Route::post('forgot-password', 'AuthController@forgotPassword');
        Route::post('reset-password', 'AuthController@resetPassword');
    });
    Route::prefix('export')->group(function () {
        Route::get('import/{import_id}', 'ExportsController@import');
    });
    // Trang bài tập của học viên (link riêng, không cần đăng nhập)
    Route::prefix('hw-public/{token}')->middleware('throttle:60,1')->group(function () {
        Route::get('/', 'Homework\StudentPortalController@show');
        Route::post('viewed', 'Homework\StudentPortalController@markViewed');
        Route::post('submit-writing', 'Homework\StudentPortalController@submitWriting');
        Route::post('presign', 'Homework\StudentPortalController@presignUpload');
        Route::post('submit-media', 'Homework\StudentPortalController@submitMedia');
    });
    // Bảng giá trên trang hướng dẫn công khai /huong-dan (không kèm số liệu sử dụng)
    Route::get('hw-guide/pricing', 'Homework\AiGradingController@publicPricing')->middleware('throttle:60,1');
    // Trang thanh toán học phí của học viên – link riêng, không cần đăng nhập
    Route::prefix('pay-public/{token}')->middleware('throttle:60,1')->group(function () {
        Route::get('/', 'Payment\PublicPaymentController@show');
        Route::get('qr', 'Payment\PublicPaymentController@qr');
    });
    // Bảng Sales Live trình chiếu TV (link có key, không cần đăng nhập)
    Route::get('sales-live/{key}', 'SalesLiveController@show')->middleware('throttle:30,1');
    Route::group(['middleware' => 'jwt.auth'], function ($router) {
        Route::post('revoke-token', 'AuthController@revokeToken');
        Route::get('menu', 'MenuController@index');
        Route::post('auth/logout', 'AuthController@logout');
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
            Route::get('search-classes', 'SystemController@searchClasses');
            Route::get('products', 'SystemController@getProducts');
            Route::get('programs', 'SystemController@getPrograms');
            Route::get('subjects', 'SystemController@getSubjects');
            Route::get('shifts', 'SystemController@getShifts');
            Route::get('rooms/{branch_id}', 'SystemController@getRooms');
            Route::get('cms/{branch_id}', 'SystemController@getCMs');
            Route::get('ecs/{branch_id}', 'SystemController@getECs');
            Route::get('teachers/{branch_id}', 'SystemController@getTeachers');
            Route::post('get-enddate-in-class', 'SystemController@getEndDateInClass');
            Route::post('get-class-active-by-branch-product', 'SystemController@getClassesActiveByBranchProduct');
            Route::get('programs/{product_id}', 'SystemController@getProgramsByProduct');
            Route::get('tuition-fees', 'SystemController@getTuitionFees');
            Route::get('b2b/sources', 'SystemController@getB2BSources');
            Route::get('ta/{branch_id}', 'SystemController@getTAs');
            Route::get('get-class-by-cm/{cm_id}', 'SystemController@getClassByCM');
            Route::get('customer-statuses', 'SystemController@getCustomerStatuses');
            Route::get('call-statuses', 'SystemController@getCallStatuses');
            Route::get('users', 'SystemController@getUsersByRole');
            Route::get('current-user-role', 'SystemController@getCurrentUserRole');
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
            Route::post('parents/list', 'ParentsController@list');
            Route::post('parents/validate_phone', 'ParentsController@validatePhone');
            Route::post('parents/overwrite', 'ParentsController@overwrite');
            Route::post('parents/validate_c2c_phone', 'ParentsController@validateC2CPhone');
            Route::post('parents/add', 'ParentsController@add');
            Route::get('parents/show/{parent_id}', 'ParentsController@show');
            Route::post('parents/update', 'ParentsController@update');
            Route::post('parents/change_status', 'ParentsController@changeStatus');
            Route::post('parents/change_level', 'ParentsController@changeLevel');
            Route::post('parents/assign', 'ParentsController@assign');
            Route::post('parents/convert_to_student', 'ParentsController@convertToStudent');
            Route::post('parents/update_next_care_date', 'ParentsController@updateNextCareDate');
            Route::get('parents/get_logs/{parent_id}', 'ParentsController@getLogs');
            Route::get('care/get_all_data/{parent_id}', 'ParentCareController@getAllDataByParent');
            Route::post('care/add', 'ParentCareController@add');
            Route::post('parents/send_sms', 'ParentsController@sendSms');
            Route::post('students/add', 'StudentsController@add');
            Route::get('students/get_all_data/{parent_id}', 'StudentsController@getAllDataByParent');
            Route::post('students/checkin', 'StudentsController@checkin');
            Route::post('parents/assign_list', 'ParentsController@assignList');
            Route::get('ticket/get_all_data/{parent_id}', 'ParentsController@getAllDataTicketByParent');
            Route::post('ticket/add', 'ParentsController@addTicket');
            Route::post('ticket/update', 'ParentsController@updateTicket');
            Route::post('parents/upload-avatar', 'ParentsController@uploadAvatar');
            Route::get('parents/get_vouchers/{parent_id}', 'ParentsController@getVouchers');
            Route::prefix('staff')->group(function () {
                Route::post('list', 'CrmStaffController@list');
                Route::post('add', 'CrmStaffController@add');
                Route::get('show/{id}', 'CrmStaffController@show');
                Route::post('update/{id}', 'CrmStaffController@update');
                Route::post('toggle-status/{id}', 'CrmStaffController@toggleStatus');
            });
        });

        Route::prefix('lms')->group(function () {
            Route::post('checkin/list', 'CheckinController@list');
            Route::post('checkin/student/checked', 'CheckinController@studentChecked');
            Route::post('checkin/upgrade', 'CheckinController@studentUpgrade');
            Route::prefix('students')->group(function () {
                Route::post('list', 'StudentsController@list');
                Route::get('show/{student_id}', 'StudentsController@show');
                Route::post('update', 'StudentsController@update');
                Route::post('search-agreement', 'StudentsController@searchContract');
                Route::post('logs', 'StudentsController@logs');
                Route::post('contracts', 'StudentsController@contracts');
                Route::post('sessions', 'StudentsController@sessions');
                Route::post('assessments', 'StudentsController@assessments');
                Route::post('operating', 'StudentsController@operating');
                Route::post('upload-avatar', 'StudentsController@uploadAvatar');
                Route::post('payments', 'StudentsController@payments');
            });

            Route::post('agreements/load-tuition-fee', 'ContractsController@loadTuitionFee');
            Route::post('agreements/load-discount-code', 'ContractsController@loadDiscountCode');
            Route::post('agreements/check-coupon', 'ContractsController@checkCoupon');
            Route::post('agreements/get-ec-leader', 'ContractsController@getEcLeader');
            Route::post('agreements/load-classes-for-enrolment', 'ContractsController@loadClassesForEnrolment');
            Route::post('agreements/add', 'ContractsController@add');
            Route::post('agreements/add-with-new-student', 'ContractsController@addWithNewStudent');
            Route::post('agreements/list', 'ContractsController@list');
            Route::post('agreements/list-by-student', 'ContractsController@listByStudent');
            Route::post('agreements/update-register-status', 'ContractsController@updateRegisterStatus');
            Route::post('agreements/delete', 'ContractsController@delete');
            Route::get('agreements/show/{agreement_id}', 'ContractsController@show');
            Route::post('agreements/update', 'ContractsController@update');
            Route::post('agreements/relearn', 'ContractsController@relearn');
            Route::post('agreements/transfer-excess', 'ContractsController@transferExcess');
            Route::post('agreements/refund-excess', 'ContractsController@refundExcess');
            Route::post('agreements/change-contract-product', 'ContractsController@changeContractProduct');
            // Link + QR chuyển khoản thanh toán hợp đồng
            Route::get('agreements/{agreement_id}/payment-link', 'Payment\PaymentLinksController@show')->where('agreement_id', '[0-9]+');
            Route::get('agreements/{agreement_id}/payment-qr', 'Payment\PaymentLinksController@qr')->where('agreement_id', '[0-9]+');
            Route::post('class-info', 'ClassInfoController@getClassInfo');
            Route::post('accounting/charges/list', 'ChargesController@list');
            Route::post('accounting/waitcharges/list', 'ChargesController@waitchargesList');
            Route::post('accounting/charges/add', 'ChargesController@add');
            Route::post('accounting/charges/update', 'ChargesController@update');
            Route::post('accounting/charges/apply-discount', 'ChargesController@applyDiscount');
            Route::post('accounting/waitcharge-approve/list', 'ChargesController@waitchargeApproveList');
            Route::get('accounting/waitcharge-approve/{id}', 'ChargesController@getWaitchargeApproveInfo');
            Route::post('accounting/waitcharge-approve/update', 'ChargesController@approve');
            // Đối soát giao dịch ngân hàng (MBBank qua Gmail) ↔ phiếu thu
            Route::prefix('accounting/bank-transactions')->group(function () {
                Route::post('list', 'Payment\BankTransactionsController@list');
                Route::post('search-agreements', 'Payment\BankTransactionsController@searchAgreements');
                Route::get('pending-charges/{agreement_id}', 'Payment\BankTransactionsController@pendingCharges')->where('agreement_id', '[0-9]+');
                Route::post('add-manual', 'Payment\BankTransactionsController@addManual');
                Route::get('{id}', 'Payment\BankTransactionsController@show')->where('id', '[0-9]+');
                Route::post('{id}/assign', 'Payment\BankTransactionsController@assign')->where('id', '[0-9]+');
                Route::post('{id}/ignore', 'Payment\BankTransactionsController@ignore')->where('id', '[0-9]+');
                Route::post('{id}/retry', 'Payment\BankTransactionsController@retry')->where('id', '[0-9]+');
            });
            Route::get('accounting/waitcharge-print/{id}', 'ChargesController@printWaitcharge');
            Route::post('enrolments/load-classes', 'EnrolmentsController@loadClasses');
            Route::get('enrolments/info-class/{class_id}', 'EnrolmentsController@getClassInfo');
            Route::post('enrolments/get-students-add', 'EnrolmentsController@getStudentsAdd');
            Route::post('enrolments/add-student', 'EnrolmentsController@addStudent');
            Route::post('enrolments/remove-student', 'EnrolmentsController@removeStudent');
            Route::post('enrolments/update-add-class-status', 'EnrolmentsController@updateAddClassStatus');
            Route::post('enrolments/update-enrolment-note', 'EnrolmentsController@updateEnrolmentNote');
            Route::get('enrolments/class-logs/{class_id}', 'EnrolmentsController@getClassLogs');
            Route::post('reserves/list', 'ReservesController@list');
            Route::post('reserves/search-student', 'ReservesController@searchStudent');
            Route::post('reserves/add', 'ReservesController@add');
            Route::post('reserves/delete', 'ReservesController@delete');
            Route::get('reserves/show/{reserve_id}', 'ReservesController@show');
            Route::post('reserves/approve', 'ReservesController@approve');
            Route::get('reserves/logs/{student_id}', 'ReservesController@getLogsByStudent');

            Route::post('class_transfers/list', 'ClassTransfersController@list');
            Route::post('class_transfers/search-student', 'ClassTransfersController@searchStudent');
            Route::post('class_transfers/get-left-sessions', 'ClassTransfersController@getLeftSessions');
            Route::post('class_transfers/add', 'ClassTransfersController@add');
            Route::get('class_transfers/show/{class_transfer_id}', 'ClassTransfersController@show');
            Route::get('class_transfers/logs/{student_id}', 'ClassTransfersController@getLogsByStudent');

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

            Route::prefix('attendances')->group(function () {
                Route::post('load-classes', 'AttendancesController@loadClasses');
                Route::post('load-students', 'AttendancesController@loadStudents');
                Route::post('save', 'AttendancesController@save');
                Route::get('loadReSessions/{class_id}', 'AttendancesController@loadReSessions');
                Route::post('addReSession', 'AttendancesController@addReSession');
                Route::post('updateReSession', 'AttendancesController@updateReSession');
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
            Route::prefix('teaching-assistants')->group(function () {
                Route::post('list', 'TeachingAssistantsController@list');
                Route::post('add', 'TeachingAssistantsController@store');
                Route::post('update/{id}', 'TeachingAssistantsController@update');
                Route::post('update-status/{id}', 'TeachingAssistantsController@updateStatus');
                Route::get('all-active', 'TeachingAssistantsController@getAllActive');
                Route::post('assign-class', 'TeachingAssistantsController@assignClassTA');
                Route::post('group-tutorings', 'TeachingAssistantsController@listGroupTutorings');
                Route::post('update-group-tutoring/{id}', 'TeachingAssistantsController@updateGroupTutoring');
                Route::post('personal-tutorings', 'TeachingAssistantsController@listPersonalTutorings');
                Route::post('update-personal-tutoring/{id}', 'TeachingAssistantsController@updatePersonalTutoring');
            });
            Route::prefix('reports')->group(function () {
                Route::post('01', 'ReportsController@report01');
                Route::post('02a', 'ReportsController@report02a');
                Route::post('02b', 'ReportsController@report02b');
                Route::post('02c', 'ReportsController@report02c');
                Route::post('active-classes', 'ReportsController@reportActiveClasses');
                Route::post('book-delivered', 'ReportsController@reportBookDelivered');
                Route::post('update-book-delivered-date', 'ReportsController@updateBookDeliveredDate');
                Route::post('update-salary-month', 'ReportsController@updateSalaryMonth');
                Route::post('update-salary-month-all', 'ReportsController@updateSalaryMonthAll');
                Route::post('re-snapshot-agreement-revenue', 'ReportsController@reSnapshotAgreementRevenue');
                Route::post('13', 'ReportsController@report13');
                Route::post('14', 'ReportsController@report14');
                Route::post('15', 'ReportsController@report15');
                Route::post('16', 'ReportsController@report16');
                Route::post('17', 'ReportsController@report17');
                Route::post('18', 'ReportsController@report18');
                Route::post('19', 'ReportsController@report19');
                Route::post('20', 'ReportsController@report20');
                Route::post('21', 'ReportsController@report21');
                Route::post('22', 'ReportsController@report22');
                Route::post('23', 'ReportsController@report23');
                Route::post('24', 'ReportsController@report24');
                Route::post('28', 'ReportsController@report28');
                Route::post('25', 'ReportsController@report25');
                Route::post('26', 'ReportsController@report26');
                Route::post('29', 'ReportsController@report29');
                Route::post('30', 'ReportsController@report30');
                Route::post('31', 'ReportsController@report31');
                Route::post('32', 'ReportsController@report32');
                Route::post('33', 'ReportsController@report33');
                Route::post('34', 'ReportsController@report34');
                Route::post('refund-deposit', 'ReportsController@refundDepositReport');
                Route::post('teacher-payroll', 'ReportsController@teacherPayroll');
                Route::post('teacher-payroll-team', 'ReportsController@teacherPayrollTeam');
                Route::post('ta-payroll', 'ReportsController@taPayroll');
            });
            Route::prefix('exports')->group(function () {
                Route::get('refund-deposit', 'ExportsController@refundDepositReport');
                Route::get('teacher-payroll', 'ExportsController@teacherPayroll');
                Route::get('teacher-payroll-team', 'ExportsController@teacherPayrollTeam');
                Route::get('ta-payroll', 'ExportsController@taPayroll');
                Route::get('report01/{key}/{value}', 'ExportsController@report01');
                Route::get('report02a/{key}/{value}', 'ExportsController@report02a');
                Route::get('report02b/{key}/{value}', 'ExportsController@report02b');
                Route::get('report02c/{key}/{value}', 'ExportsController@report02c');
                Route::get('report13/{key}/{value}', 'ExportsController@report13');
                Route::get('report14/{key}/{value}', 'ExportsController@report14');
                Route::get('report15/{key}/{value}', 'ExportsController@report15');
                Route::get('report16/{key}/{value}', 'ExportsController@report16');
                Route::get('report17/{key}/{value}', 'ExportsController@report17');
                Route::get('report18/{key}/{value}', 'ExportsController@report18');
                Route::get('report19/{key}/{value}', 'ExportsController@report19');
                Route::get('report20/{key}/{value}', 'ExportsController@report20');
                Route::get('report21/{key}/{value}', 'ExportsController@report21');
                Route::get('report22/{key}/{value}', 'ExportsController@report22');
                Route::get('report23/{key}/{value}', 'ExportsController@report23');
                Route::get('report24/{key}/{value}', 'ExportsController@report24');
                Route::get('report28/{key}/{value}', 'ExportsController@report28');
                Route::get('report25/{key}/{value}', 'ExportsController@report25');
                Route::get('report26/{key}/{value}', 'ExportsController@report26');
                Route::get('report29/{key}/{value}', 'ExportsController@report29');
                Route::get('report30/{key}/{value}', 'ExportsController@report30');
                Route::get('report31/{key}/{value}', 'ExportsController@report31');
                Route::get('report32/{key}/{value}', 'ExportsController@report32');
                Route::get('report33/{key}/{value}', 'ExportsController@report33');
                Route::get('report34/{key}/{value}', 'ExportsController@report34');
                Route::get('active-classes/{key}/{value}', 'ExportsController@reportActiveClasses');
                Route::get('book-delivered/{key}/{value}', 'ExportsController@reportBookDelivered');
                Route::get('class-students/{class_id}', 'ExportsController@exportClassStudents');
            });
        });

        Route::prefix('settings')->group(function () {
            Route::prefix('classes')->group(function () {
                Route::post('load-classes', 'ClassesController@loadClasses');
                Route::post('save', 'ClassesController@save');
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
            });
            Route::prefix('subjects')->group(function () {
                Route::post('add', 'SubjectsController@add');
                Route::post('list', 'SubjectsController@list');
                Route::post('delete', 'SubjectsController@delete');
                Route::get('show/{id}', 'SubjectsController@show');
                Route::post('update', 'SubjectsController@update');
            });
            Route::prefix('discount-codes')->group(function () {
                Route::post('add', 'DiscountCodesController@add');
                Route::post('list', 'DiscountCodesController@list');
                Route::post('delete', 'DiscountCodesController@delete');
                Route::get('show/{id}', 'DiscountCodesController@show');
                Route::post('update', 'DiscountCodesController@update');
            });
            Route::prefix('zoom-rooms')->group(function () {
                Route::post('list', 'ZoomRoomsController@list');
                Route::post('save', 'ZoomRoomsController@save');
                Route::get('show/{id}', 'ZoomRoomsController@show');
                Route::get('by-class/{class_id}', 'ZoomRoomsController@getByClass');
                Route::post('delete/{id}', 'ZoomRoomsController@delete');
                Route::post('available-classes', 'ZoomRoomsController@getAvailableClasses');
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

        Route::post('dashboard', 'DashboardController@index');
        Route::get('dashboard/sales-live', 'SalesLiveController@dashboard');
        Route::group(['prefix' => 'dashboard'], function () {
            Route::post('overview', 'DashboardController@overview');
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
        });

        // HRM Routes
        Route::prefix('hrm')->group(function () {
            Route::prefix('companies')->group(function () {
                Route::get('all', 'Hrm\CompanyController@all');
                Route::post('all', 'Hrm\CompanyController@all');
                Route::post('list', 'Hrm\CompanyController@list');
                Route::post('add', 'Hrm\CompanyController@add');
                Route::post('update/{id}', 'Hrm\CompanyController@update');
                Route::get('next-employee-code', 'Hrm\CompanyController@nextEmployeeCode');
                Route::post('next-employee-code', 'Hrm\CompanyController@nextEmployeeCode');
            });
            Route::prefix('departments')->group(function () {
                Route::post('list', 'Hrm\DepartmentController@list');
                Route::post('add', 'Hrm\DepartmentController@add');
                Route::get('show/{id}', 'Hrm\DepartmentController@show');
                Route::post('update/{id}', 'Hrm\DepartmentController@update');
                Route::post('delete/{id?}', 'Hrm\DepartmentController@delete');
            });
            Route::prefix('employees')->group(function () {
                Route::post('list', 'Hrm\EmployeeProfileController@list');
                Route::post('add', 'Hrm\EmployeeProfileController@add');
                Route::get('show/{id}', 'Hrm\EmployeeProfileController@show');
                Route::post('update/{id}', 'Hrm\EmployeeProfileController@update');
                Route::post('delete/{id?}', 'Hrm\EmployeeProfileController@delete');
                Route::post('approve-ctv/{id}', 'Hrm\EmployeeProfileController@approveCtv');
                Route::post('convert-fulltime/{id}', 'Hrm\EmployeeProfileController@convertToFulltime');
                Route::post('update-work-status/{id}', 'Hrm\EmployeeProfileController@updateWorkStatus');
                Route::post('update-documents/{id}', 'Hrm\EmployeeProfileController@updateProfileDocuments');
                Route::post('documents-overview', 'Hrm\EmployeeProfileController@listDocumentsOverview');
                Route::post('add-contract', 'Hrm\EmployeeProfileController@addContract');
                Route::post('contracts-list', 'Hrm\EmployeeProfileController@listContracts');
                Route::post('add-document', 'Hrm\EmployeeProfileController@addDocument');
                Route::post('available-users', 'Hrm\EmployeeProfileController@getAvailableUsers');
                Route::post('link-user/{id}', 'Hrm\EmployeeProfileController@linkUser');
                Route::post('unlink-user/{id}', 'Hrm\EmployeeProfileController@unlinkUser');
            });
            Route::prefix('job-titles')->group(function () {
                Route::post('list', 'Hrm\JobTitleController@list');
                Route::post('add', 'Hrm\JobTitleController@add');
                Route::get('show/{id}', 'Hrm\JobTitleController@show');
                Route::post('update/{id}', 'Hrm\JobTitleController@update');
                Route::post('delete/{id?}', 'Hrm\JobTitleController@delete');
            });
            Route::prefix('job-levels')->group(function () {
                Route::post('list', 'Hrm\JobLevelController@list');
                Route::post('add', 'Hrm\JobLevelController@add');
                Route::get('show/{id}', 'Hrm\JobLevelController@show');
                Route::post('update/{id}', 'Hrm\JobLevelController@update');
                Route::post('delete/{id?}', 'Hrm\JobLevelController@delete');
            });
            Route::prefix('shifts')->group(function () {
                Route::post('list', 'Hrm\ShiftController@list');
                Route::post('add', 'Hrm\ShiftController@add');
                Route::post('update/{id}', 'Hrm\ShiftController@update');
            });
            Route::prefix('shift-assignments')->group(function () {
                Route::post('list', 'Hrm\ShiftAssignmentController@list');
                Route::post('add', 'Hrm\ShiftAssignmentController@add');
                Route::post('batch-assign', 'Hrm\ShiftAssignmentController@batchAssign');
            });
            Route::prefix('overtime')->group(function () {
                Route::post('list', 'Hrm\OvertimeRequestController@list');
                Route::post('add', 'Hrm\OvertimeRequestController@add');
                Route::post('update-status/{id}', 'Hrm\OvertimeRequestController@updateStatus');
            });
            Route::prefix('holidays')->group(function () {
                Route::post('list', 'Hrm\HolidayController@list');
                Route::post('add', 'Hrm\HolidayController@add');
                Route::post('update/{id}', 'Hrm\HolidayController@update');
                Route::post('delete/{id}', 'Hrm\HolidayController@delete');
            });
            Route::prefix('leave-types')->group(function () {
                Route::post('list', 'Hrm\LeaveTypeController@list');
                Route::post('add', 'Hrm\LeaveTypeController@add');
                Route::post('update/{id}', 'Hrm\LeaveTypeController@update');
            });
            Route::prefix('attendances')->group(function () {
                Route::post('daily-sheet', 'Hrm\AttendanceController@getDailyAttendanceSheet');
                Route::post('update-status', 'Hrm\AttendanceController@updateAttendanceStatus');
                Route::post('monthly-summary', 'Hrm\AttendanceController@getMonthlySummary');
                Route::post('monthly-detail', 'Hrm\AttendanceController@getMonthlyDetail');
                Route::post('monthly-detail-all', 'Hrm\AttendanceController@getMonthlyDetailAll');
                Route::post('export/monthly-summary', 'Hrm\AttendanceController@exportMonthlySummary');
                Route::post('export/monthly-detail-all', 'Hrm\AttendanceController@exportMonthlyDetailAll');
                Route::post('export/employee-detail', 'Hrm\AttendanceController@exportEmployeeDetail');
                Route::post('quick-search', 'Hrm\AttendanceController@quickSearchSummary');
                Route::post('check-in', 'Hrm\AttendanceController@checkIn');
                Route::post('check-out/{id}', 'Hrm\AttendanceController@checkOut');
            });
            Route::prefix('leaves')->group(function () {
                Route::post('list', 'Hrm\LeaveRequestController@list');
                Route::post('add', 'Hrm\LeaveRequestController@add');
                Route::post('update/{id}', 'Hrm\LeaveRequestController@update');
                Route::post('approve/{id}', 'Hrm\LeaveRequestController@approve');
                Route::post('reject/{id}', 'Hrm\LeaveRequestController@reject');
                Route::post('delete/{id}', 'Hrm\LeaveRequestController@delete');
                Route::post('balance', 'Hrm\LeaveRequestController@getLeaveBalance');
                Route::post('all-balances', 'Hrm\LeaveRequestController@allBalances');
                Route::post('update-balance', 'Hrm\LeaveRequestController@updateLeaveBalance');
                Route::post('employee-history/{employeeId}', 'Hrm\LeaveRequestController@employeeLeaveHistory');
                Route::post('import-raw', 'Hrm\LeaveRequestController@importRawLeaves');
            });
            Route::prefix('online-registrations')->group(function () {
                Route::post('list', 'Hrm\OnlineRegistrationController@index');
                Route::post('store', 'Hrm\OnlineRegistrationController@store');
                Route::post('approve/{id}', 'Hrm\OnlineRegistrationController@approve');
                Route::post('reject/{id}', 'Hrm\OnlineRegistrationController@reject');
                Route::post('delete/{id}', 'Hrm\OnlineRegistrationController@destroy');
            });
        });

        // Bài tập về nhà (Homework) – giáo trình, giao bài, chấm AI
        Route::prefix('homework')->group(function () {
            Route::prefix('curriculums')->group(function () {
                Route::post('list', 'Homework\CurriculumController@list');
                Route::get('show/{id}', 'Homework\CurriculumController@show');
                Route::post('save', 'Homework\CurriculumController@save');
                Route::post('delete/{id}', 'Homework\CurriculumController@delete');
                Route::post('lessons/save', 'Homework\CurriculumController@saveLesson');
                Route::post('lessons/delete/{id}', 'Homework\CurriculumController@deleteLesson');
                Route::get('lessons/{lessonId}/questions', 'Homework\CurriculumController@listQuestions');
                Route::post('lessons/{lessonId}/questions', 'Homework\CurriculumController@saveQuestions');
                // Mô tả tranh lưu sẵn cho AI chấm (thay ảnh)
                Route::post('questions/{id}/caption', 'Homework\CurriculumController@saveCaption');
                Route::post('questions/{id}/caption/generate', 'Homework\CurriculumController@generateCaption');
            });
            Route::prefix('classes')->group(function () {
                Route::post('list', 'Homework\ClassHomeworkController@list');
                Route::get('show/{classId}', 'Homework\ClassHomeworkController@show');
                Route::post('links/regenerate/{linkId}', 'Homework\ClassHomeworkController@regenerateLink');
                Route::post('assignments/update/{id}', 'Homework\ClassHomeworkController@updateAssignment');
                Route::get('submissions/{id}', 'Homework\ClassHomeworkController@submission');
                Route::post('submissions/{id}/review', 'Homework\ClassHomeworkController@review');
                // AI gợi ý chấm bài
                Route::post('submissions/{id}/ai', 'Homework\AiGradingController@grade');
                Route::get('submissions/{id}/ai', 'Homework\AiGradingController@status');
                Route::get('ai-usages/report', 'Homework\AiGradingController@report');
                Route::post('submissions/{id}/ai-feedback', 'Homework\AiGradingController@feedback');
                Route::get('ai-usages/accuracy', 'Homework\AiGradingController@accuracy');
                Route::get('guide/pricing', 'Homework\AiGradingController@pricing');
            });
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
