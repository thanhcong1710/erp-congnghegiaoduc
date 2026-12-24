<template>
  <div id="hrm-employees" class="ev-page">
    <div v-if="hrmBlocked" class="ev-card ev-state"><i class="feather icon-lock"></i>{{ hrmBlocked }}</div>
    <div v-else class="ev-card">
      <div class="ev-hero">
        <div class="ev-hero__main">
          <span class="ev-hero__icon"><i class="feather icon-users"></i></span>
          <div>
            <h4 class="ev-hero__title">Hồ sơ nhân sự</h4>
            <p class="ev-hero__sub">Thông tin, hợp đồng lao động và giấy tờ của nhân viên</p>
          </div>
        </div>
        <div v-if="hrm.can.manage" class="ev-hero__actions">
          <button class="ev-btn ev-btn--ghost" @click="openImport"><i class="feather icon-user-check"></i> Tạo từ tài khoản</button>
          <button class="ev-btn ev-btn--primary" @click="$router.push('/hrm/employees/add')"><i class="feather icon-plus"></i> Thêm nhân sự</button>
        </div>
      </div>

      <div class="ev-kpis">
        <div v-for="k in kpis" :key="k.key" class="ev-kpi is-clickable" :class="{ 'is-active': filters.quick === k.key }" @click="toggleQuick(k.key)">
          <span class="ev-kpi__icon" :class="k.tone"><i class="feather" :class="k.icon"></i></span>
          <div>
            <div class="ev-kpi__val">{{ summary[k.key] || 0 }}</div>
            <div class="ev-kpi__label">{{ k.label }}</div>
          </div>
        </div>
      </div>

      <div class="ev-filter">
        <div>
          <label class="ev-field__label">Tìm kiếm</label>
          <div class="ev-search">
            <i class="feather icon-search"></i>
            <input v-model.trim="filters.keyword" class="ev-input" placeholder="Tên, mã, SĐT, email..." @keyup.enter="reload" />
          </div>
        </div>
        <div v-for="f in selects" :key="f.key">
          <label class="ev-field__label">{{ f.label }}</label>
          <select v-model="filters[f.key]" class="ev-input" @change="reload">
            <option value="">Tất cả</option>
            <option v-for="o in f.options" :key="o.id" :value="o.id">{{ o.name }}</option>
          </select>
        </div>
        <div class="ev-filter__actions">
          <button class="ev-btn ev-btn--dark" @click="reload"><i class="feather icon-search"></i> Tìm</button>
          <button class="ev-btn ev-btn--ghost" title="Xoá bộ lọc" @click="resetFilters"><i class="feather icon-rotate-ccw"></i></button>
        </div>
      </div>

      <div class="ev-table-wrap">
        <table class="ev-table">
          <thead>
            <tr>
              <th class="col-stt">#</th>
              <th>Nhân sự</th>
              <th>Liên hệ</th>
              <th style="min-width: 240px;">Trung tâm</th>
              <th>Phòng ban / Chức danh</th>
              <th class="is-center">Loại</th>
              <th>Ngày vào làm</th>
              <th class="is-center">Giấy tờ</th>
              <th class="is-center">Trạng thái</th>
              <th class="is-center">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="10" class="ev-state"><div class="ev-spinner"></div>Đang tải dữ liệu...</td></tr>
            <tr v-else-if="!rows.length">
              <td colspan="10" class="ev-state">
                <i class="feather icon-inbox"></i>
                <div class="ev-state__title">Không có hồ sơ phù hợp</div>
              </td>
            </tr>
            <tr v-for="(e, i) in rows" v-else :key="e.id">
              <td class="col-stt">{{ (paging.cpage - 1) * paging.limit + i + 1 }}</td>
              <td>
                <router-link :to="`/hrm/employees/${e.id}`" class="ev-person">
                  <span class="ev-avatar" :style="avatarStyle(e.full_name)">{{ initials(e.full_name) }}</span>
                  <span>
                    <span class="ev-person__name hrm-block">{{ e.full_name }}</span>
                    <span class="ev-person__meta hrm-block">{{ e.employee_code }}<template v-if="e.login_code"> · TK {{ e.login_code }}</template></span>
                  </span>
                </router-link>
              </td>
              <td>
                <div>{{ e.phone || '—' }}</div>
                <div v-if="e.email" class="ev-person__meta">{{ e.email }}</div>
              </td>
              <td class="hrm-nowrap">{{ e.branch_name || 'Khối văn phòng' }}</td>
              <td>
                <div class="ev-strong">{{ e.title_name || '—' }}</div>
                <div v-if="e.department_name" class="ev-person__meta">{{ e.department_name }}</div>
              </td>
              <td class="is-center">
                <span class="ev-badge no-dot" :class="e.employee_type === 'probation' ? 'ev-badge--warning' : 'ev-badge--info'">{{ labelOf('employee_types', e.employee_type) }}</span>
                <div v-if="e.employee_type === 'probation' && e.probation_end_date" class="ev-person__meta" :class="{ 'hrm-danger': e.probation_overdue }">
                  {{ e.probation_overdue ? 'Quá hạn' : 'Đến' }} {{ fmtDate(e.probation_end_date) }}
                </div>
              </td>
              <td>{{ fmtDate(e.start_date) }}</td>
              <td class="is-center">
                <span class="ev-badge no-dot" :class="e.missing_count > 0 ? 'ev-badge--warning' : 'ev-badge--success'">{{ e.missing_count > 0 ? `Thiếu ${e.missing_count}` : 'Đủ' }}</span>
              </td>
              <td class="is-center">
                <span class="ev-badge" :class="statusClass(e.work_status)">{{ labelOf('work_statuses', e.work_status) }}</span>
                <div v-if="e.resigned_date" class="ev-person__meta">{{ fmtDate(e.resigned_date) }}</div>
              </td>
              <td class="is-center">
                <div class="ev-actions">
                  <button class="ev-act ev-act--primary" title="Xem hồ sơ" @click="$router.push(`/hrm/employees/${e.id}`)"><i class="feather icon-eye"></i></button>
                  <button v-if="hrm.can.manage" class="ev-act ev-act--danger" title="Xoá hồ sơ" @click="remove(e)"><i class="feather icon-trash-2"></i></button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <eval-table-foot :page="paging.cpage" :per-page="paging.limit" :total="paging.total" unit="nhân sự"
        @page="p => { paging.cpage = p; load() }" @per-page="n => { paging.limit = n; reload() }" />
    </div>

    <vs-popup class="ev-modal ev-page" title="Tạo hồ sơ từ tài khoản ERP" :active.sync="showImport">
      <p class="ev-hint" style="margin: 0 0 12px;">Các tài khoản đang hoạt động chưa có hồ sơ. Họ tên, SĐT, email và trung tâm lấy từ tài khoản; mã nhân sự = mã đăng nhập.</p>
      <div v-if="!users.length" class="ev-state">Tất cả tài khoản đã có hồ sơ</div>
      <template v-else>
        <label class="hrm-check hrm-check--all">
          <input type="checkbox" :checked="picked.length === users.length" @change="picked = $event.target.checked ? users.map(x => x.id) : []" />
          Chọn tất cả ({{ picked.length }}/{{ users.length }})
        </label>
        <div class="hrm-users">
          <label v-for="x in users" :key="x.id" class="hrm-check">
            <input v-model="picked" type="checkbox" :value="x.id" />
            <span><strong>{{ x.name }}</strong> · {{ x.hrm_id }}<span class="ev-person__meta hrm-block">{{ x.role_name || 'Chưa có chức vụ' }}</span></span>
          </label>
        </div>
      </template>
      <div class="ev-modal__foot">
        <button class="ev-btn ev-btn--ghost" @click="showImport = false">Hủy</button>
        <button class="ev-btn ev-btn--primary" :disabled="saving || !picked.length" @click="doImport"><i class="feather icon-check"></i> Tạo {{ picked.length }} hồ sơ</button>
      </div>
    </vs-popup>
  </div>
