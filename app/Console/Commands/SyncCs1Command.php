<?php

namespace App\Console\Commands;

use App\Providers\UtilityServiceProvider as u;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Đồng bộ lại dữ liệu CS1 — Thăng Long Victory (An Khánh) sau lần import:ankhanh 08/11/2026.
 *
 * Nguồn (bản lưu ở storage/app/import_batches/cs1/):
 *  - ds_hoc_sinh_ankhanh.xlsx : DSHS TOÁN / TIỀN TIỂU HỌC / TIẾNG ANH / Bảo lưu / Full phí chờ lớp → học sinh, gói phí, trạng thái.
 *  - lich_lop_ankhanh.xlsx    : "Danh sách học sinh" + "Lịch lớp chính" → lớp đang chạy, GV, lịch, giờ, thành viên lớp.
 * Dữ liệu đã được đối chiếu tay với DB và ghi thành các hằng số bên dưới (giống import:cs2).
 *
 * Việc làm:
 *  1. Lớp: đổi tên/GV/ca theo file lịch, kéo lịch về ngày bắt đầu thật, đổi lịch lớp BH.17 (T7-CN → T5-CN từ 01/12),
 *     gộp lớp trùng (10, 11 → 9), chuyển lớp U.20 T7-CN (8) sang lớp 6-7 (12) từ 02/10, tạo lớp English Kids 1-B.
 *  2. Học sinh: gộp HS bị tạo trùng theo từng sheet, xoá 2 HS rác, thêm HS mới (nhóm Liteco, STM51...).
 *  3. Hợp đồng: thêm HĐ còn thiếu, sửa tiền (HĐ đã kết thúc/bảo lưu = đã thu đủ, khoá TTH tặng = 0đ),
 *     xoá HĐ huỷ đăng ký, sửa lớp/ngày bắt đầu/trạng thái, sinh lại điểm danh.
 * Mọi bản ghi bị sửa/xoá được snapshot, bản ghi tạo mới được ghi nhận → --rollback khôi phục.
 *
 *   php artisan import:cs1Sync --dry-run   xem trước, KHÔNG ghi DB
 *   php artisan import:cs1Sync --run       ghi DB (1 transaction)
 *   php artisan import:cs1Sync --rollback  hoàn tác
 */
class SyncCs1Command extends Command
{
    protected $signature = 'import:cs1Sync
        {--dry-run : Đối chiếu và in kế hoạch, không ghi DB}
        {--run : Ghi dữ liệu vào DB}
        {--rollback : Hoàn tác lần --run gần nhất}';

    protected $description = 'Đồng bộ lớp, học sinh, hợp đồng CS1 theo file DSHS + lịch lớp An Khánh (12/2026)';

    const BRANCH_ID = 1;
    const SYSTEM_USER = 1;
    const TAG = '[Sync CS1 202612]';
    const BATCH_FILE = 'import_batches/cs1_sync_batch.json';
    /** Điểm danh trước ngày này do import cũ sinh tự động là "đi học"; sau đó cron sinh "chưa điểm danh" */
    const ATT_CUTOFF = '2026-11-08';
    const CLASS_SESSIONS = 96;

    // Giáo viên CS1
    const T_THUY = 154;   // Bùi Thị Phương Thúy (S019)
    const T_HUYEN = 152;  // Lê Thanh Huyền (S017)
    const T_HANG = 153;   // Hà Thị Mỹ Hằng (S018)
    const T_GIANG = 151;  // Nguyễn Thị Hiền Giang (S016)
    const T_TRANG = 143;  // Thái Thị Trang (S008) – GV CS2, thêm quyền CS1 cho lớp English

    // Ca học (bảng shifts)
    const SH_WE_830 = 32;   // T7-CN 8h30-10h
    const SH_1430 = 36;     // 14h30-16h
    const SH_1730 = 38;     // T2-T6 17h30-19h
    const SH_1900 = 39;     // T2-T6 19h-20h30

    /**
     * Lớp theo file lịch. days: class_day; shifts: class_day => shift_id (null = không có ca chuẩn, giờ lấy theo shift_name).
     * extend: kéo lịch lớp về ngày bắt đầu này (HS nhóm Liteco học từ 14/03). daysFrom: đổi lịch từ ngày này.
     */
    const CLASSES = [
        18 => ['name' => 'STEMKey 2.TTHSC 2-4', 'teacher' => self::T_THUY, 'ta' => self::T_HANG, 'days' => [2, 4], 'shifts' => [2 => self::SH_1900, 4 => self::SH_1900], 'shift_name' => '19h00-20h30 thứ 2, thứ 4'],
        5 => ['name' => 'STEMKey 2.IG.19 3-5', 'teacher' => self::T_HANG, 'days' => [3, 5], 'shifts' => [3 => self::SH_1900, 5 => self::SH_1900], 'shift_name' => '19h00-20h30 thứ 3, thứ 5'],
        9 => ['name' => 'STEMKey 6.U.22 3-6', 'teacher' => self::T_HUYEN, 'days' => [3, 6], 'shifts' => [3 => self::SH_1900, 6 => self::SH_1900], 'shift_name' => '19h00-20h30 thứ 3, thứ 6'],
        17 => ['name' => 'STEMKey 1.TTHSC 3-5', 'teacher' => self::T_HANG, 'days' => [3, 5], 'shifts' => [3 => self::SH_1900, 5 => self::SH_1900], 'shift_name' => '19h00-20h30 thứ 3, thứ 5'],
        7 => ['name' => 'STEMKey 5.U.21 3-5', 'teacher' => self::T_THUY, 'days' => [3, 5], 'shifts' => [3 => self::SH_1900, 5 => self::SH_1900], 'shift_name' => '19h00-20h30 thứ 3, thứ 5'],
        20 => ['name' => 'STEMKey - English Kids 1-A', 'teacher' => self::T_TRANG, 'days' => [4, 6], 'shifts' => [4 => self::SH_1900, 6 => self::SH_1900], 'shift_name' => '19h00-20h30 thứ 4, thứ 6'],
        6 => ['name' => 'STEMKey 6.BH.17 5-CN', 'teacher' => self::T_GIANG, 'days' => [5, 8], 'daysFrom' => '2026-12-01', 'extend' => '2026-03-14', 'shifts' => [5 => self::SH_1900, 8 => self::SH_1430], 'shift_name' => '19h00-20h30 thứ 5, 14h30-16h00 CN'],
        12 => ['name' => 'STEMKey 3.IG.20 6-7', 'teacher' => self::T_HUYEN, 'days' => [6, 7], 'shifts' => [6 => self::SH_1730, 7 => self::SH_1430], 'shift_name' => '17h30-19h00 thứ 6, 14h30-16h00 thứ 7'],
        3 => ['name' => 'STEMKey 1.IG.19 7-CN', 'teacher' => self::T_THUY, 'days' => [7, 8], 'shifts' => [7 => self::SH_WE_830, 8 => self::SH_WE_830], 'shift_name' => '8h30-10h00 thứ 7, CN'],
        4 => ['name' => 'STEMKey 2.U.22 7-CN', 'teacher' => self::T_HUYEN, 'days' => [7, 8], 'shifts' => [7 => self::SH_WE_830, 8 => self::SH_WE_830], 'shift_name' => '8h30-10h00 thứ 7, CN'],
        2 => ['name' => 'STEMKey 4.U.21 7-CN', 'teacher' => self::T_HUYEN, 'ta' => self::T_HANG, 'days' => [7, 8], 'extend' => '2026-03-14', 'shifts' => [7 => null, 8 => null], 'shift_name' => '16h00-17h30 thứ 7, CN'],
        // Lớp không còn trong file lịch: chỉ kéo lịch về ngày bắt đầu thật để sinh điểm danh lịch sử
        8 => ['extend' => '2026-03-14', 'closeAfter' => '2026-10-01'],
    ];

    const NEW_CLASS_1B = 'NEW_1B';
    const NEW_CLASSES = [
        self::NEW_CLASS_1B => ['name' => 'STEMKey - English Kids 1-B 2-7', 'product' => 3, 'program' => 526, 'start' => '2026-12-01', 'teacher' => self::T_TRANG,
            'days' => [2, 7], 'shifts' => [2 => self::SH_1900, 7 => null], 'shift_name' => '19h00-20h30 thứ 2, 18h00-19h30 thứ 7'],
    ];

    /** Lớp trùng gộp vào lớp chính (cùng lịch thứ 3-6) */
    const MERGE_CLASSES = [10 => 9, 11 => 9];
    /** Lớp 8 (U.20 T7-CN) chuyển sang lớp 12 (6-7) từ ngày KG lớp 12 */
    const TRANSFER_CLASS = ['from' => 8, 'to' => 12, 'date' => '2026-10-02'];

