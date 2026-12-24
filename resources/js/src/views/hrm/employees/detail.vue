<template>
  <div id="hrm-employee-detail" class="ev-page">
    <div v-if="hrmBlocked || error" class="ev-card ev-state">
      <i class="feather icon-lock"></i>{{ hrmBlocked || error }}
      <div style="margin-top: 14px;"><button class="ev-btn ev-btn--ghost" @click="$router.push('/hrm/employees')">Về danh sách</button></div>
    </div>
    <div v-else-if="loading" class="ev-card ev-state"><div class="ev-spinner"></div>Đang tải hồ sơ...</div>
    <div v-else class="ev-card">
      <div class="ev-hero">
        <div class="ev-hero__main">
          <span class="ev-avatar hrm-avatar" :style="avatarStyle(form.full_name)">{{ initials(form.full_name) }}</span>
          <div>
            <h4 class="ev-hero__title">{{ isNew ? 'Thêm nhân sự' : saved.full_name }}</h4>
            <p v-if="!isNew" class="ev-hero__sub">
              {{ saved.employee_code }} · {{ labelOf('titles', saved.job_title_id) }} · {{ saved.branch_id ? labelOf('branches', saved.branch_id) : 'Khối văn phòng' }} · {{ labelOf('work_statuses', saved.work_status) }}
            </p>
          </div>
        </div>
        <div class="ev-hero__actions">
          <button class="ev-btn ev-btn--ghost" @click="$router.push('/hrm/employees')"><i class="feather icon-arrow-left"></i> Danh sách</button>
          <button v-if="isNew" class="ev-btn ev-btn--success" :disabled="saving" @click="save(true)"><i class="feather icon-file-text"></i> Lưu &amp; tạo hợp đồng</button>
          <button v-if="hrm.can.manage && tab === 'info'" class="ev-btn ev-btn--primary" :disabled="saving" @click="save(false)"><i class="feather icon-check"></i> Lưu hồ sơ</button>
        </div>
      </div>

      <div v-if="!isNew" class="hrm-tabs">
        <div class="ev-tabs">
          <button v-for="t in tabs" :key="t.id" class="ev-tab" :class="{ 'is-active': tab === t.id }" @click="tab = t.id">
            {{ t.name }}<span v-if="t.count !== undefined" class="ev-tab__count">{{ t.count }}</span>
          </button>
        </div>
      </div>

      <!-- THÔNG TIN -->
      <fieldset v-show="tab === 'info'" class="hrm-body" :disabled="!hrm.can.manage">
        <section v-for="s in sections" :key="s.title">
          <h5 class="hrm-sec">{{ s.title }}</h5>
          <div class="hrm-form">
            <div v-for="f in s.fields" :key="f.key" :class="{ 'is-wide': f.wide }">
              <label class="ev-field__label">{{ f.label }} <span v-if="f.req" class="ev-req">*</span></label>
              <select v-if="f.options" v-model="form[f.key]" class="ev-input" @change="onSelect(f.key)">
                <option v-if="f.empty !== undefined" value="">{{ f.empty }}</option>
                <option v-for="o in f.options" :key="o.id" :value="o.id">{{ o.name }}</option>
              </select>
              <MoneyInput v-else-if="f.money" v-model="form[f.key]" class="ev-input" placeholder="0" />
              <input v-else v-model.trim="form[f.key]" :type="f.type || 'text'" class="ev-input" :placeholder="f.ph" />
            </div>
          </div>
        </section>
      </fieldset>

      <!-- HỢP ĐỒNG -->
      <div v-if="tab === 'contracts'" class="hrm-body">
        <div v-if="hrm.can.manage" class="hrm-bar">
          <button class="ev-btn ev-btn--primary" @click="$refs.contract.open(id)"><i class="feather icon-plus"></i> Thêm hợp đồng</button>
        </div>
        <div class="ev-table-wrap">
          <table class="ev-table">
            <thead><tr><th>Số hợp đồng</th><th>Loại</th><th>Thời hạn</th><th v-if="hrm.can.salary" class="is-right">Lương</th><th class="is-center">Trạng thái</th><th v-if="hrm.can.salary">Bản đã ký</th><th v-if="hrm.can.manage || hrm.can.salary" class="is-center">Thao tác</th></tr></thead>
            <tbody>
              <tr v-if="!contracts.length"><td colspan="7" class="ev-state">Chưa có hợp đồng lao động</td></tr>
              <tr v-for="c in contracts" :key="c.id">
                <td><div class="ev-strong hrm-nowrap">{{ c.contract_number }}</div><div v-if="c.note" class="ev-person__meta">{{ c.note }}</div></td>
                <td>{{ labelOf('contract_types', c.contract_type) }}</td>
                <td class="hrm-nowrap">{{ fmtDate(c.start_date) }} → {{ c.end_date ? fmtDate(c.end_date) : 'Không thời hạn' }}</td>
                <td v-if="hrm.can.salary" class="is-right hrm-nowrap">{{ money(c.basic_salary) }}</td>
                <td class="is-center"><span class="ev-badge" :class="contractState(c).cls">{{ contractState(c).text }}</span></td>
                <td v-if="hrm.can.salary">
                  <div v-if="c.signed_date" class="ev-person__meta hrm-nowrap">Ký ngày {{ fmtDate(c.signed_date) }}</div>
                  <a v-for="d in documents.filter(x => x.contract_id == c.id)" :key="d.id" href="#" class="hrm-file" @click.prevent="downloadFile(d)"><i class="feather icon-paperclip"></i> {{ d.file_name }}</a>
                </td>
                <td v-if="hrm.can.manage || hrm.can.salary" class="is-center">
                  <div class="ev-actions">
                    <button v-if="canPrint(c)" class="ev-act ev-act--info" title="Xem / in hợp đồng" @click="openPrint(c.id)"><i class="feather icon-printer"></i></button>
                    <button v-if="hrm.can.manage && hrm.can.salary && (c.status == 1 || c.sign_status === 'signed')" class="ev-act ev-act--success" title="Tải bản đã ký" @click="$refs.signed.open(c)"><i class="feather icon-upload"></i></button>
                    <button v-if="hrm.can.manage" class="ev-act ev-act--primary" title="Sửa" @click="$refs.contract.open(id, c.id)"><i class="feather icon-edit-2"></i></button>
                    <button v-if="hrm.can.manage" class="ev-act ev-act--danger" title="Xoá" @click="removeContract(c)"><i class="feather icon-trash-2"></i></button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- GIẤY TỜ -->
      <div v-if="tab === 'documents'" class="hrm-body">
        <h5 class="hrm-sec">Checklist hồ sơ giấy <span class="ev-badge no-dot" :class="missing ? 'ev-badge--warning' : 'ev-badge--success'">{{ missing ? `Thiếu ${missing}` : 'Đủ' }}</span></h5>
        <div class="hrm-docs">
          <label v-for="d in requiredDocs" :key="d.id" class="hrm-check">
            <input v-model="received" type="checkbox" :value="d.id" :disabled="!hrm.can.manage" @change="saveChecklist" /> {{ d.name }}
          </label>
        </div>
        <div class="hrm-bar">
          <h5 class="hrm-sec" style="margin: 0;">Tệp đính kèm</h5>
          <button v-if="hrm.can.manage" class="ev-btn ev-btn--primary" @click="openUpload('id_card')"><i class="feather icon-upload"></i> Tải tệp lên</button>
        </div>
        <div class="ev-table-wrap">
          <table class="ev-table">
            <thead><tr><th>Giấy tờ</th><th>Tệp</th><th>Hết hạn</th><th>Người tải</th><th class="is-center">Thao tác</th></tr></thead>
            <tbody>
              <tr v-if="!documents.length"><td colspan="5" class="ev-state">Chưa có tệp đính kèm</td></tr>
              <tr v-for="d in documents" :key="d.id">
                <td><div class="ev-strong">{{ d.title }}</div><div class="ev-person__meta">{{ labelOf('doc_types', d.document_type) }}</div></td>
                <td><a href="#" class="hrm-file" @click.prevent="downloadFile(d)"><i class="feather icon-paperclip"></i> {{ d.file_name }}</a></td>
                <td><span :class="{ 'hrm-danger': d.expiry_date && d.expiry_date < todayISO() }">{{ fmtDate(d.expiry_date) }}</span></td>
                <td><div>{{ d.creator_name }}</div><div class="ev-person__meta">{{ fmtDate(d.created_at) }}</div></td>
                <td class="is-center">
                  <div class="ev-actions">
                    <button class="ev-act ev-act--primary" title="Tải về" @click="downloadFile(d)"><i class="feather icon-download"></i></button>
                    <button v-if="hrm.can.manage" class="ev-act ev-act--danger" title="Xoá" @click="removeDocument(d)"><i class="feather icon-trash-2"></i></button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- LỊCH SỬ -->
      <div v-if="tab === 'history'" class="hrm-body">
        <div class="ev-table-wrap">
          <table class="ev-table">
            <thead><tr><th>Ngày hiệu lực</th><th>Nội dung</th><th>Thay đổi</th><th>Người thực hiện</th></tr></thead>
            <tbody>
              <tr v-if="!history.length"><td colspan="4" class="ev-state">Chưa có lịch sử</td></tr>
              <tr v-for="h in history" :key="h.id">
                <td>{{ fmtDate(h.effective_date) }}</td>
                <td class="ev-strong">{{ h.type_label }}</td>
                <td>
                  <span v-if="h.type !== 'create'">{{ h.from_value || '(trống)' }} → <strong>{{ h.to_value || '(trống)' }}</strong></span>
                  <div v-if="h.note" class="ev-person__meta">{{ h.note }}</div>
                </td>
                <td><div>{{ h.creator_name }}</div><div class="ev-person__meta">{{ fmtDate(h.created_at) }}</div></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <contract-modal ref="contract" :hrm="hrm" @saved="onContractSaved" />
    <signed-upload-modal ref="signed" @saved="load" />

    <vs-popup class="ev-modal ev-page" title="Tải giấy tờ lên" :active.sync="showUpload">
      <div class="ev-form-grid">
        <div>
          <label class="ev-field__label">Loại giấy tờ <span class="ev-req">*</span></label>
          <select v-model="upload.document_type" class="ev-input">
            <option v-for="d in uploadTypes" :key="d.id" :value="d.id">{{ d.name }}</option>
          </select>
        </div>
        <div>
          <label class="ev-field__label">Ngày hết hạn</label>
          <input v-model="upload.expiry_date" type="date" class="ev-input" />
        </div>
        <div class="is-full">
          <label class="ev-field__label">Tên giấy tờ</label>
          <input v-model.trim="upload.title" class="ev-input" placeholder="Để trống sẽ lấy theo loại giấy tờ" />
        </div>
        <div class="is-full">
          <label class="ev-field__label">Tệp <span class="ev-req">*</span></label>
          <input ref="file" type="file" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.heic,.doc,.docx,.xls,.xlsx" class="ev-input" style="padding-top: 7px;" />
          <div class="ev-hint">PDF, ảnh, Word, Excel – tối đa 20MB mỗi tệp, chọn được nhiều tệp.</div>
        </div>
      </div>
      <div class="ev-modal__foot">
        <button class="ev-btn ev-btn--ghost" @click="showUpload = false">Hủy</button>
        <button class="ev-btn ev-btn--primary" :disabled="saving" @click="doUpload"><i class="feather icon-upload"></i> {{ saving ? 'Đang tải...' : 'Tải lên' }}</button>
      </div>
    </vs-popup>
  </div>
