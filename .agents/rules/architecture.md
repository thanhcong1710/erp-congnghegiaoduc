---
description: Bản đồ kiến trúc repo ERP (nhánh stemkey) - đọc trước khi trace code để đi thẳng vào đúng file
globs: ["*"]
alwaysApply: true
---

# 🗺️ ERP CÔNG NGHỆ GIÁO DỤC – repo `erp` (bản STEMKEY)

> Không thuộc 9Pay → **KHÔNG** áp dụng quy tắc nhánh `prod-tiktok` / quy trình Jira PAYGATEPRO.
> Repo anh em: `../erp_cham` (bản LAPO) – **chung remote GitHub** `thanhcong1710/erp-congnghegiaoduc`, khác nhánh. Code gần như giống nhau (fork theo khách hàng) → sửa bên này **không tự động** áp sang bên kia; chỉ port khi user yêu cầu.

## 0. ⚠️ An toàn dữ liệu (BẮT BUỘC)
- `.env` local đang trỏ DB **remote** `34.126.180.64` (lấy theo `.env` là chuẩn), database `stemkey`, `APP_ENV=product` → coi như **DB thật của khách hàng**.
- **KHÔNG** tự chạy: `php artisan migrate*`, `db:seed`, các command import/process/update dữ liệu, `tinker` có ghi dữ liệu, câu SQL `UPDATE/DELETE/INSERT/ALTER`. Chỉ được chạy khi user xác nhận rõ ràng. Query `SELECT` để điều tra thì được.
- Nhánh: đang ở `stemkey`. Có nhiều nhánh khách hàng khác (`lapo`, `antenglish`, `scots`, `pisa`, `xgenius`, `logiclab`, `octopool`...) → **không merge chéo** nếu user không yêu cầu.

## 1. Tech stack
- Backend: **Laravel 7**, PHP ^7.2.5 (local nginx `local-erp.congnghegiaoduc.com` → container `php`). Auth **JWT** (`tymon/jwt-auth`, guard `api`, model `App\User`), `spatie/laravel-permission`, PhpSpreadsheet, BigBlueButton.
- Frontend: **Vue 2 + Vuex + vue-router + Vuesax** (template Vuexy), Tailwind 1, build bằng laravel-mix (`npm run dev|watch|prod`). Code tại `resources/js/src/`.
- Mobile: `erp-mobile/` (Expo/React Native, Redux slices; `src/components/{common,student,teacher}`).
- AI: Gemini/OpenAI – `config/ai.php`, `app/Services/AI/`.

## 2. Quy ước code BACKEND (theo code hiện có – giữ đồng nhất)
- **Gần như không dùng Eloquent.** Controller truy vấn bằng **raw SQL** qua helper:
  `use App\Providers\UtilityServiceProvider as u;`
  - `u::query($sql)` (trả mảng), `u::first($sql)` (1 dòng), `u::getOne`, `u::getObject`, `u::getMultiObject`
  - `u::insertSimpleRow($data, 'table')`, `u::updateSimpleRow($data, ['id'=>..], 'table')`
  - `u::makingPagination(...)`, `u::calculatorSessions*`, `u::getPublicHolidays`, `u::updateScheduleHasStudent`, `u::updateEnrolmentLastDate`, `u::getPermissions`, `u::getBranchIdByUserID`, `u::addLogContracts`, `u::formatCurrency`...
  - Gọi HTTP ngoài: `use App\Providers\CurlServiceProvider as curl;` (`curl::get|post|put|patch|delete`).
