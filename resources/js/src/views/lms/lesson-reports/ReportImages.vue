<template>
  <div class="lri">
    <div class="lri-bar">
      <label class="lri-label nowrap">Ảnh/video của buổi</label>
      <select v-model="photoScheduleId" class="lri-select">
        <option v-for="w in sessions" :key="w.schedule_id" :value="w.schedule_id">{{ sessionLabel(w) }}</option>
      </select>
      <button type="button" class="lri-btn" :disabled="uploading.active || images.length >= maxImages" @click="$refs.file.click()">
        <i class="fa-solid fa-photo-film"></i>{{ uploading.active ? `Đang tải ${uploading.done + 1}/${uploading.total} (${progressPct}%)...` : 'Thêm ảnh / video' }}
      </button>
      <input ref="file" type="file" accept="image/*,video/*" multiple class="lri-hidden" @change="onPick" />
      <span class="lri-hint">Chọn được nhiều ảnh/video. Ảnh tự nén ≤ {{ maxSide }}px; video ≤ {{ maxVideoMb }}MB, server tự nén ≤ 1280px · {{ images.length }}/{{ maxImages }} (tối đa {{ maxVideos }} video)</span>
    </div>

    <div class="lri-drop" :class="{ over: dragOver }" @dragover.prevent="dragOver = true" @dragleave.prevent="dragOver = false" @drop.prevent="onDrop">
      <div v-if="!images.length && !uploading.active" class="lri-empty">
        <i class="fa-regular fa-image"></i>Chưa có ảnh/video buổi học. Kéo thả vào đây hoặc bấm “Thêm ảnh / video”.
      </div>
      <div v-for="g in groups" :key="'g' + g.key" class="lri-group">
        <div class="lri-group__title">{{ g.title }} <span class="lri-count">{{ countText(g.items) }}</span></div>
        <div class="lri-grid">
          <div v-for="img in g.items" :key="img.id" class="lri-item">
            <template v-if="img.type === 'video'">
              <div v-if="img.processing" class="lri-video is-processing">
                <i class="fa-solid fa-spinner fa-spin"></i><span>Đang nén video...</span>
              </div>
              <a v-else href="#" class="lri-video" @click.prevent="openViewer(img)">
                <img v-if="img.poster" :src="img.poster" loading="lazy" alt="" />
                <video v-else class="lri-frame" :src="img.url + '#t=0.5'" muted playsinline preload="metadata" tabindex="-1"></video>
                <span class="lri-play"><i class="fa-solid fa-play"></i></span>
                <span v-if="img.duration" class="lri-dur">{{ fmtDur(img.duration) }}</span>
              </a>
            </template>
            <a v-else href="#" @click.prevent="openViewer(img)"><img :src="img.url" loading="lazy" alt="" /></a>
            <button type="button" class="lri-del" :title="img.type === 'video' ? 'Xoá video' : 'Xoá ảnh'" @click="remove(img)"><i class="fa-solid fa-xmark"></i></button>
          </div>
        </div>
      </div>
      <media-viewer v-if="viewer.open" :items="viewer.items" :start="viewer.start" @close="viewer.open = false" />
      <div v-if="uploading.active" class="lri-progress"><div :style="{ width: progressPct + '%' }"></div></div>
    </div>
  </div>
</template>

<script>
import moment from 'moment'
import axios from '../../../http/axios.js'
import rawAxios from 'axios'
import MediaViewer from './MediaViewer.vue'

const WEEKDAYS = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7']
const MAX_SIDE = 1600
const QUALITY = 0.8
const CHUNK = 1024 * 1024 // 1MB / phần (dưới upload_max_filesize của PHP)
const MAX_VIDEO_MB = 500
const MAX_VIDEOS = 10
const VIDEO_EXT = /\.(mp4|mov|m4v|webm|3gp|avi|mkv)$/i
const isVideo = f => /^video\//.test(f.type || '') || VIDEO_EXT.test(f.name || '')
const randomId = () => Array.from({ length: 24 }, () => 'abcdefghijklmnopqrstuvwxyz0123456789'[Math.floor(Math.random() * 36)]).join('')

