<template>
  <!-- Ảnh minh hoạ: bấm để phóng to, Esc hoặc bấm lần nữa để đóng -->
  <figure class="gf" :class="{ phone }">
    <button type="button" class="gf-btn" :aria-label="`Phóng to ảnh: ${alt}`" @click="open">
      <img :src="src" :alt="alt" loading="lazy" />
    </button>
    <figcaption v-if="$slots.default"><slot /></figcaption>
    <div v-if="zoom" class="gf-zoom" role="dialog" aria-modal="true" @click="close">
      <img :src="src" :alt="alt" />
      <button ref="close" type="button" class="gf-close" aria-label="Đóng ảnh">×</button>
    </div>
  </figure>
</template>

<script>
export default {
  props: {
    src: { type: String, required: true },
    alt: { type: String, required: true },
    phone: { type: Boolean, default: false }
  },
  data () { return { zoom: false } },
  beforeDestroy () { document.removeEventListener('keydown', this.onKey) },
  methods: {
    open () {
      this.zoom = true
      document.addEventListener('keydown', this.onKey)
      this.$nextTick(() => this.$refs.close && this.$refs.close.focus())
    },
    close () {
      this.zoom = false
      document.removeEventListener('keydown', this.onKey)
    },
    onKey (e) { if (e.key === 'Escape') this.close() }
  }
}
</script>

<style scoped>
.gf { margin: 16px 0; }
.gf-btn { display: block; width: 100%; padding: 0; border: 0; background: none; cursor: zoom-in; }
.gf-btn img { display: block; width: 100%; border-radius: 12px; border: 1px solid #dfe6ef; }
.gf-btn:focus-visible { outline: 3px solid #7fa8d6; outline-offset: 3px; border-radius: 12px; }
.gf.phone { margin: 0; }
.gf.phone .gf-btn { max-width: 260px; margin: 0 auto; }
.gf.phone .gf-btn img { border: 0; border-radius: 0; }
figcaption { margin-top: 10px; font-size: 14px; line-height: 1.5; color: #5b6675; text-align: center; }
.gf-zoom { position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 99999; background: rgba(15, 23, 36, .88); display: flex; align-items: center; justify-content: center; padding: 20px; cursor: zoom-out; }
.gf-zoom img { max-width: 100%; max-height: 100%; border-radius: 10px; }
.gf-close { position: absolute; top: 14px; right: 14px; width: 44px; height: 44px; border: 0; border-radius: 50%; background: #fff; color: #1f2937; font-size: 26px; line-height: 1; cursor: pointer; }
</style>