    /** Gộp HS trùng: giữ => [xoá]. Toàn bộ HĐ/điểm danh/đánh giá của bản xoá chuyển về bản giữ. */
    const MERGE_STUDENTS = [
        11 => [53], 12 => [48], 13 => [65], 14 => [72], 16 => [74], 19 => [73], 22 => [58], 24 => [41],
        25 => [57], 26 => [43], 27 => [67], 38 => [79], 40 => [68], 54 => [59], 60 => [76], 61 => [80],
        69 => [77], 70 => [78],
    ];
    /** HS rác do import cũ đọc lệch cột (không tên, ngày sinh 1905) */
    const JUNK_STUDENTS = [81, 82];

    /** Sửa thông tin HS đã có */
    const STUDENT_UPDATES = [
        44 => ['name' => 'Chu Đức Phúc', 'yob' => 2021, 'gud_name1' => 'Hà Thị Minh', 'gud_mobile1' => '0817453122', 'parent' => 'P_MINH', 'code' => 'STM02'],
        86 => ['name' => 'Nguyễn Anh Hương (Ỉn)', 'yob' => 2019, 'gud_name1' => 'Nguyễn Cao Hoạt', 'code' => 'STM03'],
        5 => ['name' => 'Hoàng Ngọc Châu Anh (Thỏ)', 'gud_name1' => 'Bố Hoàng Ngọc Châu Anh (Thỏ)'],
        18 => ['name' => 'Nguyễn Ngọc Vân Hà'],
        16 => ['name' => 'Trần Đức Anh (Bơ)'],
        69 => ['name' => 'Phạm Hữu An Khánh'],
        70 => ['gud_name1' => 'Hằng Nguyễn', 'gud_mobile1' => '0986004600'],
    ];

    /** Phụ huynh mới (khớp SĐT với crm_parents trước khi tạo) */
    const NEW_PARENTS = [
        'P_MINH' => ['name' => 'Hà Thị Minh', 'mobile_1' => '0817453122', 'mobile_2' => '', 'created' => '2026-03-14'],
        'P_HOI' => ['name' => 'Anh Hồi', 'mobile_1' => '0374772790', 'mobile_2' => '0976750513', 'created' => '2026-03-14'],
        'P_QUY' => ['name' => 'Trần Thái Quý', 'mobile_1' => '0941656688', 'mobile_2' => '0918246411', 'created' => '2026-03-14'],
        'P_HOAT' => ['name' => 'Nguyễn Cao Hoạt', 'mobile_1' => '0915459898', 'mobile_2' => '', 'created' => '2026-03-14'],
    ];

    /** HS mới. parent = khoá NEW_PARENTS (null = không có SĐT, chỉ lưu tên PH ở hồ sơ HS) */
    const NEW_STUDENTS = [
        'STM01' => ['name' => 'Chu Hà Gia Hân', 'yob' => 2017, 'parent' => 'P_MINH', 'gud_name1' => 'Hà Thị Minh', 'gud_mobile1' => '0817453122', 'created' => '2026-03-14'],
        'STM04' => ['name' => 'Chu An Nguyên (Nghé)', 'yob' => 2022, 'parent' => 'P_HOAT', 'gud_name1' => 'Nguyễn Cao Hoạt', 'gud_mobile1' => '0915459898', 'created' => '2026-03-14'],
        'STM05' => ['name' => 'Minh Khôi', 'yob' => 2017, 'parent' => 'P_HOI', 'gud_name1' => 'Anh Hồi', 'gud_mobile1' => '0374772790', 'gud_mobile2' => '0976750513', 'created' => '2026-03-14'],
        'STM06' => ['name' => 'An Nhiên', 'yob' => 2020, 'parent' => 'P_HOI', 'gud_name1' => 'Anh Hồi', 'gud_mobile1' => '0374772790', 'gud_mobile2' => '0976750513', 'created' => '2026-03-14'],
        'STM07' => ['name' => 'Trần Đăng Quốc (Ken)', 'yob' => 2019, 'parent' => 'P_QUY', 'gud_name1' => 'Trần Thái Quý', 'gud_mobile1' => '0941656688', 'gud_mobile2' => '0918246411', 'created' => '2026-03-14'],
        'STM08' => ['name' => 'Trần Tuệ Nghi (Lisa)', 'yob' => 2021, 'parent' => 'P_QUY', 'gud_name1' => 'Trần Thái Quý', 'gud_mobile1' => '0941656688', 'gud_mobile2' => '0918246411', 'created' => '2026-03-14'],
        'STM51' => ['name' => 'Nguyễn Tuấn Kiệt', 'yob' => 2020, 'parent' => null, 'gud_name1' => 'Ngô Yến', 'gud_mobile1' => '', 'created' => '2026-11-21'],
    ];

    /** HĐ mới. student: id HS có sẵn hoặc mã NEW_STUDENTS. bonus: tháng tặng (học bổng) × 8 buổi. */
    const NEW_CONTRACTS = [
        ['student' => 'STM01', 'product' => 2, 'program' => 534, 'fee' => 243, 'sessions' => 96, 'bonus' => 96, 'class' => 6, 'start' => '2026-03-14', 'status' => 6, 'note' => 'STM01 BH 12 tháng + học bổng 12 tháng'],
        ['student' => 44, 'product' => 1, 'program' => 520, 'fee' => 239, 'sessions' => 96, 'bonus' => 96, 'class' => 2, 'start' => '2026-03-14', 'status' => 6, 'note' => 'STM02 Ucrea 12 tháng + học bổng 12 tháng'],
        ['student' => 86, 'product' => 2, 'program' => 534, 'fee' => 243, 'sessions' => 96, 'bonus' => 96, 'class' => null, 'start' => '2026-03-14', 'status' => 3, 'note' => 'STM03 I.G 12 tháng + học bổng 12 tháng'],
        ['student' => 'STM04', 'product' => 1, 'program' => 520, 'fee' => 239, 'sessions' => 96, 'bonus' => 96, 'class' => null, 'start' => '2026-03-14', 'status' => 3, 'note' => 'STM04 Ucrea 12 tháng + học bổng 12 tháng'],
        ['student' => 'STM05', 'product' => 2, 'program' => 534, 'fee' => 243, 'sessions' => 96, 'bonus' => 96, 'class' => 6, 'start' => '2026-03-14', 'status' => 6, 'note' => 'STM05 BH 12 tháng + học bổng 12 tháng'],
        ['student' => 'STM06', 'product' => 1, 'program' => 520, 'fee' => 239, 'sessions' => 96, 'bonus' => 96, 'class' => 12, 'start' => '2026-03-14', 'status' => 6, 'history' => 8, 'note' => 'STM06 Ucrea 12 tháng + học bổng 12 tháng'],
        ['student' => 'STM07', 'product' => 2, 'program' => 534, 'fee' => 243, 'sessions' => 96, 'bonus' => 160, 'class' => null, 'start' => '2026-03-14', 'status' => 3, 'note' => 'STM07 I.G 12 tháng + học bổng 20 tháng'],
        ['student' => 'STM08', 'product' => 1, 'program' => 520, 'fee' => 239, 'sessions' => 96, 'bonus' => 160, 'class' => null, 'start' => '2026-03-14', 'status' => 3, 'note' => 'STM08 Ucrea 12 tháng + học bổng 20 tháng'],
        ['student' => 71, 'product' => 1, 'program' => 520, 'fee' => 239, 'sessions' => 96, 'bonus' => 0, 'class' => 9, 'start' => '2026-07-17', 'status' => 6, 'note' => 'Dòng 46 DSHS TOÁN (mã ghi nhầm STM22) – Ucrea 12 tháng'],
        ['student' => 'STM51', 'product' => 1, 'program' => 520, 'fee' => 239, 'sessions' => 96, 'bonus' => 0, 'class' => null, 'start' => '2026-11-21', 'status' => 3, 'note' => 'STM51 Ucrea 12 tháng – Full phí chờ lớp'],
        ['student' => 362, 'product' => 4, 'program' => 532, 'fee' => 246, 'sessions' => 48, 'bonus' => 0, 'class' => null, 'start' => '2026-12-02', 'status' => 2, 'ec' => 149, 'skipIfHas' => true, 'note' => 'TTH35 TTH SC 6 tháng – Đặt cọc đang chờ lớp (Sale Hồng Anh)'],
    ];

    /** HĐ đã kết thúc / bảo lưu: file không ghi tiền → coi như đã thu đủ trị giá gói */
    const PAID_CONTRACTS = [2, 3, 4, 5, 6, 8, 9, 10, 24, 42, 45, 46, 47, 49, 50, 51, 52, 53, 54, 56, 59, 60, 61, 62, 63];
    /** Khoá TTH tặng kèm (file ghi "Khóa học được tặng: Tiền tiểu học") → HĐ 0đ */
    const GIFT_CONTRACTS = [41 => 'Tặng TTH kèm khoá I.G (STM27)', 43 => 'Tặng TTH kèm khoá Ucrea (STM29)', 44 => 'Tặng TTH kèm khoá Ucrea (STM02)',
        48 => 'Tặng TTH kèm khoá Ucrea (STM12)', 55 => 'Tặng Tiền tiểu học', 57 => 'Tặng TTH kèm khoá Ucrea (STM28)', 58 => 'Tặng TTH kèm khoá Ucrea (STM25)'];
    /** HĐ huỷ (Huỷ đăng ký) + HĐ của HS rác */
    const DELETE_CONTRACTS = [11, 81, 82];

