<template>
  <div class="payment-qr-panel">
    <div v-if="debt <= 0 && loaded" class="text-center text-success py-6">
      <i class="fa-solid fa-circle-check text-4xl mb-2"></i>
      <div class="font-semibold">Hợp đồng đã thanh toán đủ, không còn công nợ.</div>
    </div>

    <template v-else>
      <!-- Chọn thanh toán toàn bộ hoặc đặt cọc -->
      <div class="flex flex-wrap items-center mb-3">
        <vs-radio v-model="mode" vs-value="full" class="mr-6 mb-2">Thanh toán toàn bộ ({{ debt | money }})</vs-radio>
        <vs-radio v-model="mode" vs-value="deposit" class="mb-2">Đặt cọc / trả một phần</vs-radio>
      </div>
      <div v-if="mode === 'deposit'" class="mb-3">
        <label>Số tiền muốn chuyển (tối đa {{ debt | money }})</label>
        <input class="vs-inputx vs-input--input normal" inputmode="numeric" :value="depositText"
          @input="onDepositInput($event.target.value)" placeholder="Nhập số tiền" />
      </div>

      <div v-if="error" class="text-danger mb-3">{{ error }}</div>

      <div v-if="transfer" class="vx-row">
        <div class="vx-col md:w-1/2 w-full text-center mb-4">
          <img v-if="qrObjectUrl" :src="qrObjectUrl" alt="QR chuyển khoản" class="qr-img" />
          <div v-else-if="!transfer.bank" class="text-warning py-8">Chưa cấu hình tài khoản ngân hàng nhận tiền.</div>
          <div v-else class="py-8">Đang tạo mã QR...</div>
        </div>
        <div class="vx-col md:w-1/2 w-full mb-4">
          <table class="w-full info-table">
            <tr v-if="transfer.bank"><td>Ngân hàng</td><td>{{ transfer.bank.bank_name }}</td></tr>
            <tr v-if="transfer.bank">
              <td>Số tài khoản</td>
              <td><b>{{ transfer.bank.account_no }}</b>
                <i class="fa-regular fa-copy cursor-pointer ml-1" @click="copyText(transfer.bank.account_no, 'số tài khoản')"></i></td>
            </tr>
            <tr v-if="transfer.bank"><td>Chủ tài khoản</td><td>{{ transfer.bank.account_name }}</td></tr>
            <tr>
              <td>Số tiền</td>
              <td><b class="text-primary">{{ transfer.amount | money }}</b>
                <i class="fa-regular fa-copy cursor-pointer ml-1" @click="copyText(String(transfer.amount), 'số tiền')"></i></td>
            </tr>
            <tr>
              <td>Nội dung CK</td>
              <td><b class="text-danger">{{ transfer.content }}</b>
                <i class="fa-regular fa-copy cursor-pointer ml-1" @click="copyText(transfer.content, 'nội dung chuyển khoản')"></i></td>
            </tr>
          </table>
          <div class="text-sm text-warning mt-2">Vui lòng giữ nguyên nội dung chuyển khoản để hệ thống tự xác nhận thanh toán.</div>

          <!-- Chia sẻ qua Zalo: copy text / copy ảnh / share trên điện thoại -->
          <div class="flex flex-wrap mt-4">
            <vs-button size="small" class="mr-2 mb-2" icon-pack="feather" icon="icon-copy" @click="copyText(transfer.share_text, 'thông tin chuyển khoản')">Copy nội dung CK</vs-button>
            <vs-button size="small" class="mr-2 mb-2" color="success" icon-pack="feather" icon="icon-image" :disabled="!qrBlob" @click="copyImage">Copy ảnh QR</vs-button>
            <vs-button v-if="canShareFiles" size="small" class="mr-2 mb-2" color="warning" icon-pack="feather" icon="icon-share-2" @click="share">Chia sẻ (Zalo...)</vs-button>
            <vs-button size="small" class="mr-2 mb-2" type="border" icon-pack="feather" icon="icon-download" :disabled="!qrBlob" @click="download">Tải ảnh QR</vs-button>
            <vs-button v-if="showLink" size="small" class="mb-2" type="border" icon-pack="feather" icon="icon-link" @click="copyText(transfer.public_url, 'link thanh toán')">Copy link thanh toán</vs-button>
          </div>
        </div>
      </div>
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
    withAuth: { type: Boolean, default: false },
    showLink: { type: Boolean, default: true }
  },
  filters: {
    money: v => Number(v || 0).toLocaleString('vi-VN') + 'đ'
  },
  data () {
    return {
      mode: 'full',
      depositAmount: 0,
      debt: 0,
      loaded: false,
      transfer: null,
      error: '',
      qrBlob: null,
      qrObjectUrl: '',
      timer: null
    }
  },
  computed: {
    depositText () {
      return this.depositAmount ? Number(this.depositAmount).toLocaleString('vi-VN') : ''
    },
    canShareFiles () {
      return typeof navigator !== 'undefined' && !!navigator.share && !!navigator.canShare
    },
    amountParam () {
      return this.mode === 'deposit' ? { amount: this.depositAmount } : {}
    }
  },
  watch: {
    mode () { this.load() },
    infoUrl () { this.load() }
  },
  mounted () { this.load() },
  beforeDestroy () { this.revokeQr() },
  methods: {
    headers () {
      return this.withAuth ? { Authorization: `Bearer ${localStorage.getItem('accessToken')}` } : {}
    },
    onDepositInput (value) {
      // Chỉ giữ chữ số, tự định dạng hàng nghìn
      this.depositAmount = parseInt(String(value).replace(/\D/g, ''), 10) || 0
      clearTimeout(this.timer)
      this.timer = setTimeout(this.load, 600)
    },
    load () {
      this.error = ''
      if (this.mode === 'deposit' && !this.depositAmount) {
        this.transfer = null
        this.revokeQr()
        return
      }
      axios.get(this.infoUrl, { params: this.amountParam, headers: this.headers() }).then(res => {
        const data = res.data.data || {}
        if (!data.agreement) {
          // Link sai / hợp đồng không tồn tại → báo lỗi, không hiển thị "đã thanh toán đủ"
          this.loaded = false
          this.transfer = null
          this.revokeQr()
          this.error = res.data.message || 'Không tìm thấy thông tin thanh toán.'
          return
        }
        this.loaded = true
        this.debt = data.agreement ? Number(data.agreement.debt) : 0
        this.transfer = data.transfer
        this.error = data.transfer ? '' : res.data.message
        this.$emit('loaded', data)
        if (this.transfer && this.transfer.bank) this.loadQr()
        else this.revokeQr()
      }).catch(() => { this.error = 'Không tải được thông tin thanh toán, vui lòng thử lại.' })
    },
    loadQr () {
      this.revokeQr()
      axios.get(this.qrUrl, { params: this.amountParam, headers: this.headers(), responseType: 'blob' }).then(res => {
        this.qrBlob = res.data
        this.qrObjectUrl = URL.createObjectURL(res.data)
      }).catch(() => { this.error = 'Không tạo được ảnh QR, vui lòng thử lại.' })
    },
    revokeQr () {
      if (this.qrObjectUrl) URL.revokeObjectURL(this.qrObjectUrl)
      this.qrObjectUrl = ''
      this.qrBlob = null
    },
    notify (text, color = 'success') {
      if (this.$vs && this.$vs.notify) this.$vs.notify({ text, color, position: 'top-center' })
    },
    async copyText (text, label) {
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
      this.notify(`Đã copy ${label}`)
    },
    async copyImage () {
      try {
        // eslint-disable-next-line no-undef
        await navigator.clipboard.write([new ClipboardItem({ 'image/png': this.qrBlob })])
        this.notify('Đã copy ảnh QR, dán (Ctrl+V) vào Zalo để gửi')
      } catch (e) {
        this.notify('Trình duyệt không hỗ trợ copy ảnh, vui lòng dùng "Tải ảnh QR"', 'warning')
      }
    },
    async share () {
      const file = this.qrBlob ? new File([this.qrBlob], `QR_${this.transfer.content}.png`, { type: 'image/png' }) : null
      const payload = { text: this.transfer.share_text }
      if (file && navigator.canShare({ files: [file] })) payload.files = [file]
      try {
        await navigator.share(payload)
      } catch (e) {
        if (e && e.name !== 'AbortError') this.copyText(this.transfer.share_text, 'thông tin chuyển khoản')
      }
    },
    download () {
      const a = document.createElement('a')
      a.href = this.qrObjectUrl
      a.download = `QR_${this.transfer.content}_${this.transfer.amount}.png`
      a.click()
    }
  }
}
</script>

<style scoped>
.qr-img { max-width: 300px; width: 100%; border-radius: 8px; }
.info-table td { padding: 6px 4px; vertical-align: top; }
.info-table td:first-child { color: #888; width: 40%; }
</style>
