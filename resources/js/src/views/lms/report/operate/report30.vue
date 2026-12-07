<template>
  <div id="page-report-30">
    <vx-card no-shadow class="rpt-card">
      <div class="mb-6 flex items-center">
        <div class="mr-3 flex items-center justify-center p-3 rounded-lg" style="background:rgba(79, 70, 229, 0.1); color:#4f46e5;">
          <i class="fas fa-file-invoice-dollar text-xl"></i>
        </div>
        <div>
          <h3 class="text-lg font-bold uppercase" style="color:#4f46e5; margin:0;">BÁO CÁO TRẢ LƯƠNG SALE THEO TEAM</h3>
        </div>
      </div>
      <!-- Filters -->
      <div class="rpt-filter-grid mb-5">
        <div v-show="false">
          <label class="rpt-label">Trung tâm</label>
          <multiselect v-model="searchData.arr_branch" :options="branch_list" label="name" track-by="id"
            placeholder="Chọn trung tâm" :multiple="true" :close-on-select="false" :hide-selected="true"
            :searchable="true" selectedLabel="" selectLabel="" deselectLabel="">
            <span slot="noResult">Không tìm thấy</span>
          </multiselect>
        </div>
        <div v-if="!user_role.is_sale">
          <label class="rpt-label">Team KD (quản lý)</label>
          <multiselect v-model="searchData.team_obj" :options="team_list" label="name" track-by="id"
            placeholder="Chọn team KD" :searchable="true" selectedLabel="" selectLabel="" deselectLabel="">
            <span slot="noResult">Không tìm thấy</span>
          </multiselect>
        </div>
        <div v-if="!user_role.is_sale || user_role.is_sale_leader">
          <label class="rpt-label">Nhân viên sale</label>
          <multiselect v-model="searchData.ec_obj" :options="ec_list" label="name" track-by="id"
            placeholder="Chọn sale" :searchable="true" selectedLabel="" selectLabel="" deselectLabel="">
            <span slot="noResult">Không tìm thấy</span>
          </multiselect>
        </div>
        <div>
          <label class="rpt-label">Trạng thái đăng ký</label>
          <multiselect v-model="searchData.register_status_obj" :options="[{id:1, name:'Mới'}, {id:2, name:'Up level'}]" label="name" track-by="id"
            placeholder="Tất cả" :searchable="false" selectedLabel="" selectLabel="" deselectLabel="">
          </multiselect>
        </div>
        <div>
          <label class="rpt-label">Trạng thái công nợ</label>
          <multiselect v-model="searchData.completion_status_obj" :options="[{id:1, name:'Đã hoàn thành'}, {id:2, name:'Đã chuyển khoản'}, {id:3, name:'Chưa chuyển khoản'}]" label="name" track-by="id"
            placeholder="Tất cả" :searchable="false" selectedLabel="" selectLabel="" deselectLabel="">
          </multiselect>
        </div>
        <div>
          <label class="rpt-label">Tìm kiếm học sinh</label>
          <vs-input v-model="searchData.keyword" placeholder="Mã HV / Họ tên / SĐT" class="w-full" />
        </div>
        <div>
          <label class="rpt-label">Ngày tạo (từ — đến)</label>
          <date-picker v-model="searchData.date_range" type="date" range :clearable="true"
            format="YYYY-MM-DD" style="width:100%" :lang="dpLang" placeholder="Từ ngày — Đến ngày" />
        </div>
        <div>
          <label class="rpt-label">Ngày CK gần nhất</label>
          <date-picker v-model="searchData.pay_date_range" type="date" range :clearable="true"
            format="YYYY-MM-DD" style="width:100%" :lang="dpLang" placeholder="Từ ngày — Đến ngày" />
        </div>
        <div>
          <label class="rpt-label">Tháng tính lương</label>
          <div class="flex items-center gap-2">
            <date-picker v-model="searchData.salary_month" type="month" format="YYYY-MM" value-type="format" :lang="dpLang" placeholder="Chọn tháng" style="flex:1" :disabled="searchData.no_salary_month" :append-to-body="true"></date-picker>
            <vs-checkbox v-model="searchData.no_salary_month" style="margin:0">Chưa có</vs-checkbox>
          </div>
        </div>
      </div>

      <div class="rpt-actions mb-5">
        <vs-button class="rpt-btn" @click="getData"><i class="fa fa-search"></i> Tìm kiếm</vs-button>
        <vs-button color="dark" type="border" class="rpt-btn" @click="reset"><i class="fas fa-undo-alt"></i> Hủy</vs-button>
        <vs-button color="success" class="rpt-btn" @click="exportExcel"><i class="fa fa-file-excel"></i> Xuất Excel</vs-button>
      </div>

      <!-- Table -->
      <div class="rpt-table-wrap">
        <table class="rpt-table">
          <thead>
            <tr>
              <th style="min-width:50px" class="text-center">STT</th>
              <th style="min-width:200px">TÊN THÀNH VIÊN</th>
              <th style="min-width:120px" class="text-center">SỐ ĐƠN CHƯA TÁCH</th>
              <th style="min-width:120px" class="text-center">SỐ ĐƠN ĐÃ TÁCH</th>
              <th style="min-width:140px" class="text-right">DOANH THU</th>
              <th style="min-width:140px" class="text-right">LƯƠNG SALE</th>
              <th style="min-width:140px" class="text-right">LƯƠNG CỨNG</th>
              <th style="min-width:140px" class="text-right">THƯỞNG LEAD</th>
              <th style="min-width:140px" class="text-right">THƯỞNG TEAM</th>
              <th style="min-width:140px" class="text-right">TỔNG LƯƠNG</th>
            </tr>
          </thead>
          <tbody>
            <tr class="rpt-row" :class="{ 'row-training-team': row.is_training_team }" v-for="(row, idx) in datas" :key="idx">
              <td class="text-center">{{ idx + 1 + (pagination.cpage - 1) * pagination.limit }}</td>
              <td class="student-name">{{ row.ec_name }}</td>
              <td class="text-center num-cell">{{ row.so_don_chua_tach }}</td>
              <td class="text-center num-cell">{{ row.so_don_da_tach }}</td>
              <td class="text-right money-cell">{{ fmtMoney(row.doanh_thu) }}</td>
              <td class="text-right money-cell">{{ fmtMoney(row.luong_sale) }}</td>
              <td class="text-right money-cell">{{ fmtMoney(row.luong_cung) }}</td>
              <td class="text-right money-cell">{{ fmtMoney(row.thuong_lead) }}</td>
              <td class="text-right money-cell">{{ fmtMoney(row.thuong_team) }}</td>
              <td class="text-right money-cell" style="font-weight:bold; color:#4f46e5;">{{ fmtMoney(row.tong_luong) }}</td>
            </tr>
            <tr v-if="summary" class="rpt-row bg-gray-100" style="font-weight:bold;">
              <td class="text-right" colspan="2" style="font-size: 16px;">Tổng cộng</td>
              <td class="text-center num-cell">{{ summary.total_so_don_chua_tach }}</td>
              <td class="text-center num-cell">{{ summary.total_so_don_da_tach }}</td>
              <td class="text-right money-cell">{{ fmtMoney(summary.total_doanh_thu) }}</td>
              <td class="text-right money-cell">{{ fmtMoney(summary.total_luong_sale) }}</td>
              <td class="text-right money-cell">{{ fmtMoney(summary.total_luong_cung) }}</td>
              <td class="text-right money-cell">{{ fmtMoney(summary.total_thuong_lead) }}</td>
              <td class="text-right money-cell">{{ fmtMoney(summary.total_thuong_team) }}</td>
              <td class="text-right money-cell" style="color:#4f46e5;">{{ fmtMoney(summary.total_tong_luong) }}</td>
            </tr>
            <tr v-if="datas.length === 0">
              <td colspan="10" class="text-center py-8">Không có dữ liệu · Nhấn Tìm kiếm để tải</td>
            </tr>
          </tbody>
        </table>
      </div>

    </vx-card>
  </div>