    /**
     * Sửa HĐ có sẵn. class: lớp mới; start: ngày bắt đầu học mới; regen: sinh lại điểm danh; done: số buổi đã học (bảo lưu).
     */
    const CONTRACT_UPDATES = [
        7 => ['must_charge' => 2200000],
        1 => ['class' => null, 'status' => 3, 'dropAfter' => self::ATT_CUTOFF],   // Rơm: không có trong DS lớp → chờ xếp lớp
        24 => ['class' => 3, 'status' => 6, 'start' => '2026-12-01', 'regen' => true], // STM27 Tuấn Kiệt: hết bảo lưu, học lớp 1.IG.19
        27 => ['status' => 7],
        20 => ['start' => '2026-07-02', 'regen' => true],
        18 => ['class' => 9, 'status' => 6, 'start' => '2026-12-01', 'regen' => true],
        75 => ['class' => self::NEW_CLASS_1B, 'status' => 6, 'start' => '2026-12-01', 'regen' => true],
        76 => ['status' => 6],
        9 => ['done' => 27, 'regen' => true],
        41 => ['done' => 1, 'regen' => true],
        42 => ['done' => 5],   // lớp TTH 4-6 không có lịch thật → chỉ ghi số buổi đã học
    ];

    /** Cần trung tâm xác nhận / xử lý tay — in ra cuối báo cáo */
    const NOTES = [
        'Lớp "English Kids 1-B": Nguyễn Minh Anh, Nguyễn Bảo Yến không có trong file DSHS → chưa tạo, cần bổ sung SĐT + gói phí.',
        'Lớp "1.TTHSC 3-5": "Thanh Trúc" trùng "Trần Hoàng Thanh Trúc" → bỏ qua.',
        'STM27 Nguyễn Tuấn Kiệt (I.G 2019) từ Bảo lưu → Đang học lớp "1.IG.19 7-CN" từ 01/12/2026.',
        'Nhóm Liteco không có trong DS lớp: Nguyễn Anh Hương (Ỉn), Chu An Nguyên (Nghé), Trần Đăng Quốc (Ken), Trần Tuệ Nghi (Lisa), Rơm → HĐ Full phí chờ xếp lớp (Rơm giữ các buổi đã học tới 08/11).',
        'Lớp English Kids 1-A, 1-B gán GV Thái Thị Trang (S008), đã thêm quyền cơ sở CS1 cho tài khoản này.',
        'Giờ lớp "2.IG.19 3-5": DS lớp ghi 19h-20h30, Lịch lớp chính xếp ô 17h30-19h → đang lấy 19h-20h30.',
        'Lớp "6.BH.17": đổi lịch T7-CN → T5-CN tính từ 01/12/2026 (file không ghi ngày đổi).',
        'HS STM30 Trần Nguyễn Minh Châu (gói 1 tháng Ucrea đã học đủ 8 buổi, không còn trong DS lớp 5.U.21) → chuyển Đã kết thúc.',
        'Nguyễn Ngọc Vân Hà (STM21, đặt cọc) đã có trong lớp 6.U.22 → xếp lớp từ 01/12, tiền giữ nguyên (chưa thu đủ).',
        'Trần Minh Quân (TA02, "Đóng tiền lần 1") đang học lớp English Kids 1-A → chuyển Đang học, tiền giữ nguyên.',
        'Tạ Ngọc Minh (TA01, full phí chờ lớp) → xếp lớp English Kids 1-B từ 01/12, bỏ 15 buổi điểm danh ảo ở lớp 1-A do import cũ sinh.',
        'TTH35 Nguyễn Hoàng Dương (0982864712): tạo HĐ TTH SC 6 tháng (7.200.000) trạng thái Đặt cọc, chưa có số tiền cọc → Kế toán nhập phiếu thu.',
        'HĐ TTH SC 6 tháng của Vũ Đăng Khôi, Phan Diệp Minh Anh, Trần Đức Anh (Bơ): khoá Toán ghi "tặng TTH" nhưng gói 6 tháng → giữ là HĐ có thu phí, cần Kế toán xác nhận.',
        'HĐ đã kết thúc/bảo lưu được ghi đã thu đủ trị giá gói (file không có số tiền); HĐ chưa có phiếu thu (payments) – lần import trước cũng vậy.',
        'Sale/Tư vấn viên trong file (Minh, Trang, Ly, Thoa, Hoàn, Liteco...) chưa khớp tài khoản → HĐ chưa gán EC.',
        'Sheet "Trại hè 2026" không import (theo yêu cầu).',
    ];

    // ------------------------------------------------------------------ state
    private $real = false;
    private $today;
    private $fake = -1;
    private $batch = ['created' => [], 'snap' => [], 'snap_class' => [], 'created_class' => [], 'created_pairs' => []];
    private $report = [];
    /** class_id => [date => schedule_id] (gồm cả lịch dự kiến tạo) */
    private $classDates = [];
    private $classMap = [];      // khoá lớp mới => id
    private $studentMap = [];    // mã HS mới => id
    private $parentMap = [];     // khoá PH => id
    private $touchedContracts = [];
    private $colCache = [];
    private $programCache = [];
    private $t0;

