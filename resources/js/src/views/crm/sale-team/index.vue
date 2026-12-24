<template>
  <div id="crm-sale-team" class="st">
    <vx-card no-shadow>
      <div class="st-head">
        <div class="st-filter">
          <input type="text" class="st-input st-input--search" v-model="keyword" placeholder="Tìm theo mã, tên, số điện thoại" />
          <select class="st-input st-select" v-model="statusFilter">
            <option value="">Tất cả trạng thái</option>
            <option value="1">Đang hoạt động</option>
            <option value="0">Đã khoá</option>
          </select>
        </div>
        <vs-button color="success" :disabled="!ready" @click="openAdd"><i class="fa-solid fa-plus"></i> Thêm Sale</vs-button>
      </div>

      <div v-if="created" class="st-created">
        <div>Đã tạo tài khoản <strong>{{ created.name }}</strong>. Mã đăng nhập: <strong>{{ created.hrm_id }}</strong>, mật khẩu: <strong>{{ created.password }}</strong></div>
        <button type="button" class="st-close" title="Đóng" @click="created = null"><i class="fas fa-times"></i></button>
      </div>

      <div class="st-table-wrap">
        <table class="st-table">
          <thead>
            <tr>
              <th>Mã NV</th>
              <th>Họ tên</th>
              <th>Điện thoại</th>
              <th style="min-width:240px">Trung tâm</th>
              <th>Vai trò</th>
              <th>Quản lý trực tiếp</th>
              <th class="tc">KH phụ trách</th>
              <th class="tc">Trạng thái</th>
              <th class="tc">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="s in rows" :key="s.id">
              <td><strong>{{ s.hrm_id }}</strong></td>
              <td>{{ s.name }}</td>
              <td>{{ s.phone }}</td>
              <td>{{ s.branch_name }}</td>
              <td>{{ s.role_name }}</td>
              <td>{{ s.manager_name }}</td>
              <td class="tc">{{ s.total_parents }}</td>
              <td class="tc">
                <span class="st-badge" :class="isActive(s) ? 'st-badge--on' : 'st-badge--off'">{{ isActive(s) ? 'Đang hoạt động' : 'Đã khoá' }}</span>
              </td>
              <td class="tc">
                <button
                  type="button"
                  class="st-btn"
                  :class="isActive(s) ? 'st-btn--lock' : 'st-btn--unlock'"
                  :disabled="!Number(s.can_change) || saving"
                  :title="Number(s.can_change) ? '' : 'Tài khoản kiêm vai trò quản lý, chỉ quản trị hệ thống được đổi trạng thái'"
                  @click="confirmStatus(s)"
                >{{ isActive(s) ? 'Khoá' : 'Kích hoạt' }}</button>
              </td>
            </tr>
            <tr v-if="!rows.length">
              <td colspan="9" class="st-empty">{{ loading ? 'Đang tải...' : (list.length ? 'Không tìm thấy nhân viên phù hợp' : 'Team chưa có Sale nào') }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </vx-card>

    <vs-popup title="Thêm Sale vào team" :active.sync="popup">
      <div class="st-form">
        <div class="st-field">
          <label>Mã nhân viên (tự sinh)</label>
          <input type="text" class="st-input" :value="nextCode" disabled />
        </div>
        <div class="st-field">
          <label>Họ tên <span class="text-danger">(*)</span></label>
          <input type="text" class="st-input" v-model="form.name" maxlength="255" />
        </div>
        <div class="st-field">
          <label>Điện thoại</label>
          <input type="text" class="st-input" v-model="form.phone" maxlength="10" />
        </div>
        <div class="st-field">
          <label>Email</label>
          <input type="text" class="st-input" v-model="form.email" maxlength="255" />
        </div>
        <div class="st-field">
          <label>Mật khẩu <span class="text-danger">(*)</span></label>
          <input type="text" class="st-input" v-model="form.password" autocomplete="off" />
        </div>
        <div class="st-field">
          <label>Trung tâm <span class="text-danger">(*)</span></label>
          <label v-for="b in branches" :key="b.id" class="st-branch">
            <input type="checkbox" class="st-check" :value="b.id" v-model="form.branch_ids" /> {{ b.name }}
          </label>
          <span v-if="!branches.length" class="st-error">Tài khoản của bạn chưa được gán trung tâm nào</span>
        </div>
        <div v-if="error" class="st-error">{{ error }}</div>
        <div class="st-actions">
          <vs-button color="dark" type="border" @click="popup = false">Huỷ</vs-button>
          <vs-button color="success" :disabled="saving" @click="save">Tạo tài khoản</vs-button>
        </div>
      </div>
    </vs-popup>
  </div>
</template>

<script>
  import axios from '../../../http/axios.js'
  import helper from '../../../until/helper.js'

  const emptyForm = () => ({ name: '', phone: '', email: '', password: '@12345678', branch_ids: [] })

  export default {
    name: 'crm-sale-team',
    data() {
      return {
        list: [],
        branches: [],
        nextCode: '',
        keyword: '',
        statusFilter: '',
        popup: false,
        form: emptyForm(),
        error: '',
        created: null,
        loading: false,
        ready: false,
        saving: false,
      }
    },
    computed: {
      rows() {
        const k = this.keyword.trim().toLowerCase()
        return this.list.filter(s => {
          if (this.statusFilter !== '' && this.isActive(s) !== (this.statusFilter === '1')) return false
          return !k || [s.hrm_id, s.name, s.phone].some(v => String(v || '').toLowerCase().indexOf(k) !== -1)
        })
      },
    },
    created() {
      this.load()
    },
    methods: {
      isActive(s) {
        return Number(s.status) === 1
      },
      notify(ok, text) {
        this.$vs.notify({ title: ok ? 'Thành công' : 'Thông báo', text, color: ok ? 'success' : 'warning', iconPack: 'feather', icon: ok ? 'icon-check' : 'icon-alert-triangle' })
      },
      load() {
        this.loading = true
        return axios.g('/api/crm/sale-team/list').then(res => {
          this.loading = false
          const r = res.data || {}
          if (!r.status) return this.notify(false, r.message)
          this.list = r.data.list
          this.branches = r.data.branches
          this.nextCode = r.data.next_code
          this.ready = true
        }).catch(() => {
          this.loading = false
          this.notify(false, 'Không tải được danh sách, vui lòng thử lại')
        })
      },
      openAdd() {
        this.form = emptyForm()
        if (this.branches.length === 1) this.form.branch_ids = [this.branches[0].id]
        this.error = ''
        this.popup = true
      },
      validate() {
        const f = this.form
        if (!f.name.trim()) return 'Họ tên không được để trống'
        if (f.phone.trim() && !helper.vld.phone(f.phone.trim())) return 'Số điện thoại không đúng định dạng'
        if (f.email.trim() && !helper.vld.email(f.email.trim())) return 'Email không đúng định dạng'
        if (f.password.length < 8) return 'Mật khẩu tối thiểu 8 ký tự'
        if (!f.branch_ids.length) return 'Vui lòng chọn ít nhất 1 trung tâm'
        return ''
      },
      save() {
        this.error = this.validate()
        if (this.error || this.saving) return
        const form = { ...this.form }
        this.saving = true
        axios.p('/api/crm/sale-team/add', form).then(res => {
          this.saving = false
          const r = res.data || {}
          if (!r.status) {
            this.error = r.message
            return
          }
          this.created = { hrm_id: r.data.hrm_id, name: form.name.trim(), password: form.password }
          this.popup = false
          this.notify(true, r.message)
          this.load()
        }).catch(() => {
          this.saving = false
          this.error = 'Có lỗi xảy ra, vui lòng kiểm tra lại danh sách trước khi tạo lại'
        })
      },
      confirmStatus(s) {
        const lock = this.isActive(s)
        const total = Number(s.total_parents)
        let text = `Kích hoạt lại tài khoản ${s.hrm_id} - ${s.name}?`
        if (lock) {
          text = `Khoá tài khoản ${s.hrm_id} - ${s.name}? Nhân viên sẽ không đăng nhập được nữa.`
          if (total) text += ` Nhân viên đang phụ trách ${total} khách hàng, nên chuyển cho người khác trước khi khoá vì sau khi khoá bạn có thể không còn thấy các khách hàng này.`
        }
        this.$vs.dialog({
          type: 'confirm',
          color: lock ? 'danger' : 'success',
          title: lock ? 'Khoá tài khoản' : 'Kích hoạt tài khoản',
          text,
          acceptText: lock ? 'Khoá' : 'Kích hoạt',
          cancelText: 'Huỷ',
          accept: () => this.changeStatus(s, lock ? 0 : 1),
        })
      },
      changeStatus(s, status) {
        this.saving = true
        axios.p('/api/crm/sale-team/status', { user_id: s.id, status }).then(res => {
          this.saving = false
          const r = res.data || {}
          this.notify(!!r.status, r.message)
          this.load()
        }).catch(() => {
          this.saving = false
          this.notify(false, 'Không cập nhật được trạng thái, vui lòng thử lại')
        })
      },
    },
  }
</script>

<style scoped>
.st { font-size: 14px; }
.st-head { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 16px; }
.st-filter { display: flex; flex-wrap: wrap; gap: 12px; }
.st-input { width: 100%; height: 38px; padding: 0 10px; font-size: 14px; background: #fff; border: 1.5px solid #cbd5e1; border-radius: 6px; color: #0f172a; }
.st-input:hover:not(:disabled), .st-input:focus { outline: none; border-color: #7367f0; }
.st-input:focus { box-shadow: 0 0 0 3px rgba(115, 103, 240, .2); }
.st-input:disabled { background: #f1f5f9; border: 1px dashed #cbd5e1; color: #94a3b8; cursor: not-allowed; }
.st-input--search { width: 280px; }
.st-select { width: 190px; cursor: pointer; }
.st-created { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 16px; padding: 12px 14px; background: #f0fdf4; border: 1px solid #86efac; border-radius: 8px; color: #166534; }
.st-close { background: none; border: 0; font-size: 15px; color: #166534; cursor: pointer; }
.st-table-wrap { overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 8px; }
.st-table { width: 100%; border-collapse: collapse; font-size: 14px; }
.st-table th { background: #f8fafc; font-size: 13px; font-weight: 700; color: #475569; padding: 10px 12px; border-bottom: 1px solid #e2e8f0; white-space: nowrap; text-align: left; }
.st-table td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; white-space: nowrap; }
.st-table .tc { text-align: center; }
.st-table .st-empty { text-align: center; padding: 30px 10px; color: #64748b; }
.st-badge { display: inline-flex; align-items: center; font-size: 13px; padding: 2px 10px; border-radius: 999px; white-space: nowrap !important; }
.st-badge--on { background: #dcfce7; color: #166534; }
.st-badge--off { background: #fee2e2; color: #b91c1c; }
.st-btn { min-width: 92px; height: 32px; padding: 0 12px; font-size: 13px; font-weight: 600; background: #fff; border-radius: 6px; cursor: pointer; }
.st-btn--lock { border: 1.5px solid #dc2626; color: #dc2626; }
.st-btn--unlock { border: 1.5px solid #16a34a; color: #15803d; }
.st-btn:hover:not(:disabled) { box-shadow: 0 0 0 3px rgba(115, 103, 240, .2); }
.st-btn:disabled { background: #f1f5f9; border: 1px dashed #cbd5e1; color: #94a3b8; cursor: not-allowed; }
.st-form { display: flex; flex-direction: column; gap: 14px; font-size: 14px; }
.st-field { display: flex; flex-direction: column; gap: 4px; }
.st-field label { font-size: 13px; font-weight: 600; color: #475569; }
.st-field .st-branch { display: flex; align-items: center; gap: 8px; font-size: 14px; font-weight: 400; color: #0f172a; cursor: pointer; }
.st-check { width: 16px; height: 16px; cursor: pointer; accent-color: #7367f0; }
.st-error { font-size: 14px; color: #dc2626; }
.st-actions { display: flex; justify-content: flex-end; gap: 10px; }
</style>
