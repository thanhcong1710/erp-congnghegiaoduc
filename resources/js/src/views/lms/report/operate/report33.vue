<template>
  <div id="page-report-33">
    <vx-card no-shadow class="rpt-card">
      <div class="mb-6 flex items-center justify-between flex-wrap gap-3">
        <div class="flex items-center">
          <div class="mr-3 flex items-center justify-center p-3 rounded-lg" style="background:rgba(79, 70, 229, 0.1); color:#4f46e5;">
            <i class="fas fa-chalkboard-teacher text-xl"></i>
          </div>
          <div>
            <h3 class="text-lg font-bold uppercase" style="color:#4f46e5; margin:0;">
              BÁO CÁO (KT) TỔNG HỢP LỚP KHAI GIẢNG THÀNH CÔNG
            </h3>
            <p class="text-xs text-grey mt-1 mb-0">
              Thống kê số lượng lớp khai giảng thành công theo từng tháng trong khoảng thời gian cần xem
            </p>
          </div>
        </div>
        <vs-button color="primary" type="border" class="rpt-btn" @click="goDetail(null)">
          <i class="fas fa-list-ul mr-1"></i> Xem danh sách chi tiết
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
          <label class="rpt-label">Thời gian khai giảng (từ — đến)</label>
          <date-picker v-model="searchData.dateRange" type="date" range :clearable="true"
            format="YYYY-MM-DD" style="width:100%" :lang="dpLang" placeholder="Từ ngày — Đến ngày" />
        </div>
        <div>
          <label class="rpt-label">Khóa học</label>
          <multiselect v-model="searchData.product_obj" :options="product_list" label="name" track-by="id"
            placeholder="Tất cả khóa học" :searchable="true" selectedLabel="" selectLabel="" deselectLabel="">
            <span slot="noResult">Không tìm thấy</span>
          </multiselect>
        </div>
        <div>
          <label class="rpt-label">Hình thức</label>
          <multiselect v-model="searchData.online_obj" :options="online_options" label="name" track-by="id"
            placeholder="Tất cả" :searchable="false" selectedLabel="" selectLabel="" deselectLabel="" />
        </div>
        <div>
          <label class="rpt-label">Điều kiện khai giảng</label>
          <multiselect v-model="searchData.opened_obj" :options="opened_options" label="name" track-by="id"
            :allow-empty="false" :searchable="false" selectedLabel="" selectLabel="" deselectLabel="" />
        </div>
      </div>

      <div class="rpt-actions mb-5">
        <vs-button class="rpt-btn" @click="getData"><i class="fa fa-search"></i> Tìm kiếm</vs-button>
        <vs-button color="dark" type="border" class="rpt-btn" @click="reset"><i class="fas fa-undo-alt"></i> Hủy</vs-button>
        <vs-button color="success" class="rpt-btn" @click="exportExcel"><i class="fa fa-file-excel"></i> Xuất Excel</vs-button>
      </div>

      <!-- Summary pills -->
      <div class="rpt-summary mb-5" v-if="summary">
        <div class="rpt-pill rpt-pill--indigo">
          <span class="rpt-pill__label">Tổng lớp khai giảng</span>
          <span class="rpt-pill__value">{{ fmtNum(summary.total_classes) }} lớp</span>
        </div>
        <div class="rpt-pill rpt-pill--green">
          <span class="rpt-pill__label">Lớp Online</span>
          <span class="rpt-pill__value">{{ fmtNum(summary.online_classes) }} lớp</span>
        </div>
        <div class="rpt-pill rpt-pill--orange">
          <span class="rpt-pill__label">Lớp Offline</span>
          <span class="rpt-pill__value">{{ fmtNum(summary.offline_classes) }} lớp</span>
        </div>
        <div class="rpt-pill rpt-pill--violet">
          <span class="rpt-pill__label">Tổng sĩ số học viên</span>
          <span class="rpt-pill__value">{{ fmtNum(summary.total_students) }} HV</span>
        </div>
      </div>

      <!-- Table -->
      <div class="rpt-table-wrap">
        <table class="rpt-table">
          <thead>
            <tr>
              <th style="width:55px" class="text-center">STT</th>
              <th style="width:150px" class="text-center">Tháng khai giảng</th>
              <th style="width:180px" class="text-center">Tổng số lớp khai giảng</th>
              <th style="width:140px" class="text-center">Lớp Online</th>
              <th style="width:140px" class="text-center">Lớp Offline</th>
              <th style="width:170px" class="text-center">Tổng sĩ số học viên</th>
              <th style="width:140px" class="text-center">Chi tiết</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(row, idx) in rows" :key="row.month || idx" class="rpt-row">
              <td class="text-center">{{ idx + 1 }}</td>
              <td class="text-center font-medium">{{ row.month_label }}</td>
              <td class="text-center"><span class="badge-count">{{ fmtNum(row.total_classes) }}</span></td>
              <td class="text-center"><span class="badge-online">{{ fmtNum(row.online_classes) }}</span></td>
              <td class="text-center"><span class="badge-offline">{{ fmtNum(row.offline_classes) }}</span></td>
              <td class="text-center font-medium">{{ fmtNum(row.total_students) }}</td>
              <td class="text-center">
                <vs-button size="small" color="primary" type="flat" @click="goDetail(row)">
                  <i class="fas fa-eye mr-1"></i> Xem DS
                </vs-button>
              </td>
            </tr>
            <tr class="rpt-total" v-if="rows.length > 0 && summary">
              <td colspan="2" class="text-right">TỔNG CỘNG ({{ summary.total_months }} THÁNG)</td>
              <td class="text-center">{{ fmtNum(summary.total_classes) }}</td>
              <td class="text-center">{{ fmtNum(summary.online_classes) }}</td>
              <td class="text-center">{{ fmtNum(summary.offline_classes) }}</td>
              <td class="text-center">{{ fmtNum(summary.total_students) }}</td>
              <td class="text-center">
                <vs-button size="small" color="primary" type="border" @click="goDetail(null)">
                  Tất cả
                </vs-button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="rpt-empty" v-if="rows.length === 0 && !loading">
        <i class="fas fa-inbox"></i><p>Không có dữ liệu</p>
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
      const now = new Date()
      const year = now.getFullYear()
      const openedOptions = [
        { id: 1, name: 'Khai giảng thành công (≤ hôm nay & có HV)' },
        { id: 0, name: 'Tất cả lớp hoạt động trong khoảng ngày' },
      ]
      return {
        branch_list: [],
        product_list: [],
        online_options: [
          { id: 1, name: 'Online' },
          { id: 0, name: 'Offline' },
        ],
        opened_options: openedOptions,
        rows: [],
        summary: null,
        loading: false,
        searchData: {
          arr_branch: [],
          product_obj: null,
          online_obj: null,
          opened_obj: openedOptions[0],
          dateRange: [new Date(year, 6, 1), new Date(year, 11, 31)],
        },
        dpLang: {
          days: ['CN','T2','T3','T4','T5','T6','T7'],
          months: ['Tháng 1','Tháng 2','Tháng 3','Tháng 4','Tháng 5','Tháng 6','Tháng 7','Tháng 8','Tháng 9','Tháng 10','Tháng 11','Tháng 12'],
        },
      }
    },
    created() {
      axios.g('/api/system/branches-has-user').then(r => { this.branch_list = r.data || [] })
      axios.g('/api/system/products').then(r => { this.product_list = r.data || [] })
      this.getData()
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
      reset() {
        const year = new Date().getFullYear()
        this.searchData = {
          arr_branch: [],
          product_obj: null,
          online_obj: null,
          opened_obj: this.opened_options[0],
          dateRange: [new Date(year, 6, 1), new Date(year, 11, 31)],
        }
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
          product_id: this.searchData.product_obj ? this.searchData.product_obj.id : 0,
          is_online: this.searchData.online_obj ? this.searchData.online_obj.id : '',
          only_opened: this.searchData.opened_obj ? this.searchData.opened_obj.id : 1,
        }
      },
      getData() {
        this.loading = true
        this.$vs.loading()
        axios.p('/api/lms/reports/33', this.buildPayload())
          .then(res => {
            this.$vs.loading.close()
            this.loading = false
            this.rows = res.data.list || []
            this.summary = res.data.summary || null
          })
          .catch(e => {
            console.error(e)
            this.$vs.loading.close()
            this.loading = false
          })
      },
      goDetail(row) {
        const p = this.buildPayload()
        const query = { only_opened: p.only_opened }
        if (row && row.month_start && row.month_end) {
          query.start_date = row.month_start
          query.end_date = row.month_end
        } else {
          if (p.start_date) query.start_date = p.start_date
          if (p.end_date) query.end_date = p.end_date
        }
        if (p.branch_id.length) query.branch_id = p.branch_id.join('-')
        if (p.product_id) query.product_id = p.product_id
        if (p.is_online !== '') query.is_online = p.is_online
        this.$router.push({ path: '/lms/reports/operate/report-34', query })
      },
      exportExcel() {
        const p = this.buildPayload()
        const keys = [], values = []
        if (p.branch_id.length) { keys.push('branch_id'); values.push(p.branch_id.join('-')) }
        if (p.start_date) { keys.push('start_date'); values.push(p.start_date) }
        if (p.end_date) { keys.push('end_date'); values.push(p.end_date) }
        if (p.product_id) { keys.push('product_id'); values.push(p.product_id) }
        if (p.is_online !== '') { keys.push('is_online'); values.push(p.is_online) }
        keys.push('only_opened'); values.push(p.only_opened)
        window.open(`/api/lms/exports/report33/${keys.join(',')}/${values.join(',')}?token=${localStorage.getItem('accessToken')}`, '_blank')
      },
    },
  }