- **Response chuẩn:** `return response()->json((object)['status' => 1|0, 'message' => '...', 'data' => ...]);` (message tiếng Việt).
- User hiện tại: `Auth::user()->id`; role so sánh với `App\Enums\SystemCode::ROLE_*` (`ROLE_ADMIN=99999999`, `ROLE_CEO_BRANCH=686868`, `ROLE_EC=68`, `ROLE_EC_LEADER=69`, `ROLE_CM=55`, `ROLE_CM_LEADER=56`, `ROLE_TEACHER=36`, `ROLE_TEACHER_LEADER=37`, `ROLE_TA=54`, `ROLE_MARKETING=70`; tài khoản demo đăng nhập nhanh: S001 GĐTT, S002 Sale, S003 CSKH, S006 Giáo viên, S007 Marketing – mật khẩu `@12345678`). Phân quyền chi nhánh qua bảng `branch_has_user`, `role_has_user`.
- **Tài khoản nhiều role = chọn 1 vai trò** (12/2026): không gộp quyền các role nữa; vai trò đang dùng lưu ở claim JWT `arole`, đổi ở menu tài khoản góc phải (`ProfileDropDown.vue` → `auth/switch-role` cấp token mới, FE nhớ `localStorage activeRole:<hrm_id>` gửi kèm login). Role của **user đăng nhập** phải đọc qua `App\Services\ActiveRole::roleIds()/sqlIn()/has()` (đã áp vào `checkRole`, `checkPermission`, `u::getPermissions`, `ReportAccess`, dashboard...) – **không** query thẳng `role_has_user` cho user hiện tại; tra role người khác/cron vẫn đọc đủ role.
- Phân quyền Sale (EC 68/EC leader 69): chỉ thấy bản ghi của mình + cấp dưới theo cây `users.manager_id` (`User::getSaleAllowedStaffIds()`). API theo ID phải chặn bằng `Auth::user()->canAccessContract($id)` / `canAccessStudent($id)` → `return $this->denyRecordAccess();` (403).
- Log thay đổi: `App\Models\LogStudents`, `LogParents` (gọi khi cập nhật học sinh/phụ huynh).
- **Code mới:** vẫn dùng helper `u::` cho đồng nhất, nhưng **KHÔNG nội suy trực tiếp input user vào SQL** (code cũ đang dính SQL injection kiểu `WHERE id= $request->id`) → ép kiểu `(int)`, hoặc dùng `DB::select($sql, $bindings)` / `addslashes` cho chuỗi.
- Thay đổi schema: tạo migration mới trong `database/migrations/` (chỉ có vài migration gần đây; schema gốc không nằm trong migration) – không tự chạy (xem mục 0).

## 3. Bản đồ module (API `routes/api.php` → Controller → View Vue)
Tất cả API nằm trong `Route::group(['middleware'=>'api'])`, phần cần đăng nhập nằm trong `['middleware'=>'jwt.auth']`.

