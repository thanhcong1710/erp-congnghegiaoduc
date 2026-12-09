<template>
  <div id="page-homework-class-detail" class="hw-module mt-5" v-if="cls">
    <!-- Header lớp -->
    <div :class="['hero', isSpeaking ? 'speaking' : 'writing']">
      <div class="hero-left">
        <div class="hero-icon">{{ isSpeaking ? '🎤' : '✍️' }}</div>
        <div>
          <div class="hero-title">{{ cls.cls_name }} <span class="hero-pill">{{ cls.product_name }}</span></div>
          <div class="hero-sub">
            <span><feather-icon icon="UserIcon" svgClasses="h-4 w-4" /> {{ cls.teacher_name || '—' }}</span>
            <span><feather-icon icon="MapPinIcon" svgClasses="h-4 w-4" /> {{ cls.branch_name }}</span>
            <span><feather-icon icon="CalendarIcon" svgClasses="h-4 w-4" /> {{ fmtDate(cls.cls_startdate) }} – {{ fmtDate(cls.cls_enddate) }}</span>
          </div>
        </div>
      </div>
      <div class="hero-stats">
        <div><b>{{ activeStudents.length }}</b><span>Học viên</span></div>
        <div><b>{{ openCount }}<small>/{{ assignments.length }}</small></b><span>Buổi đã mở</span></div>
        <div :class="{ danger: pendingCount > 0 }"><b>{{ pendingCount }}</b><span>Chờ chấm</span></div>
      </div>
    </div>

    <!-- Tabs -->
    <div class="tabs">
      <button v-for="t in tabs" :key="t.key" :class="['tab', { active: tab === t.key }]" @click="tab = t.key">
        <span>{{ t.icon }}</span> {{ t.label }}
        <span v-if="t.key === 'matrix' && pendingCount" class="tab-badge">{{ pendingCount }}</span>
      </button>
    </div>

    <div class="panel">
      <!-- TAB: Link học viên -->
      <div v-if="tab === 'links'">
        <div class="panel-toolbar">
          <div class="search-box">
            <feather-icon icon="SearchIcon" svgClasses="h-5 w-5" />
            <input v-model="keyword" placeholder="Tìm học viên theo tên, mã, SĐT..." />
          </div>
          <div class="toolbar-actions">
            <button class="btn btn-light" @click="copyAll"><feather-icon icon="CopyIcon" svgClasses="h-4 w-4" /> Copy link cả lớp</button>
            <button class="btn btn-light" @click="exportCsv"><feather-icon icon="DownloadIcon" svgClasses="h-4 w-4" /> Xuất Excel</button>
          </div>
        </div>
        <div class="tip">💡 Mỗi học viên có <b>1 link riêng dùng cả khoá</b>: làm bài mới, xem lại buổi cũ và nhận xét của giáo viên. Bấm <b>Gửi Zalo</b> để copy sẵn tin nhắn rồi dán vào Zalo.</div>

        <div class="student-list">
          <div v-for="(s, i) in filteredStudents" :key="s.id" :class="['student-row', { inactive: !s.is_active }]">
            <div class="avatar" :style="{ background: avatarColor(i) }">{{ initials(s.name) }}</div>
            <div class="s-info">
              <div class="s-name">{{ s.name }} <span v-if="!s.is_active" class="tag-muted">Đã nghỉ/chuyển lớp</span></div>
              <div class="s-sub">{{ s.lms_code }}<template v-if="s.gud_mobile1"> · 📞 {{ s.gud_mobile1 }}</template></div>
            </div>
            <div class="s-progress">
              <div class="s-progress-num"><b>{{ submittedCount(s) }}</b>/{{ openCount }} bài</div>
              <div :class="['s-seen', s.last_accessed_at ? 'seen' : 'unseen']">
                {{ s.last_accessed_at ? '👀 Mở link ' + fmtRelative(s.last_accessed_at) : '⏳ Chưa mở link' }}
              </div>
            </div>
            <div class="s-actions">
              <button class="btn btn-zalo" @click="openMessage(s)"><span class="zalo-z">Z</span> Gửi Zalo</button>
              <button class="btn btn-icon" title="Copy link" @click="copy(studentLink(s), 'Đã copy link của ' + s.name)"><feather-icon icon="LinkIcon" svgClasses="h-4 w-4" /></button>
              <button class="btn btn-icon" title="Mở thử trang học viên" @click="openLink(s)"><feather-icon icon="ExternalLinkIcon" svgClasses="h-4 w-4" /></button>
              <button class="btn btn-icon danger" title="Thu hồi & tạo link mới" @click="confirmRegenerate(s)"><feather-icon icon="RefreshCwIcon" svgClasses="h-4 w-4" /></button>
            </div>
          </div>
          <div v-if="!filteredStudents.length" class="empty-row">Không tìm thấy học viên</div>
        </div>
      </div>

      <!-- TAB: Bảng nộp bài -->
      <div v-if="tab === 'matrix'">
        <div class="legend">
          <span><i class="cell-mini locked"></i> Chưa mở</span>
          <span><i class="cell-mini missing"></i> Chưa nộp</span>
          <span><i class="cell-mini submitted"></i> Chờ chấm</span>
          <span><i class="cell-mini reviewed"></i> Đã chấm</span>
          <span class="legend-hint">👉 Bấm vào ô màu cam / xanh để chấm hoặc xem lại bài</span>
        </div>
        <div class="matrix-wrap">
          <table class="matrix">
            <thead>
              <tr>
                <th class="sticky-col">Học viên</th>
                <th v-for="a in assignments" :key="a.id" :class="{ 'col-locked': !isOpen(a) }" :title="'Mở ngày ' + fmtDate(a.open_at)">B{{ a.lesson_no }}</th>
                <th>Tổng</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="s in activeStudents" :key="s.id">
                <td class="sticky-col">{{ s.name }}</td>
                <td v-for="a in assignments" :key="a.id">
                  <div :class="['cell', cellState(s, a)]" :title="cellTitle(s, a)" @click="openCell(s, a)">
                    <template v-if="cellState(s, a) === 'reviewed'">{{ cellSub(s, a).final_total_score || '✓' }}</template>
                    <template v-else-if="cellState(s, a) === 'submitted'">!</template>
                  </div>
                </td>
                <td class="total-col"><b>{{ submittedCount(s) }}</b>/{{ openCount }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- TAB: Lịch bài tập -->
      <div v-if="tab === 'schedule'">
        <div class="lesson-list">
          <div v-for="a in assignments" :key="a.id" :class="['lesson-item', { locked: !isOpen(a) }]">
            <div class="lesson-no">B{{ a.lesson_no }}</div>
            <div class="flex-1">
              <div class="lesson-title">{{ a.title }} <span v-if="a.parts" class="text-muted">· {{ a.parts }}</span></div>
              <div class="lesson-sub">
                <span>{{ isOpen(a) ? '🟢 Đã mở' : '🔒 Mở' }} {{ fmtDate(a.open_at) }}</span>
                <span>📥 Nộp {{ a.total_submitted }}/{{ activeStudents.length }}</span>
                <span>✅ Chấm {{ a.total_reviewed }}</span>
              </div>
            </div>
            <a v-if="a.material_url" :href="a.material_url" target="_blank" class="btn btn-light">📄 Đề bài</a>
            <a v-if="a.playlist_url" :href="a.playlist_url" target="_blank" class="btn btn-light">▶️ Video</a>
            <div class="deadline">
              <label>⏰ Hạn nộp</label>
              <input type="datetime-local" :value="toLocalInput(a.deadline_at)" @change="updateDeadline(a, $event.target.value)" />
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Popup tin nhắn Zalo -->
    <vs-popup :title="'Tin nhắn gửi ' + (msgStudent ? msgStudent.name : '')" :active.sync="isMsgActive">
      <div class="hw-module" v-if="msgStudent">
        <p class="msg-hint">Có thể sửa nội dung trước khi copy. Sau đó mở Zalo của học viên / phụ huynh và dán (Ctrl+V).</p>
        <textarea v-model="msgText" rows="13" class="msg-box"></textarea>
        <div class="msg-actions">
          <button class="btn btn-light" @click="copy(studentLink(msgStudent), 'Đã copy link')"><feather-icon icon="LinkIcon" svgClasses="h-4 w-4" /> Chỉ copy link</button>
          <button class="btn btn-zalo" @click="copyMessage"><span class="zalo-z">Z</span> Copy tin nhắn</button>
        </div>
      </div>
    </vs-popup>

    <review-submission :submission-id="reviewId" :active.sync="isReviewActive" @saved="getData" />
  </div>
</template>

<script>
import axios from '../../../../http/axios.js'
import ReviewSubmission from './ReviewSubmission.vue'

const COLORS = ['#7367f0', '#28c76f', '#f59f4c', '#ea5455', '#00b8d4', '#9c6ade', '#4f7cf7', '#16a394']

export default {
  components: { ReviewSubmission },
  data() {
    return {
      tab: 'links',
      tabs: [
        { key: 'links', label: 'Link học viên', icon: '🔗' },
        { key: 'matrix', label: 'Bảng nộp bài', icon: '📊' },
        { key: 'schedule', label: 'Lịch bài tập', icon: '🗓️' }
      ],
      cls: null,
      assignments: [],
      students: [],
      subMap: {},
      keyword: '',
      reviewId: null,
      isReviewActive: false,
      isMsgActive: false,
      msgStudent: null,
      msgText: ''
    }
  },
  computed: {
    isSpeaking() {
      return this.cls && this.cls.product_id == 28
    },
    activeStudents() {
      return this.students.filter(s => s.is_active)
    },
    filteredStudents() {
      const kw = this.keyword.trim().toLowerCase()
      if (!kw) return this.students
      return this.students.filter(s => [s.name, s.lms_code, s.gud_mobile1].some(v => (v || '').toLowerCase().includes(kw)))
    },
    openCount() {
      return this.assignments.filter(this.isOpen).length
    },
    pendingCount() {
      return Object.values(this.subMap).filter(s => !['reviewed', 'pending'].includes(s.status)).length
    }
  },
  created() {
    this.getData()
  },
  methods: {
    getData() {
      this.$vs.loading()
      axios.g(`/api/homework/classes/show/${this.$route.params.id}`).then(res => {
        this.$vs.loading.close()
        if (res.data.status != 1) return this.notify(res.data)
        const d = res.data.data
        this.cls = d.class
        this.assignments = d.assignments
        this.students = d.students
        // Gán object mới 1 lần để Vue 2 nhận reactive
        const map = {}
        d.submissions.forEach(s => { map[`${s.student_id}_${s.assignment_id}`] = s })
        this.subMap = map
      }).catch(() => this.$vs.loading.close())
    },

    // ===== Link & tin nhắn Zalo =====
    studentLink(s) {
      return s.token ? `${window.location.origin}/hw/${s.token}` : ''
    },
    studentMessage(s) {
      const skill = this.isSpeaking ? '🎤 Speaking' : '✍️ Writing'
      return [
        `📚 BÀI TẬP VỀ NHÀ – LỚP ${this.cls.cls_name} (${skill})`,
        '',
        `👋 Chào ${s.name},`,
        'Trung tâm gửi em link làm bài tập về nhà của riêng em:',
        '',
        `🔗 ${this.studentLink(s)}`,
        '',
        '✨ Em dùng link này cho CẢ KHOÁ để:',
        this.isSpeaking ? '🎬 Xem video đề & nộp video bài nói mỗi buổi' : '📝 Xem đề & làm bài viết trực tiếp mỗi buổi',
        '💬 Xem nhận xét chi tiết của giáo viên',
        '📅 Xem lại bài các buổi trước',
        '',
        '⚠️ Link là của riêng em, vui lòng không chia sẻ cho người khác nhé!',
        '💪 Chúc em học tốt và đạt điểm thật cao! 🎯'
      ].join('\n')
    },
    openMessage(s) {
      this.msgStudent = s
      this.msgText = this.studentMessage(s)
      this.isMsgActive = true
    },
    copyMessage() {
      this.copy(this.msgText, '✅ Đã copy tin nhắn, mở Zalo và dán để gửi')
      this.isMsgActive = false
    },
    copyAll() {
      const list = this.activeStudents.map((s, i) => `${i + 1}. 👤 ${s.name}\n🔗 ${this.studentLink(s)}`).join('\n\n')
      const text = `📚 LINK BÀI TẬP VỀ NHÀ – LỚP ${this.cls.cls_name}\n⚠️ Mỗi bạn dùng đúng link có tên mình nhé!\n\n${list}`
      this.copy(text, `Đã copy link của ${this.activeStudents.length} học viên`)
    },
    openLink(s) {
      window.open(this.studentLink(s), '_blank')
    },
    exportCsv() {
      const rows = [['Học viên', 'Mã HV', 'Phụ huynh', 'SĐT', 'Link bài tập']]
      this.students.forEach(s => rows.push([s.name, s.lms_code, s.gud_name1 || '', s.gud_mobile1 || '', this.studentLink(s)]))
      const csv = '﻿' + rows.map(r => r.map(v => `"${String(v).replace(/"/g, '""')}"`).join(',')).join('\n')
      const a = document.createElement('a')
      a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }))
      a.download = `link-bai-tap-${this.cls.cls_name}.csv`
      a.click()
    },
    confirmRegenerate(s) {
      this.$vs.dialog({
        type: 'confirm',
        color: 'danger',
        title: 'Tạo link mới?',
        text: `Link cũ của ${s.name} sẽ không dùng được nữa. Bài đã nộp vẫn được giữ nguyên.`,
        accept: () => axios.p(`/api/homework/classes/links/regenerate/${s.link_id}`).then(res => {
          this.notify(res.data)
          if (res.data.status == 1) s.token = res.data.data.token
        })
      })
    },
    copy(text, message) {
      const done = () => this.$vs.notify({ text: message, color: 'success', iconPack: 'feather', icon: 'icon-check', time: 2500 })
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(done)
        return
      }
      const ta = document.createElement('textarea')
      ta.value = text
      document.body.appendChild(ta)
      ta.select()
      document.execCommand('copy')
      document.body.removeChild(ta)
      done()
    },

    // ===== Ma trận nộp bài =====
    isOpen(a) {
      return !a.open_at || new Date(a.open_at.replace(' ', 'T')) <= new Date()
    },
    cellSub(s, a) {
      return this.subMap[`${s.id}_${a.id}`]
    },
    cellState(s, a) {
      const sub = this.cellSub(s, a)
      if (sub && sub.status === 'reviewed') return 'reviewed'
      if (sub && sub.status !== 'pending') return 'submitted'
      return this.isOpen(a) ? 'missing' : 'locked'
    },
    cellTitle(s, a) {
      const sub = this.cellSub(s, a)
      return `${s.name} · Buổi ${a.lesson_no}` + (sub && sub.submitted_at ? ` · nộp lúc ${this.fmtDateTime(sub.submitted_at)}` : '')
    },
    submittedCount(s) {
      return this.assignments.filter(a => ['submitted', 'reviewed'].includes(this.cellState(s, a))).length
    },
    openCell(s, a) {
      const sub = this.cellSub(s, a)
      if (!sub || sub.status === 'pending') return
      this.reviewId = sub.id
      this.isReviewActive = true
    },

    // ===== Lịch bài tập =====
    updateDeadline(a, value) {
      const deadline = value ? value.replace('T', ' ') + ':00' : ''
      axios.p(`/api/homework/classes/assignments/update/${a.id}`, { deadline_at: deadline }).then(res => {
        this.notify(res.data)
        if (res.data.status == 1) a.deadline_at = deadline || null
      })
    },
    toLocalInput(dt) {
      return dt ? dt.substring(0, 16).replace(' ', 'T') : ''
    },

    // ===== Tiện ích =====
    initials(name) {
      const parts = (name || '').trim().split(/\s+/)
      return parts.length ? parts[parts.length - 1].charAt(0).toUpperCase() : '?'
    },
    avatarColor(i) {
      return COLORS[i % COLORS.length]
    },
    fmtDate(d) {
      return d ? d.substring(0, 10).split('-').reverse().join('/') : '—'
    },
    fmtDateTime(d) {
      return d ? `${d.substring(11, 16)} ${this.fmtDate(d)}` : ''
    },
    fmtRelative(d) {
      const diff = (Date.now() - new Date(d.replace(' ', 'T')).getTime()) / 1000
      if (diff < 3600) return `${Math.max(1, Math.round(diff / 60))} phút trước`
      if (diff < 86400) return `${Math.round(diff / 3600)} giờ trước`
      if (diff < 86400 * 7) return `${Math.round(diff / 86400)} ngày trước`
      return this.fmtDate(d)
    },
    notify(data) {
      this.$vs.notify({
        title: data.status == 1 ? 'Thành công' : 'Lỗi',
        text: data.message,
        color: data.status == 1 ? 'success' : 'danger',
        iconPack: 'feather',
        icon: data.status == 1 ? 'icon-check' : 'icon-alert-circle'
      })
    }
  }
}
</script>

