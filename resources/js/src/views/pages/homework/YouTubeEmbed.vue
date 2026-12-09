<template>
  <div :class="['yt', { locked }]">
    <!-- Đã bấm phát: nhúng trình phát YouTube ngay trên trang -->
    <iframe v-if="playing" :src="embedSrc" :title="label" frameborder="0" allowfullscreen
      allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe>

    <!-- Chưa phát: ảnh bìa + nút play (tải nhẹ, chỉ load player khi cần) -->
    <button v-else type="button" class="yt-cover" :disabled="locked" @click="play">
      <img v-if="videoId" :src="`https://i.ytimg.com/vi/${videoId}/hqdefault.jpg`" alt="" loading="lazy" />
      <span class="yt-shade"></span>
      <span v-if="label" class="yt-label">{{ label }}</span>
      <span class="yt-play">
        <template v-if="locked">🔒</template>
        <svg v-else viewBox="0 0 68 48" width="68" height="48"><path d="M66.5 7.7a8.5 8.5 0 0 0-6-6C55.2.3 34 .3 34 .3s-21.2 0-26.5 1.4a8.5 8.5 0 0 0-6 6C.1 13 .1 24 .1 24s0 11 1.4 16.3a8.5 8.5 0 0 0 6 6C12.8 47.7 34 47.7 34 47.7s21.2 0 26.5-1.4a8.5 8.5 0 0 0 6-6C67.9 35 67.9 24 67.9 24s0-11-1.4-16.3z" fill="#e00"/><path d="M45 24 27 14v20z" fill="#fff"/></svg>
      </span>
      <span v-if="locked && lockText" class="yt-lock-text">{{ lockText }}</span>
    </button>
  </div>
</template>

<script>
export default {
  props: {
    videoId: { type: String, default: '' },
    playlistId: { type: String, default: '' },
    label: { type: String, default: '' },
    locked: { type: Boolean, default: false },
    lockText: { type: String, default: '' }
  },
  data() {
    return { playing: false }
  },
  computed: {
    embedSrc() {
      const params = 'autoplay=1&rel=0&modestbranding=1&playsinline=1'
      if (this.videoId) return `https://www.youtube-nocookie.com/embed/${this.videoId}?${params}`
      return `https://www.youtube-nocookie.com/embed/videoseries?list=${this.playlistId}&${params}`
    }
  },
  watch: {
    // Đổi video (VD: nộp lại / đổi buổi) thì quay về ảnh bìa
    videoId() {
      this.playing = false
    }
  },
  methods: {
    play() {
      if (this.locked) return
      this.playing = true
      this.$emit('play')
    }
  }
}
</script>

<style scoped>
.yt { position: relative; width: 100%; aspect-ratio: 16 / 9; border-radius: 14px; overflow: hidden; background: #111; box-shadow: 0 6px 18px rgba(0, 0, 0, .15); }
@supports not (aspect-ratio: 16 / 9) { .yt { height: 0; padding-top: 56.25%; } }
.yt iframe, .yt-cover { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
.yt-cover { padding: 0; cursor: pointer; background: #111; display: block; }
.yt-cover img { width: 100%; height: 100%; object-fit: cover; display: block; }
.yt-shade { position: absolute; inset: 0; background: linear-gradient(180deg, rgba(0, 0, 0, .05), rgba(0, 0, 0, .45)); }
.yt-label { position: absolute; left: 12px; top: 12px; background: rgba(0, 0, 0, .65); color: #fff; font-weight: 700; font-size: 14px; padding: 4px 12px; border-radius: 20px; }
.yt-play { position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%); font-size: 40px; transition: transform .15s; }
.yt-cover:hover .yt-play { transform: translate(-50%, -50%) scale(1.08); }
.yt.locked .yt-cover { cursor: not-allowed; }
.yt.locked img { filter: blur(6px) grayscale(.4); transform: scale(1.05); }
.yt-lock-text { position: absolute; left: 50%; top: calc(50% + 40px); transform: translateX(-50%); width: 86%; text-align: center; color: #fff; font-weight: 600; font-size: 14px; text-shadow: 0 1px 4px rgba(0, 0, 0, .6); }
</style>
