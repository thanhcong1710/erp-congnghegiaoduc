// HRM – hồ sơ nhân sự
export default {
  router: {
    path: '/hrm',
    component: () => import('@/layouts/main/Main.vue'),
    children: [
      {
        path: '/hrm/employees',
        name: 'hrm-employees',
        component: () => import('@/views/hrm/employees/index.vue'),
        meta: {
          breadcrumb: [
            { title: 'Home', url: '/' },
            { title: 'Hồ sơ nhân sự', active: true }
          ],
          pageTitle: 'Hồ sơ nhân sự',
          rule: 'editor'
        }
      },
      {
        path: '/hrm/employees/add',
        name: 'hrm-employee-add',
        component: () => import('@/views/hrm/employees/detail.vue'),
        meta: {
          breadcrumb: [
            { title: 'Home', url: '/' },
            { title: 'Thêm nhân sự', active: true }
          ],
          pageTitle: 'Thêm nhân sự',
          rule: 'editor'
        }
      },
      {
        path: '/hrm/employees/:id(\\d+)',
        name: 'hrm-employee-detail',
        component: () => import('@/views/hrm/employees/detail.vue'),
        meta: {
          breadcrumb: [
            { title: 'Home', url: '/' },
            { title: 'Chi tiết nhân sự', active: true }
          ],
          pageTitle: 'Chi tiết nhân sự',
          rule: 'editor'
        }
      },
      {
        path: '/hrm/contracts',
        name: 'hrm-contracts',
        component: () => import('@/views/hrm/contracts/index.vue'),
        meta: {
          breadcrumb: [
            { title: 'Home', url: '/' },
            { title: 'Hợp đồng lao động', active: true }
          ],
          pageTitle: 'Hợp đồng lao động',
          rule: 'editor'
        }
      },
      {
        path: '/hrm/catalogs',
        name: 'hrm-catalogs',
        component: () => import('@/views/hrm/catalogs/index.vue'),
        meta: {
          breadcrumb: [
            { title: 'Home', url: '/' },
            { title: 'Phòng ban & chức danh', active: true }
          ],
          pageTitle: 'Phòng ban & chức danh',
          rule: 'editor'
        }
      }
    ]
  }
}
