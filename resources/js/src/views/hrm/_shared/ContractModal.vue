<template>
  <vs-popup class="ev-modal ev-page hrm-contract-modal" :title="form.id ? 'Cập nhật hợp đồng lao động' : 'Thêm hợp đồng lao động'" :active.sync="active">
    <div v-if="loading" class="ev-state"><div class="ev-spinner"></div>Đang tải...</div>
    <template v-else>
      <div v-if="signed" class="hrm-note">Hợp đồng đã ký nên chỉ đổi được trạng thái và ghi chú. Cần đổi nội dung thì tạo hợp đồng mới.</div>
      <div v-else-if="form.sign_status === 'waiting'" class="hrm-note">Hợp đồng đã in và đang chờ ký. Nếu sửa nội dung, hợp đồng về Nháp và phải in lại.</div>

      <fieldset class="hrm-fieldset" :disabled="signed">
        <h5 class="hrm-msec">Hợp đồng</h5>
        <div class="ev-form-grid">
          <div class="is-full">
            <label class="ev-field__label">Nhân sự</label>
            <input class="ev-input" :value="`${employee.full_name} (${employee.employee_code})${employee.title_name ? ' – ' + employee.title_name : ''}`" disabled />
          </div>
          <div>
            <label class="ev-field__label">Loại hợp đồng <span class="ev-req">*</span></label>
            <select v-model="form.contract_type" class="ev-input" @change="suggestEnd">
              <option v-for="t in hrm.contract_types" :key="t.id" :value="t.id">{{ t.name }}</option>
            </select>
          </div>
          <div>
            <label class="ev-field__label">Số hợp đồng</label>
            <input v-model.trim="form.contract_number" class="ev-input" placeholder="Để trống để tự sinh" />
          </div>
          <div>
            <label class="ev-field__label">Từ ngày <span class="ev-req">*</span></label>
            <input v-model="form.start_date" type="date" class="ev-input" @change="onStart" />
          </div>
          <div>
            <label class="ev-field__label">Đến ngày <span v-if="!isIndefinite" class="ev-req">*</span></label>
            <input v-model="form.end_date" type="date" class="ev-input" :disabled="isIndefinite" />
          </div>
          <div>
            <label class="ev-field__label">Ngày lập hợp đồng <span class="ev-req">*</span></label>
            <input v-model="form.contract_date" type="date" class="ev-input" />
          </div>
          <div class="is-full">
            <label class="ev-field__label">Địa điểm làm việc</label>
            <input v-model.trim="form.work_location" class="ev-input" />
          </div>
          <div>
            <label class="ev-field__label">Đại diện công ty ký</label>
            <input v-model.trim="form.signer_name" class="ev-input" placeholder="Trống = lấy theo cấu hình đại diện ký" />
          </div>
          <div>
            <label class="ev-field__label">Chức vụ</label>
            <input v-model.trim="form.signer_position" class="ev-input" placeholder="Trống = lấy theo cấu hình" />
          </div>
        </div>

        <h5 class="hrm-msec">Phụ lục &amp; lương</h5>
        <div class="ev-form-grid">
          <div>
            <label class="ev-field__label">Mẫu phụ lục theo chức danh</label>
            <select v-model="form.annex_template" class="ev-input" @change="applySalary">
              <option value="">Không có phụ lục (chỉ in HĐLĐ)</option>
              <option v-for="t in hrm.contract_templates" :key="t.id" :value="t.id">{{ t.name }}</option>
            </select>
          </div>
          <template v-if="template">
            <div>
              <label class="ev-field__label">Ngày hiệu lực phụ lục</label>
              <input v-model="form.annex_date" type="date" class="ev-input" />
            </div>
            <div>
              <label class="ev-field__label">Số phụ lục</label>
              <input v-model.trim="form.annex_number" class="ev-input" placeholder="Trống = PL - số hợp đồng" />
            </div>
          </template>
          <template v-if="hrm.can.salary">
            <div>
              <label class="ev-field__label">Lương cơ bản (đ/tháng)</label>
              <MoneyInput v-model="form.basic_salary" class="ev-input" placeholder="0" :disabled="signed || locked" />
              <div v-if="locked" class="ev-hint">Cố định theo bảng lương bậc của phụ lục.</div>
            </div>
            <div v-for="f in salaryFields" :key="f.id">
              <label class="ev-field__label">{{ f.name }}</label>
              <MoneyInput v-model="form[f.id]" class="ev-input" placeholder="0" :disabled="signed" />
            </div>
          </template>
        </div>

        <template v-if="missingPersonal.length && !signed">
          <h5 class="hrm-msec">Thông tin cá nhân còn thiếu để in</h5>
          <div class="ev-form-grid">
            <div v-for="p in missingPersonal" :key="p.key" :class="{ 'is-full': p.key === 'address' }">
              <label class="ev-field__label">{{ p.label }}</label>
              <input v-model.trim="form[p.key]" :type="p.key === 'dob' || p.key === 'id_card_date' ? 'date' : 'text'" class="ev-input" />
            </div>
          </div>
          <div class="ev-hint">Lưu hợp đồng sẽ cập nhật luôn vào hồ sơ nhân sự.</div>
        </template>
      </fieldset>

      <h5 class="hrm-msec">Khác</h5>
      <div class="ev-form-grid">
        <div>
          <label class="ev-field__label">Trạng thái</label>
          <select v-model="form.status" class="ev-input">
            <option :value="1">{{ signed ? 'Hiệu lực' : 'Đang làm thủ tục' }}</option>
            <option :value="0">{{ signed ? 'Đã chấm dứt' : 'Huỷ hợp đồng' }}</option>
          </select>
        </div>
        <div>
          <label class="ev-field__label">Ghi chú</label>
          <input v-model.trim="form.note" class="ev-input" />
        </div>
      </div>
    </template>
    <div class="ev-modal__foot">
      <button class="ev-btn ev-btn--ghost" @click="active = false">Hủy</button>
      <button class="ev-btn" :class="printable ? 'ev-btn--ghost' : 'ev-btn--primary'" :disabled="saving || loading" @click="save(false)"><i class="feather icon-check"></i> Lưu</button>
      <button v-if="printable" class="ev-btn ev-btn--primary" :disabled="saving || loading" @click="save(true)"><i class="feather icon-printer"></i> Lưu &amp; xem bản in</button>
    </div>
  </vs-popup>
