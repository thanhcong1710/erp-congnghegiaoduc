<template>
  <div class="pqr">
    <div v-if="state === 'loading'" class="pqr-center pqr-muted"><div class="pqr-spinner"></div>Đang tải thông tin thanh toán...</div>
    <div v-else-if="state === 'error'" class="pqr-center"><div class="pqr-big">⚠️</div>{{ error }}</div>

    <template v-else>
      <!-- Tóm tắt hợp đồng -->
      <div class="pqr-summary" :class="{ paid: debt <= 0 }">
        <div class="min-w-0">
          <div class="pqr-student">{{ agreement.student_name }}</div>
          <div class="pqr-muted">HĐ {{ agreement.code }}<span v-if="agreement.tuition_fee_name"> · {{ agreement.tuition_fee_name }}</span></div>
        </div>
        <div class="pqr-debt">
          <div class="pqr-debt-label">{{ debt > 0 ? 'Còn phải đóng' : 'Trạng thái' }}</div>
          <div class="pqr-debt-value">{{ debt > 0 ? money(debt) : 'Đã đóng đủ' }}</div>
        </div>
      </div>

      <div v-if="debt <= 0" class="pqr-center"><div class="pqr-big">🎉</div>Hợp đồng đã thanh toán đủ, không cần gửi QR.</div>
      <div v-else-if="!transfer" class="pqr-center"><div class="pqr-big">⚠️</div>{{ error }}</div>

      <template v-else>
        <div class="pqr-main">
          <!-- QR -->
          <div class="pqr-qr">
            <div class="pqr-qr-frame">
              <img v-if="qrObjectUrl" :src="qrObjectUrl" alt="QR chuyển khoản" />
              <div v-else-if="!transfer.bank" class="pqr-nobank">
                <div class="pqr-big">🏦</div>
                <b>Chưa cấu hình tài khoản nhận tiền</b>
                <span>Liên hệ quản trị hệ thống để thêm tài khoản ngân hàng cho chi nhánh.</span>
              </div>
              <div v-else class="pqr-center"><div class="pqr-spinner"></div></div>
            </div>
            <div class="pqr-muted pqr-small center">Học viên tự nhập số tiền khi chuyển</div>
          </div>

          <!-- Thông tin chuyển khoản -->
          <div class="pqr-info">
            <template v-if="transfer.bank">
              <div class="pqr-row"><span class="pqr-label">Ngân hàng</span><span class="pqr-value">{{ transfer.bank.bank_name }}</span></div>
              <div class="pqr-row">
                <span class="pqr-label">Số tài khoản</span><span class="pqr-value mono">{{ transfer.bank.account_no }}</span>
                <button class="pqr-copy" @click="copyText(transfer.bank.account_no, 'stk')">{{ copied === 'stk' ? '✓' : 'Copy' }}</button>
              </div>
              <div class="pqr-row"><span class="pqr-label">Chủ tài khoản</span><span class="pqr-value">{{ transfer.bank.account_name }}</span></div>
            </template>
            <div class="pqr-row">
              <span class="pqr-label">Số tiền</span>
              <span class="pqr-value">{{ money(debt) }} <span class="pqr-muted pqr-small">(hoặc một phần)</span></span>
              <button class="pqr-copy" @click="copyText(String(debt), 'tien')">{{ copied === 'tien' ? '✓' : 'Copy' }}</button>
            </div>
            <div class="pqr-row pqr-code">
              <span class="pqr-label">Nội dung CK</span><span class="pqr-value mono">{{ transfer.content }}</span>
              <button class="pqr-copy strong" @click="copyText(transfer.content, 'nd')">{{ copied === 'nd' ? '✓' : 'Copy' }}</button>
            </div>
            <div class="pqr-note">Hệ thống tự ghi nhận <b>đặt cọc / đủ phí</b> theo số tiền thực nhận. Nhắc học viên <b>giữ nguyên nội dung CK</b>.</div>
          </div>
        </div>

        <!-- Gửi cho học viên -->
        <div class="pqr-send">
          <div class="pqr-send-title">Gửi cho học viên qua Zalo</div>
          <div class="pqr-link">
            <input :value="transfer.public_url" readonly @focus="$event.target.select()" />
            <button class="pqr-btn primary" @click="copyText(transfer.public_url, 'link')">{{ copied === 'link' ? '✓ Đã copy' : '🔗 Copy link' }}</button>
          </div>
          <div class="pqr-muted pqr-small">Khuyên dùng: gửi link – học viên mở xem số tiền, quét QR và tự thấy khi đã thanh toán.</div>
          <div class="pqr-actions">
            <button class="pqr-btn" :disabled="!qrBlob" @click="copyImage">🖼️ {{ copied === 'img' ? 'Đã copy ảnh' : 'Copy ảnh QR' }}</button>
            <button class="pqr-btn" @click="copyText(transfer.share_text, 'msg')">💬 {{ copied === 'msg' ? 'Đã copy tin nhắn' : 'Copy tin nhắn' }}</button>
            <button v-if="canShare" class="pqr-btn" @click="share">📤 Chia sẻ</button>
            <button class="pqr-btn" :disabled="!qrBlob" @click="download">⬇️ Tải ảnh QR</button>
          </div>
        </div>
      </template>
    </template>
  </div>
