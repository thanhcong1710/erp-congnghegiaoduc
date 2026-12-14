<template>
  <div id="page-report-32">
    <vx-card no-shadow class="rpt-card">
      <div class="mb-6 flex items-center justify-between flex-wrap gap-3">
        <div class="flex items-center">
          <div class="mr-3 flex items-center justify-center p-3 rounded-lg" style="background:rgba(79, 70, 229, 0.1); color:#4f46e5;">
            <i class="fas fa-users text-xl"></i>
          </div>
          <div>
            <h3 class="text-lg font-bold uppercase" style="color:#4f46e5; margin:0;">
              BÁO CÁO (KT) CHI TIẾT HỌC SINH ĐĂNG KÝ NỘP ĐỦ PHÍ
            </h3>
            <p class="text-xs text-grey mt-1 mb-0">
              Danh sách từng học sinh duy nhất đã nộp đủ phí trong khoảng thời gian lọc (không trùng lặp)
            </p>
          </div>
        </div>
        <vs-button color="dark" type="border" class="rpt-btn" @click="$router.push('/lms/reports/operate/report-31')">
          <i class="fas fa-chart-bar mr-1"></i> Về báo cáo tổng hợp
        </vs-button>
      </div>

      <!-- Filters -->
      <div class="rpt-filter-grid mb-5">
        <div>
          <label class="rpt-label">Trung tâm</label>
          <multiselect v-model="searchData.arr_branch" :options="branch_list" label="name" track-by="id"
            placeholder="Tất cả trung tâm" :multiple="true" :close-on-select="false" :hide-selected="true"
            :searchable="true" selectedLabel="" selectLabel="" deselectLabel="">
            <span slot="noResult">Không tìm thấy</span>
          </multiselect>
        </div>
        <div>
          <label class="rpt-label">Thời gian nộp đủ phí (từ — đến)</label>
          <date-picker v-model="searchData.dateRange" type="date" range :clearable="true"
            format="YYYY-MM-DD" style="width:100%" :lang="dpLang" placeholder="Từ ngày — Đến ngày" />
        </div>
        <div>
          <label class="rpt-label">Tìm kiếm học sinh</label>
          <vs-input v-model="searchData.keyword" placeholder="Mã HV / Họ tên / SĐT" class="w-full" @keyup.enter="onSearch" />
        </div>
      </div>

      <div class="rpt-actions mb-5">
        <vs-button class="rpt-btn" @click="onSearch"><i class="fa fa-search"></i> Tìm kiếm</vs-button>
        <vs-button color="dark" type="border" class="rpt-btn" @click="reset"><i class="fas fa-undo-alt"></i> Hủy</vs-button>
        <vs-button color="success" class="rpt-btn" @click="exportExcel"><i class="fa fa-file-excel"></i> Xuất Excel</vs-button>
        <span class="rpt-badge-count">{{ pagination.total }} học sinh</span>
      </div>

      <!-- Summary pills -->
      <div class="rpt-summary mb-5" v-if="summary">
        <div class="rpt-pill rpt-pill--indigo">
          <span class="rpt-pill__label">Tổng HS duy nhất</span>
          <span class="rpt-pill__value">{{ fmtNum(summary.unique_students) }}</span>
        </div>
        <div class="rpt-pill rpt-pill--violet">
          <span class="rpt-pill__label">Tổng lần ĐK (đơn)</span>
          <span class="rpt-pill__value">{{ fmtNum(summary.total_agreements) }}</span>
        </div>
        <div class="rpt-pill rpt-pill--orange">
          <span class="rpt-pill__label">Tổng khóa (sau tách)</span>
          <span class="rpt-pill__value">{{ fmtNum(summary.total_contracts) }}</span>
        </div>
        <div class="rpt-pill rpt-pill--green">
          <span class="rpt-pill__label">Tổng học phí đã nộp</span>
          <span class="rpt-pill__value">{{ fmtMoney(summary.total_charged) }} đ</span>
        </div>
      </div>

      <!-- Table -->
      <div class="rpt-table-wrap">
        <table class="rpt-table">
          <thead>
            <tr>
              <th style="width:45px" class="text-center">STT</th>
              <th style="width:100px">Mã HV</th>
              <th style="min-width:160px">Họ tên / SĐT</th>
              <th style="min-width:130px">Trung tâm</th>
              <th style="width:90px" class="text-center">Số lần ĐK</th>
              <th style="width:95px" class="text-center">Số khóa</th>
              <th style="min-width:220px">Các gói / khóa đã ĐK</th>
              <th style="width:135px" class="text-right">Tổng HP đã nộp</th>
              <th style="width:115px" class="text-center">Nộp đủ đầu tiên</th>
              <th style="width:115px" class="text-center">Nộp đủ gần nhất</th>
              <th style="min-width:130px">Team KD / Sale</th>
            </tr>
          </thead>
          <tbody>
            <tr class="rpt-row" v-for="(row, idx) in datas" :key="row.student_id || idx">
              <td class="text-center">{{ idx + 1 + (pagination.cpage - 1) * pagination.limit }}</td>
              <td class="lms-code">{{ row.lms_code || '—' }}</td>
              <td>
                <div class="student-name">{{ row.student_name }}</div>
                <div class="student-phone">{{ row.phone }}</div>
              </td>
              <td>{{ row.branch_name || '—' }}</td>
              <td class="text-center"><span class="badge-count">{{ row.agreement_count }}</span></td>
              <td class="text-center">{{ row.contract_count }}</td>
              <td>{{ row.courses || '—' }}</td>
              <td class="text-right money-green">{{ fmtMoney(row.total_charged) }}</td>
              <td class="text-center">{{ row.first_full_fee_date || '—' }}</td>
              <td class="text-center">{{ row.last_full_fee_date || '—' }}</td>
              <td>
                <div class="font-medium">{{ row.team_names || '—' }}</div>
                <div class="text-xs text-grey">{{ row.ec_names || '' }}</div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="rpt-empty" v-if="datas.length === 0 && !loading">
        <i class="fas fa-inbox"></i><p>Không có dữ liệu</p>
      </div>

      <!-- Pagination -->
      <div class="vx-row mt-4 items-center" v-if="pagination.total > 0">
        <div class="vx-col w-full flex justify-between items-center flex-wrap gap-2">
          <div class="flex items-center gap-2">
            <span class="text-sm">Hiển thị:</span>
            <select v-model="pagination.limit" @change="changePageLimit(pagination.limit)" class="border rounded px-2 py-1 text-sm">
              <option v-for="l in limitSource" :key="l" :value="l">{{ l }}</option>
            </select>
          </div>
          <vs-pagination v-if="pagination.last_page > 1" :total="pagination.last_page" v-model="pagination.cpage" @input="changePage" />
        </div>
      </div>
    </vx-card>
  </div>
