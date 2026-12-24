<template>
  <div class="hc-page">
    <div v-if="error" class="hc-msg hc-msg--err">{{ error }}</div>
    <div v-else-if="!d" class="hc-msg">Đang tải hợp đồng...</div>
    <template v-else>
      <div class="hc-bar">
        <div>
          <div class="hc-bar__title">{{ d.contract_number }} – {{ d.full_name }}</div>
          <div class="hc-bar__sub">{{ statusText }}</div>
          <div v-if="d.missing.length" class="hc-bar__missing">Còn thiếu: {{ d.missing.join(', ') }}. Hãy bổ sung ở hồ sơ nhân sự hoặc trong hợp đồng rồi tải lại trang này.</div>
        </div>
        <div class="hc-bar__actions">
          <label v-for="p in d.parts" :key="p.code"><input v-model="selected" type="checkbox" :value="p.code" /> {{ p.title }}</label>
          <button class="hc-btn" :disabled="!canPrint || printing" @click="print"><i class="feather icon-printer"></i> In</button>
        </div>
      </div>

      <table v-for="(p, i) in shown" :key="p.code" class="hc-sheet" :class="{ 'is-next': i > 0, 'is-draft': d.sign_status === 'draft' }">
        <thead><tr><td><print-header :info="d.print_info" /></td></tr></thead>
        <!-- html do server dựng từ mẫu cố định, mọi giá trị điền vào đã được escape -->
        <tbody><tr><td class="hc-body" v-html="p.html"></td></tr></tbody>
      </table>
    </template>
  </div>
</template>

<script>
import axios from '../../../http/axios.js'
import PrintHeader from './PrintHeader.vue'

/** Hợp đồng lao động + phụ lục theo chức danh (A4). Bấm In ở bản Nháp sẽ chốt nội dung và chuyển hợp đồng sang Chờ ký. */
export default {
  name: 'PrintHrmContract',
  components: { PrintHeader },
  data() {
    return { d: null, error: '', selected: [], printing: false }
  },
  computed: {
    shown() { return this.d.parts.filter(p => this.selected.indexOf(p.code) !== -1) },
    canPrint() {
      const d = this.d
      if (!this.selected.length || d.missing.length) return false
      return d.sign_status !== 'draft' || (d.can_print && d.status === 1)
    },
    statusText() {
      const d = this.d
      if (d.status !== 1) return d.sign_status === 'signed' ? 'Hợp đồng đã chấm dứt' : 'Hợp đồng đã huỷ'
      if (d.sign_status === 'draft') return 'Bản nháp – bấm In sẽ chốt nội dung và chuyển sang Chờ ký'
      return d.sign_status === 'waiting' ? 'Đã in, đang chờ ký – ký xong hãy scan và tải bản đã ký lên' : 'Đã ký'
    }
  },
  created() {
    axios.g(`/api/hrm/contracts/print/${this.$route.params.id}`)
      .then(res => this.apply(res))
      .catch(() => { this.error = 'Không tải được hợp đồng' })
  },
  methods: {
    apply(res) {
      if (res.data.status != 1) {
        this.error = res.data.message || 'Không tải được hợp đồng'
        return false
      }
      const first = !this.d
      this.d = res.data.data
      if (first) this.selected = this.d.parts.map(p => p.code)
      document.title = `HDLD ${this.d.contract_number.replace(/\//g, '-')} ${this.d.full_name}`
      return true
    },
    async print() {
      if (this.d.sign_status === 'draft') {
        this.printing = true
        const res = await axios.p('/api/hrm/contracts/print-confirm', { id: this.d.id })
        this.printing = false
        if (!this.apply(res)) return
      }
      this.$nextTick(() => setTimeout(() => window.print(), 150))
    }
  }
}
</script>