</template>

<script>
  import axios from '../../../../http/axios.js'
  import Multiselect from 'vue-multiselect'
  import DatePicker from 'vue2-datepicker'
  import u from '../../../../until/helper.js'

  export default {
    components: { Multiselect, DatePicker },
    data() {
      return {
        branch_list: [], team_list: [], ec_list: [],
        datas: [],
        summary: null,
        limitSource: [20, 50, 100, 500],
        pagination: { cpage: 1, total: 0, limit: 1000, init: 0 },
        searchData: {
          arr_branch: [], branch_id: [],
          team_obj: null, ec_obj: null, register_status_obj: null, completion_status_obj: null,
          keyword: '',
          date_range: '',
          pay_date_range: [new Date(new Date().getFullYear(), new Date().getMonth(), 1), new Date(new Date().getFullYear(), new Date().getMonth() + 1, 0)],
          salary_month: '',
          no_salary_month: false,
        },
        dpLang: {
          days: ['CN','T2','T3','T4','T5','T6','T7'],
          months: ['Tháng 1','Tháng 2','Tháng 3','Tháng 4','Tháng 5','Tháng 6','Tháng 7','Tháng 8','Tháng 9','Tháng 10','Tháng 11','Tháng 12'],
        },
        user_role: { user_id: 0, is_sale: false, is_sale_leader: false, is_admin: false, is_accountant: false },
      }
    },
    created() {
      axios.g('/api/system/branches-has-user').then(r => { this.branch_list = r.data })
      axios.g(`/api/system/current-user-role`).then(response => {
        this.user_role = response.data
        axios.g('/api/system/users?role_id=69').then(r => {
          const pageLeaderIds = [38, 49, 58]
          const leaders = r.data || []
          const list = []
          if (this.user_role.is_sale_leader) {
            const me = leaders.find(l => l.id == this.user_role.user_id)
            const myName = me ? me.name : 'Team của tôi'
            list.push({ id: this.user_role.user_id, name: myName })
            if (pageLeaderIds.includes(Number(this.user_role.user_id))) {
              list.push({ id: `p_${this.user_role.user_id}`, name: `PAGE - ${myName}` })
            }
          } else {
            leaders.forEach(item => {
              list.push({ id: item.id, name: item.name })
              if (pageLeaderIds.includes(Number(item.id))) {
                list.push({ id: `p_${item.id}`, name: `PAGE - ${item.name}` })
              }
            })
            list.push({ id: -1, name: 'Khác (Không có team KD)' })
            list.push({ id: 'p_-1', name: 'PAGE - Khác (Không có team KD)' })
          }
          this.team_list = list
        })
      })
      axios.g('/api/system/users?role_id=68,69').then(r => { this.ec_list = r.data || [] })
      this.getData()
    },
    methods: {
      reset() {
        this.searchData = { arr_branch: [], branch_id: [], team_obj: null, ec_obj: null, register_status_obj: null, completion_status_obj: null, keyword: '', date_range: '', pay_date_range: [new Date(new Date().getFullYear(), new Date().getMonth(), 1), new Date(new Date().getFullYear(), new Date().getMonth() + 1, 0)], salary_month: '', no_salary_month: false }
        this.pagination.cpage = 1
        this.getData()
      },
      fmtDate(d) {
        if (!d) return ''
        if (d instanceof Date) {
          const y = d.getFullYear(), m = String(d.getMonth() + 1).padStart(2,'0'), day = String(d.getDate()).padStart(2,'0')
          return `${y}-${m}-${day}`
        }
        return d
      },
      fmtMoney(v) {
        if (v === null || v === undefined) return '0'
        const n = parseFloat(v)
        if (isNaN(n)) return v
        return n.toFixed(0).replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,')
      },
      buildPayload() {
        const branch_id = (this.searchData.arr_branch || []).map(b => b.id)
        let start_date = '', end_date = ''
        if (Array.isArray(this.searchData.date_range) && this.searchData.date_range[0]) {
          start_date = this.fmtDate(this.searchData.date_range[0])
          end_date   = this.fmtDate(this.searchData.date_range[1])
        }
        let pay_start_date = '', pay_end_date = ''
        if (Array.isArray(this.searchData.pay_date_range) && this.searchData.pay_date_range[0]) {
          pay_start_date = this.fmtDate(this.searchData.pay_date_range[0])
          pay_end_date   = this.fmtDate(this.searchData.pay_date_range[1])
        }
        let salary_month = ''
        if (this.searchData.no_salary_month) {
          salary_month = 'none'
        } else if (this.searchData.salary_month) {
          salary_month = this.searchData.salary_month
        }
        return {
          branch_id,
          team_id:   this.searchData.team_obj ? this.searchData.team_obj.id : 0,
          ec_id:     this.searchData.ec_obj   ? this.searchData.ec_obj.id   : 0,
          register_status: this.searchData.register_status_obj ? this.searchData.register_status_obj.id : -1,
          completion_status: this.searchData.completion_status_obj ? this.searchData.completion_status_obj.id : -1,
          keyword:   this.searchData.keyword  || '',
          start_date, end_date,
          pay_start_date, pay_end_date,
          salary_month,
          pagination: this.pagination,
        }
      },
      getData() {
        const ids = []
        if (this.searchData.arr_branch && this.searchData.arr_branch.length) {
          this.searchData.arr_branch.forEach(i => ids.push(i.id))
        }
        this.searchData.branch_id = ids
        this.$vs.loading()
        axios.p('/api/lms/reports/30', this.buildPayload())
          .then(res => {
            this.$vs.loading.close()
            this.datas   = res.data.list    || []
            this.pagination = res.data.paging || this.pagination
            this.summary = res.data.summary || null
            setTimeout(() => { this.pagination.init = 1 }, 500)
          })
          .catch(e => { console.error(e); this.$vs.loading.close() })
      },
      exportExcel() {
        const p = this.buildPayload()
        const keys = [], values = []
        if (p.branch_id && p.branch_id.length)  { keys.push('branch_id');  values.push(p.branch_id.join('-')) }
        if (p.team_id && p.team_id !== 0 && p.team_id !== '0')  { keys.push('team_id');  values.push(p.team_id) }
        if (p.ec_id    > 0)  { keys.push('ec_id');    values.push(p.ec_id) }
        if (p.register_status !== -1) { keys.push('register_status'); values.push(p.register_status) }
        if (p.completion_status !== -1) { keys.push('completion_status'); values.push(p.completion_status) }
        if (p.keyword)       { keys.push('keyword');  values.push(encodeURIComponent(p.keyword)) }
        if (p.start_date)     { keys.push('start_date'); values.push(p.start_date) }
        if (p.end_date)       { keys.push('end_date');   values.push(p.end_date) }
        if (p.pay_start_date) { keys.push('pay_start_date'); values.push(p.pay_start_date) }
        if (p.pay_end_date)   { keys.push('pay_end_date');   values.push(p.pay_end_date) }
        if (p.salary_month)   { keys.push('salary_month');   values.push(p.salary_month) }
        if (keys.length === 0) { keys.push('k'); values.push('v') }
        window.open(`/api/lms/exports/report30/${keys.join(',')}/${values.join(',')}?token=${localStorage.getItem('accessToken')}`, '_blank')
      },
    },
  }
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
#page-report-30 { font-family: 'Inter', sans-serif; }