    public function handle()
    {
        ini_set('memory_limit', '1024M');
        if ($this->option('rollback')) {
            return $this->rollback();
        }
        if (!$this->option('dry-run') && !$this->option('run')) {
            $this->line('Dùng: --dry-run | --run | --rollback');
            return 0;
        }
        $this->real = (bool)$this->option('run');
        $this->today = date('Y-m-d');
        $this->t0 = microtime(true);
        $batchPath = storage_path('app/' . self::BATCH_FILE);
        if ($this->real && file_exists($batchPath)) {
            $this->error('Đã chạy --run trước đó (có ' . self::BATCH_FILE . '). Chạy --rollback trước nếu muốn chạy lại.');
            return 1;
        }
        $this->progress('Kiểm tra trước');
        if (!$this->preflight()) {
            return 1;
        }

        if ($this->real) DB::beginTransaction();
        try {
            $this->loadClassDates();
            $this->progress('Lớp học');
            $this->syncClasses();
            $this->progress('Học sinh');
            $this->syncStudents();
            $this->progress('Hợp đồng');
            $this->syncContracts();
            $this->progress('Cập nhật số buổi');
            $this->finalizeContracts();
            if ($this->real) {
                $this->batch['ran_at'] = date('Y-m-d H:i:s');
                @mkdir(dirname($batchPath), 0777, true);
                file_put_contents($batchPath, json_encode($this->batch, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                $this->progress('Commit');
                DB::commit();
            }
        } catch (\Throwable $e) {
            if ($this->real) DB::rollBack();
            $this->error('Lỗi: ' . $e->getMessage() . ' @' . $e->getFile() . ':' . $e->getLine());
            return 1;
        }

        $this->printReport();
        if (!$this->real) {
            $this->info("\nDRY-RUN: chưa ghi gì vào DB. Chạy thật: php artisan import:cs1Sync --run");
        } else {
            $this->info("\nĐã ghi DB. Batch: storage/app/" . self::BATCH_FILE . ' (hoàn tác: --rollback)');
        }
        return 0;
    }

    private function progress($step)
    {
        $this->comment(sprintf('[%s +%ds] %s...', date('H:i:s'), microtime(true) - $this->t0, $step));
    }

    /** Kiểm tra DB còn đúng trạng thái đã đối chiếu khi viết lệnh */
    private function preflight()
    {
        $errors = [];
        $ids = array_merge(array_keys(self::MERGE_STUDENTS), array_merge(...array_values(self::MERGE_STUDENTS)), self::JUNK_STUDENTS, array_keys(self::STUDENT_UPDATES), [71, 362]);
        $found = DB::table('students')->whereIn('id', $ids)->where('branch_id', self::BRANCH_ID)->pluck('id')->all();
        foreach (array_diff($ids, $found) as $id) $errors[] = "Không thấy HS id $id ở CS1";
        $cids = array_merge(self::PAID_CONTRACTS, array_keys(self::GIFT_CONTRACTS), self::DELETE_CONTRACTS, array_keys(self::CONTRACT_UPDATES));
        $foundC = DB::table('contracts')->whereIn('id', $cids)->where('branch_id', self::BRANCH_ID)->pluck('id')->all();
        foreach (array_diff($cids, $foundC) as $id) $errors[] = "Không thấy HĐ id $id ở CS1";
        $payments = DB::table('payments')->whereIn('contract_id', $cids)->count();
        if ($payments) $errors[] = "Có $payments phiếu thu gắn với HĐ sẽ sửa → cần xem lại";
        $tmp = Schema::hasTable('tmp_payments') ? DB::table('tmp_payments')->whereIn('contract_id', $cids)->count() : 0;
        if ($tmp) $errors[] = "Có $tmp phiếu thu chờ duyệt gắn với HĐ sẽ sửa → cần xem lại";
        $marked = DB::table('schedule_has_student')->where('branch_id', self::BRANCH_ID)
            ->where('class_date', '>', self::ATT_CUTOFF)->where('attendance_status', '<>', 0)->count();
        if ($marked) $errors[] = "Đã có $marked lượt điểm danh GV chấm sau " . self::ATT_CUTOFF . ' → cần đối chiếu lại trước khi sinh lại điểm danh';
        if (DB::table('lesson_reports')->whereIn('class_id', array_keys(self::MERGE_CLASSES))->exists()) $errors[] = 'Lớp sẽ gộp đã có phiếu nhận xét';
        if ($errors) {
            foreach ($errors as $e) $this->error('✗ ' . $e);
            return false;
        }
        return true;
    }

    // ================================================================= LỚP
    private function loadClassDates()
    {
        $rows = DB::table('schedules')->where('branch_id', self::BRANCH_ID)->orderBy('class_date')->get(['id', 'class_id', 'class_date']);
        foreach ($rows as $r) {
            $this->classDates[$r->class_id][$r->class_date] = $r->id;
        }
    }

    private function teacherInfo($id)
    {
        $t = DB::table('users')->where('id', $id)->first(['id', 'name', 'hrm_id']);
        return ['teacher_id' => $t->id, 'teacher_name' => $t->name . ' - ' . $t->hrm_id, '_name' => $t->name];
    }

    private function syncClasses()
    {
        $now = date('Y-m-d H:i:s');
        // GV dùng cho CS1 phải có quyền cơ sở CS1
        $tids = [];
        foreach (self::CLASSES + self::NEW_CLASSES as $c) if (!empty($c['teacher'])) $tids[$c['teacher']] = true;
        foreach (array_keys($tids) as $tid) {
            if (!DB::table('branch_has_user')->where('user_id', $tid)->where('branch_id', self::BRANCH_ID)->exists()) {
                if ($this->real) {
                    DB::table('branch_has_user')->insert(['branch_id' => self::BRANCH_ID, 'user_id' => $tid]);
                    $this->batch['created_pairs']['branch_has_user'][] = ['branch_id' => self::BRANCH_ID, 'user_id' => $tid];
                }
                $this->log('Lớp', "Thêm quyền cơ sở CS1 cho GV #$tid");
            }
        }

        // 1. Tạo lớp mới
        foreach (self::NEW_CLASSES as $key => $c) {
            $dates = $this->genDates($c['start'], null, $c['days'], self::CLASS_SESSIONS);
            $t = $this->teacherInfo($c['teacher']);
            $id = $this->ins('classes', [
                'cls_name' => $c['name'], 'product_id' => $c['product'], 'program_id' => $c['program'], 'branch_id' => self::BRANCH_ID,
                'teacher_id' => $t['teacher_id'], 'teacher_name' => $t['teacher_name'], 'shift_name' => $c['shift_name'],
                'cls_startdate' => reset($dates), 'cls_enddate' => end($dates), 'class_day' => implode(',', $c['days']),
                'max_students' => 16, 'total_cycles' => 1, 'type' => 1, 'status' => 1, 'creator_id' => self::SYSTEM_USER, 'created_at' => $now,
            ]);
            $this->classMap[$key] = $id;
            $this->programCache[$id] = $c['program'];
            $this->classDates[$id] = [];
            $this->insertSchedules($id, $dates, $t['teacher_id']);
            $this->writeSessions($id, $c['days'], $c['shifts'], $t['teacher_id']);
            $this->ins('subject_has_class', ['class_id' => $id, 'subject_id' => 1, 'session' => self::CLASS_SESSIONS, 'stt' => 1, 'created_at' => $now]);
            $this->log('Lớp', "Tạo lớp \"{$c['name']}\" – GV {$t['_name']} (" . count($dates) . ' buổi từ ' . reset($dates) . ')');
        }

        // 2. Cập nhật lớp có sẵn
        foreach (self::CLASSES as $id => $c) {
            $cls = DB::table('classes')->where('id', $id)->first();
            $changes = [];
            if (!empty($c['name']) && $cls->cls_name !== $c['name']) $changes[] = "tên \"{$cls->cls_name}\" → \"{$c['name']}\"";
            $data = [];
            if (!empty($c['name'])) $data['cls_name'] = $c['name'];
            if (!empty($c['shift_name'])) $data['shift_name'] = $c['shift_name'];
            if (!empty($c['teacher'])) {
                $t = $this->teacherInfo($c['teacher']);
                $data['teacher_id'] = $t['teacher_id'];
                $data['teacher_name'] = $t['teacher_name'];
                $changes[] = "GV " . ($cls->teacher_id != $t['teacher_id'] ? "→ " : '') . $t['_name'];
            }
            if (!empty($c['ta'])) $data['ta_id'] = $c['ta'];
            $teacherId = $data['teacher_id'] ?? $cls->teacher_id;

            if (!empty($c['extend'])) {
                $first = !empty($this->classDates[$id]) ? array_key_first($this->classDates[$id]) : null;
                $oldDays = array_map('intval', explode(',', $cls->class_day));
                $add = $this->genDates($c['extend'], $first ? date('Y-m-d', strtotime($first . ' -1 day')) : null, $oldDays);
                if ($add) {
                    $this->insertSchedules($id, $add, $teacherId);
                    $changes[] = 'thêm ' . count($add) . ' buổi lịch sử từ ' . reset($add);
                }
            }
            if (!empty($c['daysFrom'])) {
                $future = array_values(array_filter(array_keys($this->classDates[$id]), function ($d) use ($c) { return $d >= $c['daysFrom']; }));
                $this->deleteSchedules($id, $future);
                $this->del('schedule_has_student', DB::table('schedule_has_student')->where('class_id', $id)->where('class_date', '>=', $c['daysFrom'])->pluck('id')->all());
                $new = $this->genDates($c['daysFrom'], null, $c['days'], count($future));
                $this->insertSchedules($id, $new, $teacherId);
                $changes[] = "đổi lịch {$cls->class_day} → " . implode(',', $c['days']) . " từ {$c['daysFrom']} (" . count($new) . ' buổi)';
            }
            if (!empty($c['closeAfter'])) {
                $after = array_values(array_filter(array_keys($this->classDates[$id]), function ($d) use ($c) { return $d > $c['closeAfter']; }));
                $this->deleteSchedules($id, $after);
                $changes[] = "kết thúc lịch sau {$c['closeAfter']} (xoá " . count($after) . ' buổi)';
            }
            if (!empty($c['days'])) {
                $data['class_day'] = implode(',', $c['days']);
                $this->writeSessions($id, $c['days'], $c['shifts'], $teacherId, true);
            }
            $this->renumberSchedules($id, $teacherId);
            $dates = array_keys($this->classDates[$id]);
            $data['cls_startdate'] = reset($dates);
            $data['cls_enddate'] = end($dates);
            $this->upd('classes', $id, $data);
            $this->syncSubjectSessions($id, count($dates));
            $this->log('Lớp', "#$id " . ($c['name'] ?? $cls->cls_name) . ': ' . ($changes ? implode('; ', $changes) : 'cập nhật ca'));
        }

        // 3. Gộp lớp trùng
        foreach (self::MERGE_CLASSES as $from => $to) {
            $cids = DB::table('contracts')->where('class_id', $from)->pluck('id')->all();
            $this->updIds('contracts', $cids, ['class_id' => $to]);
            $rows = DB::table('schedule_has_student')->where('class_id', $from)->get(['id', 'class_date']);
            $missing = 0;
            foreach ($rows as $r) if (!isset($this->classDates[$to][$r->class_date])) $missing++;
            if ($missing) throw new \RuntimeException("Lớp $from có $missing buổi điểm danh không trùng lịch lớp $to");
            $this->updIds('schedule_has_student', $rows->pluck('id')->all(), ['class_id' => $to]);
            $this->remapColumn('class_id', [$from], $to, ['classes', 'schedules', 'sessions', 'subject_has_class', 'contracts', 'schedule_has_student']);
            $this->deleteSchedules($from, array_keys($this->classDates[$from] ?? []));
            $this->snapByClass('sessions', $from);
            $this->snapByClass('subject_has_class', $from);
            if ($this->real) {
                DB::table('sessions')->where('class_id', $from)->delete();
                DB::table('subject_has_class')->where('class_id', $from)->delete();
            }
            $this->del('classes', [$from]);
            $this->log('Lớp', "Gộp lớp #$from vào #$to (" . count($cids) . ' HĐ, ' . count($rows) . ' lượt điểm danh), xoá lớp #' . $from);
        }
    }

    // ================================================================= HỌC SINH
    private function syncStudents()
    {
        $now = date('Y-m-d H:i:s');
        // Phụ huynh
        foreach (self::NEW_PARENTS as $key => $p) {
            $ex = DB::table('crm_parents')->where('mobile_1', $p['mobile_1'])->first();
            if ($ex) {
                $this->parentMap[$key] = $ex->id;
                continue;
            }
            $this->parentMap[$key] = $this->ins('crm_parents', [
                'name' => $p['name'], 'mobile_1' => $p['mobile_1'], 'mobile_2' => $p['mobile_2'], 'branch_id' => self::BRANCH_ID,
                'status' => 10, 'level' => 10, 'creator_id' => self::SYSTEM_USER, 'owner_id' => null,
                'note' => self::TAG . ' Nhóm Liteco', 'created_at' => $p['created'] . ' 08:00:00',
            ]);
            $this->log('Phụ huynh', "Tạo KH {$p['name']} ({$p['mobile_1']})");
        }

        // HS mới
        foreach (self::NEW_STUDENTS as $code => $s) {
            $id = $this->createStudent($code, $s);
            $this->studentMap[$code] = $id;
            $this->log('Học sinh', "Tạo HS $code {$s['name']} ({$s['yob']})");
        }

        // Sửa HS có sẵn
        $students = DB::table('students')->whereIn('id', array_keys(self::STUDENT_UPDATES))->get()->keyBy('id');
        foreach (self::STUDENT_UPDATES as $id => $s) {
            $before = $students[$id];
            $data = array_intersect_key($s, array_flip(['name', 'gud_name1', 'gud_mobile1']));
            if (!empty($s['name'])) {
                $n = u::explodeName($s['name']);
                $data += ['firstname' => data_get($n, 'firstname', ''), 'midname' => data_get($n, 'midname', ''), 'lastname' => data_get($n, 'lastname', '')];
            }
            if (!empty($s['yob'])) {
                $data['date_of_birth'] = $s['yob'] . '-01-01';
                $data['birthday_year_only'] = 1;
            }
            if (!empty($s['code'])) $data['note'] = trim($before->note . ' ' . self::TAG . " Mã: {$s['code']}");
            $this->upd('students', $id, $data);
            $this->log('Học sinh', "Sửa HS #$id " . str_replace("\n", ' ', $before->name) . (!empty($s['name']) && $s['name'] !== $before->name ? " → {$s['name']}" : '') . (!empty($s['gud_mobile1']) && $s['gud_mobile1'] !== $before->gud_mobile1 ? " | SĐT {$before->gud_mobile1} → {$s['gud_mobile1']}" : ''));
            $crm = DB::table('crm_students')->where('lms_id', $id)->get();
            if (!empty($s['parent'])) {
                $pid = $this->parentMap[$s['parent']];
                if ($crm->isEmpty()) {
                    $this->ins('crm_students', ['parent_id' => $pid, 'name' => $s['name'], 'birthday' => $data['date_of_birth'] ?? null, 'birthday_year_only' => 1,
                        'status' => 3, 'creator_id' => self::SYSTEM_USER, 'created_at' => $now, 'lms_id' => $id]);
                } else {
                    foreach ($crm as $c) $this->upd('crm_students', $c->id, ['parent_id' => $pid, 'name' => $s['name']]);
                }
            } elseif (!empty($s['name'])) {
                foreach ($crm as $c) $this->upd('crm_students', $c->id, ['name' => $s['name']] + (isset($data['date_of_birth']) ? ['birthday' => $data['date_of_birth'], 'birthday_year_only' => 1] : []));
            }
        }

        // Gộp HS trùng: lấy trước toàn bộ dòng tham chiếu của các HS bị gộp (1 query / bảng)
        $tables = $this->studentTables();
        $allDrops = array_merge(...array_values(self::MERGE_STUDENTS));
        $refs = [];
        foreach ($tables as $t) {
            if (in_array($t, ['students', 'term_student_user'])) continue;
            if (!$this->hasCol($t, 'id')) {
                $n = DB::table($t)->whereIn('student_id', $allDrops)->count();
                if ($n) throw new \RuntimeException("Bảng $t (không có cột id) có $n dòng của HS bị gộp");
                continue;
            }
            foreach (DB::table($t)->whereIn('student_id', $allDrops)->get(['id', 'student_id']) as $r) $refs[$t][$r->student_id][] = $r->id;
        }
        $tsu = DB::table('term_student_user')->whereIn('student_id', $allDrops)->get(['id', 'student_id'])->groupBy('student_id');
        $stu = DB::table('students')->whereIn('id', array_merge($allDrops, array_keys(self::MERGE_STUDENTS)))->get()->keyBy('id');
        foreach (self::MERGE_STUDENTS as $keep => $drops) {
            $k = $stu[$keep];
            $note = (string)$k->note;
            $created = $k->created_at;
            foreach ($drops as $drop) {
                $d = $stu[$drop];
                $moved = [];
                foreach ($refs as $t => $byStudent) {
                    if (empty($byStudent[$drop])) continue;
                    $this->updIds($t, $byStudent[$drop], ['student_id' => $keep]);
                    $moved[] = "$t:" . count($byStudent[$drop]);
                }
                $this->mergeCrmStudents($keep, $drop);
                $this->del('term_student_user', isset($tsu[$drop]) ? $tsu[$drop]->pluck('id')->all() : []);
                if ($d->created_at && $d->created_at < $created) $created = $d->created_at;
                $note = trim($note . " | Gộp {$d->lms_code} (" . $this->oldCode($d->note) . ')');
                $this->del('students', [$drop]);
                $this->log('Gộp HS', "#$drop {$d->lms_code} → #$keep {$k->lms_code} " . (self::STUDENT_UPDATES[$keep]['name'] ?? $k->name) . ' [' . implode(', ', $moved) . ']');
            }
            $this->upd('students', $keep, ['note' => $note, 'created_at' => $created]);
        }

        // HS rác
        foreach (self::JUNK_STUDENTS as $id) {
            foreach ($tables as $t) {
                if (in_array($t, ['students', 'contracts']) || !$this->hasCol($t, 'id')) continue;
                $this->del($t, DB::table($t)->where('student_id', $id)->pluck('id')->all());
            }
            foreach (DB::table('crm_students')->where('lms_id', $id)->get() as $c) {
                if (trim((string)$c->name) === '') $this->del('crm_students', [$c->id]);
                else $this->upd('crm_students', $c->id, ['lms_id' => null]);
            }
            $this->del('students', [$id]);
            $this->log('Học sinh', "Xoá HS rác #$id");
        }
    }

    private function createStudent($code, $s)
    {
        $created = $s['created'] . ' 08:00:00';
        $n = u::explodeName($s['name']);
        $id = $this->ins('students', [
            'lms_code' => '', 'name' => $s['name'], 'firstname' => data_get($n, 'firstname', ''), 'midname' => data_get($n, 'midname', ''),
            'lastname' => data_get($n, 'lastname', ''), 'gender' => 'M', 'date_of_birth' => $s['yob'] . '-01-01', 'birthday_year_only' => 1,
            'gud_name1' => $s['gud_name1'], 'gud_mobile1' => $s['gud_mobile1'], 'gud_mobile2' => $s['gud_mobile2'] ?? '',
            'branch_id' => self::BRANCH_ID, 'status' => 1, 'avatar_url' => '/images/common/avatar-boy.svg',
            'note' => self::TAG . " Mã: $code", 'creator_id' => self::SYSTEM_USER, 'created_at' => $created,
        ]);
        if ($this->real) {
            DB::table('students')->where('id', $id)->update(['lms_code' => config('app.prefix_student_code', 'STK') . str_pad((string)$id, 6, '0', STR_PAD_LEFT)]);
        }
        $this->ins('term_student_user', ['student_id' => $id, 'branch_id' => self::BRANCH_ID, 'status' => 1, 'created_at' => $created]);
        if (!empty($s['parent'])) {
            $this->ins('crm_students', ['parent_id' => $this->parentMap[$s['parent']], 'name' => $s['name'], 'birthday' => $s['yob'] . '-01-01',
                'birthday_year_only' => 1, 'status' => 3, 'creator_id' => self::SYSTEM_USER, 'created_at' => $created, 'lms_id' => $id]);
        }
        return $id;
    }

    /** crm_students của HS bị gộp: chuyển lms_id, bỏ bản trùng (ưu tiên bản có PH khớp SĐT của HS giữ lại) */
    private function mergeCrmStudents($keep, $drop)
    {
        $mobile = self::STUDENT_UPDATES[$keep]['gud_mobile1'] ?? DB::table('students')->where('id', $keep)->value('gud_mobile1');
        $rows = DB::table('crm_students AS cs')->leftJoin('crm_parents AS p', 'p.id', '=', 'cs.parent_id')
            ->whereIn('cs.lms_id', [$keep, $drop])->orderBy('cs.id')->get(['cs.id', 'cs.parent_id', 'p.mobile_1', 'p.note AS pnote']);
        if ($rows->isEmpty()) return;
        $main = $rows->first(function ($r) use ($mobile) { return $r->mobile_1 === $mobile; }) ?: $rows->first();
        $this->upd('crm_students', $main->id, ['lms_id' => $keep]);
        foreach ($rows as $r) {
            if ($r->id == $main->id) continue;
            $this->del('crm_students', [$r->id]);
            // PH do import cũ tạo, không còn HS nào, không có lịch sử chăm sóc → xoá
            if ($r->parent_id != $main->parent_id && strpos((string)$r->pnote, 'BATCH_ANKHANH') !== false
                && !DB::table('crm_students')->where('parent_id', $r->parent_id)->where('id', '<>', $r->id)->exists()
                && !DB::table('crm_customer_care')->where('parent_id', $r->parent_id)->exists()) {
                $this->del('crm_parents', [$r->parent_id]);
                $this->log('Phụ huynh', "Xoá KH trùng #{$r->parent_id} ({$r->mobile_1})");
            }
        }
    }

    // ================================================================= HỢP ĐỒNG
    private function syncContracts()
    {
        foreach (self::DELETE_CONTRACTS as $cid) {
            $c = DB::table('contracts')->where('id', $cid)->first();
            $this->del('schedule_has_student', DB::table('schedule_has_student')->where('contract_id', $cid)->pluck('id')->all());
            foreach (['report_full_fee_active', 'report_pending', 'report_renews', 'report_reserve', 'report_student_in_class'] as $t) {
                if (Schema::hasTable($t) && $this->hasCol($t, 'contract_id') && $this->hasCol($t, 'id')) {
                    $this->del($t, DB::table($t)->where('contract_id', $cid)->pluck('id')->all());
                }
            }
            $this->del('contracts', [$cid]);
            $this->log('Hợp đồng', "Xoá HĐ {$c->code} (HS #{$c->student_id}, " . ($cid == 11 ? 'Huỷ đăng ký' : 'HS rác') . ')');
        }

        $all = DB::table('contracts')->whereIn('id', array_merge(self::PAID_CONTRACTS, array_keys(self::GIFT_CONTRACTS), array_keys(self::CONTRACT_UPDATES)))->get()->keyBy('id');
        foreach (self::PAID_CONTRACTS as $cid) {
            $c = $all[$cid];
            if ((int)$c->total_charged === (int)$c->must_charge && (int)$c->debt_amount === 0) continue;
            $this->upd('contracts', $cid, ['total_charged' => $c->must_charge, 'init_total_charged' => $c->must_charge, 'debt_amount' => 0]);
            $this->log('Tiền HĐ', "{$c->code}: đã thu {$c->total_charged} → {$c->must_charge}, nợ → 0");
        }
        foreach (self::GIFT_CONTRACTS as $cid => $note) {
            $c = $all[$cid];
            $this->upd('contracts', $cid, ['must_charge' => 0, 'total_charged' => 0, 'init_total_charged' => 0, 'debt_amount' => 0,
                'init_tuition_fee_receivable' => 0, 'gift_note' => $note]);
            $this->log('Tiền HĐ', "{$c->code}: HĐ tặng 0đ (phải thu {$c->must_charge} → 0) – $note");
        }

        foreach (self::CONTRACT_UPDATES as $cid => $u) {
            $c = DB::table('contracts')->where('id', $cid)->first(); // đọc lại: student_id có thể đã đổi do gộp HS
            $data = [];
            $desc = [];
            if (isset($u['must_charge'])) {
                $data += ['must_charge' => $u['must_charge'], 'total_charged' => $u['must_charge'], 'init_total_charged' => $u['must_charge'],
                    'init_tuition_fee_amount' => $u['must_charge'], 'init_tuition_fee_receivable' => $u['must_charge'], 'debt_amount' => 0];
                $desc[] = "trị giá → {$u['must_charge']} (đã thu đủ)";
            }
            if (isset($u['status']) && $u['status'] != $c->status) {
                $data['status'] = $u['status'];
                $desc[] = "trạng thái {$c->status} → {$u['status']}";
                if ($u['status'] == 7) $data['left_sessions'] = 0;
            }
            $classId = $c->class_id;
            if (array_key_exists('class', $u)) {
                $classId = is_string($u['class']) ? $this->classMap[$u['class']] : $u['class'];
                $data['class_id'] = $classId;
                if ($classId) $data['program_id'] = $this->programOf($classId) ?: $c->program_id;
                $desc[] = "lớp #{$c->class_id} → " . ($classId ? "#$classId" : 'chờ xếp lớp');
            }
            if (!empty($u['start'])) {
                $data['start_date'] = $u['start'];
                $data['enrolment_start_date'] = $u['start'];
                $desc[] = "bắt đầu {$c->start_date} → {$u['start']}";
            }
            if (isset($u['done']) && empty($u['regen'])) {
                $data += ['done_sessions' => $u['done'], 'left_sessions' => max(0, $c->summary_sessions - $u['done'])];
                $desc[] = "đã học {$u['done']} buổi trước bảo lưu";
            }
            if ($data) $this->upd('contracts', $cid, $data);
            if (!empty($u['dropAfter'])) {
                $ids = DB::table('schedule_has_student')->where('contract_id', $cid)->where('class_date', '>', $u['dropAfter'])->pluck('id')->all();
                $this->del('schedule_has_student', $ids);
                $desc[] = 'bỏ ' . count($ids) . " buổi chưa điểm danh sau {$u['dropAfter']}";
            }
            if (!empty($u['regen'])) {
                $start = $u['start'] ?? $c->enrolment_start_date ?? $c->start_date;
                $n = $this->regenAttendance($cid, $c, [[$classId, $start, null]], $u['done'] ?? null);
                $desc[] = "sinh lại $n buổi điểm danh";
            }
            if (empty($u['done']) || !empty($u['regen'])) $this->touchedContracts[$cid] = true;
            $this->log('Hợp đồng', "{$c->code} (HS #{$c->student_id}): " . implode('; ', $desc));
        }

        // Chuyển HĐ lớp 8 → 12
        $tr = self::TRANSFER_CLASS;
        foreach (DB::table('contracts')->where('class_id', $tr['from'])->get() as $c) {
            $this->del('schedule_has_student', DB::table('schedule_has_student')->where('contract_id', $c->id)->where('class_date', '>=', $tr['date'])->pluck('id')->all());
            $this->upd('contracts', $c->id, ['class_id' => $tr['to'], 'program_id' => $this->programOf($tr['to'])]);
            $from = max($c->enrolment_start_date ?: $c->start_date, $tr['date']);
            $n = $this->regenAttendance($c->id, $c, [[$tr['to'], $from, null]], null, true);
            $this->touchedContracts[$c->id] = true;
            $this->log('Hợp đồng', "{$c->code} (HS #{$c->student_id}): chuyển lớp #{$tr['from']} → #{$tr['to']} từ $from, sinh $n buổi lớp mới");
        }

        // HĐ mới
        foreach (self::NEW_CONTRACTS as $nc) {
            $sid = is_string($nc['student']) ? $this->studentMap[$nc['student']] : $nc['student'];
            if (!empty($nc['skipIfHas']) && $sid > 0 && DB::table('contracts')->where('student_id', $sid)->where('product_id', $nc['product'])->exists()) {
                $this->log('Hợp đồng', "Bỏ qua HĐ mới HS #$sid: đã có HĐ cùng sản phẩm (Sale đã lập)");
                continue;
            }
            $fee = DB::table('tuition_fee')->where('id', $nc['fee'])->first();
            $price = (int)$fee->price;
            $paid = in_array($nc['status'], [3, 6]) ? $price : 0;
            $summary = $nc['sessions'] + $nc['bonus'];
            $classId = $nc['class'];
            $cid = $this->ins('contracts', [
                'type' => 1, 'code' => '', 'student_id' => $sid, 'branch_id' => self::BRANCH_ID, 'product_id' => $nc['product'], 'program_id' => $nc['program'],
                'tuition_fee_id' => $fee->id, 'init_tuition_fee_id' => $fee->id, 'init_tuition_fee_amount' => $price, 'init_tuition_fee_receivable' => $price,
                'init_tuition_fee_session' => $nc['sessions'], 'init_total_charged' => $paid, 'must_charge' => $price, 'total_charged' => $paid,
                'debt_amount' => $price - $paid, 'total_sessions' => $summary, 'real_sessions' => $nc['sessions'], 'bonus_sessions' => $nc['bonus'],
                'summary_sessions' => $summary, 'reservable_sessions' => 0, 'done_sessions' => 0, 'left_sessions' => $summary,
                'class_id' => $classId, 'start_date' => $nc['start'], 'enrolment_start_date' => $nc['start'], 'status' => $nc['status'],
                'ec_id' => $nc['ec'] ?? null, 'count_recharge' => 0, 'note' => self::TAG . ' ' . $nc['note'],
                'creator_id' => self::SYSTEM_USER, 'created_at' => $nc['start'] . ' 08:00:00',
            ]);
            if ($this->real) {
                DB::table('contracts')->where('id', $cid)->update(['code' => config('app.prefix_contract_code', 'C') . str_pad((string)$cid, 6, '0', STR_PAD_LEFT)]);
            }
            $n = 0;
            if ($classId) {
                $segments = !empty($nc['history'])
                    ? [[$nc['history'], $nc['start'], date('Y-m-d', strtotime(self::TRANSFER_CLASS['date'] . ' -1 day'))], [$classId, self::TRANSFER_CLASS['date'], null]]
                    : [[$classId, $nc['start'], null]];
                $n = $this->regenAttendance($cid, (object)['student_id' => $sid, 'product_id' => $nc['product'], 'summary_sessions' => $summary], $segments);
            }
            $this->touchedContracts[$cid] = true;
            $this->log('Hợp đồng', "Tạo HĐ HS " . (is_string($nc['student']) ? $nc['student'] : "#$sid") . ": {$fee->name}, $summary buổi, " . ($classId ? "lớp #$classId" : 'chờ xếp lớp') . ", TT {$nc['status']}, sinh $n buổi điểm danh");
        }

        // Lớp 6 đổi lịch từ 01/12: bổ sung điểm danh ngày mới cho HĐ đang học sẵn có
        $c6 = self::CLASSES[6]['daysFrom'];
        foreach (DB::table('contracts')->where('class_id', 6)->where('status', 6)->get() as $c) {
            if (isset($this->touchedContracts[$c->id])) continue;
            $n = $this->regenAttendance($c->id, $c, [[6, $c6, null]], null, true);
            $this->touchedContracts[$c->id] = true;
            if ($n) $this->log('Hợp đồng', "{$c->code}: bổ sung $n buổi theo lịch mới lớp #6");
        }
    }

    private function programOf($classId)
    {
        if (!array_key_exists($classId, $this->programCache)) {
            $this->programCache[$classId] = DB::table('classes')->where('id', $classId)->value('program_id');
        }
        return $this->programCache[$classId];
    }

    /**
     * Sinh điểm danh cho HĐ theo các đoạn [lớp, từ ngày, đến ngày|null] tới hôm nay.
     * $keep=false: xoá toàn bộ điểm danh cũ của HĐ trước. $done: giới hạn số buổi (HĐ bảo lưu, tính là đã học).
     */
    private function regenAttendance($cid, $contract, $segments, $done = null, $keep = false)
    {
        $existingDates = [];
        $limit = $done !== null ? $done : (int)data_get($contract, 'summary_sessions', 0);
        if ($cid > 0) {
            $existing = DB::table('schedule_has_student')->where('contract_id', $cid)->get(['id', 'class_date', 'status']);
            if (!$keep) {
                $this->del('schedule_has_student', $existing->pluck('id')->all());
            } else {
                $existingDates = array_flip($existing->pluck('class_date')->all());
                $limit = max(0, $limit - $existing->where('status', 1)->count());
            }
        }
        $rows = [];
        $now = date('Y-m-d H:i:s');
        foreach ($segments as [$classId, $from, $to]) {
            $programId = $this->programOf($classId);
            foreach (array_keys($this->classDates[$classId] ?? []) as $d) {
                if ($d < $from || ($to && $d > $to) || $d > $this->today || isset($existingDates[$d])) continue;
                if (count($rows) >= $limit) break 2;
                $isDone = $done !== null || $d < $this->today;
                $rows[] = [
                    'student_id' => data_get($contract, 'student_id'), 'branch_id' => self::BRANCH_ID, 'class_id' => $classId, 'contract_id' => $cid,
                    'product_id' => data_get($contract, 'product_id'), 'program_id' => $programId, 'subject_id' => 1, 'class_date' => $d, 'created_at' => $now,
                    'status' => $isDone ? 1 : 0, 'attendance_status' => ($done !== null || $d <= self::ATT_CUTOFF) ? 1 : 0,
                ];
            }
        }
        $this->insBulk('schedule_has_student', $rows, ['contract_id', 'class_date']);
        return count($rows);
    }

    /** Cập nhật done/left/enrolment_last_date cho HĐ đã đụng tới + HĐ đang học ở các lớp đã sửa */
    private function finalizeContracts()
    {
        if (!$this->real) return;
        $classIds = array_merge(array_values($this->classMap), array_keys(self::CLASSES));
        $active = DB::table('contracts')->whereIn('class_id', $classIds)->where('status', 6)->pluck('id')->all();
        $ids = array_unique(array_merge(array_keys($this->touchedContracts), $active));
        $contracts = DB::table('contracts')->whereIn('id', $ids)->get()->keyBy('id');
        foreach ($ids as $cid) {
            $c = $contracts[$cid] ?? null;
            if (!$c) continue;
            $this->snap('contracts', [$cid]);
            if ($c->status == 6 && $c->class_id) {
                u::updateDoneSessions($cid);
            } else {
                $done = DB::table('schedule_has_student')->where('contract_id', $cid)->where('status', 1)->count();
                DB::table('contracts')->where('id', $cid)->update(['done_sessions' => $done, 'left_sessions' => $c->status == 7 ? 0 : max(0, $c->summary_sessions - $done)]);
            }
        }
    }

    // ================================================================= lịch học
    /** Sinh ngày học theo thứ (class_day 2..7, 8 = CN) từ $from tới $to hoặc đủ $count buổi, bỏ ngày nghỉ lễ */
    private function genDates($from, $to, $days, $count = null)
    {
        static $holidays = null;
        if ($holidays === null) $holidays = u::getPublicHolidays(self::BRANCH_ID);
        $dows = array_map(function ($d) { return $d == 8 ? 7 : $d - 1; }, $days);
        $out = [];
        $t = strtotime($from);
        $guard = 0;
        while ($guard++ < 2000) {
            $d = date('Y-m-d', $t);
            if ($to && $d > $to) break;
            if ($count !== null && count($out) >= $count) break;
            if (!$to && $count === null) break;
            if (in_array((int)date('N', $t), $dows, true)) {
                $off = false;
                foreach ($holidays as $h) if ($d >= $h->start_date && $d <= $h->end_date) $off = true;
                if (!$off) $out[] = $d;
            }
            $t = strtotime('+1 day', $t);
        }
        return $out;
    }

    private function insertSchedules($classId, $dates, $teacherId)
    {
        $now = date('Y-m-d H:i:s');
        $rows = [];
        foreach ($dates as $d) {
            if (isset($this->classDates[$classId][$d])) continue;
            $rows[] = ['class_date' => $d, 'class_id' => $classId, 'subject_id' => 1, 'status' => 1, 'branch_id' => self::BRANCH_ID,
                'teacher_id' => $teacherId, 'cm_id' => self::SYSTEM_USER, 'created_at' => $now];
        }
        $map = $this->insBulk('schedules', $rows, ['class_id', 'class_date']);
        foreach ($rows as $i => $r) $this->classDates[$classId][$r['class_date']] = $map[$i];
        ksort($this->classDates[$classId]);
    }

    private function deleteSchedules($classId, $dates)
    {
        $ids = [];
        foreach ($dates as $d) {
            if (!isset($this->classDates[$classId][$d])) continue;
            if ($this->classDates[$classId][$d] > 0) $ids[] = $this->classDates[$classId][$d];
            unset($this->classDates[$classId][$d]);
        }
        if ($ids && DB::table('lesson_reports')->whereIn('schedule_id', $ids)->exists()) {
            throw new \RuntimeException("Lớp $classId: có buổi sắp xoá đã có phiếu nhận xét");
        }
        $this->del('schedules', $ids);
    }

    /** Đánh lại class_stt/subject_stt theo ngày + GV (1 câu UPDATE CASE cho mỗi 300 dòng) */
    private function renumberSchedules($classId, $teacherId)
    {
        if (!$this->real) return;
        $cur = DB::table('schedules')->where('class_id', $classId)->get(['id', 'class_stt', 'subject_stt', 'teacher_id'])->keyBy('id');
        $changes = [];
        $i = 0;
        foreach ($this->classDates[$classId] as $d => $sid) {
            $i++;
            $row = $cur[$sid] ?? null;
            if ($row && ($row->class_stt != $i || $row->subject_stt != $i || $row->teacher_id != $teacherId)) $changes[$sid] = $i;
        }
        if (!$changes) return;
        $this->snap('schedules', array_keys($changes));
        foreach (array_chunk($changes, 300, true) as $chunk) {
            $case = '';
            foreach ($chunk as $sid => $n) $case .= ' WHEN ' . (int)$sid . ' THEN ' . (int)$n;
            $ids = implode(',', array_map('intval', array_keys($chunk)));
            DB::update("UPDATE schedules SET class_stt = CASE id$case END, subject_stt = CASE id$case END, teacher_id = ? WHERE id IN ($ids)", [(int)$teacherId]);
        }
    }

    private function writeSessions($classId, $days, $shifts, $teacherId, $replace = false)
    {
        if ($replace) {
            $this->snapByClass('sessions', $classId);
            if ($this->real) DB::table('sessions')->where('class_id', $classId)->delete();
        }
        $rows = [];
        foreach ($days as $d) {
            $rows[] = ['class_id' => $classId, 'shift_id' => $shifts[$d] ?? null, 'room_id' => null, 'teacher_id' => $teacherId, 'class_day' => $d,
                'status' => 1, 'branch_id' => self::BRANCH_ID, 'creator_id' => self::SYSTEM_USER, 'created_at' => date('Y-m-d H:i:s')];
        }
        $this->report['stats']['thêm sessions'] = ($this->report['stats']['thêm sessions'] ?? 0) + count($rows);
        if (!$this->real) return;
        DB::table('sessions')->insert($rows);
        if (!isset($this->batch['snap_class']['sessions'][$classId])) $this->batch['created_class']['sessions'][$classId] = true;
    }

    private function syncSubjectSessions($classId, $count)
    {
        $this->snapByClass('subject_has_class', $classId);
        if ($this->real) DB::table('subject_has_class')->where('class_id', $classId)->update(['session' => $count]);
    }

    // ================================================================= tiện ích ghi + snapshot
    private function hasCol($table, $col)
    {
        if (!isset($this->colCache[$table])) $this->colCache[$table] = array_flip(Schema::getColumnListing($table));
        return isset($this->colCache[$table][$col]);
    }

    private function studentTables()
    {
        $rows = DB::select("SELECT c.TABLE_NAME AS t FROM information_schema.COLUMNS c JOIN information_schema.TABLES tb
            ON tb.TABLE_SCHEMA = c.TABLE_SCHEMA AND tb.TABLE_NAME = c.TABLE_NAME AND tb.TABLE_TYPE = 'BASE TABLE'
            WHERE c.TABLE_SCHEMA = DATABASE() AND c.COLUMN_NAME = 'student_id'");
        return array_map(function ($r) { return $r->t; }, $rows);
    }

    private function remapColumn($col, $from, $to, $skip)
    {
        $rows = DB::select("SELECT c.TABLE_NAME AS t FROM information_schema.COLUMNS c JOIN information_schema.TABLES tb
            ON tb.TABLE_SCHEMA = c.TABLE_SCHEMA AND tb.TABLE_NAME = c.TABLE_NAME AND tb.TABLE_TYPE = 'BASE TABLE'
            WHERE c.TABLE_SCHEMA = DATABASE() AND c.COLUMN_NAME = ?", [$col]);
        foreach ($rows as $r) {
            if (in_array($r->t, $skip) || !$this->hasCol($r->t, 'id')) continue;
            $this->updIds($r->t, DB::table($r->t)->whereIn($col, $from)->pluck('id')->all(), [$col => $to]);
        }
    }

    private function oldCode($note)
    {
        return preg_match('/Mã cũ: (\S+)/u', (string)$note, $m) ? $m[1] : '?';
    }

    private function snap($table, $ids)
    {
        $created = array_flip($this->batch['created'][$table] ?? []);
        $ids = array_values(array_filter($ids, function ($id) use ($table, $created) { return $id > 0 && !isset($this->batch['snap'][$table][$id]) && !isset($created[$id]); }));
        if (!$ids) return;
        foreach (array_chunk($ids, 500) as $chunk) {
            foreach (DB::table($table)->whereIn('id', $chunk)->get() as $row) {
                $this->batch['snap'][$table][$row->id] = (array)$row;
            }
        }
    }

    private function snapByClass($table, $classId)
    {
        if (!$this->real || $classId <= 0 || isset($this->batch['snap_class'][$table][$classId]) || isset($this->batch['created_class'][$table][$classId])) return;
        $this->batch['snap_class'][$table][$classId] = DB::table($table)->where('class_id', $classId)->get()->map(function ($r) { return (array)$r; })->all();
    }

    private function ins($table, $row)
    {
        $this->report['stats']["thêm $table"] = ($this->report['stats']["thêm $table"] ?? 0) + 1;
        if (!$this->real) return $this->fake--;
        $id = DB::table($table)->insertGetId($row);
        $this->batch['created'][$table][] = $id;
        return $id;
    }

    /** Thêm nhiều dòng (500 dòng/câu), lấy lại id theo khoá duy nhất $keys. Trả về id theo thứ tự $rows. */
    private function insBulk($table, $rows, $keys)
    {
        if (!$rows) return [];
        $this->report['stats']["thêm $table"] = ($this->report['stats']["thêm $table"] ?? 0) + count($rows);
        if (!$this->real) {
            return array_map(function () { return $this->fake--; }, $rows);
        }
        $known = array_flip($this->batch['created'][$table] ?? []);
        $out = [];
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table($table)->insert($chunk);
            $q = DB::table($table)->select(array_merge(['id'], $keys));
            $q->where(function ($w) use ($chunk, $keys) {
                foreach ($chunk as $r) $w->orWhere(function ($x) use ($r, $keys) { foreach ($keys as $k) $x->where($k, $r[$k]); });
            });
            $found = [];
            foreach ($q->get() as $f) {
                if (isset($known[$f->id])) continue;
                $found[implode('|', array_map(function ($k) use ($f) { return $f->$k; }, $keys))][] = $f->id;
            }
            foreach ($chunk as $r) {
                $key = implode('|', array_map(function ($k) use ($r) { return $r[$k]; }, $keys));
                if (empty($found[$key])) throw new \RuntimeException("Không lấy lại được id $table ($key)");
                $id = max($found[$key]); // dòng vừa thêm là id lớn nhất trùng khoá
                $out[] = $id;
                $known[$id] = true;
                $this->batch['created'][$table][] = $id;
            }
        }
        return $out;
    }

    private function upd($table, $id, $data)
    {
        if ($id <= 0 || !$data) return;
        $this->updIds($table, [$id], $data);
    }

    private function updIds($table, $ids, $data)
    {
        $ids = array_values(array_filter($ids, function ($id) { return $id > 0; }));
        if (!$ids || !$data) return;
        $this->report['stats']["sửa $table"] = ($this->report['stats']["sửa $table"] ?? 0) + count($ids);
        if (!$this->real) return;
        $this->snap($table, $ids);
        foreach (array_chunk($ids, 500) as $chunk) DB::table($table)->whereIn('id', $chunk)->update($data);
    }

    private function del($table, $ids)
    {
        $ids = array_values(array_filter($ids, function ($id) { return $id > 0; }));
        if (!$ids) return;
        $this->report['stats']["xoá $table"] = ($this->report['stats']["xoá $table"] ?? 0) + count($ids);
        if (!$this->real) return;
        $this->snap($table, $ids);
        foreach (array_chunk($ids, 500) as $chunk) DB::table($table)->whereIn('id', $chunk)->delete();
    }

    private function log($group, $msg)
    {
        $this->report['log'][$group][] = $msg;
    }

    private function printReport()
    {
        foreach ($this->report['log'] ?? [] as $group => $lines) {
            $this->info("\n== $group (" . count($lines) . ')');
            foreach ($lines as $l) $this->line('  • ' . $l);
        }
        $this->info("\n== Thống kê bản ghi");
        $stats = $this->report['stats'] ?? [];
        ksort($stats);
        $this->table(['Thao tác', 'Số dòng'], array_map(null, array_keys($stats), array_values($stats)));
        $this->warn("\n== Cần trung tâm/Kế toán lưu ý");
        foreach (self::NOTES as $n) $this->line('  ! ' . $n);
    }

    // ================================================================= rollback
    private function rollback()
    {
        $path = storage_path('app/' . self::BATCH_FILE);
        if (!file_exists($path)) {
            $this->error('Không có batch để hoàn tác: ' . $path);
            return 1;
        }
        $b = json_decode(file_get_contents($path), true);
        DB::beginTransaction();
        try {
            DB::statement('SET FOREIGN_KEY_CHECKS = 0');
            foreach ($b['created'] ?? [] as $table => $ids) {
                foreach (array_chunk($ids, 500) as $chunk) DB::table($table)->whereIn('id', $chunk)->delete();
                $this->line("- Xoá " . count($ids) . " dòng mới ở $table");
            }
            foreach ($b['created_class'] ?? [] as $table => $classIds) {
                DB::table($table)->whereIn('class_id', array_keys($classIds))->delete();
            }
            foreach ($b['created_pairs'] ?? [] as $table => $pairs) {
                foreach ($pairs as $p) DB::table($table)->where($p)->delete();
            }
            foreach ($b['snap_class'] ?? [] as $table => $byClass) {
                foreach ($byClass as $classId => $rows) {
                    DB::table($table)->where('class_id', $classId)->delete();
                    foreach (array_chunk($rows, 200) as $chunk) if ($chunk) DB::table($table)->insert($chunk);
                }
                $this->line("- Khôi phục $table của " . count($byClass) . ' lớp');
            }
            foreach ($b['snap'] ?? [] as $table => $rows) {
                foreach (array_chunk(array_keys($rows), 500) as $chunk) DB::table($table)->whereIn('id', $chunk)->delete();
                foreach (array_chunk(array_values($rows), 200) as $chunk) DB::table($table)->insert($chunk);
                $this->line("- Khôi phục " . count($rows) . " dòng $table");
            }
            DB::statement('SET FOREIGN_KEY_CHECKS = 1');
            DB::commit();
            rename($path, $path . '.rolled_back_' . date('Ymd_His'));
            $this->info('Hoàn tác xong.');
            return 0;
        } catch (\Throwable $e) {
            DB::rollBack();
            DB::statement('SET FOREIGN_KEY_CHECKS = 1');
            $this->error('Lỗi rollback: ' . $e->getMessage());
            return 1;
        }
    }
}
