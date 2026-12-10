<template>
  <div class="stc">
    <div v-if="!enabled" class="stc-alert">
      <i class="fa-solid fa-triangle-exclamation mr-1"></i>
      Chức năng chăm sóc học sinh chưa được kích hoạt (chưa tạo bảng <code>lms_student_cares</code>).
    </div>

    <template v-else>
      <!-- Form thêm chăm sóc -->
      <div class="stc-form">
        <div class="stc-form__title"><i class="fa-solid fa-headset mr-1.5"></i>Thêm lần chăm sóc</div>
        <div class="stc-grid">
          <div>
            <label class="stc-label">Hình thức</label>
            <select v-model="form.method_id" class="stc-input">
              <option value="">— Chọn hình thức —</option>
              <option v-for="m in methods" :key="m.id" :value="m.id">{{ (m.name || '').trim() }}</option>
            </select>
          </div>
          <div>
            <label class="stc-label">Thời gian chăm sóc</label>
            <input v-model="form.care_date" type="datetime-local" class="stc-input" :max="nowLocal()" />
          </div>
          <div>
            <label class="stc-label">Hẹn chăm sóc lần sau</label>
            <input v-model="form.next_care_date" type="datetime-local" class="stc-input" :min="todayLocal()" />
          </div>
        </div>
        <label class="stc-label mt-2">Nội dung chăm sóc <span class="stc-req">*</span></label>
        <textarea v-model="form.note" rows="3" maxlength="2000" class="stc-input stc-textarea"
          placeholder="Phụ huynh phản hồi thế nào về tình hình học của con, nhu cầu, vấn đề cần xử lý..."></textarea>
        <div class="stc-form__foot">
          <span class="stc-hint">Không chăm sóc quá {{ warnDays }} ngày sẽ bị cảnh báo ở danh sách học sinh.</span>
          <button type="button" class="stc-btn" :disabled="saving" @click="save">
            <i class="fa-solid fa-floppy-disk mr-1"></i>{{ saving ? 'Đang lưu...' : 'Lưu chăm sóc' }}
          </button>
        </div>
      </div>

      <!-- Lịch sử -->
      <div class="stc-head">
        <span><i class="fa-solid fa-clock-rotate-left mr-1.5"></i>Lịch sử chăm sóc sau nhập học</span>
        <span class="stc-count">{{ list.length }} lần</span>
      </div>
      <div v-if="loading" class="stc-empty">Đang tải...</div>
      <div v-else-if="!list.length" class="stc-empty">Chưa có lần chăm sóc nào.</div>
      <ul v-else class="stc-timeline" :class="{ 'is-compact': compact }">
        <li v-for="(it, i) in list" :key="it.id" class="stc-item">
          <div class="stc-item__dot" :class="{ 'is-first': i === 0 }"></div>
          <div class="stc-item__body">
            <div class="stc-item__meta">
              <strong>{{ fmtDateTime(it.care_date) }}</strong>
              <span v-if="it.method_name" class="stc-pill">{{ (it.method_name || '').trim() }}</span>
              <span v-if="it.contract_code" class="stc-pill is-gray" :title="it.product_name">HĐ {{ it.contract_code }}</span>
              <span class="stc-by">{{ it.creator_name }}</span>
              <button v-if="it.can_delete" type="button" class="stc-del" title="Xoá lần chăm sóc" @click="remove(it)">
                <i class="fa-regular fa-trash-can"></i>
              </button>
            </div>
            <div class="stc-item__note">{{ it.note }}</div>
            <div v-if="it.next_care_date" class="stc-item__next">
              <i class="fa-regular fa-bell mr-1"></i>Hẹn lần sau: <strong>{{ fmtDateTime(it.next_care_date) }}</strong>
            </div>
          </div>
        </li>
      </ul>
    </template>
  </div>
</template>

<script>
import axios from '../../../../http/axios.js'

let methodsCache = null

