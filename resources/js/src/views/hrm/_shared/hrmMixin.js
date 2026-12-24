import axios from '@/http/axios.js'
import '@/views/lms/evaluations/_shared/eval-ui.css'
import { avatarStyle, fmtDate, initials, todayISO } from '@/views/lms/evaluations/_shared/helpers'

// Dùng chung cho các màn HRM: danh mục + quyền (this.hrm), thông báo, hỏi xác nhận, tải tệp
export default {
  data() {
    return {
      hrm: {
        loaded: false,
        ready: true,
        can: { view: false, manage: false, salary: false, all_branches: false },
        branches: [], departments: [], titles: [],
        employee_types: [], work_statuses: [], genders: [], contract_types: [], doc_types: [],
        sign_statuses: [], contract_templates: [], salary_fields: []
      }
    }
  },
  computed: {
    hrmBlocked() {
      if (!this.hrm.loaded) return ''
      if (!this.hrm.can.view) return 'Bạn không có quyền xem hồ sơ nhân sự'
      return this.hrm.ready ? '' : 'Module HRM chưa được khởi tạo dữ liệu, vui lòng liên hệ quản trị viên'
    }
  },
  methods: {
    initials, avatarStyle, fmtDate, todayISO,
    loadHrm() {
      return axios.g('/api/hrm/init').then(res => {
        this.hrm = { ...this.hrm, ...res.data.data, loaded: true }
        return !this.hrmBlocked
      })
    },
    // Danh mục đang dùng + mục hiện tại của hồ sơ (dù đã ngừng)
    activeOptions(items, currentId) {
      return items.filter(x => x.status == 1 || x.id == currentId)
    },
    labelOf(list, id) {
      const f = this.hrm[list].find(x => x.id == id)
      return f ? f.name : '—'
    },
    money(v) {
      return v === null || v === undefined || v === '' ? '—' : Number(v).toLocaleString('en-US') + 'đ'
    },
    notify(res) {
      const d = (res && res.data) || {}
      const ok = d.status == 1
      this.$vs.notify({ title: ok ? 'Thành công' : 'Không thực hiện được', text: d.message || '', color: ok ? 'success' : 'danger' })
      return ok
    },
    warn(text) {
      this.$vs.notify({ title: 'Thiếu thông tin', text, color: 'danger' })
    },
    confirm(title, text, accept, acceptText = 'Xoá') {
      this.$vs.dialog({ type: 'confirm', color: 'danger', title, text, acceptText, cancelText: 'Hủy', accept })
    },
    contractState(c) {
      if (c.status != 1) return { text: c.sign_status === 'signed' ? 'Đã chấm dứt' : 'Đã huỷ', cls: 'ev-badge--gray' }
      if (c.sign_status === 'draft') return { text: 'Nháp', cls: 'ev-badge--info' }
      if (c.sign_status === 'waiting') return { text: 'Chờ ký', cls: 'ev-badge--warning' }
      if (!c.end_date) return { text: 'Hiệu lực', cls: 'ev-badge--success' }
      const days = Math.round((new Date(c.end_date) - new Date(todayISO())) / 86400000)
      if (days < 0) return { text: `Hết hạn ${-days} ngày`, cls: 'ev-badge--gray' }
      if (days <= 30) return { text: days ? `Còn ${days} ngày` : 'Hết hạn hôm nay', cls: 'ev-badge--warning' }
      return { text: 'Hiệu lực', cls: 'ev-badge--success' }
    },
    // Hợp đồng in được: có mẫu (trừ CTV) và chưa ký, hoặc đã ký từ bản in của phần mềm
    canPrint(c) {
      return this.hrm.can.salary && c.contract_type !== 'collaborator' && (c.sign_status !== 'signed' || !!c.printed_at)
    },
    openPrint(id) {
      window.open(`/pages/print/hrm-contract/${id}`, '_blank')
    },
    // Tệp nằm ngoài public nên phải tải kèm token
    async downloadFile(doc) {
      try {
        const res = await fetch(`/api/hrm/documents/download/${doc.id}`, {
          headers: { Authorization: `Bearer ${localStorage.getItem('accessToken')}` }
        })
        const isJson = (res.headers.get('content-type') || '').indexOf('application/json') !== -1
        if (!res.ok || isJson) {
          const body = isJson ? await res.json() : {}
          throw new Error(body.message || 'Không tải được tệp')
        }
        const url = URL.createObjectURL(await res.blob())
        const a = document.createElement('a')
        a.href = url
        a.download = doc.file_name
        document.body.appendChild(a)
        a.click()
        a.remove()
        setTimeout(() => URL.revokeObjectURL(url), 10000)
      } catch (e) {
        this.$vs.notify({ title: 'Lỗi', text: e.message, color: 'danger' })
      }
    }
  }
}