</template>

<script>
import axios from '@/http/axios.js'
import MoneyInput from '@/components/MoneyInput.vue'
import ContractModal from '../_shared/ContractModal.vue'
import SignedUploadModal from '../_shared/SignedUploadModal.vue'
import hrmMixin from '../_shared/hrmMixin'

const FIELDS = ['full_name', 'employee_code', 'user_id', 'gender', 'dob', 'phone', 'email', 'id_card_number', 'id_card_date', 'id_card_place',
  'address', 'current_address', 'education', 'tax_code', 'insurance_number', 'emergency_contact_name', 'emergency_contact_phone',
  'emergency_contact_relation', 'branch_id', 'department_id', 'job_title_id', 'employee_type', 'work_status', 'start_date',
  'probation_start_date', 'probation_end_date', 'resigned_date', 'resigned_reason', 'base_salary', 'bank_account', 'bank_name', 'note']

export default {
  components: { MoneyInput, ContractModal, SignedUploadModal },
  mixins: [hrmMixin],
  data() {
    return {
      loading: true,
      saving: false,
      error: '',
      tab: 'info',
      form: {},
      saved: {}, // bản đang lưu trên server – tiêu đề không nhảy theo khi đang gõ
      users: [],
      contracts: [],
      documents: [],
      history: [],
      received: [],
      missing: 0,
      showUpload: false,
      upload: { document_type: 'id_card', title: '', expiry_date: '' }
    }
  },
  computed: {
    id() { return Number(this.$route.params.id) || 0 },
    isNew() { return !this.id },
    requiredDocs() { return this.hrm.doc_types.filter(d => d.required) },
    uploadTypes() {
      return this.hrm.can.salary ? this.hrm.doc_types : this.hrm.doc_types.filter(d => d.id !== 'contract')
    },
    tabs() {
      return [
        { id: 'info', name: 'Thông tin' },
        { id: 'contracts', name: 'Hợp đồng', count: this.contracts.length },
        { id: 'documents', name: 'Giấy tờ', count: this.documents.length },
        { id: 'history', name: 'Lịch sử công tác' }
      ]
    },
    sections() {
      const f = this.form
      const h = this.hrm
      const work = [
        { key: 'department_id', label: 'Phòng ban', options: this.activeOptions(h.departments, f.department_id), empty: 'Chưa chọn' },
        { key: 'job_title_id', label: 'Chức danh', options: this.activeOptions(h.titles, f.job_title_id).filter(t => !f.department_id || !t.department_id || t.department_id == f.department_id), empty: 'Chưa chọn' },
        { key: 'employee_type', label: 'Loại nhân sự', req: true, options: h.employee_types },
        { key: 'start_date', label: 'Ngày vào làm', type: 'date' },
        { key: 'work_status', label: 'Trạng thái', req: true, options: h.work_statuses }
      ]
      if (f.employee_type === 'probation') {
        work.push({ key: 'probation_start_date', label: 'Thử việc từ ngày', type: 'date' }, { key: 'probation_end_date', label: 'Thử việc đến ngày', type: 'date' })
      }
      if (f.work_status === 'resigned') {
        work.push({ key: 'resigned_date', label: 'Ngày nghỉ việc', type: 'date', req: true }, { key: 'resigned_reason', label: 'Lý do nghỉ', wide: true })
      }
      if (!this.isNew && h.can.manage) work.push({ key: 'effective_date', label: 'Ngày hiệu lực thay đổi', type: 'date' })

      const out = [
        {
          title: 'Thông tin chung',
          fields: [
            { key: 'branch_id', label: 'Trung tâm', req: !h.can.all_branches, options: h.branches, empty: h.can.all_branches ? 'Khối văn phòng (không thuộc trung tâm)' : 'Chọn trung tâm' },
            { key: 'full_name', label: 'Họ và tên', req: true },
            { key: 'employee_code', label: 'Mã nhân sự', ph: 'Để trống để tự sinh' },
            { key: 'gender', label: 'Giới tính', options: h.genders, empty: 'Chưa chọn' },
            { key: 'dob', label: 'Ngày sinh', type: 'date' },
            { key: 'phone', label: 'Số điện thoại' },
            { key: 'email', label: 'Email' },
            { key: 'id_card_number', label: 'Số CCCD' },
            { key: 'id_card_date', label: 'Ngày cấp', type: 'date' },
            { key: 'id_card_place', label: 'Nơi cấp', ph: 'Trống = Cục CSQLHC về TTXH' },
            { key: 'address', label: 'Địa chỉ thường trú', wide: true },
            { key: 'current_address', label: 'Địa chỉ liên hệ (chỗ ở hiện tại)', wide: true, ph: 'Trống = địa chỉ thường trú' },
            { key: 'education', label: 'Trình độ / Chuyên ngành' },
            { key: 'tax_code', label: 'Mã số thuế' },
            { key: 'insurance_number', label: 'Số BHXH' }
          ]
        },
        { title: 'Công việc', fields: work }
      ]
      if (h.can.salary) {
        out.push({
          title: 'Lương & ngân hàng',
          fields: [
            { key: 'base_salary', label: 'Lương cơ bản', money: true },
            { key: 'bank_account', label: 'Số tài khoản' },
            { key: 'bank_name', label: 'Ngân hàng' }
          ]
        })
      }
      out.push({
        title: 'Liên hệ khẩn cấp & khác',
        fields: [
          { key: 'emergency_contact_name', label: 'Người liên hệ' },
          { key: 'emergency_contact_phone', label: 'SĐT người liên hệ' },
          { key: 'emergency_contact_relation', label: 'Quan hệ' },
          { key: 'user_id', label: 'Tài khoản ERP', options: this.userOptions, empty: 'Không liên kết' },
          { key: 'note', label: 'Ghi chú', wide: true }
        ]
      })
      return out
    },
    userOptions() {
      const list = this.saved.user ? [this.saved.user, ...this.users] : this.users
      return list.map(x => ({ id: x.id, name: `${x.name} (${x.hrm_id})` }))
    }
  },
  watch: {
    // Thêm mới xong chuyển sang /hrm/employees/:id – Vue tái sử dụng component
    '$route.params.id'() { this.start() }
  },
  created() {
    if (['contracts', 'documents', 'history'].indexOf(this.$route.query.tab) !== -1) this.tab = this.$route.query.tab
    this.start()
  },
  methods: {
    start() {
      this.loading = true
      this.error = ''
      this.loadHrm().then(ok => {
        if (!ok) return
        if (this.hrm.can.manage) this.loadUsers()
        if (!this.isNew) return this.load(true).then(this.openNewContract)
        if (!this.hrm.can.manage) this.error = 'Bạn không có quyền thêm nhân sự'
        this.tab = 'info'
        this.saved = {}
        this.fill({ employee_type: 'fulltime', work_status: 'working', branch_id: this.hrm.branches.length === 1 ? this.hrm.branches[0].id : '' })
        this.loading = false
      })
    },
    loadUsers() {
      axios.g('/api/hrm/employees/users').then(res => { this.users = res.data.data || [] })
    },
    fill(e) {
      const form = { effective_date: this.todayISO() }
      FIELDS.forEach(k => { form[k] = e[k] === null || e[k] === undefined ? '' : e[k] })
      this.form = form
    },
    // resetForm = false: chỉ nạp lại hợp đồng/giấy tờ/lịch sử, giữ nội dung đang sửa dở ở tab Thông tin
    load(resetForm = false) {
      return axios.g(`/api/hrm/employees/show/${this.id}`).then(res => {
        this.loading = false
        const d = res.data.data
        if (!d) { this.error = res.data.message; return }
        this.saved = d.employee
        if (resetForm === true) this.fill(d.employee)
        this.received = d.employee.received_docs
        this.missing = d.employee.missing_count
        this.contracts = d.contracts
        this.documents = d.documents
        this.history = d.history
      })
    },
    // Chức danh thuộc phòng ban nào thì tự chọn phòng ban đó; đổi phòng ban thì bỏ chức danh không còn phù hợp
    onSelect(key) {
      const title = this.hrm.titles.find(t => t.id == this.form.job_title_id)
      if (!title) return
      if (key === 'department_id' && this.form.department_id && title.department_id && title.department_id != this.form.department_id) this.form.job_title_id = ''
      if (key === 'job_title_id') {
        if (title.department_id) this.form.department_id = title.department_id
        const tpl = this.hrm.contract_templates.find(t => t.id === title.contract_template)
        if (this.hrm.can.salary && tpl && tpl.salary && !this.form.base_salary) this.form.base_salary = tpl.salary
      }
    },
    // Vừa bấm "Lưu & tạo hợp đồng" ở màn thêm mới
    openNewContract() {
      if (this.$route.query.tab !== 'contracts') return
      this.tab = 'contracts'
      if (this.$route.query.create) {
        this.$router.replace({ path: this.$route.path, query: { tab: 'contracts' } })
        this.$refs.contract.open(this.id)
      }
    },
    // Form hợp đồng có thể bổ sung ngày sinh, CCCD… vào hồ sơ → điền vào ô đang trống ở tab Thông tin (không mất phần đang sửa dở)
    onContractSaved() {
      this.load().then(() => {
        ['dob', 'id_card_number', 'id_card_date', 'address'].forEach(k => { if (!this.form[k]) this.form[k] = this.saved[k] || '' })
      })
    },
    save(thenContract) {
      if (!this.form.full_name) return this.warn('Vui lòng nhập họ tên nhân sự')
      this.saving = true
      axios.p('/api/hrm/employees/save', { ...this.form, id: this.id }).then(res => {
        this.saving = false
        if (!this.notify(res)) return
        if (this.isNew) this.$router.replace({ path: `/hrm/employees/${res.data.data.id}`, query: thenContract ? { tab: 'contracts', create: 1 } : {} })
        else {
          this.load(true)
          this.loadUsers()
        }
      })
    },
    saveChecklist() {
      axios.p('/api/hrm/employees/checklist', { id: this.id, received_docs: this.received }).then(res => {
        if (res.data.status == 1) this.missing = res.data.data.missing_count
        else this.notify(res)
      })
    },
    removeContract(c) {
      this.confirm('Xoá hợp đồng', `Xoá hợp đồng ${c.contract_number} và các bản scan đính kèm?`, () => {
        axios.p('/api/hrm/contracts/delete', { id: c.id }).then(res => { if (this.notify(res)) this.load() })
      })
    },
    removeDocument(d) {
      this.confirm('Xoá tệp', `Xoá tệp "${d.file_name}"?`, () => {
        axios.p('/api/hrm/documents/delete', { id: d.id }).then(res => { if (this.notify(res)) this.load() })
      })
    },
    openUpload(type) {
      this.upload = { document_type: type, title: '', expiry_date: '' }
      if (this.$refs.file) this.$refs.file.value = ''
      this.showUpload = true
    },
    async doUpload() {
      const files = Array.from(this.$refs.file.files || [])
      if (!files.length) return this.warn('Vui lòng chọn tệp')
      this.saving = true
      let ok = 0
      for (const file of files) {
        const fd = new FormData()
        fd.append('employee_id', this.id)
        fd.append('document_type', this.upload.document_type)
        fd.append('title', this.upload.title)
        fd.append('expiry_date', this.upload.expiry_date)
        fd.append('file', file)
        const res = await axios.p('/api/hrm/documents/upload', fd)
        if (res.data.status == 1) ok++
        else this.$vs.notify({ title: file.name, text: res.data.message, color: 'danger', time: 6000 })
      }
      this.saving = false
      if (ok) {
        this.$vs.notify({ title: 'Thành công', text: `Đã tải lên ${ok} tệp`, color: 'success' })
        this.showUpload = false
        this.load()
      }
    }
  }
}
</script>

