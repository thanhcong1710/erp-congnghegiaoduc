<template>
  <!-- Ô nhập tiền: hiển thị dạng 16,374,000 khi gõ, v-model trả về số nguyên (rỗng → '') -->
  <input
    type="text"
    inputmode="numeric"
    autocomplete="off"
    :value="display"
    v-bind="$attrs"
    v-on="listeners"
    @input="onInput"
  />
</template>

<script>
function formatDigits(digits) {
  return digits.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

export default {
  name: 'MoneyInput',
  inheritAttrs: false,
  props: {
    value: { type: [Number, String], default: '' },
  },
  computed: {
    display() {
      if (this.value === '' || this.value === null || this.value === undefined) return '';
      const n = Math.round(Number(String(this.value).replace(/,/g, '')));
      if (!isFinite(n)) return '';
      return formatDigits(String(Math.abs(n)));
    },
    listeners() {
      // eslint-disable-next-line no-unused-vars
      const { input, ...rest } = this.$listeners;
      return rest;
    },
  },
  methods: {
    onInput(e) {
      const el = e.target;
      const raw = el.value || '';
      const caret = el.selectionStart == null ? raw.length : el.selectionStart;
      const digitsBeforeCaret = raw.slice(0, caret).replace(/\D/g, '').length;

      const digits = raw.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
      const formatted = digits ? formatDigits(digits) : '';
      el.value = formatted;

      // Giữ con trỏ đúng vị trí sau khi chèn dấu phẩy
      let pos = 0;
      let seen = 0;
      while (pos < formatted.length && seen < digitsBeforeCaret) {
        if (/\d/.test(formatted[pos])) seen++;
        pos++;
      }
      try { el.setSelectionRange(pos, pos); } catch (err) { /* ignore */ }

      this.$emit('input', digits ? Number(digits) : '');
    },
  },
};
</script>