</template>

<script>
  import axios from '../../../../http/axios.js'
  import Multiselect from 'vue-multiselect'
  import DatePicker from 'vue2-datepicker'

  export default {
    components: { Multiselect, DatePicker },
    data() {
      return {
        branch_list: [],
        datas: [],
        summary: null,
        loading: false,
        limitSource: [20, 50, 100, 200],
        pagination: { cpage: 1, total: 0, limit: 20, last_page: 1, init: 0 },
        searchData: {
          arr_branch: [],
          branch_id: [],
          dateRange: '',
          keyword: '',
        },
        dpLang: {
          days: ['CN','T2','T3','T4','T5','T6','T7'],
          months: ['Tháng 1','Tháng 2','Tháng 3','Tháng 4','Tháng 5','Tháng 6','Tháng 7','Tháng 8','Tháng 9','Tháng 10','Tháng 11','Tháng 12'],
        },
      }
    },
    created() {
      const q = this.$route.query || {}
      if (q.start_date && q.end_date) {
        this.searchData.dateRange = [new Date(q.start_date), new Date(q.end_date)]
      } else {
        const now = new Date()
        this.searchData.dateRange = [new Date(now.getFullYear(), 0, 1), now]
      }
      axios.g('/api/system/branches-has-user').then(r => {
        this.branch_list = r.data || []
        if (q.branch_id) {
          const ids = String(q.branch_id).split('-').map(Number)
          this.searchData.arr_branch = this.branch_list.filter(b => ids.includes(Number(b.id)))
        }
        this.getData()
      })
    },
    methods: {
      fmtDate(d) {
        if (!d) return ''
        if (d instanceof Date) {
          const y = d.getFullYear(), m = String(d.getMonth() + 1).padStart(2, '0'), day = String(d.getDate()).padStart(2, '0')
          return `${y}-${m}-${day}`
        }
        return d
      },
      fmtNum(v) {
        if (!v) return '0'
        return Number(v).toFixed(0).replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,')
      },
      fmtMoney(v) {
        if (!v) return '0'
        return Number(v).toFixed(0).replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,')
      },
      onSearch() {
        this.pagination.cpage = 1
        this.getData()
      },
      reset() {
        const now = new Date()
        this.searchData = { arr_branch: [], branch_id: [], dateRange: [new Date(now.getFullYear(), 0, 1), now], keyword: '' }
        this.pagination.cpage = 1
        this.getData()
      },
      buildPayload() {
        const branch_id = (this.searchData.arr_branch || []).map(b => b.id)
        let start_date = '', end_date = ''
        if (Array.isArray(this.searchData.dateRange) && this.searchData.dateRange[0]) {
          start_date = this.fmtDate(this.searchData.dateRange[0])
          end_date = this.fmtDate(this.searchData.dateRange[1] || this.searchData.dateRange[0])
        }
        return {
          branch_id,
          start_date,
          end_date,
          keyword: this.searchData.keyword || '',
          pagination: this.pagination,
        }
      },
      getData() {
        this.loading = true
        this.$vs.loading()
        axios.p('/api/lms/reports/32', this.buildPayload())
          .then(res => {
            this.$vs.loading.close()
            this.loading = false
            this.datas = res.data.list || []
            if (res.data.paging) {
              this.pagination = Object.assign({}, this.pagination, res.data.paging)
            }
            this.summary = res.data.summary || null
            setTimeout(() => { this.pagination.init = 1 }, 300)
          })
          .catch(e => {
            console.error(e)
            this.$vs.loading.close()
            this.loading = false
          })
      },
      changePage() { if (this.pagination.init) this.getData() },
      changePageLimit(limit) { this.pagination.cpage = 1; this.pagination.limit = limit; this.getData() },
      exportExcel() {
        const p = this.buildPayload()
        const keys = [], values = []
        if (p.branch_id.length) { keys.push('branch_id'); values.push(p.branch_id.join('-')) }
        if (p.start_date) { keys.push('start_date'); values.push(p.start_date) }
        if (p.end_date) { keys.push('end_date'); values.push(p.end_date) }
        if (p.keyword) { keys.push('keyword'); values.push(encodeURIComponent(p.keyword)) }
        if (!keys.length) { keys.push('k'); values.push('v') }
        window.open(`/api/lms/exports/report32/${keys.join(',')}/${values.join(',')}?token=${localStorage.getItem('accessToken')}`, '_blank')
      },
    },
  }
