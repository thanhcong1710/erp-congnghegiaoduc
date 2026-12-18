export default {
  router: {
    path: "/lms/students",
    component: () => import("@/layouts/main/Main.vue"),
    children: [
      {
        path: "/lms/checkin",
        name: "lms-checkin",
        component: () => import("@/views/lms/checkin/index.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách checkin", active: true },
          ],
          pageTitle: "Danh sách checkin",
          rule: "editor",
        },
      },
      {
        path: "/lms/students",
        name: "lms-students",
        component: () => import("@/views/lms/students/index.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách học sinh", active: true },
          ],
          pageTitle: "Danh sách học sinh",
          rule: "editor",
        },
      },
      {
        path: "/lms/students/:id/detail",
        name: "lms-students-detail",
        component: () => import("@/views/lms/students/detail.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách học sinh", url: "/lms/students" },
            { title: "Thông tin học sinh", active: true },
          ],
          pageTitle: "Thông tin học sinh",
          rule: "editor",
        },
      },

      {
        path: "/lms/agreements",
        name: "lms-agreements",
        component: () => import("@/views/lms/agreements/index.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách nhập học", active: true },
          ],
          pageTitle: "Danh sách nhập học",
          rule: "editor",
        },
      },
      {
        path: "/lms/agreements/add",
        name: "lms-agreements-add",
        component: () => import("@/views/lms/agreements/add.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách nhập học", url: "/lms/agreements" },
            { title: "Đăng ký lại", active: true },
          ],
          pageTitle: "Đăng ký lại",
          rule: "editor",
        },
      },
      {
        path: "/lms/agreements/add-with-new-student",
        name: "lms-agreements-add-with-new-student",
        component: () => import("@/views/lms/agreements/addWithNewStudent.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách nhập học", url: "/lms/agreements" },
            { title: "Đăng ký mới", active: true },
          ],
          pageTitle: "Đăng ký mới",
          rule: "editor",
        },
      },
      {
        path: "/lms/agreements/:id/detail",
        name: "lms-agreements-detail",
        component: () => import("@/views/lms/agreements/detail.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách nhập học", url: "/lms/agreements" },
            { title: "Thông tin nhập học", active: true },
          ],
          pageTitle: "Thông tin nhập học",
          rule: "editor",
        },
      },
      {
        path: "/lms/agreements/:id/edit",
        name: "lms-agreements-edit",
        component: () => import("@/views/lms/agreements/edit.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách nhập học", url: "/lms/agreements" },
            { title: "Cập nhật nhập học", active: true },
          ],
          pageTitle: "Cập nhật nhập học",
          rule: "editor",
        },
      },
      {
        path: "/lms/charges",
        name: "lms-charges",
        component: () => import("@/views/lms/accounting/charges.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách đã thu phí", active: true },
          ],
          pageTitle: "Danh sách đã thu phí",
          rule: "editor",
        },
      },
      {
        path: "/lms/waitcharges",
        name: "lms-waitcharges",
        component: () => import("@/views/lms/accounting/waitcharges.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách chờ đóng phí", active: true },
          ],
          pageTitle: "Danh sách chờ đóng phí",
          rule: "editor",
        },
      },
      {
        path: "/lms/waitcharge/:id/detail",
        name: "lms-waitcharges-detail",
        component: () => import("@/views/lms/accounting/waitchargeDetail.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách chờ đóng phí", url: "/lms/waitcharges" },
            { title: "Thêm mới phiếu thu", active: true },
          ],
          pageTitle: "Thêm mới phiếu thu",
          rule: "editor",
        },
      },
      {
        path: "/lms/waitcharge-reserve/:id/detail",
        name: "lms-waitcharges-reserve-detail",
        component: () =>
          import("@/views/lms/accounting/waitchargeReserveDetail.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách chờ đóng phí bảo lưu",
              url: "/lms/waitcharges",
            },
            { title: "Thêm mới phiếu thu", active: true },
          ],
          pageTitle: "Thêm mới phiếu thu",
          rule: "editor",
        },
      },
      {
        path: "/lms/waitcharge-approve",
        name: "lms-waitcharge-approve",
        component: () => import("@/views/lms/accounting/waitchargeApprove.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách chờ duyệt phí", active: true },
          ],
          pageTitle: "Danh sách chờ duyệt phí",
          rule: "editor",
        },
      },
      {
        // Đối soát giao dịch ngân hàng (MBBank) ↔ phiếu thu
        path: "/lms/bank-transactions",
        name: "lms-bank-transactions",
        component: () => import("@/views/lms/accounting/bankTransactions.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Đối soát ngân hàng", active: true },
          ],
          pageTitle: "Đối soát giao dịch ngân hàng",
          rule: "editor",
          permission: "lms_waitcharge_approve",
        },
      },
      {
        path: "/lms/waitcharge-approve-reserve/:id/detail",
        name: "lms-waitcharge-approve-reserve-detail",
        component: () =>
          import("@/views/lms/accounting/waitchargeApproveReserveDetail.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách chờ duyệt phí",
              url: "/lms/waitcharge-approve",
            },
            { title: "Thông tin phiếu thu chờ duyệt", active: true },
          ],
          pageTitle: "Thông tin phiếu thu chờ duyệt",
          rule: "editor",
        },
      },
      {
        path: "/lms/waitcharge-approve/:id/detail",
        name: "lms-waitcharge-approve-detail",
        component: () =>
          import("@/views/lms/accounting/waitchargeApproveDetail.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách chờ duyệt phí",
              url: "/lms/waitcharge-approve",
            },
            { title: "Thông tin phiếu thu chờ duyệt", active: true },
          ],
          pageTitle: "Thông tin phiếu thu chờ duyệt",
          rule: "editor",
        },
      },
      {
        path: "/lms/enrolments",
        name: "lms-enrolments",
        component: () => import("@/views/lms/enrolments/index.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Xếp lớp", active: true },
          ],
          pageTitle: "Xếp lớp",
          rule: "editor",
        },
      },
      {
        path: "/lms/reserves",
        name: "lms-reserves",
        component: () => import("@/views/lms/reserves/index.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách bảo lưu", active: true },
          ],
          pageTitle: "Danh sách bảo lưu",
          rule: "editor",
        },
      },
      {
        path: "/lms/reserves/add",
        name: "lms-reserves-add",
        component: () => import("@/views/lms/reserves/add.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách bảo lưu", url: "/lms/reserves" },
            { title: "Thêm mới bảo lưu", active: true },
          ],
          pageTitle: "Thêm mới bảo lưu",
          rule: "editor",
        },
      },
      {
        path: "/lms/reserves/:id/detail",
        name: "lms-reserves-detail",
        component: () => import("@/views/lms/reserves/detail.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách bảo lưu", url: "/lms/reserves" },
            { title: "Thông tin bảo lưu", active: true },
          ],
          pageTitle: "Thông tin bảo lưu",
          rule: "editor",
        },
      },
      {
        path: "/lms/class_transfers",
        name: "lms-class_transfers",
        component: () => import("@/views/lms/class_transfers/index.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách chuyển lớp", active: true },
          ],
          pageTitle: "Danh sách chuyển lớp",
          rule: "editor",
        },
      },
      {
        path: "/lms/class_transfers/add",
        name: "lms-class_transfers-add",
        component: () => import("@/views/lms/class_transfers/add.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách chuyển lớp", url: "/lms/class_transfers" },
            { title: "Thêm mới chuyển lớp", active: true },
          ],
          pageTitle: "Thêm mới chuyển lớp",
          rule: "editor",
        },
      },
      {
        path: "/lms/class_transfers/:id/detail",
        name: "lms-class_transfers-detail",
        component: () => import("@/views/lms/class_transfers/detail.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách chuyển lớp", url: "/lms/class_transfers" },
            { title: "Thông tin chuyển lớp", active: true },
          ],
          pageTitle: "Thông tin chuyển lớp",
          rule: "editor",
        },
      },
      {
        path: "/lms/branch_transfers",
        name: "lms-branch_transfers",
        component: () => import("@/views/lms/branch_transfers/index.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách chuyển trung tâm", active: true },
          ],
          pageTitle: "Danh sách chuyển trung tâm",
          rule: "editor",
        },
      },
      {
        path: "/lms/branch_transfers/add",
        name: "lms-branch_transfers-add",
        component: () => import("@/views/lms/branch_transfers/add.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách chuyển trung tâm",
              url: "/lms/branch_transfers",
            },
            { title: "Thêm mới chuyển trung tâm", active: true },
          ],
          pageTitle: "Thêm mới chuyển trung tâm",
          rule: "editor",
        },
      },
      {
        path: "/lms/branch_transfers/:id/detail",
        name: "lms-branch_transfers-detail",
        component: () => import("@/views/lms/branch_transfers/detail.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách chuyển trung tâm",
              url: "/lms/branch_transfers",
            },
            { title: "Thông tin chuyển trung tâm", active: true },
          ],
          pageTitle: "Thông tin chuyển trung tâm",
          rule: "editor",
        },
      },
      {
        path: "/lms/tuition_transfers",
        name: "lms-tuition_transfers",
        component: () => import("@/views/lms/tuition_transfers/index.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách chuyển phí", active: true },
          ],
          pageTitle: "Danh sách chuyển phí",
          rule: "editor",
        },
      },
      {
        path: "/lms/tuition_transfers/add",
        name: "lms-tuition_transfers-add",
        component: () => import("@/views/lms/tuition_transfers/add.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách chuyển phí", url: "/lms/tuition_transfers" },
            { title: "Thêm mới chuyển phí", active: true },
          ],
          pageTitle: "Thêm mới chuyển phí",
          rule: "editor",
        },
      },
      {
        path: "/lms/tuition_transfers/:id/detail",
        name: "lms-tuition_transfers-detail",
        component: () => import("@/views/lms/tuition_transfers/detail.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách chuyển phí", url: "/lms/tuition_transfers" },
            { title: "Thông tin chuyển phí", active: true },
          ],
          pageTitle: "Thông tin chuyển phí",
          rule: "editor",
        },
      },
      {
        path: "/lms/exchange",
        name: "lms-exchange",
        component: () => import("@/views/lms/exchange/index.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách quy đổi", active: true },
          ],
          pageTitle: "Danh sách quy đổi",
          rule: "editor",
        },
      },
      {
        path: "/lms/exchange/add",
        name: "lms-exchange-add",
        component: () => import("@/views/lms/exchange/add.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách quy đổi", url: "/lms/exchange" },
            { title: "Thêm mới quy đổi", active: true },
          ],
          pageTitle: "Thêm mới quy đổi",
          rule: "editor",
        },
      },
      {
        path: "/lms/attendances",
        name: "lms-attendances",
        component: () => import("@/views/lms/attendances/index.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Điểm danh", active: true },
          ],
          pageTitle: "Điểm danh",
          rule: "editor",
        },
      },
      {
        path: "/lms/assessments",
        name: "lms-assessments",
        component: () => import("@/views/lms/assessments/index.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách nhận xét & đánh giá", active: true },
          ],
          pageTitle: "Danh sách nhận xét & đánh giá",
          rule: "editor",
        },
      },
      {
        path: "/lms/assessments/add",
        name: "lms-assessments-add",
        component: () => import("@/views/lms/assessments/add.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách nhận xét & đánh giá", url: "/lms/assessments" },
            { title: "Thêm mới nhận xét & đánh giá", active: true },
          ],
          pageTitle: "Thêm mới nhận xét & đánh giá",
          rule: "editor",
        },
      },
      {
        path: "/lms/assessments/edit/:id",
        name: "lms-assessments-edit",
        component: () => import("@/views/lms/assessments/edit.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách nhận xét & đánh giá", url: "/lms/assessments" },
            { title: "Cập nhật nhận xét & đánh giá", active: true },
          ],
          pageTitle: "Cập nhật nhận xét & đánh giá",
          rule: "editor",
        },
      },
      {
        path: "/lms/assessments/detail/:id",
        name: "lms-assessments-detail",
        component: () => import("@/views/lms/assessments/detail.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách nhận xét & đánh giá", url: "/lms/assessments" },
            { title: "Thông tin nhận xét & đánh giá", active: true },
          ],
          pageTitle: "Thông tin nhận xét & đánh giá",
          rule: "editor",
        },
      },
      {
        path: "/lms/teachers",
        name: "lms-teachers",
        component: () => import("@/views/lms/teachers/index.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách buổi dạy", active: true },
          ],
          pageTitle: "Danh sách buổi dạy",
          rule: "editor",
        },
      },
      {
        path: "/lms/teachers/edit/:id",
        name: "lms-teachers-edit",
        component: () => import("@/views/lms/teachers/edit.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách buổi dạy", url: "/lms/teachers" },
            { title: "Cập nhật buổi dạy", active: true },
          ],
          pageTitle: "Cập nhật buổi dạy",
          rule: "editor",
        },
      },
      {
        path: "/lms/homework/classes",
        name: "lms-homework-classes",
        component: () => import("@/views/lms/homework/classes/index.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Bài tập theo lớp", active: true },
          ],
          pageTitle: "Bài tập theo lớp",
          rule: "editor",
        },
      },
      {
        path: "/lms/homework/classes/:id",
        name: "lms-homework-class-detail",
        component: () => import("@/views/lms/homework/classes/detail.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Bài tập theo lớp", url: "/lms/homework/classes" },
            { title: "Chi tiết lớp", active: true },
          ],
          pageTitle: "Bài tập của lớp",
          rule: "editor",
        },
      },
      {
        path: "/lms/homework/ai-usage",
        name: "lms-homework-ai-usage",
        component: () => import("@/views/lms/homework/ai-usage/index.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Thống kê AI chấm bài", active: true },
          ],
          pageTitle: "Thống kê AI chấm bài",
          rule: "editor",
        },
      },
      {
        path: "/lms/homework/guide",
        name: "lms-homework-guide",
        component: () => import("@/views/lms/homework/guide/index.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Hướng dẫn bài tập về nhà", active: true },
          ],
          pageTitle: "Hướng dẫn sử dụng",
          rule: "editor",
        },
      },
      {
        path: "/lms/homework/submissions/:id",
        name: "lms-homework-submission-review",
        component: () => import("@/views/lms/homework/submissions/review.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Bài tập theo lớp", url: "/lms/homework/classes" },
            { title: "Chấm bài", active: true },
          ],
          pageTitle: "Chấm bài",
          rule: "editor",
        },
      },
      {
        path: "/lms/homework/curriculums",
        name: "lms-homework-curriculums",
        component: () => import("@/views/lms/homework/curriculums/index.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Giáo trình bài tập", active: true },
          ],
          pageTitle: "Giáo trình bài tập về nhà",
          rule: "editor",
        },
      },
      {
        path: "/lms/homework/curriculums/:id",
        name: "lms-homework-curriculum-detail",
        component: () => import("@/views/lms/homework/curriculums/detail.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Giáo trình bài tập", url: "/lms/homework/curriculums" },
            { title: "Chi tiết", active: true },
          ],
          pageTitle: "Chi tiết giáo trình",
          rule: "editor",
        },
      },
      {
        path: "/lms/teaching-assistants",
        name: "lms-teaching-assistants",
        component: () => import("@/views/lms/teaching_assistants/index.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách trợ giảng", active: true },
          ],
          pageTitle: "Danh sách trợ giảng",
          rule: "editor",
        },
      },
      {
        path: "/lms/teaching-assistants/classes",
        name: "lms-teaching-assistants-classes",
        component: () => import("@/views/lms/teaching_assistants/classes.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Phân Lớp TG", active: true },
          ],
          pageTitle: "Phân Lớp TG",
          rule: "editor",
        },
      },
      {
        path: "/lms/teaching-assistants/group-tutor",
        name: "lms-teaching-assistants-group-tutor",
        component: () => import("@/views/lms/teaching_assistants/group_tutor.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Bổ trợ nhóm", active: true },
          ],
          pageTitle: "Bổ trợ nhóm",
          rule: "editor",
        },
      },
      {
        path: "/lms/teaching-assistants/personal-tutor",
        name: "lms-teaching-assistants-personal-tutor",
        component: () => import("@/views/lms/teaching_assistants/personal_tutor.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Bổ trợ 1:1", active: true },
          ],
          pageTitle: "Bổ trợ 1:1",
          rule: "editor",
        },
      },
      {
        path: "/lms/reports/operate/teacher-payroll",
        name: "lms-reports-teacher-payroll",
        component: () => import("@/views/lms/report/operate/teacherPayroll.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo vận hành",
              url: "/lms/reports/operate",
            },
            { title: "Báo cáo tính lương giáo viên", active: true },
          ],
          pageTitle: "Báo cáo tính lương giáo viên",
          rule: "editor",
          permission: "lms_reports_operate_21",
        },
      },
      {
        path: "/lms/reports/operate/ta-payroll",
        name: "lms-reports-ta-payroll",
        component: () => import("@/views/lms/report/operate/taPayroll.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo vận hành",
              url: "/lms/reports/operate",
            },
            { title: "Báo cáo tính lương trợ giảng", active: true },
          ],
          pageTitle: "Báo cáo tính lương trợ giảng",
          rule: "editor",
          permission: "lms_reports_operate_22",
        },
      },
      {
        path: "/lms/reports/operate/teacher-payroll-team",
        name: "lms-reports-teacher-payroll-team",
        component: () => import("@/views/lms/report/operate/teacherPayrollTeam.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo vận hành",
              url: "/lms/reports/operate",
            },
            { title: "Báo cáo tổng hợp tính lương giáo viên theo team", active: true },
          ],
          pageTitle: "Báo cáo tổng hợp tính lương giáo viên theo team",
          rule: "editor",
          permission: "lms_reports_operate_23",
        },
      },
      {
        path: "/lms/reports/operate",
        name: "lms-reports-operate",
        component: () => import("@/views/lms/report/operate/index.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách báo cáo vận hành", active: true },
          ],
          pageTitle: "Báo cáo",
          rule: "editor",
          permission: "lms_reports_operate",
        },
      },
      {
        path: "/lms/reports/operate/refund-deposit",
        name: "lms-reports-refund-deposit",
        component: () => import("@/views/lms/report/operate/refundDeposit.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo vận hành",
              url: "/lms/reports/operate",
            },
            { title: "Báo cáo hoàn tiền cọc", active: true },
          ],
          pageTitle: "Báo cáo hoàn tiền cọc",
          rule: "editor",
          permission: "lms_reports_operate",
        },
      },
      {
        path: "/lms/reports/operate/report-01",
        name: "lms-report-operate-01",
        component: () => import("@/views/lms/report/operate/report01.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo vận hành",
              url: "/lms/reports/operate",
            },
            { title: "Báo cáo full fee active", active: true },
          ],
          pageTitle: "Báo cáo full fee active",
          rule: "editor",
          permission: "lms_reports_operate",
        },
      },
      {
        path: "/lms/reports/operate/report-02a",
        name: "lms-report-02a",
        component: () => import("@/views/lms/report/operate/report02a.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo vận hành",
              url: "/lms/reports/operate",
            },
            { title: "Báo cáo tái phí - chi tiết", active: true },
          ],
          pageTitle: "Báo cáo tái phí - chi tiết",
          rule: "editor",
          permission: "lms_reports_operate",
        },
      },
      {
        path: "/lms/reports/operate/report-02b",
        name: "lms-report-operate-02b",
        component: () => import("@/views/lms/report/operate/report02b.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo vận hành",
              url: "/lms/reports/operate",
            },
            { title: "Báo cáo tái phí - tổng hợp", active: true },
          ],
          pageTitle: "Báo cáo tái phí - tổng hợp",
          rule: "editor",
          permission: "lms_reports_operate",
        },
      },
      {
        path: "/lms/reports/operate/report-02c",
        name: "lms-report-operate-02c",
        component: () => import("@/views/lms/report/operate/report02c.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo vận hành",
              url: "/lms/reports/operate",
            },
            { title: "Báo cáo tái phí - AF", active: true },
          ],
          pageTitle: "Báo cáo tái phí - AF",
          rule: "editor",
          permission: "lms_reports_operate",
        },
      },
      {
        path: "/lms/reports/operate/report-05",
        name: "lms-report-operate-05",
        component: () => import("@/views/lms/report/operate/report05.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo vận hành",
              url: "/lms/reports/operate",
            },
            { title: "Báo cáo học sinh pending", active: true },
          ],
          pageTitle: "Báo cáo học sinh pending",
          rule: "editor",
          permission: "lms_reports_operate",
        },
      },
      {
        path: "/lms/reports/operate/report-06",
        name: "lms-report-operate-06",
        component: () => import("@/views/lms/report/operate/report05.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo vận hành",
              url: "/lms/reports/operate",
            },
            { title: "Báo cáo học sinh bảo lưu", active: true },
          ],
          pageTitle: "Báo cáo học sinh bảo lưu",
          rule: "editor",
          permission: "lms_reports_operate",
        },
      },
      {
        path: "/lms/reports/operate/report-07",
        name: "lms-report-operate-07",
        component: () => import("@/views/lms/report/operate/report07.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo vận hành",
              url: "/lms/reports/operate",
            },
            { title: "Báo cáo lớp học", active: true },
          ],
          pageTitle: "Báo cáo lớp học",
          rule: "editor",
          permission: "lms_reports_operate_01",
        },
      },
      {
        path: "/lms/reports/operate/report-08",
        name: "lms-report-operate-08",
        component: () => import("@/views/lms/report/operate/report08.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo vận hành",
              url: "/lms/reports/operate",
            },
            { title: "Chỉ số vận hành ACS", active: true },
          ],
          pageTitle: "Chỉ số vận hành ACS",
          rule: "editor",
          permission: "lms_reports_operate",
        },
      },
      {
        path: "/lms/reports/operate/report-09",
        name: "lms-report-operate-09",
        component: () => import("@/views/lms/report/operate/report09.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo vận hành",
              url: "/lms/reports/operate",
            },
            { title: "Báo cáo tỷ lệ ACS của từng AF", active: true },
          ],
          pageTitle: "Báo cáo tỷ lệ ACS của từng AF",
          rule: "editor",
          permission: "lms_reports_operate",
        },
      },
      {
        path: "/lms/reports/operate/report-10",
        name: "lms-report-operate-10",
        component: () => import("@/views/lms/report/operate/report10.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo vận hành",
              url: "/lms/reports/operate",
            },
            { title: "Báo cáo tỷ lệ ACS của từng trung tâm", active: true },
          ],
          pageTitle: "Báo cáo tỷ lệ ACS của từng trung tâm",
          rule: "editor",
          permission: "lms_reports_operate",
        },
      },
      {
        path: "/lms/reports/operate/report-11",
        name: "lms-report-operate-11",
        component: () => import("@/views/lms/report/operate/report11.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo vận hành",
              url: "/lms/reports/operate",
            },
            { title: "Báo cáo học viên trial", active: true },
          ],
          pageTitle: "Báo cáo học viên trial",
          rule: "editor",
          permission: "lms_reports_operate",
        },
      },
      {
        path: "/lms/reports/operate/report-12",
        name: "lms-report-operate-12",
        component: () => import("@/views/lms/report/operate/report12.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo vận hành",
              url: "/lms/reports/operate",
            },
            { title: "Báo cáo học viên đặt cọc", active: true },
          ],
          pageTitle: "Báo cáo học viên đặt cọc",
          rule: "editor",
          permission: "lms_reports_operate",
        },
      },
      {
        path: "/lms/reports/operate/report-13",
        name: "lms-report-operate-13",
        component: () => import("@/views/lms/report/operate/report13.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo vận hành",
              url: "/lms/reports/operate",
            },
            { title: "Báo cáo doanh số chi tiết", active: true },
          ],
          pageTitle: "Báo cáo doanh số chi tiết",
          rule: "editor",
          permission: "lms_reports_operate_02",
        },
      },
      {
        path: "/lms/reports/operate/report-14",
        name: "lms-report-operate-14",
        component: () => import("@/views/lms/report/operate/report14.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo vận hành",
              url: "/lms/reports/operate",
            },
            {
              title: "Báo cáo tổng quan doanh thu theo trung tâm",
              active: true,
            },
          ],
          pageTitle: "Báo cáo tổng quan doanh thu theo trung tâm",
          rule: "editor",
          permission: "lms_reports_operate_03",
        },
      },
      {
        path: "/lms/reports/operate/report-15",
        name: "lms-report-operate-15",
        component: () => import("@/views/lms/report/operate/report15.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo vận hành",
              url: "/lms/reports/operate",
            },
            {
              title: "Báo cáo doanh thu chưa phân bổ theo học sinh",
              active: true,
            },
          ],
          pageTitle: "Báo cáo doanh thu chưa phân bổ theo học sinh",
          rule: "editor",
          permission: "lms_reports_operate_04",
        },
      },
      {
        path: "/lms/reports/operate/report-16",
        name: "lms-report-operate-16",
        component: () => import("@/views/lms/report/operate/report16.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo vận hành",
              url: "/lms/reports/operate",
            },
            {
              title: "Báo cáo doanh thu chưa phân bổ theo trung tâm",
              active: true,
            },
          ],
          pageTitle: "Báo cáo doanh thu chưa phân bổ theo học sinh",
          rule: "editor",
          permission: "lms_reports_operate_05",
        },
      },
      {
        path: "/lms/reports/operate/report-17",
        name: "lms-report-operate-17",
        component: () => import("@/views/lms/report/operate/report17.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo vận hành",
              url: "/lms/reports/operate",
            },
            {
              title: "Báo cáo (KT) tổng hợp tiến độ học sau 01 năm",
              active: true,
            },
          ],
          pageTitle: "Báo cáo (KT) tổng hợp tiến độ học sau 01 năm",
          rule: "editor",
          permission: "lms_reports_operate_06",
        },
      },
      {
        path: "/lms/reports/operate/report-18",
        name: "lms-report-operate-18",
        component: () => import("@/views/lms/report/operate/report18.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo vận hành",
              url: "/lms/reports/operate",
            },
            {
              title: "Báo cáo chi tiết theo từng khóa trong combo",
              active: true,
            },
          ],
          pageTitle: "Báo cáo chi tiết theo từng khóa trong combo",
          rule: "editor",
          permission: "lms_reports_operate_07",
        },
      },
      {
        path: '/lms/reports/operate/report-19',
        name: 'lms-report-operate-19',
        component: () => import('@/views/lms/report/operate/report19.vue'),
        meta: {
          breadcrumb: [
            { title: 'Home', url: '/' },
            { title: 'Danh sách báo cáo vận hành', url: '/lms/reports/operate' },
            { title: 'Số lượng học viên theo từng khóa', active: true }
          ],
          pageTitle: 'Số lượng học viên theo từng khóa',
          rule: 'editor',
          permission: 'lms_reports_operate_08'
        }
      },
      {
        path: '/lms/reports/operate/report-20',
        name: 'lms-report-operate-20',
        component: () => import('@/views/lms/report/operate/report20.vue'),
        meta: {
          breadcrumb: [
            { title: 'Home', url: '/' },
            { title: 'Danh sách báo cáo vận hành', url: '/lms/reports/operate' },
            { title: 'Doanh số chi tiết theo khóa học', active: true }
          ],
          pageTitle: 'Doanh số chi tiết theo khóa học',
          rule: 'editor',
          permission: 'lms_reports_operate_09'
        }
      },
      {
        path: '/lms/reports/operate/report-21',
        name: 'lms-report-operate-21',
        component: () => import('@/views/lms/report/operate/report21.vue'),
        meta: {
          breadcrumb: [
            { title: 'Home', url: '/' },
            { title: 'Danh sách báo cáo vận hành', url: '/lms/reports/operate' },
            { title: 'Tổng quan học sinh năm', active: true }
          ],
          pageTitle: 'Tổng quan học sinh năm',
          rule: 'editor',
          permission: 'lms_reports_operate_10'
        }
      },
      {
        path: '/lms/reports/operate/report-22',
        name: 'lms-report-operate-22',
        component: () => import('@/views/lms/report/operate/report22.vue'),
        meta: {
          breadcrumb: [
            { title: 'Home', url: '/' },
            { title: 'Danh sách báo cáo vận hành', url: '/lms/reports/operate' },
            { title: 'Công nợ chi tiết theo khách hàng', active: true }
          ],
          pageTitle: 'Công nợ chi tiết theo khách hàng',
          rule: 'editor',
          permission: 'lms_reports_operate_11'
        }
      },
      {
        path: '/lms/reports/operate/report-23',
        name: 'lms-report-operate-23',
        component: () => import('@/views/lms/report/operate/report23.vue'),
        meta: {
          breadcrumb: [
            { title: 'Home', url: '/' },
            { title: 'Danh sách báo cáo vận hành', url: '/lms/reports/operate' },
            { title: 'Thống kê doanh thu theo Team sale', active: true }
          ],
          pageTitle: 'Thống kê doanh thu theo Team sale',
          rule: 'editor',
          permission: 'lms_reports_operate_12'
        }
      },
      {
        path: '/lms/reports/operate/report-24',
        name: 'lms-report-operate-24',
        component: () => import('@/views/lms/report/operate/report24.vue'),
        meta: {
          breadcrumb: [
            { title: 'Home', url: '/' },
            { title: 'Danh sách báo cáo vận hành', url: '/lms/reports/operate' },
            { title: 'BÁO CÁO PHỤC VỤ XUẤT HÓA ĐƠN', active: true }
          ],
          pageTitle: 'BÁO CÁO PHỤC VỤ XUẤT HÓA ĐƠN',
          rule: 'editor',
          permission: 'lms_reports_operate_13'
        }
      },
            {
        path: '/lms/reports/operate/report-28',
        name: 'lms-report-operate-28',
        component: () => import('@/views/lms/report/operate/report28.vue'),
        meta: {
          breadcrumb: [
            { title: 'Home', url: '/' },
            { title: 'Danh sách báo cáo vận hành', url: '/lms/reports/operate' },
            { title: 'BÁO CÁO CHI TIẾT PHỤC VỤ XUẤT HÓA ĐƠN', active: true }
          ],
          pageTitle: 'BÁO CÁO CHI TIẾT PHỤC VỤ XUẤT HÓA ĐƠN',
          rule: 'editor',
          permission: 'lms_reports_operate_14'
        }
      },
{
        path: '/lms/reports/operate/report-25',
        name: 'lms-report-operate-25',
        component: () => import('@/views/lms/report/operate/report25.vue'),
        meta: {
          breadcrumb: [
            { title: 'Home', url: '/' },
            { title: 'Danh sách báo cáo vận hành', url: '/lms/reports/operate' },
            { title: 'BÁO CÁO DOANH SỐ CHI TIẾT THEO TEAM', active: true }
          ],
          pageTitle: 'BÁO CÁO DOANH SỐ CHI TIẾT THEO TEAM',
          rule: 'editor',
          permission: 'lms_reports_operate_15'
        }
      },
      {
        path: '/lms/reports/operate/report-26',
        name: 'lms-report-operate-26',
        component: () => import('@/views/lms/report/operate/report26.vue'),
        meta: {
          breadcrumb: [
            { title: 'Home', url: '/' },
            { title: 'Danh sách báo cáo vận hành', url: '/lms/reports/operate' },
            { title: 'BÁO CÁO CHI TIẾT XẾP LỚP', active: true }
          ],
          pageTitle: 'BÁO CÁO CHI TIẾT XẾP LỚP',
          rule: 'editor',
          permission: 'lms_reports_operate_16'
        }
      },
      {
        path: '/lms/reports/operate/report-27',
        name: 'lms-report-operate-27',
        component: () => import('@/views/lms/report/operate/report27.vue'),
        meta: {
          breadcrumb: [
            { title: 'Home', url: '/' },
            { title: 'Danh sách báo cáo vận hành', url: '/lms/reports/operate' },
            { title: 'BÁO CÁO PHÁT SÁCH', active: true }
          ],
          pageTitle: 'BÁO CÁO PHÁT SÁCH',
          rule: 'editor',
          permission: 'lms_reports_operate_18'
        }
      },
      {
        path: '/lms/reports/operate/report-29',
        name: 'lms-report-operate-29',
        component: () => import('@/views/lms/report/operate/report29.vue'),
        meta: {
          breadcrumb: [
            { title: 'Home', url: '/' },
            { title: 'Danh sách báo cáo vận hành', url: '/lms/reports/operate' },
            { title: 'BÁO CÁO CHI TIẾT CHƯA XẾP LỚP', active: true }
          ],
          pageTitle: 'BÁO CÁO CHI TIẾT CHƯA XẾP LỚP',
          rule: 'editor',
          permission: 'lms_reports_operate_17'
        }
      },
      {
        path: '/lms/reports/operate/report-30',
        name: 'lms-report-operate-30',
        component: () => import('@/views/lms/report/operate/report30.vue'),
        meta: {
          breadcrumb: [
            { title: 'Home', url: '/' },
            { title: 'Danh sách báo cáo vận hành', url: '/lms/reports/operate' },
            { title: 'BÁO CÁO TRẢ LƯƠNG SALE THEO TEAM', active: true }
          ],
          pageTitle: 'BÁO CÁO TRẢ LƯƠNG SALE THEO TEAM',
          rule: 'editor',
          permission: 'lms_reports_operate_15'
        }
      },
      {
        path: '/lms/reports/operate/report-31',
        name: 'lms-report-operate-31',
        component: () => import('@/views/lms/report/operate/report31.vue'),
        meta: {
          breadcrumb: [
            { title: 'Home', url: '/' },
            { title: 'Danh sách báo cáo vận hành', url: '/lms/reports/operate' },
            { title: 'BÁO CÁO (KT) TỔNG HỢP HỌC SINH ĐĂNG KÝ NỘP ĐỦ PHÍ', active: true }
          ],
          pageTitle: 'BÁO CÁO (KT) TỔNG HỢP HỌC SINH ĐĂNG KÝ NỘP ĐỦ PHÍ',
          rule: 'editor',
          permission: 'lms_reports_operate_24'
        }
      },
      {
        path: '/lms/reports/operate/report-32',
        name: 'lms-report-operate-32',
        component: () => import('@/views/lms/report/operate/report32.vue'),
        meta: {
          breadcrumb: [
            { title: 'Home', url: '/' },
            { title: 'Danh sách báo cáo vận hành', url: '/lms/reports/operate' },
            { title: 'BÁO CÁO (KT) CHI TIẾT HỌC SINH ĐĂNG KÝ NỘP ĐỦ PHÍ', active: true }
          ],
          pageTitle: 'BÁO CÁO (KT) CHI TIẾT HỌC SINH ĐĂNG KÝ NỘP ĐỦ PHÍ',
          rule: 'editor',
          permission: 'lms_reports_operate_25'
        }
      },
      {
        path: '/lms/reports/operate/report-33',
        name: 'lms-report-operate-33',
        component: () => import('@/views/lms/report/operate/report33.vue'),
        meta: {
          breadcrumb: [
            { title: 'Home', url: '/' },
            { title: 'Danh sách báo cáo vận hành', url: '/lms/reports/operate' },
            { title: 'BÁO CÁO (KT) TỔNG HỢP LỚP KHAI GIẢNG THÀNH CÔNG', active: true }
          ],
          pageTitle: 'BÁO CÁO (KT) TỔNG HỢP LỚP KHAI GIẢNG THÀNH CÔNG',
          rule: 'editor',
          permission: 'lms_reports_operate_26'
        }
      },
      {
        path: '/lms/reports/operate/report-34',
        name: 'lms-report-operate-34',
        component: () => import('@/views/lms/report/operate/report34.vue'),
        meta: {
          breadcrumb: [
            { title: 'Home', url: '/' },
            { title: 'Danh sách báo cáo vận hành', url: '/lms/reports/operate' },
            { title: 'BÁO CÁO (KT) CHI TIẾT LỚP KHAI GIẢNG THÀNH CÔNG', active: true }
          ],
          pageTitle: 'BÁO CÁO (KT) CHI TIẾT LỚP KHAI GIẢNG THÀNH CÔNG',
          rule: 'editor',
          permission: 'lms_reports_operate_27'
        }
      },
      {
        path: "/lms/reports/academic",
        name: "lms-reports-academic",
        component: () => import("@/views/lms/report/academic/index.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách báo cáo học thuật", active: true },
          ],
          pageTitle: "Báo cáo",
          rule: "editor",
          permission: "lms_reports_academic",
        },
      },
      {
        path: "/lms/reports/academic/report-01",
        name: "lms-report-academic-01",
        component: () => import("@/views/lms/report/academic/report01.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo học thuật",
              url: "/lms/reports/academic",
            },
            { title: "Giờ dạy trợ giảng", active: true },
          ],
          pageTitle: "Giờ dạy trợ giảng",
          rule: "editor",
          permission: "lms_reports_academic_01",
        },
      },
      {
        path: "/lms/reports/academic/report-02",
        name: "lms-report-academic-02",
        component: () => import("@/views/lms/report/academic/report02.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo học thuật",
              url: "/lms/reports/academic",
            },
            { title: "Danh sách lớp test", active: true },
          ],
          pageTitle: "Danh sách lớp test",
          rule: "editor",
          permission: "lms_reports_academic_02",
        },
      },
      {
        path: "/lms/reports/teacher",
        name: "lms-reports-teacher",
        component: () => import("@/views/lms/report/teacher/index.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách báo cáo giáo viên", active: true },
          ],
          pageTitle: "Báo cáo",
          rule: "editor",
          permission: "lms_reports_teacher",
        },
      },
      {
        path: "/lms/reports/teacher/report-01",
        name: "lms-report-teacher-01",
        component: () => import("@/views/lms/report/teacher/report01.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo giáo viên",
              url: "/lms/reports/teacher",
            },
            { title: "Báo cáo chi tiết giờ dạy của giáo viên", active: true },
          ],
          pageTitle: "Báo cáo chi tiết giờ dạy của giáo viên",
          rule: "editor",
          permission: "lms_reports_teacher_01",
        },
      },
      {
        path: "/lms/reports/business",
        name: "lms-reports-business",
        component: () => import("@/views/lms/report/business/index.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách báo cáo kinh doanh", active: true },
          ],
          pageTitle: "Báo cáo",
          rule: "editor",
          permission: "lms_reports_business",
        },
      },
      {
        path: "/lms/reports/business/report-01",
        name: "lms-report-business-01",
        component: () => import("@/views/lms/report/business/report01.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo kinh doanh",
              url: "/lms/reports/business",
            },
            { title: "Kết quả kinh doanh ngày", active: true },
          ],
          pageTitle: "Kết quả kinh doanh ngày",
          rule: "editor",
          permission: "lms_reports_business_01",
        },
      },
      {
        path: "/lms/reports/finance",
        name: "lms-reports-finance",
        component: () => import("@/views/lms/report/finance/index.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            { title: "Danh sách báo cáo tài chính kế toán", active: true },
          ],
          pageTitle: "Báo cáo",
          rule: "editor",
          permission: "lms_reports_finance",
        },
      },
      {
        path: "/lms/reports/finance/report-01",
        name: "lms-report-finance-01",
        component: () => import("@/views/lms/report/finance/report01.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo tài chính kế toán",
              url: "/lms/reports/finance",
            },
            { title: "Báo cáo chi tiết doanh số", active: true },
          ],
          pageTitle: "Báo cáo chi tiết doanh số",
          rule: "editor",
          permission: "lms_reports_finance_01",
        },
      },
      {
        path: "/lms/reports/finance/report-02",
        name: "lms-report-finance-02",
        component: () => import("@/views/lms/report/finance/report02.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo tài chính kế toán",
              url: "/lms/reports/finance",
            },
            { title: "Báo cáo doanh số theo trung tâm", active: true },
          ],
          pageTitle: "Báo cáo doanh số theo trung tâm",
          rule: "editor",
          permission: "lms_reports_finance_02",
        },
      },
      {
        path: "/lms/reports/finance/report-03",
        name: "lms-report-finance-03",
        component: () => import("@/views/lms/report/finance/report03.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo tài chính kế toán",
              url: "/lms/reports/finance",
            },
            { title: "Báo cáo doanh thu thực hiện", active: true },
          ],
          pageTitle: "Báo cáo doanh thu thực hiện",
          rule: "editor",
          permission: "lms_reports_finance_03",
        },
      },
      {
        path: "/lms/reports/finance/report-04",
        name: "lms-report-finance-04",
        component: () => import("@/views/lms/report/finance/report04.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo tài chính kế toán",
              url: "/lms/reports/finance",
            },
            { title: "Báo cáo doanh số theo nhân viên", active: true },
          ],
          pageTitle: "Báo cáo doanh số theo nhân viên",
          rule: "editor",
          permission: "lms_reports_finance_04",
        },
      },
      {
        path: "/lms/reports/finance/report-05",
        name: "lms-report-finance-05",
        component: () => import("@/views/lms/report/finance/report05.vue"),
        meta: {
          breadcrumb: [
            { title: "Home", url: "/" },
            {
              title: "Danh sách báo cáo tài chính kế toán",
              url: "/lms/reports/finance",
            },
            { title: "Báo cáo chi tiết đơn hàng", active: true },
          ],
          pageTitle: "Báo cáo chi tiết đơn hàng",
          rule: "editor",
          permission: "lms_reports_finance_05",
        },
      },
    ],
  },
};