| Prefix API | Controller chính (`app/Http/Controllers/`) | View FE (`resources/js/src/views/`) | Router FE |
|---|---|---|---|
| `auth/*` | `AuthController` (login/logout/register/forgot/active) | `pages/login`, `pages/register` | `routers/user.js` |
| `system/*` | `SystemController`, `MenuController` | – | – |
| `user`, `users`, `roles`, `permissions`, `permission-groups` | `UserController`, `RolesController`, `PermissionsController`, `PermissionGroupsController` | `settings/{users,roles,permissions,permission_groups}`, `users/` | `setting.js`, `user.js` |
| `crm/*` | `ParentsController`, `StudentsController`, `ParentCareController`, `ImportsController`, `CheckinController` | `crm/{parents,care,imports}` | `crm.js` |
| `lms/students` | `StudentsController`, `ContractsController`, `EnrolmentsController`, `ChargesController` | `lms/{students,contracts,contracts-renew,enrolments,accounting}` | `lms.js` |
| `lms/evaluations/{ucrea,igbh,weekly,summative}` | `Lms/UcreaEvaluationController`, `Lms/IgbhEvaluationController`, `Lms/IgbhWeeklyEvaluationController`, `Lms/IgbhSummativeEvaluationController`, `Lms/IgbhClassSummativeEvaluationController`, `Lms/LmsTestConfigController` | `lms/evaluations` | `lms.js` |
| `lms/{exchanges,attendances,assessments,teachers}` | `ExchangesController`, `AttendancesController`, `AssessmentsController`, `TeachersController` | `lms/{exchange,attendances,assessments,teachers}` | `lms.js` |
| `lms/lesson-reports/*`, public `public/lesson-report/{token}` | `LessonReportsController` (nhận xét **theo tuần**: 1 phiếu/lớp/tuần T2–CN gắn vào **buổi cuối tuần** `lesson_reports.schedule_id`; `lesson_report_students.share_token` = link riêng từng HS, token lớp chỉ hiện nội dung bài; lộ trình `lesson_plans` (product × week_no) tự điền phiếu; điểm danh đọc/ghi `schedule_has_student`; buổi `class_date` > hôm nay khoá điểm danh, tuần chưa có buổi nào diễn ra khoá nhận xét HS, chưa học hết tuần không cho Hoàn thành) | `lms/lesson-reports/{index,detail,ReportSheet,plans}`, trang PH `pages/LessonReportPublic.vue` (`/pages/lesson-report/:token`) | `lms.js` (`/lms/lesson-plans`), `router.js` |
| bảo lưu / chuyển lớp / chuyển CN / chuyển phí | `ReservesController`, `ClassTransfersController`, `BranchTransfersController`, `TuitionTransfersController` | `lms/{reserves,class_transfers,branch_transfers,tuition_transfers}` | `lms.js` |
| `lms/reports`, `lms/exports`, `export/*` | `ReportsController` (BC Sale 01–04: `overview`, `business`; BC 01B `overview_contracts` = chi tiết HĐ cấu thành BC 01/02, API `overview-contracts` cùng bộ lọc + `keyword`; bấm số liệu ở BC 01/02 để mở), `RoleReportsController` (BC theo vai trò 05–12: `reports/catalog`, `reports/role-data`), `ExportsController` | `lms/report/index.vue` (danh mục chia nhóm theo role) + `lms/report/RoleReport.vue` (bảng chung do BE trả columns/rows/cards); thư mục con `operate/business/finance/academic/teacher` là BC cũ không dùng | `lms.js` |
| phân quyền báo cáo | `App\Services\ReportAccess::CATALOG` (code → roles; admin 999999 xem tất cả; phạm vi: admin toàn hệ thống, GĐTT/MKT/Kế toán theo cơ sở, leader theo team, còn lại cá nhân) | – | – |
| `settings/*` | `ClassesController`, `TuitionFeesController`, `BranchesController`, `ProductsController`, `ProgramsController`, `RoomsController`, `ShiftsController`, `HolidaysController`, `SubjectsController`, `DiscountCodesController` | `settings/<tên>` | `setting.js` |
| `settings/sources/*` | `SourcesController` (bảng `sources` + `source_detail`; nguồn 1/2/3 do module Chiến dịch tự sinh → chỉ xem) | `settings/sources` | `setting.js` |
| `marketing/*` | `CampaignsController`, `CouponsController`, `B2BSourcesController`, `B2BCampaignsController`, `C2CCampaignsController` | `marketing/{campaigns,coupons,b2b,c2c}` | `marketing.js` |
| `dashboard/role/{init,data}`, `dashboard/*` (cũ) | `RoleDashboardController` (dashboard theo vai trò, dữ liệu thật: tab system/ceo/sale/cm/teacher/accountant; admin xem tất cả + chọn tài khoản, leader chọn thành viên team, role khác chỉ tab của mình; thực thu = `payments` theo `contracts.ec_id`), GV dùng `LessonReportsController@teacherTimetable`; `DashboardController` cũ (dashboard01-20) không còn dùng ở trang chủ | `DashboardAnalytics.vue` + `dashboard/{Overview,Sale,Cm,Accountant}Dashboard.vue`, `TeacherTimetable.vue`, `dashMixin.js` | – |
| `zalo/*` (cần đăng nhập), public `zalo/webhook`, `zalo/oauth/callback`, web `/zalo_verifier{code}.html` | `Zalo/ZaloOaController` (trạng thái, cấu hình, OAuth OA, hộp thư, liên kết PH, phân quyền OA `zalo_members` 1 nhân viên/2 quản trị – admin ERP luôn quản trị, bàn giao `zalo_handovers`), `Zalo/ZaloWebhookController`, lõi `Services/Zalo/ZaloService`; gửi nhận xét tuần: `LessonReportsController@zaloRecipients/zaloSend` (tin tư vấn OA → ZNS dự phòng) | `zalo/{inbox,settings}`, `components/ZaloParentCard.vue` (hồ sơ PH), nút Zalo trong popup `lms/lesson-reports/detail.vue` | `zalo.js` |
| `ai/*`, `ai/admin/*` | `AI/ChatController`, `AI/AdminController` → `Services/AI/{AiAgentService,HybridAiService,GeminiService,TextToSqlService,SkillRouter,FunctionExecutor}`, `Skills/*Skill.php` | – | – |

**Thêm 1 màn hình mới** thường cần sửa 4 chỗ: `routes/api.php` → Controller → `resources/js/src/views/<module>/<tên>/{index,add,edit}.vue` → `resources/js/src/routers/<module>.js` (meta: `breadcrumb`, `pageTitle`, `rule: 'editor'`).

