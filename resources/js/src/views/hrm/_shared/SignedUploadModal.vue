<template>
  <vs-popup class="ev-modal ev-page" :title="`Tải bản đã ký – ${contract.contract_number || ''}`" :active.sync="active">
    <div class="ev-form-grid">
      <div>
        <label class="ev-field__label">Ngày ký <span class="ev-req">*</span></label>
        <input v-model="signedDate" type="date" class="ev-input" :max="today" :disabled="isSigned" />
      </div>
      <div class="is-full">
        <label class="ev-field__label">Bản scan đã ký <span class="ev-req">*</span></label>
        <input ref="file" type="file" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.heic" class="ev-input" style="padding-top: 7px;" />
        <div class="ev-hint">PDF hoặc ảnh chụp, tối đa 20MB mỗi tệp, chọn được nhiều tệp. <span v-if="!isSigned">Sau khi tải lên, hợp đồng chuyển sang Đã ký và khoá sửa nội dung.</span></div>
      </div>
    </div>
    <div class="ev-modal__foot">
      <button class="ev-btn ev-btn--ghost" @click="active = false">Hủy</button>
      <button class="ev-btn ev-btn--primary" :disabled="saving" @click="save"><i class="feather icon-upload"></i> {{ saving ? 'Đang tải...' : 'Tải lên' }}</button>
    </div>
  </vs-popup>
</template>

<script>
import axios from '@/http/axios.js'
import { todayISO } from '@/views/lms/evaluations/_shared/helpers'

export default {
  name: 'HrmSignedUploadModal',
  data() {
    return { active: false, saving: false, contract: {}, signedDate: '', today: todayISO() }
  },
  computed: {
    isSigned() { return this.contract.sign_status === 'signed' }
  },
  methods: {
    open(contract) {
      this.contract = contract
      this.signedDate = contract.signed_date || todayISO()
      if (this.$refs.file) this.$refs.file.value = ''
      this.active = true
    },
    async save() {
      const files = Array.from(this.$refs.file.files || [])
      if (!files.length || !this.signedDate) {
        return this.$vs.notify({ title: 'Thiếu thông tin', text: files.length ? 'Vui lòng nhập ngày ký' : 'Vui lòng chọn bản scan', color: 'danger' })
      }
      this.saving = true
      let ok = 0
      for (const file of files) {
        const fd = new FormData()
        fd.append('employee_id', this.contract.employee_id)
        fd.append('contract_id', this.contract.id)
        fd.append('document_type', 'contract')
        fd.append('title', `Hợp đồng ${this.contract.contract_number} (đã ký)`)
        fd.append('signed_date', this.signedDate)
        fd.append('file', file)
        const res = await axios.p('/api/hrm/documents/upload', fd)
        if (res.data.status == 1) ok++
        else this.$vs.notify({ title: file.name, text: res.data.message, color: 'danger', time: 6000 })
      }
      this.saving = false
      if (ok) {
        this.$vs.notify({ title: 'Thành công', text: `Đã tải lên ${ok} tệp`, color: 'success' })
        this.active = false
        this.$emit('saved')
      }
    }
  }
}
</script>