<style>
#hrm-employee-detail .hrm-avatar { width: 46px; height: 46px; font-size: 16px; }
#hrm-employee-detail .hrm-tabs { padding: 14px 22px 0; overflow-x: auto; }
#hrm-employee-detail .hrm-body { padding: 6px 22px 22px; border: none; margin: 0; min-width: 0; }
#hrm-employee-detail .hrm-sec { font-size: 15px; font-weight: 700; color: #0f172a; margin: 18px 0 12px; display: flex; align-items: center; gap: 10px; }
#hrm-employee-detail .hrm-form { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 14px 16px; }
#hrm-employee-detail .hrm-form .is-wide { grid-column: span 2; }
@media (max-width: 640px) { #hrm-employee-detail .hrm-form .is-wide { grid-column: auto; } }
#hrm-employee-detail .hrm-bar { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin: 16px 0 12px; }
#hrm-employee-detail .hrm-docs { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 4px; }
#hrm-employee-detail .hrm-file { display: block; font-size: 14px; font-weight: 600; color: #7367f0; word-break: break-word; }
.hrm-nowrap { white-space: nowrap !important; }
.hrm-danger { color: #dc2626 !important; font-weight: 600; }
.hrm-check { display: flex; align-items: center; gap: 10px; padding: 8px 10px; font-size: 14px; color: #334155; cursor: pointer; border-radius: 8px; }
.hrm-check input { width: 18px; height: 18px; accent-color: #7367f0; cursor: pointer; flex-shrink: 0; }
.hrm-check input:disabled { cursor: not-allowed; }
</style>
