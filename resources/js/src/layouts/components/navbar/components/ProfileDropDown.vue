<template>
  <div class="the-navbar__user-meta flex items-center" v-if="activeUserInfo.displayName">

    <div class="text-right leading-tight hidden sm:block">
      <p class="font-semibold">{{ activeUserInfo.displayName }}</p>
      <small class="pd-meta">{{activeUserInfo.roleName}}, Mã: {{activeUserInfo.hrm_id}}</small>
    </div>

    <vs-dropdown vs-custom-content vs-trigger-click class="cursor-pointer">

      <div class="con-img ml-3">
        <img v-if="activeUserInfo.photoURL" key="onlineImg" :src="activeUserInfo.photoURL" alt="user-img" width="40" height="40" class="rounded-full shadow-md cursor-pointer block" />
      </div>

      <vs-dropdown-menu class="vx-navbar-dropdown">
        <ul style="min-width: 15rem">

          <!-- Tài khoản nhiều role: chọn vai trò đang dùng, menu/quyền/dữ liệu đi theo vai trò đó -->
          <template v-if="roleOptions.length > 1">
            <li class="pd-role-title">Vai trò đang dùng</li>
            <li
              v-for="r in roleOptions"
              :key="r.id"
              class="pd-role-item"
              :class="{ 'is-active': r.id === activeRoleId, 'is-busy': switching }"
              @click="switchRole(r)">
              <feather-icon :icon="r.id === activeRoleId ? 'CheckCircleIcon' : 'CircleIcon'" svgClasses="w-4 h-4" />
              <span class="ml-2">{{ r.name }}</span>
            </li>
            <vs-divider class="m-1" />
          </template>

          <li
            class="flex py-2 px-4 cursor-pointer hover:bg-primary hover:text-white"
            @click="$router.push('/user/profile').catch(() => {})">
            <feather-icon icon="UserIcon" svgClasses="w-4 h-4" />
            <span class="ml-2">Tài khoản</span>
          </li>

          <li
            class="flex py-2 px-4 cursor-pointer hover:bg-primary hover:text-white"
            @click="logout">
            <feather-icon icon="LogOutIcon" svgClasses="w-4 h-4" />
            <span class="ml-2">Đăng xuất</span>
          </li>
        </ul>
      </vs-dropdown-menu>
    </vs-dropdown>
  </div>
  <router-link to="/pages/login" v-else>
    <vs-button>Login</vs-button>
  </router-link>
</template>

<script>
import axios from './../../../../http/axios.js'
export default {
  data () {
    return {
      switching: false
    }
  },
  computed: {
    activeUserInfo () {
      return this.$store.state.AppActiveUser
    },
    roleOptions () {
      return Array.isArray(this.activeUserInfo.roles) ? this.activeUserInfo.roles : []
    },
    activeRoleId () {
      return Number(this.activeUserInfo.activeRole) || null
    }
  },
  methods: {
    switchRole (role) {
      if (this.switching || role.id === this.activeRoleId) return
      this.switching = true
      this.$vs.loading()
      axios.p('/api/auth/switch-role', { role_id: role.id }).then((response) => {
        const res = response.data || {}
        if (!res.status || !res.accessToken) {
          this.$vs.loading.close()
          this.switching = false
          this.$vs.notify({ title: 'Không đổi được vai trò', text: res.message || 'Vui lòng thử lại', color: 'danger', iconPack: 'feather', icon: 'icon-alert-circle' })
          return
        }
        localStorage.setItem('accessToken', res.accessToken)
        this.$store.commit('UPDATE_USER_INFO', res.userData)
        try { localStorage.setItem(`activeRole:${res.userData.hrm_id}`, role.id) } catch (e) { /* bỏ qua */ }
        // Tải lại toàn bộ để menu, quyền và dữ liệu theo vai trò mới
        window.location.href = '/'
      }).catch(() => {
        this.$vs.loading.close()
        this.switching = false
      })
    },
    logout () {
      axios.p('/api/auth/logout',{
        token: localStorage.getItem('accessToken')
      }).then((response) => {})
      // if user is logged in via auth0
      if (this.$auth.profile) this.$auth.logOut()

      // If JWT login
      if (localStorage.getItem('accessToken')) {
        localStorage.removeItem('accessToken')
        this.$router.push('/pages/login').catch(() => {})
      }

      // Change role on logout. Same value as initialRole of acj.js
      this.$acl.change('admin')
      localStorage.removeItem('userInfo')

      // This is just for demo Purpose. If user clicks on logout -> redirect
      this.$router.push('/pages/login').catch(() => {})
    }
  }
}
</script>

<style scoped>
.pd-meta { font-size: 13px; }
.pd-role-title {
  padding: 8px 16px 4px;
  font-size: 13px;
  font-weight: 600;
  color: #64748b;
  white-space: nowrap;
}
.pd-role-item {
  display: flex;
  align-items: center;
  padding: 8px 16px;
  font-size: 14px;
  cursor: pointer;
  white-space: nowrap;
}
.pd-role-item:hover { background: rgba(115, 103, 240, 0.1); color: #7367f0; }
.pd-role-item.is-active { color: #7367f0; font-weight: 600; }
.pd-role-item.is-busy { cursor: wait; opacity: 0.7; }
</style>
