import axios from '../../../http/axios.js'
import moment from 'moment'

/**
 * Ngày kết thúc dự kiến ở form thêm/sửa HĐ: tự tính lại (gọi API) khi đổi ngày dự kiến học,
 * tổng số buổi, lịch học đăng ký, cơ sở hoặc khoá học.
 * Component dùng mixin phải có `this.contract` (start_date, total_session, registered_schedule, branch_id, product_id)
 * và có thể khai báo `endDateContractId()` (form sửa).
 */
export default {
  data() {
    return {
      endEstimate: { date: '', basis: '', message: '', loading: false },
    }
  },
  computed: {
    endEstimateKey() {
      const c = this.contract || {}
      const start = c.start_date ? moment(c.start_date).format('YYYY-MM-DD') : ''
      const sched = Array.isArray(c.registered_schedule) ? c.registered_schedule.join(',') : (c.registered_schedule || '')
      return [start, Number(c.total_session || 0), sched, c.branch_id || '', c.product_id || ''].join('|')
    },
    endEstimateText() {
      if (!this.endEstimate.date) return ''
      return moment(this.endEstimate.date).format('DD/MM/YYYY')
    },
  },
  watch: {
    endEstimateKey() {
      clearTimeout(this._endEstimateTimer)
      this._endEstimateTimer = setTimeout(() => this.loadEndEstimate(), 400)
    },
  },
  beforeDestroy() {
    clearTimeout(this._endEstimateTimer)
  },
  methods: {
    loadEndEstimate() {
      const c = this.contract || {}
      const contractId = typeof this.endDateContractId === 'function' ? this.endDateContractId() : 0
      const seq = (this._endEstimateSeq || 0) + 1
      this._endEstimateSeq = seq
      this.endEstimate.loading = true
      axios.p('/api/lms/contracts/estimate-end-date', {
        contract_id: contractId || 0,
        start_date: c.start_date ? moment(c.start_date).format('YYYY-MM-DD') : '',
        total_session: Number(c.total_session || 0),
        registered_schedule: Array.isArray(c.registered_schedule) ? c.registered_schedule.join(',') : (c.registered_schedule || ''),
        branch_id: c.branch_id || 0,
        product_id: c.product_id || 0,
      }).then(res => {
        if (seq !== this._endEstimateSeq) return
        const d = (res.data && res.data.data) || {}
        this.endEstimate = { date: d.end_date || '', basis: d.basis || '', message: (res.data && res.data.message) || '', loading: false }
      }).catch(() => {
        if (seq === this._endEstimateSeq) this.endEstimate = { date: '', basis: '', message: '', loading: false }
      })
    },
  },
}
