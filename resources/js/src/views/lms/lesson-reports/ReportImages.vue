<template>
  <div class="lri">
    <div class="lri-bar">
      <label class="lri-label nowrap">Ảnh của buổi</label>
      <select v-model="photoScheduleId" class="lri-select">
        <option v-for="w in sessions" :key="w.schedule_id" :value="w.schedule_id">{{ sessionLabel(w) }}</option>
      </select>
      <button type="button" class="lri-btn" :disabled="uploading.active || images.length >= maxImages" @click="$refs.file.click()">
        <i class="fa-solid fa-images"></i>{{ uploading.active ? `Đang tải ${uploading.done}/${uploading.total}...` : 'Thêm ảnh' }}
      </button>
      <input ref="file" type="file" accept="image/*" multiple class="lri-hidden" @change="onPick" />
      <span class="lri-hint">Chọn được nhiều ảnh, hệ thống tự nén (≤ {{ maxSide }}px) trước khi lưu · {{ images.length }}/{{ maxImages }} ảnh</span>
    </div>

    <div class="lri-drop" :class="{ over: dragOver }" @dragover.prevent="dragOver = true" @dragleave.prevent="dragOver = false" @drop.prevent="onDrop">
      <div v-if="!images.length && !uploading.active" class="lri-empty">
        <i class="fa-regular fa-image"></i>Chưa có ảnh buổi học. Kéo thả ảnh vào đây hoặc bấm “Thêm ảnh”.
      </div>
      <div v-for="g in groups" :key="'g' + g.key" class="lri-group">
        <div class="lri-group__title">{{ g.title }} <span class="lri-count">{{ g.items.length }} ảnh</span></div>
        <div class="lri-grid">
          <div v-for="img in g.items" :key="img.id" class="lri-item">
            <a :href="img.url" target="_blank" rel="noopener"><img :src="img.url" loading="lazy" alt="" /></a>
            <button type="button" class="lri-del" title="Xoá ảnh" @click="remove(img)"><i class="fa-solid fa-xmark"></i></button>
          </div>
        </div>
      </div>
      <div v-if="uploading.active" class="lri-progress"><div :style="{ width: Math.round(uploading.done * 100 / Math.max(1, uploading.total)) + '%' }"></div></div>
    </div>
  </div>
</template>

<script>
import moment from 'moment'
import axios from '../../../http/axios.js'
import rawAxios from 'axios'

const WEEKDAYS = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7']
const MAX_SIDE = 1600
const QUALITY = 0.8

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

export default {
  name: 'ReportImages',
  props: {
    scheduleId: { type: Number, required: true },
    sessions: { type: Array, default: () => [] },
    images: { type: Array, default: () => [] }
  },
  data() {
    return {
      maxImages: 40,
      maxSide: MAX_SIDE,
      photoScheduleId: null,
      dragOver: false,
      uploading: { active: false, done: 0, total: 0 }
    }
  },
  computed: {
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
    sessions: { immediate: true, handler() { this.pickDefaultSession() } }
  },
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
      this.upload(Array.from((e.dataTransfer && e.dataTransfer.files) || []).filter(f => /^image\//.test(f.type)))
    },
    async upload(files) {
      if (!files.length || this.uploading.active) return
      const room = this.maxImages - this.images.length
      if (room <= 0) { this.notify(`Mỗi phiếu tuần tối đa ${this.maxImages} ảnh`, 'warning'); return }
      if (files.length > room) {
        this.notify(`Chỉ tải thêm được ${room} ảnh (tối đa ${this.maxImages} ảnh / phiếu)`, 'warning')
        files = files.slice(0, room)
      }
      this.uploading = { active: true, done: 0, total: files.length }
      let ok = 0
      const errors = []
      // Tải lần lượt từng ảnh để tránh vượt giới hạn dung lượng request
      for (const file of files) {
        const blob = await compressImage(file)
        const fd = new FormData()
        const name = (file.name || 'anh').replace(/\.[^.]+$/, '') + (blob === file ? (file.name.match(/\.[^.]+$/) || ['.jpg'])[0] : '.jpg')
        fd.append('image', blob, name)
        fd.append('schedule_id', this.scheduleId)
        fd.append('photo_schedule_id', this.photoScheduleId || '')
        try {
          // Gọi axios trực tiếp để bắt được lỗi HTTP (vd 413 ảnh quá lớn) – helper axios.p không trả lỗi về
          const res = await rawAxios.post('/api/lms/lesson-reports/images/upload', fd, {
            headers: { Authorization: `Bearer ${localStorage.getItem('accessToken')}` },
            timeout: 120000
          })
          const d = res.data || {}
          if (d.status === 1) {
            ok++
            this.$emit('uploaded', d.data)
          } else {
            errors.push(`${file.name}: ${d.message || 'lỗi'}`)
            if (/migration|tối đa/i.test(d.message || '')) break
          }
        } catch (e) {
          const code = e && e.response && e.response.status
          errors.push(`${file.name}: ${code === 413 ? 'ảnh quá lớn' : code === 401 ? 'hết phiên đăng nhập' : 'lỗi tải lên'}`)
          if (code === 401) break
        }
        this.uploading.done++
      }
      this.uploading.active = false
      if (ok) this.notify(`Đã tải lên ${ok} ảnh`)
      if (errors.length) this.notify(errors.slice(0, 3).join(' · '), 'danger')
    },
    remove(img) {
      this.$vs.dialog({
        type: 'confirm', color: 'danger', title: 'Xoá ảnh', text: 'Xoá ảnh này khỏi báo cáo tuần?', acceptText: 'Xoá', cancelText: 'Huỷ',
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
.lri-progress { height: 4px; background: #e2e8f0; border-radius: 4px; margin-top: 10px; overflow: hidden; }
.lri-progress div { height: 100%; background: #7367f0; transition: width .2s; }
</style>