/** Nén ảnh trên trình duyệt: thu cạnh dài về MAX_SIDE, xuất JPEG. Không đọc được (vd HEIC) → trả file gốc. */
function compressImage(file) {
  return new Promise(resolve => {
    if (!/^image\/(jpeg|png|webp|bmp)$/i.test(file.type)) return resolve(file)
    const url = URL.createObjectURL(file)
    const img = new Image()
    img.onload = () => {
      try {
        const scale = Math.min(1, MAX_SIDE / Math.max(img.naturalWidth, img.naturalHeight))
        const w = Math.max(1, Math.round(img.naturalWidth * scale))
        const h = Math.max(1, Math.round(img.naturalHeight * scale))
        const canvas = document.createElement('canvas')
        canvas.width = w
        canvas.height = h
        const ctx = canvas.getContext('2d')
        ctx.fillStyle = '#fff'
        ctx.fillRect(0, 0, w, h)
        ctx.drawImage(img, 0, 0, w, h)
        canvas.toBlob(blob => {
          URL.revokeObjectURL(url)
          // Giữ file gốc nếu bản nén không nhỏ hơn (ảnh JPEG đã nhỏ sẵn)
          resolve(blob && (blob.size < file.size || scale < 1 || file.type !== 'image/jpeg') ? blob : file)
        }, 'image/jpeg', QUALITY)
      } catch (e) {
        URL.revokeObjectURL(url)
        resolve(file)
      }
    }
    img.onerror = () => { URL.revokeObjectURL(url); resolve(file) }
    img.src = url
  })
}

/**
 * Đọc thông tin video trên trình duyệt + cắt 1 khung hình làm ảnh bìa (JPEG ≤ 640px).
 * Trình duyệt không giải mã được (vd HEVC trên Chrome) → trả về null, server tự xử lý nếu có ffmpeg.
 */
function videoMeta(file) {
  return new Promise(resolve => {
    const url = URL.createObjectURL(file)
    const v = document.createElement('video')
    let done = false
    const finish = r => { if (done) return; done = true; clearTimeout(timer); v.removeAttribute('src'); v.load(); URL.revokeObjectURL(url); resolve(r) }
    const timer = setTimeout(() => finish(null), 10000)
    v.muted = true
    v.playsInline = true
    v.setAttribute('playsinline', '')
    v.preload = 'auto'
    v.onerror = () => finish(null)
    v.onloadedmetadata = () => {
      const d = isFinite(v.duration) ? v.duration : 0
      // Khung ở giây thứ 1 (video ngắn thì giữa video) để tránh khung đen đầu video
      try { v.currentTime = Math.min(1, d > 0 ? d / 2 : 0.1) } catch (e) { finish(null) }
    }
    v.onseeked = () => {
      try {
        const w = v.videoWidth, h = v.videoHeight
        if (!w || !h) return finish(null)
        const scale = Math.min(1, 640 / Math.max(w, h))
        const c = document.createElement('canvas')
        c.width = Math.round(w * scale)
        c.height = Math.round(h * scale)
        c.getContext('2d').drawImage(v, 0, 0, c.width, c.height)
        c.toBlob(blob => finish({ poster: blob, width: w, height: h, duration: isFinite(v.duration) ? v.duration : 0 }), 'image/jpeg', 0.75)
      } catch (e) { finish(null) }
    }
    v.src = url
    v.load()
  })
}

