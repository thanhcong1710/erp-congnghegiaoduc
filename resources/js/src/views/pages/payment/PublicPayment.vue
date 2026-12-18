<template>
  <div class="pay-page">
    <header class="topbar">
      <div class="topbar-inner">
        <img :src="logo" alt="CHAM TOEIC" class="logo" />
        <span class="secure">🔒 Thanh toán học phí</span>
      </div>
    </header>

    <main class="pay-main">
      <!-- Đang tải -->
      <div v-if="state === 'loading'" class="card center muted py-xl">
        <div class="spinner"></div>Đang tải thông tin thanh toán...
      </div>

      <!-- Link lỗi -->
      <div v-else-if="state === 'error'" class="card center py-xl">
        <div class="big-icon">🔗</div>
        <h2>Không mở được link thanh toán</h2>
        <p class="muted">{{ error }}</p>
        <p class="muted">Vui lòng liên hệ trung tâm để được gửi lại link.</p>
      </div>

      <template v-else>
        <!-- Thông tin học viên + công nợ -->
        <section class="card summary">
          <div class="student-row">
            <div class="avatar">{{ initials }}</div>
            <div class="min-w-0">
              <div class="student-name">{{ agreement.student_name }}</div>
              <div class="muted small">HĐ {{ agreement.code }} · {{ agreement.tuition_fee_name || agreement.product_name }}</div>
            </div>
          </div>
          <div class="debt-box" :class="{ paid: isPaid }">
            <div class="debt-label">{{ isPaid ? 'Trạng thái' : 'Số tiền còn phải đóng' }}</div>
            <div class="debt-value">{{ isPaid ? 'Đã đóng đủ học phí' : money(agreement.debt) }}</div>
            <div class="progress"><div class="progress-bar" :style="{ width: paidPercent + '%' }"></div></div>
            <div class="progress-text">
              <span>Đã đóng {{ money(paidAmount) }}</span>
              <span>Học phí {{ money(agreement.must_charge) }}</span>
            </div>
          </div>
          <transition name="fade">
            <div v-if="justReceived" class="received">✅ Đã nhận {{ money(justReceived) }}. Cảm ơn bạn!</div>
          </transition>
        </section>

        <!-- Đã đóng đủ -->
        <section v-if="isPaid" class="card center py-xl">
          <div class="big-icon">🎉</div>
          <h2>Hợp đồng đã được thanh toán đủ</h2>
          <p class="muted">Bạn không cần chuyển khoản thêm. Cảm ơn bạn đã đồng hành cùng CHAM TOEIC!</p>
        </section>

        <!-- Chưa cấu hình ngân hàng / lỗi khác -->
        <section v-else-if="!transfer || !transfer.bank" class="card center py-xl">
          <div class="big-icon">🏦</div>
          <h2>Chưa thể thanh toán trực tuyến</h2>
          <p class="muted">{{ error || 'Trung tâm chưa cấu hình tài khoản nhận tiền. Vui lòng liên hệ trung tâm.' }}</p>
        </section>

        <!-- QR + thông tin chuyển khoản -->
        <section v-else class="card pay-card">
          <div class="qr-col">
            <div class="qr-frame">
              <img v-if="qrObjectUrl" :src="qrObjectUrl" alt="Mã QR chuyển khoản" class="qr-img" />
              <div v-else class="qr-placeholder"><div class="spinner"></div></div>
            </div>
            <div class="qr-hint">Mở <b>ứng dụng ngân hàng</b> → <b>Quét QR</b></div>
            <button class="btn btn-outline w-full" :disabled="!qrBlob" @click="saveQr">⬇️ Lưu ảnh QR</button>
            <div class="muted tiny center mt-2">Trên điện thoại: lưu ảnh rồi chọn "Quét từ ảnh" trong app ngân hàng.</div>
          </div>

          <div class="info-col">
            <h3>Thông tin chuyển khoản</h3>
            <div class="info-row">
              <span class="info-label">Ngân hàng</span>
              <span class="info-value">{{ transfer.bank.bank_name }}</span>
            </div>
            <div class="info-row">
              <span class="info-label">Số tài khoản</span>
              <span class="info-value mono">{{ transfer.bank.account_no }}</span>
              <button class="copy" @click="copy(transfer.bank.account_no, 'số tài khoản')">{{ copied === 'số tài khoản' ? '✓' : 'Copy' }}</button>
            </div>
            <div class="info-row">
              <span class="info-label">Chủ tài khoản</span>
              <span class="info-value">{{ transfer.bank.account_name }}</span>
            </div>
            <div class="info-row">
              <span class="info-label">Số tiền</span>
              <span class="info-value">
                <b>{{ money(agreement.debt) }}</b>
                <span class="muted tiny block">Có thể chuyển một phần (đặt cọc)</span>
              </span>
              <button class="copy" @click="copy(String(agreement.debt), 'số tiền')">{{ copied === 'số tiền' ? '✓' : 'Copy' }}</button>
            </div>
            <div class="info-row highlight">
              <span class="info-label">Nội dung CK</span>
              <span class="info-value mono content-code">{{ transfer.content }}</span>
              <button class="copy strong" @click="copy(transfer.content, 'nội dung')">{{ copied === 'nội dung' ? '✓' : 'Copy' }}</button>
            </div>
            <div class="warn-box">⚠️ <b>Giữ nguyên nội dung chuyển khoản</b> <span class="mono">{{ transfer.content }}</span> để hệ thống tự xác nhận thanh toán.</div>
            <button class="btn btn-primary w-full mt-3" @click="copy(transfer.share_text, 'thông tin')">
              {{ copied === 'thông tin' ? '✓ Đã copy' : '📋 Copy thông tin chuyển khoản' }}
            </button>
          </div>
        </section>

        <!-- Các bước -->
        <section v-if="!isPaid && transfer && transfer.bank" class="card steps">
          <div class="step"><span>1</span>Quét mã QR (hoặc nhập số tài khoản)</div>
          <div class="step"><span>2</span>Nhập số tiền muốn đóng</div>
          <div class="step"><span>3</span>Giữ nguyên nội dung CK và xác nhận</div>
          <div class="muted small mt-2">Hệ thống tự cập nhật sau vài phút khi nhận được tiền – trang này tự làm mới.</div>
        </section>

        <p class="footer-note">Cần hỗ trợ? Vui lòng liên hệ {{ agreement.branch_name || 'trung tâm' }}.</p>
      </template>
    </main>
  </div>