export default {
  name: 'StudentCares',
  props: {
    studentId: { type: [Number, String], required: true },
    compact: { type: Boolean, default: false }
  },
  data() {
    return {
      enabled: true,
      loading: false,
      saving: false,
      warnDays: 15,
      list: [],
      methods: methodsCache || [],
      form: this.emptyForm()
    }
  },
  watch: {
    studentId() {
      this.form = this.emptyForm()
      this.load()
    }
  },
  created() {
    if (!methodsCache) {
      axios.g('/api/system/methods').then(res => {
        methodsCache = res.data || []
        this.methods = methodsCache
      })
    }
    this.load()
  },
  methods: {
    pad(n) { return String(n).padStart(2, '0') },
    nowLocal() {
      const d = new Date()
      return `${d.getFullYear()}-${this.pad(d.getMonth() + 1)}-${this.pad(d.getDate())}T${this.pad(d.getHours())}:${this.pad(d.getMinutes())}`
    },
    todayLocal() {
      return this.nowLocal().substring(0, 10) + 'T00:00'
    },
    emptyForm() {
      return { method_id: '', care_date: '', note: '', next_care_date: '' }
    },
    fmtDateTime(d) {
      if (!d || String(d).startsWith('0000')) return ''
      const s = String(d)
      const [y, m, day] = s.substring(0, 10).split('-')
      const time = s.substring(11, 16)
      return `${day}/${m}/${y}` + (time && time !== '00:00' ? ` ${time}` : '')
    },
    notify(text, color = 'success') {
      this.$vs.notify({ title: 'Thông báo', text, color, iconPack: 'feather', icon: color === 'success' ? 'icon-check' : 'icon-alert-circle', time: 3000 })
    },
    load() {
      if (!this.studentId) return
      this.loading = true
      axios.p('/api/lms/students/cares', { student_id: this.studentId }).then(res => {
        this.loading = false
        const d = (res.data && res.data.data) || {}
        this.enabled = d.enabled !== false
        this.warnDays = d.warn_days || 15
        this.list = d.list || []
      })
    },
    save() {
      if (!String(this.form.note || '').trim()) {
        this.notify('Vui lòng nhập nội dung chăm sóc', 'warning')
        return
      }
      this.saving = true
      const toSql = v => (v ? String(v).replace('T', ' ') + ':00' : '')
      axios.p('/api/lms/students/cares/add', {
        student_id: this.studentId,
        method_id: this.form.method_id,
        care_date: toSql(this.form.care_date),
        next_care_date: toSql(this.form.next_care_date),
        note: this.form.note
      }).then(res => {
        this.saving = false
        if (res.data && res.data.status === 1) {
          this.notify(res.data.message || 'Đã lưu')
          this.form = this.emptyForm()
          this.load()
          this.$emit('saved')
        } else {
          this.notify((res.data && res.data.message) || 'Không lưu được', 'danger')
        }
      })
    },
    remove(it) {
      this.$vs.dialog({
        type: 'confirm',
        color: 'danger',
        title: 'Xoá lần chăm sóc',
        text: `Xoá lần chăm sóc ngày ${this.fmtDateTime(it.care_date)}?`,
        acceptText: 'Xoá',
        cancelText: 'Huỷ',
        accept: () => {
          axios.p('/api/lms/students/cares/delete', { id: it.id }).then(res => {
            if (res.data && res.data.status === 1) {
              this.notify('Đã xoá')
              this.load()
              this.$emit('saved')
            } else {
              this.notify((res.data && res.data.message) || 'Không xoá được', 'danger')
            }
          })
        }
      })
    }
  }
}
</script>

<style scoped>
.stc { font-size: 14px; color: #334155; }
.stc-alert { background: #fff7ed; border: 1px solid #fed7aa; color: #9a3412; border-radius: 8px; padding: 10px 12px; font-size: 14px; }
.stc-form { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 14px; margin-bottom: 14px; }
.stc-form__title { font-weight: 700; color: #1e293b; margin-bottom: 8px; }
.stc-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
@media (max-width: 767px) { .stc-grid { grid-template-columns: 1fr; } }
.stc-label { display: block; font-size: 13px; font-weight: 600; color: #475569; margin-bottom: 4px; }
.stc-req { color: #dc2626; }
.stc-input { width: 100%; height: 38px; background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0 10px; font-size: 14px; color: #1e293b; cursor: pointer; }
.stc-input:focus { outline: none; border-color: #7367f0; box-shadow: 0 0 0 3px rgba(115, 103, 240, .15); }
.stc-textarea { height: auto; padding: 8px 10px; resize: vertical; cursor: text; }
.stc-form__foot { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-top: 10px; flex-wrap: wrap; }
.stc-hint { font-size: 13px; color: #64748b; }
.stc-btn { background: #7367f0; color: #fff; border: 0; border-radius: 8px; padding: 9px 16px; font-size: 14px; font-weight: 600; cursor: pointer; white-space: nowrap; }
.stc-btn:disabled { background: #f1f5f9; color: #94a3b8; cursor: not-allowed; }
.stc-head { display: flex; justify-content: space-between; align-items: center; font-weight: 700; color: #1e293b; margin-bottom: 8px; }
.stc-count { font-size: 13px; font-weight: 600; color: #4338ca; background: #eef2ff; border-radius: 999px; padding: 2px 10px; white-space: nowrap; }
.stc-empty { color: #94a3b8; font-style: italic; padding: 12px 0; }
.stc-timeline { list-style: none; margin: 0; padding: 0; }
.stc-timeline.is-compact { max-height: 340px; overflow-y: auto; padding-right: 4px; }
.stc-item { display: flex; gap: 10px; padding-bottom: 12px; position: relative; }
.stc-item:not(:last-child)::before { content: ''; position: absolute; left: 5px; top: 14px; bottom: 0; width: 2px; background: #e2e8f0; }
.stc-item__dot { width: 12px; height: 12px; border-radius: 50%; background: #cbd5e1; margin-top: 4px; flex-shrink: 0; }
.stc-item__dot.is-first { background: #7367f0; }
.stc-item__body { flex: 1; min-width: 0; }
.stc-item__meta { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; font-size: 13px; }
.stc-pill { font-size: 13px; font-weight: 600; color: #4338ca; background: #eef2ff; border-radius: 6px; padding: 1px 8px; white-space: nowrap !important; }
.stc-pill.is-gray { color: #475569; background: #f1f5f9; }
.stc-by { color: #64748b; }
.stc-del { margin-left: auto; background: none; border: 0; color: #94a3b8; cursor: pointer; font-size: 14px; }
.stc-del:hover { color: #dc2626; }
.stc-item__note { white-space: pre-line; margin-top: 3px; color: #334155; }
.stc-item__next { font-size: 13px; color: #15803d; margin-top: 3px; }
</style>
