<template>
  <!-- Popup QR thanh toán dùng chung (chi tiết hợp đồng, danh sách nhập học) -->
  <vs-popup class="payment-qr-popup" title="Thanh toán chuyển khoản QR" :active.sync="visible">
    <payment-qr-panel v-if="visible && agreementId"
      :info-url="`/api/lms/agreements/${agreementId}/payment-link`"
      :qr-url="`/api/lms/agreements/${agreementId}/payment-qr`"
      with-auth />
  </vs-popup>
</template>

<script>
import PaymentQrPanel from './PaymentQrPanel.vue'

export default {
  name: 'PaymentQrPopup',
  components: { PaymentQrPanel },
  props: {
    active: { type: Boolean, default: false },
    agreementId: { type: [Number, String], default: null }
  },
  computed: {
    visible: {
      get () { return this.active },
      set (v) { this.$emit('update:active', v) }
    }
  }
}
</script>

<style>
/* Popup rộng hơn mặc định để đủ chỗ QR + thông tin */
.payment-qr-popup .vs-popup { width: 760px !important; max-width: calc(100vw - 24px); }
</style>