</template>

<script>
import axios from 'axios'
import logo from '@assets/images/logo/logo.png'

export default {
  data () {
    return {
      logo,
      state: 'loading',
      error: '',
      agreement: null,
      transfer: null,
      qrBlob: null,
      qrObjectUrl: '',
      copied: '',
      justReceived: 0,
      pollTimer: null
    }
  },
  computed: {
    token () { return this.$route.params.token },
    isPaid () { return this.agreement && Number(this.agreement.debt) <= 0 },
    paidAmount () { return Math.max(0, Number(this.agreement.must_charge) - Number(this.agreement.debt)) },
    paidPercent () {
      const must = Number(this.agreement.must_charge)
      return must > 0 ? Math.min(100, Math.round(this.paidAmount * 100 / must)) : 100
    },
    initials () {
      const parts = String(this.agreement.student_name || '').trim().split(/\s+/)
      return parts.length ? parts[parts.length - 1].charAt(0).toUpperCase() : '?'
    }
  },
  created () {
    document.title = 'Thanh toán học phí – CHAM TOEIC'
    this.load(true)
    // Tự làm mới để học viên thấy ngay khi hệ thống nhận được tiền
    this.pollTimer = setInterval(() => { if (!document.hidden && !this.isPaid) this.load(false) }, 10000)
  },
  beforeDestroy () {
    clearInterval(this.pollTimer)
    if (this.qrObjectUrl) URL.revokeObjectURL(this.qrObjectUrl)
  },
  methods: {
    money (v) { return Number(v || 0).toLocaleString('vi-VN') + 'đ' },
    load (first) {
      axios.get(`/api/pay-public/${this.token}`, { params: first ? {} : { poll: 1 } }).then(res => {
        const data = res.data.data || {}
        if (!data.agreement) {
          if (first) { this.state = 'error'; this.error = res.data.message || 'Link không hợp lệ.' }
          return
        }
        // Công nợ giảm so với lần trước → báo đã nhận tiền
        if (!first && this.agreement && Number(data.agreement.debt) < Number(this.agreement.debt)) {
          this.justReceived = Number(this.agreement.debt) - Number(data.agreement.debt)
          setTimeout(() => { this.justReceived = 0 }, 15000)
        }
        this.agreement = data.agreement
        this.transfer = data.transfer
        this.error = data.transfer ? '' : res.data.message
        this.state = 'ready'
        if (first && this.transfer && this.transfer.bank) this.loadQr()
      }).catch(() => {
        if (first) { this.state = 'error'; this.error = 'Không tải được thông tin, vui lòng thử lại.' }
      })
    },
    loadQr () {
      axios.get(`/api/pay-public/${this.token}/qr`, { responseType: 'blob' }).then(res => {
        this.qrBlob = res.data
        this.qrObjectUrl = URL.createObjectURL(res.data)
      }).catch(() => {})
    },
    async copy (text, label) {
      try {
        await navigator.clipboard.writeText(text)
      } catch (e) {
        const el = document.createElement('textarea')
        el.value = text
        document.body.appendChild(el)
        el.select()
        document.execCommand('copy')
        document.body.removeChild(el)
      }
      this.copied = label
      setTimeout(() => { if (this.copied === label) this.copied = '' }, 2000)
    },
    async saveQr () {
      const name = `QR_${this.transfer.content}.png`
      // Điện thoại: mở bảng chia sẻ để "Lưu hình ảnh"; máy tính: tải file
      const file = new File([this.qrBlob], name, { type: 'image/png' })
      if (navigator.canShare && navigator.canShare({ files: [file] }) && /Android|iPhone|iPad/i.test(navigator.userAgent)) {
        try { await navigator.share({ files: [file] }); return } catch (e) { if (e && e.name === 'AbortError') return }
      }
      const a = document.createElement('a')
      a.href = this.qrObjectUrl
      a.download = name
      a.click()
    }
  }
}
</script>

