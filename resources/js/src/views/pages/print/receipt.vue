<template>
  <div class="rc-page">
    <div v-if="error" class="rc-error">{{ error }}</div>
    <div v-else-if="!p.contract_id && !p.receipt_code" class="rc-loading">Đang tải phiếu thu...</div>
    <div v-else class="rc-sheet">
      <print-header :info="p.print_info || {}" @loaded="onImgLoaded" />

      <h1 class="rc-title">PHIẾU THU TIỀN HỌC</h1>
      <div class="rc-code" v-if="p.receipt_code">Số: {{ p.receipt_code }}</div>

      <table class="rc-lines">
        <tr><th>Người nộp:</th><td>{{ p.gud_name1 }}</td></tr>
        <tr><th>CCCD:</th><td>{{ p.gud_card1 }}</td></tr>
        <tr><th>Địa chỉ:</th><td>{{ p.address }}</td></tr>
        <tr><th>Lý do nộp:</th><td>{{ p.reason }}</td></tr>
        <tr><th>Số tiền:</th><td><b>{{ p.text_amount }} đ</b></td></tr>
        <tr><th>Bằng chữ:</th><td><i>{{ p.text_amount_words }}</i></td></tr>
        <tr><th>HTTT:</th><td>{{ p.text_3 }}</td></tr>
        <tr><th>Ưu đãi:</th><td>{{ (p.discounts || []).join('; ') }}</td></tr>
      </table>

      <div class="rc-date">{{ (p.print_info && p.print_info.city) || 'Hà Nội' }}, ngày {{ p.day }} tháng {{ p.month }} năm {{ p.year }}</div>

      <div class="rc-signs">
        <div><b>Giám đốc TT</b><i>(Ký, họ tên)</i></div>
        <div><b>Người lập biểu</b><i>(Ký, họ tên)</i></div>
        <div><b>Người nộp tiền</b><i>(Ký, họ tên)</i></div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from '../../../http/axios.js'
import PrintHeader from './PrintHeader.vue'

/** Phiếu thu tiền học – theo mẫu giấy STEMKey (A5 ngang). Tự mở hộp thoại in khi dữ liệu + ảnh đầu trang đã tải xong. */
export default {
  name: 'PrintReceipt',
  components: { PrintHeader },
  data() {
    return { p: {}, error: '', imgLoaded: false, dataLoaded: false, printed: false }
  },
  created() {
    axios.g(`/api/lms/accounting/waitcharge-print/${this.$route.params.id}`)
      .then(res => {
        this.p = (res.data && res.data.payment_info) || {}
        if (!this.p.receipt_code && !this.p.contract_id) this.error = 'Không tìm thấy phiếu thu'
        this.dataLoaded = true
        this.tryPrint()
      })
      .catch(() => { this.error = 'Không tải được phiếu thu' })
  },
  methods: {
    onImgLoaded() { this.imgLoaded = true; this.tryPrint() },
    tryPrint() {
      if (this.printed || !this.dataLoaded || !this.imgLoaded || this.error) return
      this.printed = true
      this.$nextTick(() => setTimeout(() => window.print(), 150))
    },
  },
}
</script>

<style>
@page { size: A5 landscape; margin: 6mm 10mm; }
@media print {
  html, body, #app, .layout--full-page { margin: 0 !important; padding: 0 !important; height: auto !important; min-height: 0 !important; }
}
</style>
<style scoped>
.rc-page { background: #fff; color: #111; font-family: 'Times New Roman', Times, serif; font-size: 15px; min-height: 100vh; }
.rc-sheet { max-width: 200mm; margin: 0 auto; padding: 6mm 0; }
.rc-loading, .rc-error { padding: 40px; text-align: center; font-size: 15px; color: #64748b; }
.rc-error { color: #dc2626; }
.rc-title { text-align: center; font-size: 21px; font-weight: 700; margin: 4px 0 0; letter-spacing: .5px; }
.rc-code { text-align: center; font-size: 14px; font-weight: 700; margin-bottom: 2px; }
.rc-lines { width: 100%; border-collapse: collapse; margin-top: 2px; }
.rc-lines th { width: 95px; text-align: left; font-weight: 400; vertical-align: bottom; padding: 2px 0; white-space: nowrap; }
.rc-lines td { border-bottom: 1px dotted #555; padding: 2px 4px; vertical-align: bottom; }
.rc-date { text-align: right; font-style: italic; margin: 8px 0 2px; }
.rc-signs { display: flex; justify-content: space-between; text-align: center; margin-top: 2px; min-height: 22mm; }
.rc-signs > div { flex: 1; display: flex; flex-direction: column; }
.rc-signs i { font-size: 13px; }
@media print {
  .rc-page { min-height: 0; font-size: 14px; }
  /* Khổ A5 ngang: cao 148mm − lề 12mm → khoá phiếu trong 1 trang */
  .rc-sheet { padding: 0; max-width: none; max-height: 134mm; overflow: hidden; break-inside: avoid; page-break-inside: avoid; page-break-after: avoid; }
}
</style>
