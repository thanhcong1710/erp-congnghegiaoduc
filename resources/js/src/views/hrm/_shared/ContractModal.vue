<template>
  <vs-popup class="ev-modal ev-page" :title="form.id ? 'Cập nhật hợp đồng lao động' : 'Thêm hợp đồng lao động'" :active.sync="active">
    <div class="ev-form-grid">
      <div class="is-full">
        <label class="ev-field__label">Nhân sự</label>
        <input class="ev-input" :value="employeeName" disabled />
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
        <input v-model="form.start_date" type="date" class="ev-input" @change="suggestEnd" />
      </div>
      <div>
        <label class="ev-field__label">Đến ngày <span v-if="!isIndefinite" class="ev-req">*</span></label>
        <input v-model="form.end_date" type="date" class="ev-input" :disabled="isIndefinite" />
      </div>
      <div v-if="hrm.can.salary">
        <label class="ev-field__label">Lương theo hợp đồng</label>
        <MoneyInput v-model="form.basic_salary" class="ev-input" placeholder="0" />
      </div>
      <div>
        <label class="ev-field__label">Trạng thái</label>
        <select v-model="form.status" class="ev-input">
          <option :value="1">Hiệu lực</option>
          <option :value="0">Đã chấm dứt</option>
        </select>
      </div>
      <div class="is-full">
        <label class="ev-field__label">Ghi chú</label>
        <input v-model.trim="form.note" class="ev-input" />
      </div>
    </div>
    <div class="ev-modal__foot">
      <button class="ev-btn ev-btn--ghost" @click="active = false">Hủy</button>
      <button class="ev-btn ev-btn--primary" :disabled="saving" @click="save"><i class="feather icon-check"></i> Lưu</button>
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
    return { active: false, saving: false, employeeName: '', form: {} }
  },
  computed: {
    isIndefinite() { return this.form.contract_type === 'indefinite' }
  },
  methods: {
    open(employee, contract) {
      this.employeeName = `${employee.full_name} (${employee.employee_code})`
      this.form = contract
        ? { ...contract, status: Number(contract.status) }
        : { id: 0, employee_id: employee.id, contract_type: 'fixed_12', contract_number: '', start_date: todayISO(), end_date: '', basic_salary: employee.base_salary || '', status: 1, note: '' }
      if (!contract) this.suggestEnd()
      this.active = true
    },
    suggestEnd() {
      const t = this.hrm.contract_types.find(x => x.id === this.form.contract_type)
      if (!t || !this.form.start_date) return
      this.form.end_date = t.months ? addMonths(this.form.start_date, t.months) : ''
    },
    save() {
      this.saving = true
      axios.p('/api/hrm/contracts/save', this.form).then(res => {
        this.saving = false
        const ok = res.data.status == 1
        this.$vs.notify({ title: ok ? 'Thành công' : 'Không thực hiện được', text: res.data.message, color: ok ? 'success' : 'danger' })
        if (ok) {
          this.active = false
          this.$emit('saved')
        }
      })
    }
  }
}
</script>
