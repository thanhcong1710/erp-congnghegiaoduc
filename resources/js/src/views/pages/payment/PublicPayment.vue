<template>
  <div class="pay-page">
    <div class="topbar">
      <div class="topbar-inner">
        <img :src="logo" alt="CHAM TOEIC" class="logo" />
        <span class="topbar-tag">💳 Thanh toán học phí</span>
      </div>
    </div>

    <main class="pay-main">
      <section v-if="agreement" class="card mb-4">
        <div class="student">{{ agreement.student_name }}</div>
        <div class="muted">Hợp đồng {{ agreement.code }} · {{ agreement.tuition_fee_name || agreement.product_name }}</div>
        <div class="muted" v-if="agreement.branch_name">{{ agreement.branch_name }}</div>
        <div class="amounts">
          <div><span class="muted">Học phí</span><b>{{ money(agreement.must_charge) }}</b></div>
          <div><span class="muted">Còn phải đóng</span><b class="debt">{{ money(agreement.debt) }}</b></div>
        </div>
      </section>

      <section class="card">
        <payment-qr-panel :info-url="`/api/pay-public/${token}`" :qr-url="`/api/pay-public/${token}/qr`"
          :show-link="false" @loaded="onLoaded" />
      </section>

      <p class="note">Sau khi chuyển khoản thành công, hệ thống sẽ tự động xác nhận và cập nhật hợp đồng.
        Nếu cần hỗ trợ, vui lòng liên hệ trung tâm.</p>
    </main>
  </div>
</template>

<script>
import logo from '@assets/images/logo/logo.png'
import PaymentQrPanel from '@/components/PaymentQrPanel.vue'

export default {
  components: { PaymentQrPanel },
  data () {
    return { logo, agreement: null }
  },
  computed: {
    token () { return this.$route.params.token }
  },
  created () {
    document.title = 'Thanh toán học phí – CHAM TOEIC'
  },
  methods: {
    onLoaded (data) { this.agreement = data.agreement || null },
    money (v) { return Number(v || 0).toLocaleString('vi-VN') + 'đ' }
  }
}
</script>

<style scoped>
.pay-page { min-height: 100vh; background: #f4f6fb; }
.topbar { background: #fff; box-shadow: 0 1px 4px rgba(0, 0, 0, .06); }
.topbar-inner { max-width: 760px; margin: 0 auto; padding: 10px 16px; display: flex; align-items: center; justify-content: space-between; }
.logo { height: 36px; }
.topbar-tag { font-weight: 600; color: #555; }
.pay-main { max-width: 760px; margin: 0 auto; padding: 16px; }
.card { background: #fff; border-radius: 12px; padding: 16px; box-shadow: 0 2px 8px rgba(0, 0, 0, .05); }
.student { font-size: 1.2rem; font-weight: 700; }
.muted { color: #888; font-size: .9rem; }
.amounts { display: flex; gap: 24px; margin-top: 12px; flex-wrap: wrap; }
.amounts div { display: flex; flex-direction: column; }
.debt { color: #ea5455; font-size: 1.1rem; }
.note { color: #888; font-size: .85rem; text-align: center; margin-top: 16px; }
</style>