</template>

<script>
import axios from 'axios'

export default {
  name: 'PaymentQrPanel',
  props: {
    infoUrl: { type: String, required: true },
    qrUrl: { type: String, required: true },
    withAuth: { type: Boolean, default: false }
  },
  data () {
    return { state: 'loading', error: '', agreement: null, debt: 0, transfer: null, qrBlob: null, qrObjectUrl: '', copied: '' }
  },
  computed: {
    canShare () { return typeof navigator !== 'undefined' && !!navigator.share && /Android|iPhone|iPad/i.test(navigator.userAgent) }
  },
  watch: { infoUrl () { this.load() } },
  mounted () { this.load() },
  beforeDestroy () { this.revokeQr() },
  methods: {
    money (v) { return Number(v || 0).toLocaleString('vi-VN') + 'đ' },
    headers () { return this.withAuth ? { Authorization: `Bearer ${localStorage.getItem('accessToken')}` } : {} },
    load () {
      this.state = 'loading'
      this.revokeQr()
      axios.get(this.infoUrl, { headers: this.headers() }).then(res => {
        const data = res.data.data || {}
        if (!data.agreement) {
          // Link sai / hợp đồng không tồn tại → báo lỗi, không hiển thị "đã thanh toán đủ"
          this.state = 'error'
          this.error = res.data.message || 'Không tìm thấy thông tin thanh toán.'
          return
        }
        this.agreement = data.agreement
        this.debt = Number(data.agreement.debt)
        this.transfer = data.transfer
        this.error = res.data.message || ''
        this.state = 'ready'
        this.$emit('loaded', data)
        if (this.transfer && this.transfer.bank) this.loadQr()
      }).catch(() => { this.state = 'error'; this.error = 'Không tải được thông tin thanh toán, vui lòng thử lại.' })
    },
    loadQr () {
      axios.get(this.qrUrl, { headers: this.headers(), responseType: 'blob' }).then(res => {
        this.qrBlob = res.data
        this.qrObjectUrl = URL.createObjectURL(res.data)
      }).catch(() => { this.notify('Không tạo được ảnh QR, vui lòng thử lại.', 'danger') })
    },
    revokeQr () {
      if (this.qrObjectUrl) URL.revokeObjectURL(this.qrObjectUrl)
      this.qrObjectUrl = ''
      this.qrBlob = null
    },
    notify (text, color = 'success') {
      if (this.$vs && this.$vs.notify) this.$vs.notify({ text, color, position: 'top-center' })
    },
    flash (key) {
      this.copied = key
      setTimeout(() => { if (this.copied === key) this.copied = '' }, 2000)
    },
    async copyText (text, key) {
      try {
        await navigator.clipboard.writeText(text)
      } catch (e) {
        // Fallback cho trình duyệt cũ / http
        const el = document.createElement('textarea')
        el.value = text
        document.body.appendChild(el)
        el.select()
        document.execCommand('copy')
        document.body.removeChild(el)
      }
      this.flash(key)
    },
    async copyImage () {
      try {
        // eslint-disable-next-line no-undef
        await navigator.clipboard.write([new ClipboardItem({ 'image/png': this.qrBlob })])
        this.flash('img')
        this.notify('Đã copy ảnh QR – dán (Ctrl+V) vào Zalo để gửi')
      } catch (e) {
        this.notify('Trình duyệt không hỗ trợ copy ảnh, vui lòng dùng "Tải ảnh QR"', 'warning')
      }
    },
    async share () {
      const payload = { text: this.transfer.share_text }
      if (this.qrBlob) {
        const file = new File([this.qrBlob], `QR_${this.transfer.content}.png`, { type: 'image/png' })
        if (navigator.canShare && navigator.canShare({ files: [file] })) payload.files = [file]
      }
      try { await navigator.share(payload) } catch (e) { /* người dùng huỷ */ }
    },
    download () {
      const a = document.createElement('a')
      a.href = this.qrObjectUrl
      a.download = `QR_${this.transfer.content}.png`
      a.click()
    }
  }
}
</script>