<style scoped>
.pay-page { font-size: 16px; line-height: 1.5; min-height: 100vh; background: linear-gradient(180deg, #eaf0f8 0, #f5f7fb 260px); color: #1f2937; }
.topbar { background: #fff; box-shadow: 0 1px 4px rgba(0, 0, 0, .05); }
.topbar-inner { max-width: 880px; margin: 0 auto; padding: 10px 16px; display: flex; align-items: center; justify-content: space-between; }
.logo { height: 34px; }
.secure { font-size: 15px; font-weight: 600; color: #1e4a7b; }
.pay-main { max-width: 880px; margin: 0 auto; padding: 16px; }
.card { background: #fff; border-radius: 16px; padding: 20px; box-shadow: 0 4px 20px rgba(30, 74, 123, .07); margin-bottom: 14px; }
.center { text-align: center; }
.py-xl { padding-top: 40px; padding-bottom: 40px; }
.muted { color: #6b7280; }
.small { font-size: 15px; }
.tiny { font-size: 13px; }
.block { display: block; }
.mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; letter-spacing: .02em; }
.big-icon { font-size: 42px; margin-bottom: 8px; }
h2 { font-size: 21px; font-weight: 700; margin-bottom: 6px; }
h3 { font-size: 18px; font-weight: 700; margin-bottom: 10px; }

/* Tóm tắt công nợ */
.student-row { display: flex; align-items: center; gap: 12px; margin-bottom: 14px; }
.avatar { width: 44px; height: 44px; border-radius: 50%; background: #1e4a7b; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; flex-shrink: 0; }
.student-name { font-size: 20px; font-weight: 700; }
.debt-box { background: #fff5f5; border: 1px solid #fde2e2; border-radius: 12px; padding: 14px 16px; }
.debt-box.paid { background: #effaf3; border-color: #c9eed6; }
.debt-label { font-size: 15px; color: #6b7280; }
.debt-value { font-size: 34px; font-weight: 800; color: #e04848; line-height: 1.2; margin: 2px 0 10px; }
.debt-box.paid .debt-value { color: #1f9d55; font-size: 24px; }
.progress { height: 8px; background: #e5e7eb; border-radius: 4px; overflow: hidden; }
.progress-bar { height: 100%; background: linear-gradient(90deg, #28c76f, #48da89); transition: width .6s; }
.progress-text { display: flex; justify-content: space-between; font-size: 14px; color: #6b7280; margin-top: 6px; }
.received { margin-top: 12px; background: #effaf3; color: #1f9d55; border-radius: 10px; padding: 10px 12px; font-weight: 600; }

/* QR + thông tin */
.pay-card { display: flex; gap: 24px; }
.qr-col { width: 280px; flex-shrink: 0; }
.qr-frame { border: 2px solid #e8eef6; border-radius: 16px; padding: 10px; background: #fff; }
.qr-img { width: 100%; display: block; border-radius: 8px; }
.qr-placeholder { aspect-ratio: 1; display: flex; align-items: center; justify-content: center; }
.qr-hint { text-align: center; margin: 10px 0; font-size: 16px; }
.info-col { flex: 1; min-width: 0; }
.info-row { display: flex; align-items: center; gap: 10px; padding: 10px 0; border-bottom: 1px dashed #eceff3; }
.info-label { width: 120px; flex-shrink: 0; color: #6b7280; font-size: 15px; }
.info-value { font-size: 17px; flex: 1; min-width: 0; font-weight: 600; word-break: break-word; }
.info-row.highlight { background: #fff8ec; border: 1px solid #ffe2b8; border-radius: 10px; padding: 10px; margin-top: 6px; }
.content-code { color: #d9480f; font-size: 21px; font-weight: 800; }
.copy { border: 1px solid #c7d3e3; background: #fff; color: #1e4a7b; border-radius: 8px; padding: 6px 14px; font-size: 15px; font-weight: 600; cursor: pointer; flex-shrink: 0; min-width: 58px; }
.copy.strong { background: #1e4a7b; color: #fff; border-color: #1e4a7b; }
.warn-box { margin-top: 12px; background: #fffbea; border-radius: 10px; padding: 10px 12px; font-size: 15px; color: #8a5a00; }
.btn { border-radius: 10px; padding: 11px 14px; font-weight: 600; cursor: pointer; font-size: 17px; }
.btn:disabled { opacity: .5; cursor: default; }
.btn-primary { background: #1e4a7b; color: #fff; border: none; }
.btn-outline { background: #fff; color: #1e4a7b; border: 1px solid #1e4a7b; }
.w-full { width: 100%; }
.mt-2 { margin-top: 8px; }
.mt-3 { margin-top: 12px; }

/* Các bước */
.steps .step { font-size: 17px; display: flex; align-items: center; gap: 10px; padding: 6px 0; }
.steps .step span { width: 26px; height: 26px; border-radius: 50%; background: #e8eef6; color: #1e4a7b; font-weight: 700; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 15px; }
.footer-note { text-align: center; color: #6b7280; font-size: 15px; margin: 8px 0 24px; }

.spinner { width: 28px; height: 28px; border: 3px solid #e5e7eb; border-top-color: #1e4a7b; border-radius: 50%; animation: spin 1s linear infinite; margin: 0 auto 10px; }
@keyframes spin { to { transform: rotate(360deg); } }
.fade-enter-active, .fade-leave-active { transition: opacity .4s; }
.fade-enter, .fade-leave-to { opacity: 0; }

@media (max-width: 640px) {
  .pay-main { padding: 12px; }
  .card { padding: 16px; border-radius: 14px; }
  .pay-card { flex-direction: column; gap: 16px; }
  .qr-col { width: 100%; max-width: 300px; margin: 0 auto; }
  .debt-value { font-size: 30px; }
  .info-label { width: 100px; font-size: 14px; }
  .info-value { font-size: 16px; }
}
</style>
