/*=========================================================================================
  File Name: router.js
  Description: Routes for vue-router. Lazy loading is enabled.
  Object Strucutre:
                    path => router path
                    name => router name
                    component(lazy loading) => component to load
                    meta : {
                      rule => which user can have access (ACL)
                      breadcrumb => Add breadcrumb to specific page
                      pageTitle => Display title besides breadcrumb
                    }
  ----------------------------------------------------------------------------------------
  Item Name: Vuexy - Vuejs, HTML & Laravel Admin Dashboard Template
  Author: Pixinvent
  Author URL: http://www.themeforest.net/user/pixinvent
==========================================================================================*/


import Vue from 'vue'
import Router from 'vue-router'
import auth from '@/auth/authService'
import User from './routers/user'
import Setting from './routers/setting'
import CRM from './routers/crm'
import LMS from './routers/lms'
import Marketing from './routers/marketing'
import HRM from './routers/hrm'
Vue.use(Router)

const router = new Router({
  mode: 'history',
  base: '/',
  scrollBehavior() {
    return { x: 0, y: 0 }
  },
  routes: [
    User.router,
    Setting.router,
    CRM.router,
    LMS.router,
    Marketing.router,
    HRM.router,
    {
      // =============================================================================
      // MAIN LAYOUT ROUTES
      // =============================================================================
      path: '',
      component: () => import('./layouts/main/Main.vue'),
      children: [
        // =============================================================================
        // Theme Routes
        // =============================================================================
        {
          path: '/',
          redirect: '/admin/dashboard'
        },
        {
          path: '/admin/index',
          redirect: '/admin/dashboard'
        },
        {
          path: '/admin/dashboard',
          name: 'admin-dashboard',
          component: () => import('./views/DashboardAnalytics.vue'),
          meta: {
            rule: 'editor'
          }
        },
        {
          path: '/ai-admin',
          name: 'ai-admin',
          component: () => import('@/components/AiAdminPanel.vue'),
          meta: {
            rule: 'editor',
            breadcrumb: [
              { title: 'Home', url: '/' },
              { title: 'Quản lý AI', active: true }
            ],
            pageTitle: 'Quản lý AI Chatbot'
          }
        },


        // =============================================================================
        // LAW MAIN PAGE LAYOUTS
        // =============================================================================

      ]
    },
    // =============================================================================
    // FULL PAGE LAYOUTS
    // =============================================================================
    {
      path: '',
      component: () => import('@/layouts/full-page/FullPage.vue'),
      children: [
        {
          path: '/pages/print/receipt/:id',
          name: 'print-receipt',
          component: () => import('@/views/pages/print/receipt.vue'),
          meta: {
            rule: 'editor'
          }
        },
        // =============================================================================
        // PAGES
        // =============================================================================
        {
          // Trang bài tập của học viên – link riêng, không cần đăng nhập
          path: '/hw/:token',
          name: 'student-homework',
          component: () => import('@/views/pages/homework/StudentHomework.vue'),
          meta: {
            rule: 'editor'
          }
        },
        {
          // Hướng dẫn sử dụng – công khai, không cần đăng nhập, mọi vai trò
          path: '/huong-dan/:topic?',
          name: 'user-guide',
          component: () => import('@/views/pages/guide/UserGuide.vue'),
          meta: {
            rule: 'editor'
          }
        },
        {
          // Trang thanh toán học phí – link riêng gửi học viên, không cần đăng nhập
          path: '/pay/:token',
          name: 'public-payment',
          component: () => import('@/views/pages/payment/PublicPayment.vue'),
          meta: {
            rule: 'editor'
          }
        },
        {
          // Bảng Sales Live trình chiếu TV – link có key, không cần đăng nhập
          path: '/sales-live/:key',
          name: 'sales-live',
          component: () => import('@/views/pages/sales-live/SalesLive.vue'),
          meta: {
            rule: 'editor'
          }
        },
        {
          path: '/pages/login',
          name: 'page-login',
          component: () => import('@/views/pages/login/Login.vue'),
          meta: {
            rule: 'editor'
          }
        },
        {
          path: '/pages/register',
          name: 'page-register',
          component: () => import('@/views/pages/register/Register.vue'),
          meta: {
            rule: 'editor'
          }
        },
        {
          path: '/pages/active-account',
          name: 'page-active-account',
          component: () => import('@/views/pages/ActiveAccount.vue'),
          meta: {
            rule: 'editor'
          }
        },
        {
          path: '/pages/forgot-password',
          name: 'page-forgot-password',
          component: () => import('@/views/pages/ForgotPassword.vue'),
          meta: {
            rule: 'editor'
          }
        },
        {
          path: '/pages/reset-password',
          name: 'page-reset-password',
          component: () => import('@/views/pages/ResetPassword.vue'),
          meta: {
            rule: 'editor'
          }
        },

        {
          path: '/callback',
          name: 'auth-callback',
          component: () => import('@/views/Callback.vue'),
          meta: {
            rule: 'editor'
          }
        },
        {
          path: '/pages/lock-screen',
          name: 'page-lock-screen',
          component: () => import('@/views/pages/LockScreen.vue'),
          meta: {
            rule: 'editor'
          }
        },
        {
          path: '/pages/comingsoon',
          name: 'page-coming-soon',
          component: () => import('@/views/pages/ComingSoon.vue'),
          meta: {
            rule: 'editor'
          }
        },
        {
          path: '/pages/error-404',
          name: 'page-error-404',
          component: () => import('@/views/pages/Error404.vue'),
          meta: {
            rule: 'editor'
          }
        },
        {
          path: '/pages/error-500',
          name: 'page-error-500',
          component: () => import('@/views/pages/Error500.vue'),
          meta: {
            rule: 'editor'
          }
        },
        {
          path: '/pages/not-authorized',
          name: 'page-not-authorized',
          component: () => import('@/views/pages/NotAuthorized.vue'),
          meta: {
            rule: 'editor'
          }
        },
        {
          path: '/pages/maintenance',
          name: 'page-maintenance',
          component: () => import('@/views/pages/Maintenance.vue'),
          meta: {
            rule: 'editor'
          }
        },
        // =============================================================================
        // LAW FULL PAGE LAYOUTS
        // =============================================================================
      ]
    },
    // Redirect to 404 page, if no match found
    {
      path: '*',
      redirect: '/pages/error-404'
    },
  ]
})

router.afterEach(() => {
  // Remove initial loading
  const appLoading = document.getElementById('loading-bg')
  if (appLoading) {
    appLoading.style.display = 'none'
  }
})

import helper from './until/helper'
import store from './store/store'

router.beforeEach((to, from, next) => {
  if (to.meta.authRequired) {
    if (!(auth.isAuthenticated() || firebaseCurrentUser)) {
      return next({ path: '/pages/login', query: { to: to.path } })
    }
  }

  if (to.meta && to.meta.permission) {
    const activeUser = store.state.AppActiveUser || JSON.parse(localStorage.getItem('userInfo')) || {}
    if (!helper.checkPermission(activeUser, to.meta.permission)) {
      return next({ path: '/pages/not-authorized' })
    }
  }

  return next()
})

export default router
