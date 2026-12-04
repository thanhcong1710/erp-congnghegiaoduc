<template>
  <div class="mv" :style="{ background: `rgba(0, 0, 0, ${bgOpacity})` }" @keydown.stop>
    <div class="mv-top" :style="{ opacity: uiOpacity }">
      <span class="mv-count">{{ index + 1 }} / {{ items.length }}</span>
      <span class="mv-caption" v-if="current && current.caption">{{ current.caption }}</span>
      <button type="button" class="mv-close" aria-label="Đóng" @click="$emit('close')"><i class="fa-solid fa-xmark"></i></button>
    </div>

    <div ref="stage" class="mv-stage"
      @touchstart="onStart" @touchmove="onMove" @touchend="onEnd" @touchcancel="onEnd"
      @mousedown="onStart">
      <div class="mv-track" :class="{ 'is-anim': animating }" :style="trackStyle" @transitionend="animating = false">
        <div v-for="(it, i) in items" :key="it.id" class="mv-slide">
          <template v-if="Math.abs(i - index) <= 1">
            <video v-if="it.type === 'video'" :ref="'v' + i" class="mv-media" :src="it.url" :poster="it.poster || null"
              controls playsinline preload="metadata" @click.stop></video>
            <img v-else class="mv-media" :src="it.url" alt="" draggable="false" />
          </template>
        </div>
      </div>
    </div>

    <button v-if="items.length > 1 && index > 0" type="button" class="mv-nav prev" :style="{ opacity: uiOpacity }" aria-label="Ảnh trước" @click="go(index - 1)"><i class="fa-solid fa-chevron-left"></i></button>
    <button v-if="items.length > 1 && index < items.length - 1" type="button" class="mv-nav next" :style="{ opacity: uiOpacity }" aria-label="Ảnh sau" @click="go(index + 1)"><i class="fa-solid fa-chevron-right"></i></button>

    <div v-if="items.length > 1 && items.length <= 20" class="mv-dots" :style="{ opacity: uiOpacity }">
      <span v-for="(it, i) in items" :key="'d' + it.id" :class="{ on: i === index }" @click="go(i)"></span>
    </div>
  </div>
</template>

<script>
/**
 * Trình xem ảnh/video toàn màn hình kiểu Zalo:
 * vuốt trái/phải chuyển ảnh (bám theo ngón tay), vuốt xuống để đóng, phím ← → Esc trên máy tính.
 */