<style scoped>
.hw-module { font-size: 14px; color: #3a3a4a; }

/* Header lớp – nền nhạt, không chói */
.hero { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 16px; background: #fff; border: 1px solid #ececf3; border-left: 5px solid var(--accent); border-radius: 14px; padding: 18px 22px; }
.hero.speaking { --accent: #7367f0; --soft: #f1f0ff; --text: #5a4fd8; }
.hero.writing { --accent: #f59f4c; --soft: #fff4e8; --text: #c56a12; }
.hero-left { display: flex; align-items: center; gap: 14px; }
.hero-icon { width: 56px; height: 56px; border-radius: 14px; background: var(--soft); display: flex; align-items: center; justify-content: center; font-size: 28px; }
.hero-title { font-size: 24px; font-weight: 700; color: #2b2b3c; }
.hero-pill { font-size: 13px; font-weight: 600; color: var(--text); background: var(--soft); border-radius: 20px; padding: 2px 10px; vertical-align: middle; }
.hero-sub { display: flex; flex-wrap: wrap; gap: 16px; margin-top: 6px; font-size: 14px; color: #6b6b80; }
.hero-sub span { display: inline-flex; align-items: center; gap: 5px; }
.hero-stats { display: flex; gap: 10px; }
.hero-stats > div { background: var(--soft); border-radius: 12px; padding: 8px 18px; text-align: center; min-width: 96px; }
.hero-stats b { display: block; font-size: 22px; color: #2b2b3c; }
.hero-stats small { font-size: 14px; color: #8a8aa0; }
.hero-stats span { font-size: 13px; color: #6b6b80; }
.hero-stats .danger { background: #fdeaea; }
.hero-stats .danger b { color: #d64545; }

/* Tabs */
.tabs { display: flex; gap: 6px; margin: 18px 0 0; border-bottom: 2px solid #ececf3; }
.tab { position: relative; padding: 11px 18px; background: none; border: none; font-size: 15px; font-weight: 600; color: #8a8aa0; cursor: pointer; border-bottom: 3px solid transparent; margin-bottom: -2px; }
.tab.active { color: #5a4fd8; border-bottom-color: #7367f0; }
.tab-badge { background: #d64545; color: #fff; border-radius: 10px; font-size: 13px; padding: 0 7px; margin-left: 4px; }
.panel { background: #fff; border-radius: 0 0 14px 14px; padding: 18px; box-shadow: 0 2px 10px rgba(30, 30, 60, .04); }

/* Nút dùng chung */
.btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 9px; border: 1px solid transparent; font-size: 14px; font-weight: 600; cursor: pointer; text-decoration: none; white-space: nowrap; transition: background .15s; }
.btn-light { background: #f3f3f8; color: #4a4a5e; }
.btn-light:hover { background: #e8e8f2; }
.btn-zalo { background: #0068ff; color: #fff; }
.btn-zalo:hover { background: #0058d6; }
.zalo-z { background: #fff; color: #0068ff; width: 18px; height: 18px; border-radius: 5px; display: inline-flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 800; }
.btn-icon { width: 36px; height: 36px; padding: 0; justify-content: center; background: #f3f3f8; color: #6b6b80; }
.btn-icon:hover { background: #e8e8f2; color: #5a4fd8; }
.btn-icon.danger:hover { background: #fdeaea; color: #d64545; }

/* Tab link học viên */
.panel-toolbar { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 10px; margin-bottom: 12px; }
.toolbar-actions { display: flex; gap: 8px; }
.search-box { display: flex; align-items: center; gap: 8px; border: 1px solid #e3e3ec; border-radius: 10px; padding: 0 12px; min-width: 280px; color: #9a9ab0; }
.search-box input { border: none; outline: none; padding: 9px 0; font-size: 14px; width: 100%; color: #3a3a4a; }
.tip { background: #f6f8ff; border: 1px solid #e2e8ff; border-radius: 10px; padding: 10px 14px; font-size: 14px; color: #4a5578; margin-bottom: 14px; }
.student-list { display: flex; flex-direction: column; gap: 8px; }
.student-row { display: flex; flex-wrap: wrap; align-items: center; gap: 14px; padding: 12px 14px; border: 1px solid #ececf3; border-radius: 12px; transition: background .15s, border-color .15s; }
.student-row:hover { background: #fafaff; border-color: #dcdaf9; }
.student-row.inactive { opacity: .55; }
.avatar { width: 42px; height: 42px; border-radius: 50%; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 16px; flex-shrink: 0; }
.s-info { flex: 1; min-width: 200px; }
.s-name { font-size: 15px; font-weight: 600; color: #2b2b3c; }
.s-sub { font-size: 13px; color: #8a8aa0; margin-top: 2px; }
.tag-muted { font-size: 13px; font-weight: 500; background: #f0f0f5; color: #8a8aa0; border-radius: 6px; padding: 1px 8px; margin-left: 6px; }
.s-progress { width: 170px; }
.s-progress-num { font-size: 14px; color: #6b6b80; }
.s-progress-num b { color: #2b2b3c; font-size: 15px; }
.s-seen { font-size: 13px; margin-top: 2px; }
.s-seen.seen { color: #1f9d57; }
.s-seen.unseen { color: #c56a12; }
.s-actions { display: flex; gap: 6px; }
.empty-row { text-align: center; padding: 24px; color: #8a8aa0; }

/* Ma trận */
.legend { display: flex; flex-wrap: wrap; gap: 18px; align-items: center; font-size: 14px; color: #6b6b80; margin-bottom: 12px; }
.legend span { display: inline-flex; align-items: center; gap: 6px; }
.legend-hint { margin-left: auto; color: #8a8aa0; }
.matrix-wrap { overflow-x: auto; border: 1px solid #ececf3; border-radius: 12px; }
.matrix { border-collapse: separate; border-spacing: 0; width: 100%; font-size: 14px; }
.matrix th, .matrix td { padding: 7px 4px; border-bottom: 1px solid #f2f2f6; text-align: center; white-space: nowrap; }
.matrix th { background: #fafafc; font-size: 13px; font-weight: 600; color: #6b6b80; }
.matrix th.col-locked { color: #c0c0cc; }
.matrix tbody tr:hover td { background: #fafaff; }
.sticky-col { position: sticky; left: 0; background: #fff; text-align: left !important; padding-left: 14px !important; min-width: 190px; z-index: 1; font-weight: 600; color: #2b2b3c; }
thead .sticky-col { background: #fafafc; }
.total-col { font-size: 14px; color: #6b6b80; padding: 0 12px !important; }
.cell, .cell-mini { border-radius: 7px; display: inline-flex; align-items: center; justify-content: center; }
.cell { width: 32px; height: 32px; font-size: 13px; font-weight: 700; color: #fff; }
.cell-mini { width: 16px; height: 16px; border-radius: 5px; }
.locked { background: #f0f0f5; }
.missing { background: #fff; border: 2px dashed #f2b8b8; }
.submitted { background: #f59f4c; cursor: pointer; }
.reviewed { background: #34c37a; cursor: pointer; }
.cell.submitted:hover, .cell.reviewed:hover { transform: scale(1.12); box-shadow: 0 3px 8px rgba(0, 0, 0, .15); }

/* Lịch bài tập */
.lesson-list { display: flex; flex-direction: column; gap: 8px; }
.lesson-item { display: flex; flex-wrap: wrap; align-items: center; gap: 14px; padding: 12px 14px; border: 1px solid #ececf3; border-radius: 12px; }
.lesson-item.locked { background: #fafafc; }
.lesson-item.locked .lesson-title { color: #9a9ab0; }
.lesson-no { width: 46px; height: 46px; border-radius: 12px; background: #f1f0ff; color: #5a4fd8; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 15px; }
.lesson-title { font-size: 15px; font-weight: 600; color: #2b2b3c; }
.lesson-sub { display: flex; flex-wrap: wrap; gap: 14px; font-size: 13px; color: #8a8aa0; margin-top: 3px; }
.text-muted { color: #9a9ab0; font-weight: 500; }
.deadline { display: flex; flex-direction: column; gap: 2px; }
.deadline label { font-size: 13px; color: #8a8aa0; }
.deadline input { border: 1px solid #e3e3ec; border-radius: 8px; padding: 6px 8px; font-size: 14px; }

/* Popup tin nhắn */
.msg-hint { font-size: 14px; color: #6b6b80; margin-bottom: 8px; }
.msg-box { width: 100%; border: 1px solid #dfe3ff; border-radius: 12px; padding: 12px 14px; font-size: 15px; line-height: 1.6; background: #f8f9ff; font-family: inherit; resize: vertical; }
.msg-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 12px; }
.flex-1 { flex: 1; }
</style>
