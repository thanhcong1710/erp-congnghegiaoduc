// Zalo OA – chỉ hiện menu khi .env có ZALO_APP_ID/ZALO_APP_SECRET và người dùng được phân quyền OA
export default {
  router: {
    path: '/zalo',
    component: () => import('@/layouts/main/Main.vue'),
    children: [
      {
        path: '/zalo/inbox',
        name: 'zalo-inbox',
        component: () => import('@/views/zalo/inbox.vue'),
        meta: {
          breadcrumb: [
            { title: 'Home', url: '/' },
            { title: 'Hộp thư Zalo OA', active: true }
          ],
          pageTitle: 'Hộp thư Zalo OA',
          rule: 'editor'
        }
      },
      {
        path: '/zalo/settings',
        name: 'zalo-settings',
        component: () => import('@/views/zalo/settings.vue'),
        meta: {
          breadcrumb: [
            { title: 'Home', url: '/' },
            { title: 'Cấu hình Zalo OA', active: true }
          ],
          pageTitle: 'Cấu hình & phân quyền Zalo OA',
          rule: 'editor'
        }
      }
    ]
  }
}