.rpt-card { border-radius:12px !important; box-shadow:0 2px 16px rgba(0,0,0,.06) !important; }
.rpt-filter-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(230px,1fr)); gap:16px; }
.rpt-label { display:block; font-size:.75rem; font-weight:600; color:#6b7280; text-transform:uppercase; letter-spacing:.05em; margin-bottom:6px; }
.rpt-actions { display:flex; gap:10px; flex-wrap:wrap; align-items:center; }
.rpt-btn { border-radius:8px !important; }

/* Table */
.rpt-table-wrap { overflow-x:auto; max-height:75vh; overflow-y:auto; border-radius:10px; border:1px solid #e5e7eb; }
.rpt-table { width:100%; border-collapse:collapse; font-size:15px; }
.rpt-table thead tr { background:linear-gradient(135deg,#4f46e5 0%,#7c3aed 100%); }
.rpt-table thead th { color:white; font-weight:600; padding:11px 10px; white-space:nowrap; border:1px solid rgba(255,255,255,0.2); text-align:left;  font-size:15px; position:sticky; top:0; z-index:2;  background:linear-gradient(135deg,#4f46e5 0%,#7c3aed 100%); }
.rpt-table thead th.text-right  { text-align:right; }
.rpt-table thead th.text-center { text-align:center; }

.rpt-row { border-bottom:1px solid #f3f4f6; transition:background .15s; }
.rpt-row:hover { background:#f8f7ff; }
.rpt-row td { padding:12px 10px; vertical-align:middle; border:1px solid #e5e7eb; white-space:nowrap; }

.student-name { font-weight:600; }
.text-center { text-align:center; }
.text-right  { text-align:right; }
.py-8 { padding:32px 0; }

.money-cell  { font-weight:600; color:#374151; }
.num-cell    { font-weight:600; color:#374151; }

/* Dòng Team đào tạo (hưởng 50% hoa hồng các HĐ có Team ĐT) */
.row-training-team td { background:#ecfdf5; color:#065f46; }

.multiselect { z-index:999; }
</style>
