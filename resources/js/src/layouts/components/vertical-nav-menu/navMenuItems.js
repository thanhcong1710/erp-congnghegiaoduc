/*=========================================================================================
  File Name: sidebarItems.js
  Description: Sidebar Items list. Add / Remove menu items from here.
  Strucutre:
          url     => router path
          name    => name to display in sidebar
          slug    => router path name
          icon    => Feather Icon component/icon name
          tag     => text to display on badge
          tagColor  => class to apply on badge element
          i18n    => Internationalization
          submenu   => submenu of current item (current item will become dropdown )
                NOTE: Submenu don't have any icon(you can add icon if u want to display)
          isDisabled  => disable sidebar item/group
  ----------------------------------------------------------------------------------------
  Item Name: Vuexy - Vuejs, HTML & Laravel Admin Dashboard Template
  Author: Pixinvent
  Author URL: http://www.themeforest.net/user/pixinvent
==========================================================================================*/


export default [
  {
    url: '/',
    name: 'Dashboard',
    icon: 'HomeIcon',
    slug: 'dashboard',
    permission: 'Dashboard',
  },
  {
    header: 'CRM',
    icon: 'PackageIcon',
    permission: 'CRM',
    items: [
      {
        url: '/crm/parent',
        name: 'Khách hàng',
        icon: 'UsersIcon',
        slug: 'crm-parent',
        permission: 'crm_parent',
      },
      {
        url: '/crm/imports',
        name: 'Import',
        icon: 'ArrowUpCircleIcon',
        slug: 'crm-imports',
        permission: 'crm_imports',
      },
      {
        url: '/crm/staff',
        name: 'Nhân viên',
        icon: 'UserIcon',
        slug: 'crm-staff',
        permission: 'crm_staff', // Use existing CRM permission for now to ensure visibility
      }
    ]
  },
  {
    header: 'LMS',
    icon: 'PackageIcon',
    permission: 'LMS',
    items: [
      {
        url: null,
        name: 'Học sinh',
        icon: 'UserIcon',
        url: '/lms/students',
        permission: 'lms_students',
      },
      {
        url: null,
        name: 'Vận hành',
        icon: 'AirplayIcon',
        submenu: [
          {
            url: '/lms/agreements',
            name: 'Nhập học',
            slug: 'lms-agreements',
            permission: 'lms_agreements',
          },
          {
            url: '/lms/enrolments',
            name: 'Xếp lớp',
            slug: 'lms-enrolments',
            permission: 'lms_enrolments',
          },
          {
            url: '/lms/reserves',
            name: 'Bảo lưu',
            slug: 'lms-reserves',
            permission: 'lms_reserves',
          },
          {
            url: '/lms/class_transfers',
            name: 'Chuyển lớp',
            slug: 'lms-class_transfers',
            permission: 'lms_class_transfers',
          },
          // {
          //   url: '/lms/branch_transfers',
          //   name: 'Chuyển trung tâm',
          //   slug: 'lms-branch_transfers',
          //   permission:'lms_branch_transfers',
          // },
          {
            url: '/lms/tuition_transfers',
            name: 'Chuyển phí',
            slug: 'lms-tuition_transfers',
            permission:'lms_tuition_transfers',
          },
          // {
          //   url: '/lms/exchange',
          //   name: 'Quy đổi',
          //   slug: 'lms-exchange',
          //   permission:'lms_exchange',
          // },
          // {
          //   url: '/lms/attendances',
          //   name: 'Điểm danh',
          //   slug: 'lms-attendances',
          //   permission: 'lms_attendances',
          // },
          // {
          //   url: '/lms/assessments',
          //   name: 'Nhận xét & đánh giá',
          //   slug: 'lms-attendances',
          //   permission: 'lms_assessments',
          // },
          {
            url: '/lms/teachers',
            name: 'Giáo viên',
            slug: 'lms-teachers',
            permission: 'lms_teachers',
          }
        ]
      },
      {
        url: null,
        name: 'Bài tập về nhà',
        icon: 'BookOpenIcon',
        permission: 'lms_homework',
        submenu: [
          {
            url: '/lms/homework/classes',
            name: 'Bài tập theo lớp',
            slug: 'lms-homework-classes',
            permission: 'lms_homework',
          },
          {
            url: '/lms/homework/ai-usage',
            name: 'Thống kê AI',
            slug: 'lms-homework-ai-usage',
            permission: 'lms_homework',
          },
          {
            url: '/lms/homework/curriculums',
            name: 'Giáo trình bài tập',
            slug: 'lms-homework-curriculums',
            permission: 'lms_homework',
          },
          {
            url: '/lms/homework/guide',
            name: 'Hướng dẫn sử dụng',
            slug: 'lms-homework-guide',
            permission: 'lms_homework',
          }
        ]
      },
      {
        url: null,
        name: 'QL trợ giảng',
        icon: 'UsersIcon',
        permission: 'lms_teaching_assistants_classes',
        submenu: [
          {
            url: '/lms/teaching-assistants',
            name: 'Danh sách trợ giảng',
            slug: 'lms-teaching-assistants',
            permission: 'lms_teaching_assistants',
          },
          {
            url: '/lms/teaching-assistants/classes',
            name: 'Phân Lớp TG',
            slug: 'lms-teaching-assistants-classes',
            permission: 'lms_teaching_assistants_classes',
          },
          {
            url: '/lms/teaching-assistants/group-tutor',
            name: 'Bổ trợ nhóm',
            slug: 'lms-teaching-assistants-group-tutor',
            permission: 'lms_teaching_assistants_group_tutor',
          },
          {
            url: '/lms/teaching-assistants/personal-tutor',
            name: 'Bổ trợ 1:1',
            slug: 'lms-teaching-assistants-personal-tutor',
            permission: 'lms_teaching_assistants_personal_tutor',
          }
        ]
      },
      {
        url: '/lms/charges',
        name: 'Kế toán',
        icon: 'DollarSignIcon',
        submenu: [
          {
            url: '/lms/charges',
            name: 'Đã thu phí',
            slug: 'lms-charges',
            permission: 'lms_charges',
          },
          {
            url: '/lms/waitcharges',
            name: 'Chờ thu phí',
            slug: 'lms-waitcharges',
            permission: 'lms_waitcharges',
          },
          {
            url: '/lms/waitcharge-approve',
            name: 'Duyệt đóng phí',
            slug: 'lms-waitcharge-approve',
            permission: 'lms_waitcharge_approve',
          },
          {
            url: '/lms/bank-transactions',
            name: 'Đối soát ngân hàng',
            slug: 'lms-bank-transactions',
            permission: 'lms_waitcharge_approve',
          }
        ],
      },
      {
        url: '/lms/reports/operate',
        name: 'Báo cáo',
        icon: 'TrendingUpIcon',
        permission: 'lms_reports_operate',
        // submenu: [
        //   {
        //     url: '/lms/reports/business',
        //     name: 'Kinh doanh',
        //     slug: 'lms-reports-business',
        //     permission:'lms_reports_business',
        //   },
        //   {
        //     url: '/lms/reports/finance',
        //     name: 'Tài chính kế toán',
        //     slug: 'lms-reports-finance',
        //     permission:'lms_reports_finance',
        //   },
        //   {
        //     url: '/lms/reports/operate',
        //     name: 'Vận hành',
        //     slug: 'lms-reports-operate',
        //     permission:'lms_reports_operate',
        //   },
        // {
        //   url: '/lms/reports/academic',
        //   name: 'Học thuật',
        //   slug: 'lms-reports-academic',
        //   permission:'lms_reports_academic',
        // },
        // {
        //   url: '/lms/reports/teacher',
        //   name: 'Giáo viên',
        //   slug: 'lms-reports-teacher',
        //   permission:'lms_reports_teacher',
        // }
        // ],
      },
    ]
  },
  // {
  //   header: 'MARKETING',
  //   icon: 'PackageIcon',
  //   items: [
  //     {
  //       url: '/marketing/campaigns',
  //       name: 'Chiến dịch',
  //       icon: 'Volume2Icon',
  //       slug: 'marketing-campaigns',
  //       permission:'marketing_campaigns',
  //     },
  //     {
  //       url: '/marketing/b2b',
  //       name: 'B2B',
  //       icon: 'CommandIcon',
  //       slug: 'marketing-b2b',
  //       submenu: [
  //         {
  //           url: '/marketing/b2b/sources',
  //           name: 'Nguồn đối tác',
  //           slug: 'marketing-b2b-sources',
  //           permission:'marketing_b2b_sources',
  //         },
  //         {
  //           url: '/marketing/b2b/campaigns',
  //           name: 'Chính sách B2B',
  //           slug: 'marketing-b2b-campaigns',
  //           permission:'marketing_b2b_campaigns',
  //         }
  //       ],
  //     },
  //     {
  //       url: '/marketing/c2c/campaigns',
  //       name: 'C2C',
  //       icon: 'UsersIcon',
  //       slug: 'marketing-c2c',
  //       permission:'marketing_c2c_campaigns',
  //     },
  //     {
  //       url: '/marketing/coupons',
  //       name: 'Voucher',
  //       icon: 'GiftIcon',
  //       slug: 'marketing-coupons',
  //       permission:'marketing_coupons',
  //     },
  //   ]
  // },
  {
    header: 'HRM',
    icon: 'UsersIcon',
    permission: 'hrm', // Temporarily disabled for testing
    items: [
      {
        url: '/hrm/departments',
        name: 'Cơ cấu tổ chức',
        icon: 'BriefcaseIcon',
        slug: 'hrm-departments',
        permission: 'hrm_admin',
      },
      {
        url: '/hrm/job-levels',
        name: 'Cấp bậc',
        icon: 'BarChart2Icon',
        slug: 'hrm-job-levels',
        permission: 'hrm_admin',
      },
      {
        url: '/hrm/job-titles',
        name: 'Chức danh',
        icon: 'AwardIcon',
        slug: 'hrm-job-titles',
        permission: 'hrm_admin',
      },
      {
        url: '/hrm/employees',
        name: 'Nhân viên',
        icon: 'UsersIcon',
        slug: 'hrm-employees',
        permission: 'hrm',
      },
      {
        url: null,
        name: 'Chấm công',
        icon: 'ClockIcon',
        submenu: [
          { url: '/hrm/attendances', name: 'Bảng chấm công', slug: 'hrm-attendances', permission: 'hrm' },
          // { url: '/hrm/online-registrations', name: 'Đăng ký làm Online', slug: 'hrm-online-registrations', permission: 'hrm' },
          { url: '/hrm/shifts', name: 'Ca làm việc', slug: 'hrm-shifts', permission: 'hrm_admin' },
          { url: '/hrm/shift-assignments', name: 'Xếp ca', slug: 'hrm-shift-assignments', permission: 'hrm_admin' },
          // { url: '/hrm/overtime', name: 'Làm thêm giờ', slug: 'hrm-overtime', permission: 'hrm_admin' },
        ]
      },
      {
        url: null,
        name: 'Nghỉ phép',
        icon: 'CalendarIcon',
        submenu: [
          { url: '/hrm/leaves', name: 'Đơn nghỉ phép', slug: 'hrm-leaves', permission: 'hrm' },
          { url: '/hrm/leave-types', name: 'Loại nghỉ phép', slug: 'hrm-leave-types', permission: 'hrm_admin' },
        ]
      },
      {
        url: '/hrm/contracts',
        name: 'Quản lý Hợp đồng',
        icon: 'FileTextIcon',
        slug: 'hrm-contracts',
        permission: 'hrm_admin',
      },
      {
        url: '/hrm/documents',
        name: 'Lưu trữ Hồ sơ',
        icon: 'FolderIcon',
        slug: 'hrm-documents',
        permission: 'hrm_admin',
      }
    ]
  },
  {
    header: 'Cấu hình hệ thống',
    icon: 'PackageIcon',
    permission: 'Config',
    items: [
      {
        url: '/settings/docs',
        name: 'Tài liệu hệ thống',
        icon: 'BookIcon',
        slug: 'settings-docs',
        permission: 'Config',
      },
      {
        url: '/settings/branches',
        name: 'Trung tâm',
        icon: 'HomeIcon',
        slug: 'settings-branches',
        permission: 'settings_branches',
      },
      {
        url: '/settings/products',
        name: 'Khóa học',
        icon: 'LayersIcon',
        slug: 'settings-products',
        permission: 'settings_products',
      },
      // {
      //   url: '/settings/programs',
      //   name: 'Khóa học',
      //   icon: 'ServerIcon',
      //   slug: 'settings-programs',
      //   permission:'settings_programs',
      // },
      // {
      //   url: '/settings/subjects',
      //   name: 'Môn học',
      //   icon: 'ChromeIcon',
      //   slug: 'settings-subjects',
      //   permission:'settings_subjects',
      // },
      {
        url: '/settings/classes',
        name: 'Lớp học',
        icon: 'FileIcon',
        slug: 'settings-classes',
        permission: 'settings_classes',
      },
      {
        url: '/settings/rooms',
        name: 'Phòng học',
        icon: 'CastIcon',
        slug: 'settings-rooms',
        permission: 'settings_rooms',
      },
      {
        url: '/settings/zoom-rooms',
        name: 'Quản lý phòng Zoom',
        icon: 'MonitorIcon',
        slug: 'setting-zoom-rooms',
        permission: 'settings_zooms',
      },
      {
        url: '/settings/shifts',
        name: 'Ca học',
        icon: 'WatchIcon',
        slug: 'settings-shifts',
        permission: 'settings_shifts',
      },
      {
        url: '/settings/holidays',
        name: 'Ngày nghỉ lễ',
        icon: 'CloudOffIcon',
        slug: 'settings-holidays',
        permission: 'settings_holidays',
      },
      {
        url: '/settings/tuition-fees',
        name: 'Gói phí',
        icon: 'SlackIcon',
        slug: 'settings-tuition-fee',
        permission: 'settings_tuition_fees',
      },
      // {
      //   url: '/settings/discount-codes',
      //   name: 'Mã chiết khấu',
      //   icon: 'DivideSquareIcon',
      //   slug: 'settings-discount-codes',
      //   permission:'settings_discount_codes',
      // },
      {
        url: '/settings/users',
        name: 'Người dùng',
        icon: 'UserIcon',
        slug: 'settings-users',
        permission: 'settings_users',
      },
      {
        url: '/settings/roles',
        name: 'Chức vụ, phân quyền',
        icon: 'PocketIcon',
        slug: 'settings-roles',
        permission: 'settings_roles',
      },
      {
        url: '/settings/permissions',
        name: 'Quản lý Permissions',
        icon: 'KeyIcon',
        slug: 'settings-permissions',
        permission: 'settings_permissions',
      },
      {
        url: '/settings/permission-groups',
        name: 'Quản lý Nhóm Permissions',
        icon: 'LayersIcon',
        slug: 'settings-permission-groups',
        permission: 'settings_permission_groups',
      },

    ]
  },
  {
    url: '/ai-admin',
    name: 'Quản lý AI',
    icon: 'CpuIcon',
    slug: 'ai-admin',
    permission: 'ai_admin',
  },
  {
    // Luôn để cuối, không gắn permission → mọi vai trò đều thấy; trang công khai mở tab mới
    url: '/huong-dan',
    name: 'Hướng dẫn sử dụng',
    icon: 'BookOpenIcon',
    slug: 'user-guide',
    target: '_blank',
  },
]