<style scoped>
.pqr { font-size: 15px; line-height: 1.5; color: #2c2c3a; }
.pqr-muted { color: #6b7280; }
.pqr-small { font-size: 13px; }
.center { text-align: center; }
.mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; letter-spacing: .02em; }
.pqr-center { text-align: center; padding: 32px 12px; color: #555; }
.pqr-big { font-size: 34px; margin-bottom: 6px; }
.pqr-spinner { width: 26px; height: 26px; border: 3px solid #e5e7eb; border-top-color: #1e4a7b; border-radius: 50%; animation: pqr-spin 1s linear infinite; margin: 0 auto 8px; }
@keyframes pqr-spin { to { transform: rotate(360deg); } }

.pqr-summary { display: flex; justify-content: space-between; align-items: center; gap: 12px; background: #fff5f5; border: 1px solid #fde2e2; border-radius: 12px; padding: 12px 16px; margin-bottom: 16px; }
.pqr-summary.paid { background: #effaf3; border-color: #c9eed6; }
.pqr-student { font-size: 17px; font-weight: 700; }
.pqr-debt { text-align: right; flex-shrink: 0; }
.pqr-debt-label { font-size: 13px; color: #6b7280; }
.pqr-debt-value { font-size: 24px; font-weight: 800; color: #e04848; line-height: 1.2; }
.pqr-summary.paid .pqr-debt-value { color: #1f9d55; font-size: 18px; }

.pqr-main { display: flex; gap: 20px; }
.pqr-qr { width: 230px; flex-shrink: 0; }
.pqr-qr-frame { border: 2px solid #e8eef6; border-radius: 14px; padding: 8px; min-height: 230px; display: flex; align-items: center; justify-content: center; }
.pqr-qr-frame img { width: 100%; display: block; border-radius: 8px; }
.pqr-nobank { display: flex; flex-direction: column; gap: 4px; text-align: center; padding: 12px; color: #b26b00; font-size: 14px; }
.pqr-nobank span { color: #6b7280; font-size: 13px; }
.pqr-qr .pqr-small { margin-top: 6px; }
.pqr-info { flex: 1; min-width: 0; }
.pqr-row { display: flex; align-items: center; gap: 10px; padding: 8px 0; border-bottom: 1px dashed #eceff3; }
.pqr-label { width: 105px; flex-shrink: 0; color: #6b7280; font-size: 14px; }
.pqr-value { flex: 1; min-width: 0; font-weight: 600; word-break: break-word; }
.pqr-code { background: #fff8ec; border: 1px solid #ffe2b8; border-radius: 10px; padding: 8px 10px; margin-top: 6px; }
.pqr-code { flex-wrap: wrap; row-gap: 2px; }
.pqr-code .pqr-label { width: 100%; }
.pqr-code .pqr-value { color: #d9480f; font-size: 20px; font-weight: 800; white-space: nowrap; word-break: normal; overflow: hidden; text-overflow: ellipsis; }
.pqr-copy { border: 1px solid #c7d3e3; background: #fff; color: #1e4a7b; border-radius: 8px; padding: 4px 12px; font-size: 13px; font-weight: 600; cursor: pointer; flex-shrink: 0; min-width: 56px; }
.pqr-copy.strong { background: #1e4a7b; color: #fff; border-color: #1e4a7b; }
.pqr-note { margin-top: 10px; background: #f3f6fb; border-radius: 8px; padding: 8px 12px; font-size: 13px; color: #4b5563; }

.pqr-send { margin-top: 18px; border-top: 1px solid #eee; padding-top: 14px; }
.pqr-send-title { font-weight: 700; margin-bottom: 8px; }
.pqr-link { display: flex; gap: 8px; margin-bottom: 4px; }
.pqr-link input { flex: 1; min-width: 0; border: 1px solid #d6dde8; border-radius: 8px; padding: 8px 10px; font-size: 14px; color: #374151; background: #f9fafb; }
.pqr-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
.pqr-btn { border: 1px solid #c7d3e3; background: #fff; color: #1e4a7b; border-radius: 8px; padding: 8px 14px; font-size: 14px; font-weight: 600; cursor: pointer; white-space: nowrap; }
.pqr-btn:hover:not(:disabled) { background: #f3f6fb; }
.pqr-btn:disabled { opacity: .45; cursor: default; }
.pqr-btn.primary { background: #1e4a7b; color: #fff; border-color: #1e4a7b; }
.pqr-btn.primary:hover { background: #173b63; }

@media (max-width: 640px) {
  .pqr-main { flex-direction: column; }
  .pqr-qr { width: 100%; max-width: 260px; margin: 0 auto; }
  .pqr-summary { flex-direction: column; align-items: flex-start; }
  .pqr-debt { text-align: left; }
}
</style>