export default {
  name: 'MediaViewer',
  props: {
    items: { type: Array, required: true }, // [{ id, url, type: 'image'|'video', poster, caption }]
    start: { type: Number, default: 0 }
  },
  data() {
    return { index: this.start, dx: 0, dy: 0, drag: null, animating: false, width: window.innerWidth }
  },
  computed: {
    current() { return this.items[this.index] },
    trackStyle() {
      return { transform: `translate3d(${-this.index * this.width + this.dx}px, ${this.dy}px, 0)` }
    },
    // Vuốt xuống → nền mờ dần
    bgOpacity() { return Math.max(0.35, 0.96 - Math.abs(this.dy) / 500) },
    uiOpacity() { return this.dy ? Math.max(0, 1 - Math.abs(this.dy) / 150) : 1 }
  },
  watch: {
    index(n, o) { this.pauseVideo(o) }
  },
  mounted() {
    this._overflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    window.addEventListener('keydown', this.onKey)
    window.addEventListener('resize', this.onResize)
    window.addEventListener('mousemove', this.onMove)
    window.addEventListener('mouseup', this.onEnd)
  },
  beforeDestroy() {
    document.body.style.overflow = this._overflow || ''
    window.removeEventListener('keydown', this.onKey)
    window.removeEventListener('resize', this.onResize)
    window.removeEventListener('mousemove', this.onMove)
    window.removeEventListener('mouseup', this.onEnd)
  },
  methods: {
    onResize() { this.width = window.innerWidth },
    onKey(e) {
      if (e.key === 'ArrowLeft') this.go(this.index - 1)
      else if (e.key === 'ArrowRight') this.go(this.index + 1)
      else if (e.key === 'Escape') this.$emit('close')
    },
    pauseVideo(i) {
      const el = this.$refs['v' + i]
      const v = Array.isArray(el) ? el[0] : el
      if (v && !v.paused) v.pause()
    },
    go(i) {
      this.animating = true
      this.index = Math.max(0, Math.min(this.items.length - 1, i))
      this.dx = 0
      this.dy = 0
    },
    point(e) {
      const t = e.touches ? e.touches[0] : e
      return { x: t.clientX, y: t.clientY }
    },
    onStart(e) {
      if (e.touches && e.touches.length > 1) return // 2 ngón (zoom) → bỏ qua
      if (!e.touches && e.button !== 0) return
      // Không cướp thao tác trên thanh điều khiển video (tua, âm lượng)
      if (e.target.tagName === 'VIDEO' && !e.touches) return
      const p = this.point(e)
      this.drag = { x: p.x, y: p.y, t: Date.now(), axis: null }
      this.animating = false
    },
    onMove(e) {
      if (!this.drag) return
      const p = this.point(e)
      const mx = p.x - this.drag.x, my = p.y - this.drag.y
      if (!this.drag.axis) {
        if (Math.abs(mx) < 8 && Math.abs(my) < 8) return
        this.drag.axis = Math.abs(mx) >= Math.abs(my) ? 'x' : 'y'
      }
      if (e.cancelable) e.preventDefault()
      if (this.drag.axis === 'x') {
        // Ảnh đầu/cuối: kéo nặng tay (hiệu ứng đàn hồi)
        const edge = (this.index === 0 && mx > 0) || (this.index === this.items.length - 1 && mx < 0)
        this.dx = edge ? mx / 3 : mx
      } else {
        this.dy = my
      }
    },
    onEnd() {
      if (!this.drag) return
      const d = this.drag
      this.drag = null
      if (!d.axis) return
      const dt = Math.max(1, Date.now() - d.t)
      if (d.axis === 'x') {
        const fast = Math.abs(this.dx) / dt > 0.4 // vuốt nhanh
        let next = this.index
        if (this.dx < -this.width / 4 || (fast && this.dx < -20)) next++
        else if (this.dx > this.width / 4 || (fast && this.dx > 20)) next--
        this.go(next)
      } else if (Math.abs(this.dy) > 120 || Math.abs(this.dy) / dt > 0.5) {
        this.$emit('close')
      } else {
        this.go(this.index)
      }
    }
  }
}
</script>

<style scoped>
.mv { position: fixed; inset: 0; z-index: 99999; display: flex; flex-direction: column; user-select: none; -webkit-user-select: none; }
.mv-top { position: absolute; top: 0; left: 0; right: 0; z-index: 3; display: flex; align-items: center; gap: 12px; padding: 12px 14px; color: #fff;
  background: linear-gradient(rgba(0, 0, 0, .55), rgba(0, 0, 0, 0)); }
.mv-count { font-size: 15px; font-weight: 700; white-space: nowrap; }
.mv-caption { font-size: 14px; color: #e2e8f0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.mv-close { margin-left: auto; width: 40px; height: 40px; border-radius: 50%; border: 0; background: rgba(255, 255, 255, .16); color: #fff; font-size: 18px; cursor: pointer; flex-shrink: 0; }
.mv-stage { flex: 1; overflow: hidden; touch-action: none; cursor: grab; }
.mv-stage:active { cursor: grabbing; }
.mv-track { display: flex; height: 100%; will-change: transform; }
.mv-track.is-anim { transition: transform .3s cubic-bezier(.22, .61, .36, 1); }
.mv-slide { flex: 0 0 100vw; width: 100vw; height: 100%; display: flex; align-items: center; justify-content: center; }
.mv-media { max-width: 100vw; max-height: 100%; object-fit: contain; display: block; -webkit-user-drag: none; }
video.mv-media { width: 100vw; max-height: calc(100% - 120px); background: #000; }
.mv-nav { position: absolute; top: 50%; transform: translateY(-50%); z-index: 3; width: 46px; height: 46px; border-radius: 50%; border: 0;
  background: rgba(255, 255, 255, .16); color: #fff; font-size: 18px; cursor: pointer; }
.mv-nav.prev { left: 14px; }
.mv-nav.next { right: 14px; }
.mv-dots { position: absolute; bottom: 18px; left: 0; right: 0; z-index: 3; display: flex; justify-content: center; gap: 6px; pointer-events: none; }
.mv-dots span { width: 7px; height: 7px; border-radius: 50%; background: rgba(255, 255, 255, .4); pointer-events: auto; cursor: pointer; transition: all .2s; }
.mv-dots span.on { background: #fff; width: 18px; border-radius: 4px; }
@media (max-width: 720px) {
  .mv-nav { display: none; } /* điện thoại: dùng vuốt */
}
</style>
