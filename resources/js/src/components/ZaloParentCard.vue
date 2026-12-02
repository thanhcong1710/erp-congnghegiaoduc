<template>
  <!-- Thẻ Zalo OA trên hồ sơ phụ huynh – tự ẩn khi hệ thống chưa cấu hình Zalo -->
  <div v-if="card" class="zpc">
    <div class="zpc__icon"><i class="feather icon-message-circle"></i></div>
    <div class="zpc__main">
      <div class="zpc__title">
        Zalo OA<template v-if="card.oa && card.oa.name"> · {{ card.oa.name }}</template>
        <span class="zpc__badge" :class="card.followers.length ? 'is-on' : 'is-off'">{{ card.followers.length ? 'Đã liên kết ' + card.followers.length + ' tài khoản' : 'Chưa liên kết' }}</span>
      </div>
      <div v-if="card.followers.length" class="zpc__list">
        <span v-for="f in card.followers" :key="f.id" class="zpc__chip" :title="'Liên kết bằng ' + methodText(f.link_method) + (f.owner_name ? ' · phụ trách: ' + f.owner_name : '')">
          <img v-if="f.avatar" :src="f.avatar" alt="" />
          {{ f.display_name || 'Zalo' }}<i v-if="f.is_follower != 1" class="zpc__unf">(bỏ quan tâm)</i>
        </span>
      </div>
      <div v-else class="zpc__hint">Phụ huynh quan tâm OA và gửi mã <b>LK {{ code || '······' }}</b> để tự liên kết – sau đó nhận xét tuần được gửi thẳng qua Zalo.</div>
    </div>
    <div class="zpc__acts">
      <span v-if="code" class="zpc__code">LK {{ code }}</span>
      <button type="button" class="zpc__btn" @click="getCode(false)"><i class="feather icon-copy"></i>{{ code ? 'Sao chép tin mời' : 'Tạo mã liên kết' }}</button>
    </div>
  </div>
</template>

<script>
import axios from '@/http/axios.js'

export default {
  name: 'ZaloParentCard',
  props: { parentId: { type: [Number, String], required: true } },
  data() {
    return { card: null, code: null }
  },
  watch: { parentId: { immediate: true, handler() { this.load() } } },
  methods: {
    methodText(m) { return { code: 'mã liên kết', shared_phone: 'SĐT chia sẻ', manual: 'thủ công' }[m] || '—' },
    load() {
      if (!this.parentId) return
      axios.g(`/api/zalo/parents/${this.parentId}/card`).then(res => {
        const d = res && res.data
        this.card = d && d.status == 1 ? d.data : null
        this.code = this.card ? this.card.code : null
      }).catch(() => { this.card = null })
    },
    getCode(regenerate) {
      axios.p('/api/zalo/parents/code', { parent_id: this.parentId, regenerate: regenerate ? 1 : 0 }).then(res => {
        const d = res.data || {}
        if (d.status != 1) return this.$vs.notify({ title: 'Lỗi', text: d.message, color: 'danger' })
        this.code = d.data.code
        this.copy(d.data.message)
      })
    },
    copy(text) {
      const done = () => this.$vs.notify({ title: 'Đã sao chép tin mời liên kết', text: 'Gửi cho phụ huynh qua SMS / Zalo để PH quan tâm OA và gửi mã', color: 'success' })
      if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(text).then(done)
      const ta = document.createElement('textarea'); ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0'
      document.body.appendChild(ta); ta.select()
      try { document.execCommand('copy'); done() } catch (e) {}
      document.body.removeChild(ta)
    }
  }
}
</script>

<style scoped>
.zpc { display: flex; align-items: center; gap: 14px; padding: 12px 16px; border: 1.5px solid #bfdbfe; background: linear-gradient(120deg, #eff6ff, #ffffff); border-radius: 14px; margin-bottom: 16px; flex-wrap: wrap; }
.zpc__icon { width: 42px; height: 42px; border-radius: 12px; background: #0068ff; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
.zpc__main { flex: 1; min-width: 260px; }
.zpc__title { font-size: 15px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.zpc__badge { font-size: 13px; font-weight: 700; padding: 2px 10px; border-radius: 999px; white-space: nowrap !important; }
.zpc__badge.is-on { background: #dcfce7; color: #15803d; }
.zpc__badge.is-off { background: #fef3c7; color: #b45309; }
.zpc__list { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 6px; }
.zpc__chip { display: inline-flex; align-items: center; gap: 6px; background: #fff; border: 1px solid #cbd5e1; border-radius: 999px; padding: 2px 10px 2px 3px; font-size: 13px; font-weight: 600; color: #334155; white-space: nowrap; }
.zpc__chip img { width: 22px; height: 22px; border-radius: 50%; }
.zpc__unf { color: #dc2626; font-style: normal; font-weight: 500; }
.zpc__hint { font-size: 13px; color: #475569; margin-top: 4px; }
.zpc__acts { display: flex; align-items: center; gap: 8px; }
.zpc__code { font-family: Menlo, Consolas, monospace; font-size: 15px; font-weight: 800; letter-spacing: 1px; color: #0068ff; background: #fff; border: 1.5px dashed #93c5fd; border-radius: 8px; padding: 4px 10px; white-space: nowrap; }
.zpc__btn { display: inline-flex; align-items: center; gap: 6px; height: 36px; padding: 0 14px; border-radius: 10px; border: 1.5px solid #0068ff; background: #fff; color: #0068ff; font-size: 14px; font-weight: 700; cursor: pointer; white-space: nowrap; }
.zpc__btn:hover { background: #0068ff; color: #fff; }
</style>