</template>

<script>
import axios from '@/http/axios.js'
import EvalTableFoot from '@/views/lms/evaluations/_shared/EvalTableFoot.vue'
import hrmMixin from '../_shared/hrmMixin'

const emptyFilters = () => ({ keyword: '', branch_id: '', department_id: '', job_title_id: '', employee_type: '', work_status: '', quick: '' })

export default {
  components: { EvalTableFoot },
  mixins: [hrmMixin],
  data() {
    return {
      kpis: [
        { key: 'working', label: 'Đang làm việc', icon: 'icon-users', tone: 'tone-success' },
        { key: 'probation', label: 'Thử việc', icon: 'icon-clock', tone: 'tone-info' },
        { key: 'contract_expiring', label: 'HĐ hết / sắp hết hạn', icon: 'icon-file-text', tone: 'tone-warning' },
        { key: 'missing_docs', label: 'Thiếu giấy tờ', icon: 'icon-alert-circle', tone: 'tone-warning' },
        { key: 'birthday', label: 'Sinh nhật tháng này', icon: 'icon-gift', tone: 'tone-primary' }
      ],
      filters: emptyFilters(),
      summary: {},
      rows: [],
      paging: { cpage: 1, limit: 20, total: 0 },
      loading: true,
      saving: false,
      showImport: false,
      users: [],
      picked: []
    }
  },
  computed: {
    selects() {
      const branches = this.hrm.can.all_branches ? [...this.hrm.branches, { id: -1, name: 'Khối văn phòng' }] : this.hrm.branches
      return [
        { key: 'branch_id', label: 'Trung tâm', options: branches },
        { key: 'department_id', label: 'Phòng ban', options: this.hrm.departments },
        { key: 'job_title_id', label: 'Chức danh', options: this.hrm.titles },
        { key: 'employee_type', label: 'Loại nhân sự', options: this.hrm.employee_types },
        { key: 'work_status', label: 'Trạng thái', options: this.hrm.work_statuses }
      ]
    }
  },
  created() {
    this.loadHrm().then(ok => { if (ok) this.load() })
  },
  methods: {
    statusClass(s) {
      return { working: 'ev-badge--success', paused: 'ev-badge--warning' }[s] || 'ev-badge--gray'
    },
    toggleQuick(key) {
      this.filters.quick = this.filters.quick === key ? '' : key
      this.reload()
    },
    resetFilters() {
      this.filters = emptyFilters()
      this.reload()
    },
    reload() {
      this.paging.cpage = 1
      this.load()
    },
    load() {
      this.loading = true
      axios.p('/api/hrm/employees/list', { ...this.filters, page: this.paging.cpage, limit: this.paging.limit }).then(res => {
        this.loading = false
        const d = res.data.data
        if (!d) return this.notify(res)
        this.rows = d.list
        this.paging.total = d.paging.total
        this.summary = d.summary
      })
    },
    remove(e) {
      this.confirm('Xoá hồ sơ', `Xoá hồ sơ "${e.full_name}"? Nếu nhân sự nghỉ việc, hãy đổi trạng thái sang "Đã nghỉ việc" thay vì xoá.`, () => {
        axios.p('/api/hrm/employees/delete', { id: e.id }).then(res => { if (this.notify(res)) this.load() })
      })
    },
    openImport() {
      axios.g('/api/hrm/employees/users').then(res => {
        this.users = res.data.data || []
        this.picked = []
        this.showImport = true
      })
    },
    doImport() {
      this.saving = true
      axios.p('/api/hrm/employees/import-users', { user_ids: this.picked }).then(res => {
        this.saving = false
        if (this.notify(res)) {
          this.showImport = false
          this.reload()
        }
      })
    }
  }
}
</script>

<style>
.hrm-block { display: block; }
.hrm-nowrap { white-space: nowrap !important; }
.hrm-danger { color: #dc2626 !important; font-weight: 600; }
.hrm-check { display: flex; align-items: center; gap: 10px; padding: 8px 10px; font-size: 14px; color: #334155; cursor: pointer; border-radius: 8px; }
.hrm-check:hover { background: #f8fafc; }
.hrm-check input { width: 18px; height: 18px; accent-color: #7367f0; cursor: pointer; flex-shrink: 0; }
.hrm-check--all { font-weight: 700; border-bottom: 1px solid #e2e8f0; border-radius: 0; }
.hrm-users { max-height: 46vh; overflow-y: auto; }
</style>