</template>

<script>
import axios from '@/http/axios.js'
import MoneyInput from '@/components/MoneyInput.vue'
import { todayISO } from '@/views/lms/evaluations/_shared/helpers'

// Cộng tháng rồi lùi 1 ngày (HĐ 12 tháng từ 01/01 → 31/12), xử lý tháng thiếu ngày
function addMonths(iso, months) {
  const [y, m, d] = iso.split('-').map(Number)
  const lastDay = new Date(Date.UTC(y, m - 1 + months + 1, 0)).getUTCDate()
  const end = d > lastDay ? new Date(Date.UTC(y, m - 1 + months, lastDay)) : new Date(Date.UTC(y, m - 1 + months, d - 1))
  return end.toISOString().substring(0, 10)
}

export default {
  name: 'HrmContractModal',
  components: { MoneyInput },
  props: { hrm: { type: Object, required: true } },
  data() {
    return { active: false, loading: false, saving: false, employee: {}, personal: [], form: {} }
  },
  computed: {
    isIndefinite() { return this.form.contract_type === 'indefinite' },
    signed() { return this.form.sign_status === 'signed' },
    template() { return this.hrm.contract_templates.find(t => t.id === this.form.annex_template) },
    locked() { return !!(this.template && this.template.locked) },
    salaryFields() { return this.template ? this.hrm.salary_fields.filter(f => this.template.fields.indexOf(f.id) !== -1) : [] },
    missingPersonal() { return this.personal.filter(p => !p.value) },
    printable() { return this.hrm.can.salary && !this.signed && this.form.status == 1 && this.form.contract_type !== 'collaborator' }
  },
  methods: {
    open(employeeId, contractId = 0) {
      this.loading = true
      this.active = true
      axios.g('/api/hrm/contracts/form', { employee_id: employeeId, id: contractId }).then(res => {
        const d = res.data.data
        if (!d) {
          this.active = false
          return this.$vs.notify({ title: 'Không thực hiện được', text: res.data.message, color: 'danger' })
        }
        this.employee = d.employee
        this.personal = d.personal
        this.form = this.build(d)
        if (!d.contract) {
          if (!this.form.end_date) this.suggestEnd()
          this.applySalary()
        }
        this.loading = false
      })
    },
    build({ contract, employee, personal, defaults }) {
      const form = {}
      personal.forEach(p => { form[p.key] = '' })
      this.hrm.salary_fields.forEach(f => { form[f.id] = '' })
      if (contract) {
        Object.keys(contract).forEach(k => { form[k] = contract[k] === null ? '' : contract[k] })
        form.status = Number(contract.status)
        return form
      }
      const probation = employee.employee_type === 'probation'
      const start = (probation && employee.probation_start_date) || employee.start_date || todayISO()
      return {
        ...form,
        id: 0, employee_id: employee.id, sign_status: 'draft', status: 1, note: '', contract_number: '', annex_number: '',
        contract_type: probation ? 'probation' : employee.employee_type === 'ctv' ? 'collaborator' : 'fixed_12',
        start_date: start,
        end_date: (probation && employee.probation_end_date) || '',
        contract_date: todayISO(),
        annex_date: start,
        annex_template: defaults.annex_template || '',
        work_location: defaults.work_location || '',
        signer_name: defaults.signer_name || '',
        signer_position: defaults.signer_position || '',
        basic_salary: defaults.basic_salary || ''
      }
    },
    onStart() {
      this.form.annex_date = this.form.start_date
      this.suggestEnd()
    },
    suggestEnd() {
      const t = this.hrm.contract_types.find(x => x.id === this.form.contract_type)
      if (!t || !this.form.start_date) return
      this.form.end_date = t.months ? addMonths(this.form.start_date, t.months) : ''
    },
    // Lương trong mẫu phụ lục: bắt buộc với mẫu có bảng bậc, còn lại chỉ gợi ý khi chưa nhập
    applySalary() {
      if (this.template && this.template.salary && (this.locked || !this.form.basic_salary)) this.form.basic_salary = this.template.salary
    },
    save(thenPrint) {
      // Mở tab ngay lúc bấm để trình duyệt không chặn popup
      const tab = thenPrint ? window.open('', '_blank') : null
      this.saving = true
      axios.p('/api/hrm/contracts/save', this.form).then(res => {
        this.saving = false
        const ok = res.data.status == 1
        this.$vs.notify({ title: ok ? 'Thành công' : 'Không thực hiện được', text: res.data.message, color: ok ? 'success' : 'danger' })
        if (!ok) {
          if (tab) tab.close()
          return
        }
        if (tab) tab.location.href = `/pages/print/hrm-contract/${res.data.data.id}`
        this.active = false
        this.$emit('saved')
      })
    }
  }
}
</script>

<style>
.hrm-contract-modal .vs-popup { width: 760px !important; }
.hrm-fieldset { border: none; margin: 0; padding: 0; min-width: 0; }
.hrm-fieldset select:disabled { opacity: 1; }
.hrm-msec { font-size: 15px; font-weight: 700; color: #0f172a; margin: 20px 0 10px; }
.hrm-fieldset > .hrm-msec:first-child { margin-top: 4px; }
.hrm-note { font-size: 14px; color: #92400e; background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 10px 14px; margin-bottom: 14px; }
</style>