</script>

<style scoped>
#page-report-32 { font-family: 'Inter', sans-serif; }
.rpt-card { border-radius: 12px !important; box-shadow: 0 2px 16px rgba(0,0,0,.06) !important; }
.rpt-filter-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; }
.rpt-label { display: block; font-size: .75rem; font-weight: 600; color: #6b7280; text-transform: uppercase; letter-spacing: .05em; margin-bottom: 6px; }
.rpt-actions { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
.rpt-btn { border-radius: 8px !important; }
.rpt-badge-count { margin-left: auto; background: #eef2ff; color: #4338ca; padding: 5px 12px; border-radius: 20px; font-weight: 600; font-size: 13px; }
.rpt-summary { display: flex; gap: 12px; flex-wrap: wrap; }
.rpt-pill { padding: 12px 18px; border-radius: 10px; display: flex; flex-direction: column; gap: 4px; min-width: 155px; }
.rpt-pill__label { font-size: .7rem; font-weight: 600; text-transform: uppercase; opacity: .75; }
.rpt-pill__value { font-size: 1.05rem; font-weight: 700; }
.rpt-pill--indigo { background: #eef2ff; color: #4338ca; }
.rpt-pill--green  { background: #d1fae5; color: #065f46; }
.rpt-pill--orange { background: #fef3c7; color: #92400e; }
.rpt-pill--violet { background: #f5f3ff; color: #6d28d9; }
.rpt-table-wrap { overflow-x: auto; max-height: 70vh; overflow-y: auto; border-radius: 10px; border: 1px solid #e5e7eb; }
.rpt-table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
.rpt-table thead th { color: white; font-weight: 600; padding: 11px 10px; white-space: nowrap; border: 1px solid rgba(255,255,255,0.2); position: sticky; top: 0; z-index: 2; background: linear-gradient(135deg,#4f46e5 0%,#7c3aed 100%); }
.rpt-row { border-bottom: 1px solid #f3f4f6; transition: background .15s; }
.rpt-row:hover { background: #f8f7ff; }
.rpt-row td { padding: 9px 10px; vertical-align: middle; border: 1px solid #e5e7eb; }
.lms-code { font-weight: 700; color: #4338ca; }
.student-name { font-weight: 600; color: #111827; }
.student-phone { font-size: 12px; color: #6b7280; }
.money-green { font-weight: 700; color: #059669; }
.badge-count { display: inline-block; background: #eef2ff; color: #4338ca; border-radius: 20px; padding: 2px 10px; font-weight: 700; }
.rpt-empty { text-align: center; padding: 60px 0; color: #9ca3af; }
.rpt-empty i { font-size: 3rem; margin-bottom: 12px; display: block; }
.multiselect { z-index: 999; }
</style>