## 4. Frontend
- Gọi API: helper trong `resources/js/src/http/axios.js` (`g` = GET, `p` = POST; tự gắn `Bearer localStorage.accessToken`, lỗi 401 → `processAuthen`).
- ACL: `resources/js/src/acl/acl.js` (vue-acl, rule `admin` / `editor`, role từ `localStorage.userInfo.userRole`).
- Store: `resources/js/src/store/` (+ `store/auth`), i18n: `resources/js/src/i18n/`, layout: `resources/js/src/layouts/main/Main.vue`.

## 5. Dữ liệu – bảng hay dùng
`contracts` (gói/hợp đồng học – bảng trung tâm), `students`, `crm_parents`, `crm_students`, `crm_customer_care`, `crm_import_parents`, `crm_student_checkin`, `users`, `roles`, `role_has_user`, `branch_has_user`, `branches`, `classes`, `schedules`, `schedule_has_student`, `sessions`, `term_student_user`, `products`, `programs`, `subjects`, `tuition_fee`, `tuition_fee_relation`, `payments`, `reserves`, `class_transfer`, `tuition_transfer`, `coupons`, `discount_codes`, `sources`, `report_*` (bảng tổng hợp báo cáo: `report_renews`, `report_full_fee_active`, `report_classes`, `report_reserve`, `report_pending`, `report_users`), `log_jobs`. Riêng STEMKEY: `lms_tests`, `ucrea_*`, `igbh_*` (đánh giá học sinh).
- Ngày sinh học sinh (`crm_students.birthday`, `students.date_of_birth`): chỉ biết năm → lưu `YYYY-01-01` + cờ `birthday_year_only=1`. Parse bằng `u::parseBirthday()` (BE) / `u.parseManualBirthday()` (FE), nhập bằng component `components/BirthdayInput.vue`, hiển thị bằng `u.formatBirthday(date, yearOnly)`.
- **Data kho CRM:** `crm_parents.is_lock=0` + quá `ParentsController::WAREHOUSE_DAYS` (10) ngày từ `last_assign_date` + chưa có hợp đồng `type>0` + không phải DS đen (`warehouseCond()`); KH **không có người quản lý** (`owner_id IS NULL`) về kho ngay kể cả đã có HĐ (02/12/2026 nhả 57 KH CS1 admin import, backup `storage/app/import_batches/release_admin_parents_backup.json`); cron `jobsProcessLockParent` 00:00 nhả kho; tab "Data kho" (`type_search=5`) xem toàn trung tâm, nhận về qua `parents/overwrite` (`parent_id`|`phone`). Sale phụ trách (`owner_id` = mình) thêm chăm sóc (`care/add`) → reset `last_assign_date` + `processParentLockById` (gia hạn 10 ngày).
- **Ảnh buổi học** (phiếu nhận xét tuần): bảng `lesson_report_images` (migration `2026_12_04_000002`, gắn `lesson_report_id` + `schedule_id` buổi trong tuần), API `lms/lesson-reports/images/{upload,delete}`, FE `lesson-reports/ReportImages.vue` (nén trên trình duyệt ≤1600px JPEG 0.8, tải lần lượt từng ảnh, tối đa 40 ảnh/phiếu; server nén lại nếu GD có JPEG), file ở `public/static/upload/lesson-reports/{Ym}/`; hiển thị trong `ReportSheet.vue` (`report.images`) ở cả link lớp và link riêng HS. Điểm BTVN thang 0–20 (điểm cũ giữ nguyên).
- **Video buổi học** (cùng bảng, migration `2026_12_04_000003`: `media_type` image|video, `poster`, `duration`, `processing`): FE chia phần 1MB gửi `lesson-reports/images/upload-video` (≤500MB, tối đa 10 video/phiếu, phần tạm ở `storage/app/lesson_report_chunks/`), phần cuối ghép file, **không nén video** (giữ file gốc, theo yêu cầu 04/12/2026); nén thủ công khi cần: `php artisan lessonReports:processVideo {id}` (ffmpeg H.264 ≤1280px); FE hỏi `images/status` mỗi 5s nếu còn video `processing`. Ảnh bìa + kích thước video do trình duyệt cắt khung gửi kèm phần cuối; trình duyệt không cắt được thì server cắt 1 khung bằng ffmpeg (`LessonReportMedia::makePoster`). Xem ảnh/video: `lesson-reports/MediaViewer.vue` (vuốt trái/phải, vuốt xuống để đóng).
- **Chăm sóc sau nhập học (LMS Học sinh):** bảng `lms_student_cares` (migration `2026_12_04_000001`, thiếu bảng thì `StudentCaresController::enabled()=false`, ẩn dữ liệu), API `lms/students/cares{,/add,/delete}`, component `lms/students/components/studentCares.vue` (popup ở danh sách + tab "Chăm sóc" ở chi tiết HS). Tách hẳn khỏi `crm_customer_care`; lịch hẹn = `next_care_date` lần chăm sóc mới nhất; cảnh báo quá `WARN_DAYS`=10 ngày (mốc: lần chăm sóc cuối, chưa có thì `contracts.start_date`), lọc `care_filter=stale`.
- **QL bàn giao data** `/crm/handovers` (`ParentHandoversController`, API `crm/handovers/{data,assign}`): Marketing/Trưởng nhóm Sale/GĐTT/Admin (theo vai trò đang chọn); chỉ data **mình tạo**; "chưa bàn giao" = `owner_id` NULL hoặc = mình, chưa có HĐ; gợi ý chia đều theo số data Sale đã nhận trong ngày (log `crm_parent_logs` "người phụ trách…thành") – thuật toán ở FE `views/crm/handovers/index.vue`. Menu hỗ trợ `permission` dạng mảng (`helper.checkPermission`).
- Quyền `crm_parent_own_created` (role Marketing): menu Khách hàng chỉ thấy KH có `crm_parents.creator_id` = mình (kể cả tab Data kho), chặn sửa/chuyển/nhận về KH khác (`ParentsController::denyNotOwnCreated`); ẩn menu QL chăm sóc (`hidePermission` trong navMenuItems).
- Import khách hàng: danh sách/chi tiết/phân chia/tải kết quả **chỉ cho người tạo** (`crm_imports.creator_id`); `crm_imports.status` 0 = chờ phân chia (mở lại `/crm/imports/add?import_id=`), 1 = xong; API `imports/{list,upload,detail,assign}`, tải kết quả `export/import/{id}?token=`.
- Import dữ liệu cơ sở: CS1 `php artisan import:ankhanh`, CS2 `php artisan import:cs2 --dry-run|--run [--skip-pending]|--rollback` (file nguồn `storage/app/import_batches/cs2/`, batch rollback `cs2_batch.json`; gói phí theo file DSHS, lớp + điểm danh theo sổ điểm danh; HĐ có phiếu chờ duyệt thì không tạo phiếu thu).
- Đồng bộ lại CS1 (12/2026): `php artisan import:cs1Sync --dry-run|--run|--rollback` (`SyncCs1Command`, dữ liệu đối chiếu tay ghi trong hằng số; nguồn `storage/app/import_batches/cs1/`, batch `cs1_sync_batch.json`): gộp HS trùng theo sheet, lớp theo file lịch "STEMKey …", HĐ kết thúc/bảo lưu = thu đủ, TTH tặng = 0đ.
- Dữ liệu import: `created_at` HS/PH/HĐ và `charge_date`/`created_at` phiếu thu = **ngày bắt đầu học** (`contracts.start_date`), không lấy thời điểm import; sửa bù dữ liệu cũ: `php artisan import:fixDates [--run|--rollback]` (backup `storage/app/import_batches/fix_dates_backup.json`).
- Import khách hàng (`ImportsController::assign`) tự đưa học sinh lên chính thức (`promoteImportedStudents`); xử lý bù: `php artisan crm:promoteImportedStudents [--run]`.
- TKB giáo viên (`TeacherTimetable.vue`, lưới khung giờ × thứ, tên lớp liệt kê ngoài lưới theo mã A/B/C): giờ buổi học (`resolveClassTime`, dùng cả màn Nhận xét + giờ mặc định phiếu mới) = giờ phiếu nhận xét tuần → ca học `sessions.shift_id` (theo `class_day`) → `shifts` → parse text `classes.shift_name` → `cls_name` (vd "8h30-10h00 thứ7, 10h00-11h30, CN", `LessonReportsController::parseClassTime`) → giờ phiếu gần nhất. Ca mẫu seed 01/12/2026 (shifts id 32–39, backup `storage/app/import_batches/shift_seed_backup.json`).
- **Zalo OA:** bật khi `.env` có `ZALO_APP_ID` + `ZALO_APP_SECRET` (+ `ZALO_OA_SECRET_KEY` cho webhook) và đã migrate `2026_12_02_000001_create_zalo_oa_tables`; thiếu → `ZaloService::enabled()=false`, ẩn toàn bộ, giữ luồng gửi link thủ công. Token OA lưu mã hoá trong `zalo_settings`, cron `zalo:refreshToken` mỗi giờ. Liên kết PH (`zalo_followers.parent_id`): mã `LK xxxxxx` (`zalo_link_codes`), SĐT chia sẻ (tự động nếu khớp đúng 1 PH), thủ công; SĐT PH tự gõ chỉ là gợi ý. Menu dùng quyền giả `zalo_oa`/`zalo_oa_admin` gắn lúc login. HDSD: chương 12 `public/guide/index.html`.
- Sale HĐ mới (`ContractsController::add` → `parentOwnerSale`): `ec_id` = `crm_parents.owner_id` (qua `crm_students.lms_id`), `ec_leader_id` = `users.manager_id` của người đó; không có thì lấy `term_student_user` (08/12/2026).
- Chuyển EC hợp đồng: Admin/Kế toán sửa EC/EC leader tại `/lms/contracts/:id/edit` → `ContractsController::syncContractEc()` cập nhật `payments.ec_id`, `report_{pending,reserve,renews}` theo `contract_id`; tuỳ chọn chuyển `term_student_user`. Doanh số báo cáo KD lấy `contracts.ec_id`.
- **HĐ 0đ** (`type>0`, `must_charge=0`, khoá tặng kèm để xếp lớp): không tính số HĐ/doanh số/tái phí/tỷ lệ chốt ở Báo cáo & Dashboard – dùng `App\Services\ContractScope::paid()` (HĐ) / `::bought()` (KH đã mua); sĩ số/HS đang học vẫn tính.
- Lịch học đăng ký: `contracts.registered_schedule` (mã ca `T2-1,T7-2,CN-1`, migration `2026_12_02_000002`, cột log ở `log_contracts` – `000003`; thiếu cột thì bỏ qua), danh sách ca `until/registeredSchedule.js`, nhập `components/RegisteredScheduleInput.vue`, hiển thị `RegisteredScheduleTags.vue`. Bảng `shifts` 02/12/2026: 32/34/36/38/39 đổi tên theo ca chuẩn, 33/35/37 `status=0` (backup `storage/app/import_batches/shift_row39_backup.json`).
- Điểm danh `schedule_has_student.attendance_status`: 0 chưa, 1 đi học, 2 nghỉ, 3 học bù (cũ), **4 bảo lưu** (chỉ đánh dấu, không đổi phí); màn Điểm danh có chế độ "Tất cả tháng" (`date_select=all`).
- Sách mua kèm HĐ: `materials` (theo `product_id` + `package_months`, chiết khấu theo số tháng ở FE `addMaterial`) → `contract_materials`. Gói STM 1 tháng: `BK_UCREA_01`/`BK_IG_01` 100k (07/12/2026); mục `BK_CUSTOM` "Tiền sách (tự điền)" luôn hiện mọi khoá, nhập số tiền tay, không chiết khấu.
- Đặt cọc vs Chờ xếp lớp: duyệt phiếu thu thiếu → `u::contractStatusByCharged()` (thu ≥ `config('app.deposit_min_rate')`=30% `must_charge` → status 3, dưới → 2); xử lý bù: `php artisan contracts:recalcDepositStatus [--run]`.

## 6. Cron (`app/Console/Kernel.php`)
`jobsSendEmail:command` (mỗi phút) · `scheduleHasStudent:process` 00:05 · `scheduleHasStudent:add` 01:00 · `updateEnrolmentLastDate:command` 01:00 · `processdata:command` 02:00 · `jobsProcessLockParent:command` 00:00 · `autoWithdraw:command` 03:00. · `zalo:refreshToken` mỗi giờ (bỏ qua khi chưa cấu hình Zalo). Command nằm ở `app/Console/Commands/`.

## 7. Khác
- `agent_test/`, `.agents/{rules,skills,workflows}/demo*` là thử nghiệm, không phải code sản phẩm.
- Tài liệu: `docs/thuyet-trinh-san-pham.md`.
- Khi thêm module/bảng/cron mới → cập nhật file này 1–2 dòng.