</script>

<style scoped>
#page-report-33 { font-family: 'Inter', sans-serif; }
.rpt-card { border-radius: 12px !important; box-shadow: 0 2px 16px rgba(0,0,0,.06) !important; }
.rpt-filter-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; }
.rpt-label { display: block; font-size: .75rem; font-weight: 600; color: #6b7280; text-transform: uppercase; letter-spacing: .05em; margin-bottom: 6px; }
.rpt-actions { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
.rpt-btn { border-radius: 8px !important; }
.rpt-summary { display: flex; gap: 12px; flex-wrap: wrap; }
.rpt-pill { padding: 12px 18px; border-radius: 10px; display: flex; flex-direction: column; gap: 4px; min-width: 155px; }
.rpt-pill__label { font-size: .7rem; font-weight: 600; text-transform: uppercase; opacity: .75; }
.rpt-pill__value { font-size: 1.05rem; font-weight: 700; }
.rpt-pill--indigo { background: #eef2ff; color: #4338ca; }
.rpt-pill--green  { background: #d1fae5; color: #065f46; }
.rpt-pill--orange { background: #fef3c7; color: #92400e; }
.rpt-pill--violet { background: #f5f3ff; color: #6d28d9; }
.rpt-table-wrap { overflow-x: auto; max-height: 75vh; overflow-y: auto; border-radius: 10px; border: 1px solid #e5e7eb; }
.rpt-table { width: 100%; border-collapse: collapse; font-size: 14px; }
.rpt-table thead th { color: white; font-weight: 600; padding: 11px 12px; white-space: nowrap; border: 1px solid rgba(255,255,255,0.2); position: sticky; top: 0; z-index: 2; background: linear-gradient(135deg,#4f46e5 0%,#7c3aed 100%); }
.rpt-row { border-bottom: 1px solid #f3f4f6; transition: background .15s; }
.rpt-row:hover { background: #f8f7ff; }
.rpt-row td { padding: 10px 12px; vertical-align: middle; border: 1px solid #e5e7eb; }
.font-medium { font-weight: 600; }
.badge-count { display: inline-block; background: #eef2ff; color: #4338ca; border-radius: 20px; padding: 3px 14px; font-weight: 700; }
.badge-online { display: inline-block; background: #d1fae5; color: #065f46; border-radius: 20px; padding: 3px 12px; font-weight: 600; }
.badge-offline { display: inline-block; background: #fef3c7; color: #92400e; border-radius: 20px; padding: 3px 12px; font-weight: 600; }
.rpt-total td { background: #eef2ff; font-weight: 700; padding: 11px 12px; border-top: 2px solid #4f46e5; color: #1e1b4b; }
.rpt-empty { text-align: center; padding: 60px 0; color: #9ca3af; }
.rpt-empty i { font-size: 3rem; margin-bottom: 12px; display: block; }
.multiselect { z-index: 999; }
</style>