export default {
  name: 'ReportImages',
  components: { MediaViewer },
  props: {
    scheduleId: { type: Number, required: true },
    sessions: { type: Array, default: () => [] },
    images: { type: Array, default: () => [] }
  },
  data() {
    return {
      maxImages: 40,
      maxSide: MAX_SIDE,
      maxVideoMb: MAX_VIDEO_MB,
      maxVideos: MAX_VIDEOS,
      pollTimer: null,
      viewer: { open: false, items: [], start: 0 },
      photoScheduleId: null,
      dragOver: false,
      uploading: { active: false, done: 0, total: 0, part: 0 }
    }
  },
  computed: {
    progressPct() {
      const u = this.uploading
      return Math.min(100, Math.round((u.done + (u.part || 0)) * 100 / Math.max(1, u.total)))
    },
    processingIds() { return this.images.filter(i => i.processing).map(i => i.id) },
    groups() {
      const map = {}
      const order = []
      this.images.forEach(img => {
        const key = img.schedule_id || 0
        if (!map[key]) { map[key] = []; order.push(key) }
        map[key].push(img)
      })
      const idx = id => this.sessions.findIndex(w => w.schedule_id === id)
      order.sort((a, b) => idx(a) - idx(b))
      return order.map(key => {
        const w = this.sessions.find(s => s.schedule_id === key)
        return { key, title: w ? 'Buổi ' + this.sessionLabel(w) : 'Ảnh khác', items: map[key] }
      })
    }
  },
  watch: {
    sessions: { immediate: true, handler() { this.pickDefaultSession() } },
    processingIds: { immediate: true, handler(ids) { ids.length ? this.startPoll() : this.stopPoll() } }
  },
  beforeDestroy() { this.stopPoll() },
  methods: {
    sessionLabel(w) {
      const m = moment(w.class_date)
      return m.isValid() ? `${WEEKDAYS[m.day()]} ${m.format('DD/MM')}` : String(w.class_date || '')
    },
    pickDefaultSession() {
      // Mặc định buổi gần nhất đã diễn ra trong tuần
      const today = moment().format('YYYY-MM-DD')
      const past = this.sessions.filter(w => String(w.class_date) <= today)
      const pick = past.length ? past[past.length - 1] : this.sessions[0]
      this.photoScheduleId = pick ? pick.schedule_id : null
    },
    openViewer(img) {
      // Xem theo thứ tự hiển thị (nhóm theo buổi), bỏ video đang nén
      const items = []
      this.groups.forEach(g => g.items.forEach(i => { if (!i.processing) items.push(Object.assign({}, i, { caption: g.title })) }))
      this.viewer = { open: true, items, start: Math.max(0, items.findIndex(i => i.id === img.id)) }
    },
    countText(items) {
      const v = items.filter(i => i.type === 'video').length
      const a = items.length - v
      return [a ? `${a} ảnh` : '', v ? `${v} video` : ''].filter(Boolean).join(' · ')
    },
    fmtDur(s) { s = Number(s) || 0; return `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}` },
    startPoll() {
      if (this.pollTimer) return
      // Video đang nén ở server → hỏi lại trạng thái mỗi 5 giây
      this.pollTimer = setInterval(() => {
        const ids = this.processingIds
        if (!ids.length) return this.stopPoll()
        axios.p('/api/lms/lesson-reports/images/status', { ids }).then(res => {
          const list = (res.data && res.data.data) || []
          if (list.length) this.$emit('refreshed', list)
        })
      }, 5000)
    },
    stopPoll() { clearInterval(this.pollTimer); this.pollTimer = null },
    authHeaders() { return { Authorization: `Bearer ${localStorage.getItem('accessToken')}` } },
    httpError(e) {
      const code = e && e.response && e.response.status
      return { code, text: code === 413 ? 'dung lượng quá lớn' : code === 401 ? 'hết phiên đăng nhập' : 'lỗi tải lên' }
    },
    async uploadImageFile(file) {
      const blob = await compressImage(file)
      const fd = new FormData()
      const name = (file.name || 'anh').replace(/\.[^.]+$/, '') + (blob === file ? (file.name.match(/\.[^.]+$/) || ['.jpg'])[0] : '.jpg')
      fd.append('image', blob, name)
      fd.append('schedule_id', this.scheduleId)
      fd.append('photo_schedule_id', this.photoScheduleId || '')
      // Gọi axios trực tiếp để bắt được lỗi HTTP (vd 413) – helper axios.p không trả lỗi về
      const res = await rawAxios.post('/api/lms/lesson-reports/images/upload', fd, { headers: this.authHeaders(), timeout: 120000 })
      return res.data || {}
    },
    /** Video: chia phần 1MB, gửi tuần tự; phần cuối server ghép file + nén nền */
    async uploadVideoFile(file) {
      const total = Math.max(1, Math.ceil(file.size / CHUNK))
      const uploadId = randomId()
      const meta = await videoMeta(file)
      let d = {}
      for (let i = 0; i < total; i++) {
        const fd = new FormData()
        fd.append('chunk', file.slice(i * CHUNK, Math.min(file.size, (i + 1) * CHUNK)), 'part')
        fd.append('schedule_id', this.scheduleId)
        fd.append('photo_schedule_id', this.photoScheduleId || '')
        fd.append('upload_id', uploadId)
        fd.append('index', i)
        fd.append('total', total)
        fd.append('size', file.size)
        fd.append('filename', file.name || 'video.mp4')
        if (i === total - 1 && meta) {
          if (meta.poster) fd.append('poster', meta.poster, 'poster.jpg')
          fd.append('width', meta.width)
          fd.append('height', meta.height)
          fd.append('duration', meta.duration)
        }
        let res = null
        for (let attempt = 0; attempt < 3 && !res; attempt++) {
          try {
            res = await rawAxios.post('/api/lms/lesson-reports/images/upload-video', fd, { headers: this.authHeaders(), timeout: 120000 })
          } catch (e) {
            if (attempt === 2 || this.httpError(e).code === 401) throw e // thử lại tối đa 3 lần khi mạng chập chờn
          }
        }
        d = res.data || {}
        if (d.status !== 1) return d
        this.uploading.part = (i + 1) / total
      }
      return d
    },
    notify(text, color = 'success') {
      this.$vs.notify({ title: color === 'danger' ? 'Lỗi' : 'Thông báo', text, color, iconPack: 'feather', icon: color === 'danger' ? 'icon-alert-triangle' : 'icon-check' })
    },
    onPick(e) {
      const files = Array.from(e.target.files || [])
      e.target.value = ''
      this.upload(files)
    },
    onDrop(e) {
      this.dragOver = false
      this.upload(Array.from((e.dataTransfer && e.dataTransfer.files) || []).filter(f => /^image\//.test(f.type) || isVideo(f)))
    },
    async upload(files) {
      if (!files.length || this.uploading.active) return
      const room = this.maxImages - this.images.length
      if (room <= 0) { this.notify(`Mỗi phiếu tuần tối đa ${this.maxImages} ảnh/video`, 'warning'); return }
      const errors = []
      // Lọc video quá dung lượng / quá số lượng
      let videoRoom = MAX_VIDEOS - this.images.filter(i => i.type === 'video').length
      files = files.filter(f => {
        if (!isVideo(f)) return true
        if (f.size > MAX_VIDEO_MB * 1048576) { errors.push(`${f.name}: video vượt quá ${MAX_VIDEO_MB}MB`); return false }
        if (videoRoom <= 0) { errors.push(`${f.name}: tối đa ${MAX_VIDEOS} video / phiếu`); return false }
        videoRoom--
        return true
      })
      if (files.length > room) {
        this.notify(`Chỉ tải thêm được ${room} ảnh/video (tối đa ${this.maxImages} / phiếu)`, 'warning')
        files = files.slice(0, room)
      }
      this.uploading = { active: true, done: 0, total: files.length, part: 0 }
      let ok = 0
      // Tải lần lượt từng file để tránh vượt giới hạn dung lượng request
      for (const file of files) {
        this.uploading.part = 0
        try {
          const d = isVideo(file) ? await this.uploadVideoFile(file) : await this.uploadImageFile(file)
          if (d.status === 1) {
            ok++
            this.$emit('uploaded', d.data)
          } else {
            errors.push(`${file.name}: ${d.message || 'lỗi'}`)
            if (/migration|tối đa \d+ ảnh/i.test(d.message || '')) break
          }
        } catch (e) {
          const err = this.httpError(e)
          errors.push(`${file.name}: ${err.text}`)
          if (err.code === 401) break
        }
        this.uploading.done++
      }
      this.uploading.active = false
      if (ok) this.notify(`Đã tải lên ${ok} file`)
      if (errors.length) this.notify(errors.slice(0, 3).join(' · '), 'danger')
    },
    remove(img) {
      this.$vs.dialog({
        type: 'confirm', color: 'danger', title: img.type === 'video' ? 'Xoá video' : 'Xoá ảnh', text: `Xoá ${img.type === 'video' ? 'video' : 'ảnh'} này khỏi báo cáo tuần?`, acceptText: 'Xoá', cancelText: 'Huỷ',
        accept: () => {
          axios.p('/api/lms/lesson-reports/images/delete', { id: img.id }).then(res => {
            const d = res.data || {}
            if (d.status === 1) this.$emit('deleted', img.id)
            else this.notify(d.message || 'Không xoá được', 'danger')
          })
        }
      })
    }
  }
}
</script>

<style scoped>
.lri-bar { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 10px; }
.lri-label { font-size: 14px; font-weight: 600; color: #475569; }
.lri-select { height: 36px; background: #fff; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0 10px; font-size: 14px; cursor: pointer; }
.lri-select:focus { outline: none; border-color: #7367f0; box-shadow: 0 0 0 3px rgba(115, 103, 240, .15); }
.lri-btn { display: inline-flex; align-items: center; gap: 6px; height: 36px; padding: 0 14px; border: 0; border-radius: 8px; background: #7367f0; color: #fff; font-size: 14px; font-weight: 600; cursor: pointer; white-space: nowrap; }
.lri-btn:disabled { background: #f1f5f9; color: #94a3b8; cursor: not-allowed; }
.lri-hidden { display: none; }
.lri-hint { font-size: 13px; color: #64748b; }
.lri-drop { border: 1.5px dashed #cbd5e1; border-radius: 10px; padding: 12px; min-height: 80px; transition: background .15s, border-color .15s; }
.lri-drop.over { background: #f5f3ff; border-color: #7367f0; }
.lri-empty { display: flex; align-items: center; justify-content: center; gap: 8px; color: #94a3b8; font-size: 14px; min-height: 56px; text-align: center; }
.lri-group + .lri-group { margin-top: 12px; }
.lri-group__title { font-size: 14px; font-weight: 700; color: #334155; margin-bottom: 6px; }
.lri-count { font-size: 13px; font-weight: 600; color: #4338ca; background: #eef2ff; border-radius: 999px; padding: 1px 8px; margin-left: 6px; white-space: nowrap; }
.lri-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 8px; }
.lri-item { position: relative; aspect-ratio: 1 / 1; border-radius: 8px; overflow: hidden; background: #f1f5f9; }
.lri-item img { width: 100%; height: 100%; object-fit: cover; display: block; }
.lri-del { position: absolute; top: 4px; right: 4px; width: 26px; height: 26px; border-radius: 50%; border: 0; background: rgba(15, 23, 42, .65); color: #fff; font-size: 13px; cursor: pointer; }
.lri-del:hover { background: #dc2626; }
.lri-video { position: relative; display: flex; align-items: center; justify-content: center; width: 100%; height: 100%; background: #1e293b; color: #fff; }
.lri-video.is-processing { flex-direction: column; gap: 6px; font-size: 13px; color: #cbd5e1; background: #334155; text-align: center; padding: 6px; }
.lri-frame { width: 100%; height: 100%; object-fit: cover; display: block; pointer-events: none; }
.lri-video img { width: 100%; height: 100%; object-fit: cover; }
.lri-play { position: absolute; width: 38px; height: 38px; border-radius: 50%; background: rgba(15, 23, 42, .6); display: flex; align-items: center; justify-content: center; font-size: 15px; padding-left: 3px; }
.lri-dur { position: absolute; left: 4px; bottom: 4px; font-size: 13px; font-weight: 600; background: rgba(15, 23, 42, .7); border-radius: 4px; padding: 0 5px; }
.lri-progress { height: 4px; background: #e2e8f0; border-radius: 4px; margin-top: 10px; overflow: hidden; }
.lri-progress div { height: 100%; background: #7367f0; transition: width .2s; }
</style>