<style>
@page { size: A4 portrait; margin: 10mm 15mm 12mm; }
@media print {
  html, body, #app, .layout--full-page { margin: 0 !important; padding: 0 !important; height: auto !important; min-height: 0 !important; }
}
/* Nội dung chèn bằng v-html nên không dùng scoped */
.hc-page { background: #e2e8f0; min-height: 100vh; width: 100%; color: #111; }
.hc-msg { padding: 60px 20px; text-align: center; font-size: 15px; color: #475569; }
.hc-msg--err { color: #dc2626; }
.hc-bar { position: sticky; top: 0; z-index: 5; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px 24px; background: #fff; padding: 12px 24px; box-shadow: 0 1px 6px rgba(15, 23, 42, .15); }
.hc-bar__title { font-size: 16px; font-weight: 700; }
.hc-bar__sub { font-size: 14px; color: #475569; }
.hc-bar__missing { font-size: 14px; font-weight: 600; color: #dc2626; }
.hc-bar__actions { display: flex; align-items: center; flex-wrap: wrap; gap: 10px 18px; font-size: 14px; }
.hc-bar__actions label { cursor: pointer; white-space: nowrap; }
.hc-bar__actions input { width: 17px; height: 17px; vertical-align: -3px; margin-right: 4px; accent-color: #7367f0; }
.hc-btn { height: 40px; padding: 0 22px; border: none; border-radius: 8px; background: #7367f0; color: #fff; font-size: 15px; font-weight: 700; cursor: pointer; }
.hc-btn:disabled { background: #f1f5f9; color: #94a3b8; border: 1px dashed #cbd5e1; cursor: not-allowed; }
.hc-sheet { width: 210mm; max-width: 100%; margin: 20px auto; background: #fff; border-collapse: collapse; position: relative; box-shadow: 0 2px 10px rgba(15, 23, 42, .15); }
.hc-sheet > thead > tr > td { padding: 8mm 15mm 4mm; }
.hc-sheet > tbody > tr > td { padding: 0 15mm 15mm; vertical-align: top; }
.hc-sheet.is-draft .hc-body { background: repeating-linear-gradient(-35deg, transparent 0 180px, rgba(100, 116, 139, .06) 180px 230px); }
.hc-body { font-family: 'Times New Roman', Times, serif; font-size: 16px; line-height: 1.45; text-align: justify; }
.hc-body p { margin: 0 0 5px; font-size: inherit; color: inherit; }
.hc-body b { font-weight: 700; }
.hc-body .c { text-align: center; }
.hc-body .h { margin-top: 10px; break-after: avoid; }
.hc-body .ind, .hc-body .li { padding-left: 10mm; }
.hc-body .li { text-indent: -4mm; }
.hc-body .kv { display: flex; text-align: left; }
.hc-body .kv > span:first-child { flex: 0 0 40mm; }
.hc-body .grid { width: 100%; border-collapse: collapse; margin: 6px auto 10px; text-align: left; }
.hc-body .grid td { border: 1px solid #333; padding: 4px 6px; vertical-align: middle; }
.hc-body .grid p { margin-bottom: 2px; }
.hc-body .grid p:last-child { margin-bottom: 0; }
.hc-body .signs { display: flex; margin-top: 16px; min-height: 42mm; break-inside: avoid; }
.hc-body .signs > div { flex: 1; }
.hc-body .brk { border-top: 1px dashed #94a3b8; margin: 24px 0; }
@media print {
  .hc-page { background: #fff; min-height: 0; }
  .hc-bar { display: none; }
  .hc-sheet { width: 100%; margin: 0; box-shadow: none; }
  .hc-sheet.is-next { break-before: page; page-break-before: always; }
  .hc-sheet > thead > tr > td { padding: 0 0 3mm; }
  .hc-sheet > tbody > tr > td { padding: 0; }
  .hc-body .brk { border: none; margin: 0; break-before: page; page-break-before: always; }
  .hc-body .grid tr { break-inside: avoid; }
  .hc-body p { orphans: 2; widows: 2; }
}
</style>
