<template>
  <div id="page-homework-class-detail" class="mt-5" v-if="cls">
    <!-- Header lớp -->
    <div class="hero" :class="isSpeaking ? 'speaking' : 'writing'">
      <div>
        <div class="hero-title">{{ cls.cls_name }} <span class="hero-chip">{{ cls.product_name }}</span></div>
        <div class="hero-sub">
          GV: {{ cls.teacher_name || '—' }} · {{ cls.branch_name }} · {{ fmtDate(cls.cls_startdate) }} → {{ fmtDate(cls.cls_enddate) }}
        </div>
      </div>
      <div class="hero-stats">
        <div><b>{{ students.length }}</b><span>Học viên</span></div>
        <div><b>{{ openCount }}/{{ assignments.length }}</b><span>Buổi đã mở</span></div>
        <div><b>{{ pendingCount }}</b><span>Chờ chấm</span></div>
      </div>
    </div>

    <vx-card no-shadow class="mt-4">
      <vs-tabs v-model="tab" color="primary">
        <!-- TAB 1: Link học viên -->
        <vs-tab label="Link học viên" icon-pack="feather" icon="icon-link">
          <div class="flex flex-wrap items-center justify-between mt-4 mb-3">
            <p class="text-grey">Mỗi học viên có 1 link riêng dùng cả khoá: làm bài mới, xem lại buổi cũ và nhận xét của giáo viên.</p>
            <div>
              <vs-button class="mr-2" type="border" icon-pack="feather" icon="icon-copy" @click="copyAll">Copy tất cả link</vs-button>
              <vs-button type="border" color="success" icon-pack="feather" icon="icon-download" @click="exportCsv">Xuất Excel (CSV)</vs-button>
            </div>
          </div>
          <div class="student-list">
            <div class="student-row" v-for="(s, i) in students" :key="s.id" :class="{ inactive: !s.is_active }">
              <div class="avatar" :style="{ background: avatarColor(i) }">{{ initials(s.name) }}</div>
              <div class="s-info">
                <div class="s-name">{{ s.name }} <vs-chip v-if="!s.is_active" color="#b8c2cc" class="ml-1">Đã nghỉ/chuyển lớp</vs-chip></div>
                <div class="s-sub">{{ s.lms_code }} · PH: {{ s.gud_name1 || '—' }} {{ s.gud_mobile1 || '' }}</div>
                <div class="s-sub" :class="s.last_accessed_at ? 'text-success' : 'text-warning'">
                  <feather-icon :icon="s.last_accessed_at ? 'EyeIcon' : 'EyeOffIcon'" svgClasses="h-3 w-3" />
                  {{ s.last_accessed_at ? 'Mở link lần cuối ' + fmtDateTime(s.last_accessed_at) : 'Chưa mở link' }}
                </div>
              </div>
              <div class="s-link">
                <input class="link-input" readonly :value="studentLink(s)" @focus="$event.target.select()" />
              </div>
              <div class="s-actions">
                <vs-button size="small" icon-pack="feather" icon="icon-copy" @click="copy(studentLink(s), 'Đã copy link của ' + s.name)">Link</vs-button>
                <vs-button size="small" color="success" icon-pack="feather" icon="icon-message-circle" @click="copy(studentMessage(s), 'Đã copy tin nhắn gửi ' + s.name)">Tin nhắn</vs-button>
                <vs-button size="small" type="flat" color="danger" icon-pack="feather" icon="icon-refresh-cw" title="Thu hồi & tạo link mới" @click="confirmRegenerate(s)"></vs-button>
              </div>
            </div>
          </div>
        </vs-tab>

        <!-- TAB 2: Bảng nộp bài -->
        <vs-tab label="Bảng nộp bài" icon-pack="feather" icon="icon-grid">
          <div class="legend mt-4 mb-3">
            <span><i class="dot locked"></i>Chưa mở</span>
            <span><i class="dot missing"></i>Chưa nộp</span>
            <span><i class="dot submitted"></i>Chờ chấm</span>
            <span><i class="dot reviewed"></i>Đã chấm</span>
            <span class="text-grey ml-auto">Bấm vào ô đã nộp để chấm bài</span>
          </div>
          <div class="matrix-wrap">
            <table class="matrix">
              <thead>
                <tr>
                  <th class="sticky-col">Học viên</th>
                  <th v-for="a in assignments" :key="a.id" :title="fmtDate(a.open_at)">B{{ a.lesson_no }}</th>
                  <th>Đã nộp</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="s in students" :key="s.id">
                  <td class="sticky-col"><b>{{ s.name }}</b></td>
                  <td v-for="a in assignments" :key="a.id" class="cell-td">
                    <div :class="['cell', cellState(s, a)]" @click="openCell(s, a)" :title="cellTitle(s, a)">
                      <template v-if="cellState(s, a) === 'reviewed'">{{ cellSub(s, a).final_total_score || '✓' }}</template>
                      <template v-else-if="cellState(s, a) === 'submitted'">●</template>
                    </div>
                  </td>
                  <td class="text-center"><b>{{ submittedCount(s) }}</b>/{{ openCount }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </vs-tab>

        <!-- TAB 3: Lịch bài tập -->
        <vs-tab label="Lịch bài tập" icon-pack="feather" icon="icon-calendar">
          <div class="lesson-list mt-4">
            <div class="lesson-item" v-for="a in assignments" :key="a.id" :class="{ locked: !isOpen(a) }">
              <div class="lesson-no">B{{ a.lesson_no }}</div>
              <div class="flex-1">
                <div class="font-semibold">{{ a.title }} <span v-if="a.parts" class="text-grey">· {{ a.parts }}</span></div>
                <div class="text-sm text-grey">Mở từ {{ fmtDate(a.open_at) }} · Đã nộp {{ a.total_submitted }}/{{ students.length }} · Đã chấm {{ a.total_reviewed }}</div>
              </div>
              <a v-if="a.material_url" :href="a.material_url" target="_blank" class="mr-4"><feather-icon icon="FileTextIcon" svgClasses="h-4 w-4" /> Đề bài</a>
              <a v-if="a.playlist_url" :href="a.playlist_url" target="_blank" class="mr-4"><feather-icon icon="YoutubeIcon" svgClasses="h-4 w-4" /> Video</a>
              <div class="deadline">
                <label class="text-xs text-grey">Hạn nộp</label>
                <input type="datetime-local" class="dl-input" :value="toLocalInput(a.deadline_at)" @change="updateDeadline(a, $event.target.value)" />
              </div>
            </div>
          </div>
        </vs-tab>
      </vs-tabs>
    </vx-card>

    <review-submission :submission-id="reviewId" :active.sync="isReviewActive" @saved="getData" />
  </div>
</template>

<script>
import axios from '../../../../http/axios.js'
import ReviewSubmission from './ReviewSubmission.vue'

const COLORS = ['#7367f0', '#28c76f', '#ff9f43', '#ea5455', '#00cfe8', '#9c27b0', '#3f51b5', '#009688']

export default {
  components: { ReviewSubmission },
  data() {
    return {
      tab: 0,
      cls: null,
      curriculum: null,
      assignments: [],
      students: [],
      subMap: {},
      reviewId: null,
      isReviewActive: false
    }
  },
  computed: {
    isSpeaking() {
      return this.cls && this.cls.product_id == 28
    },
    openCount() {
      return this.assignments.filter(this.isOpen).length
    },
    pendingCount() {
      return Object.values(this.subMap).filter(s => s.status !== 'reviewed' && s.status !== 'pending').length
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
        this.curriculum = d.curriculum
        this.assignments = d.assignments
        this.students = d.students
        // Gán object mới 1 lần để Vue 2 nhận reactive
        const map = {}
        d.submissions.forEach(s => { map[`${s.student_id}_${s.assignment_id}`] = s })
        this.subMap = map
      }).catch(() => this.$vs.loading.close())
    },
    // ===== Link học viên =====
    studentLink(s) {
      return s.token ? `${window.location.origin}/hw/${s.token}` : ''
    },
    studentMessage(s) {
      return `Chào ${s.name}, đây là link làm bài tập về nhà lớp ${this.cls.cls_name} (${this.cls.product_name}) của em:\n${this.studentLink(s)}\nEm dùng link này cho cả khoá để nộp bài và xem nhận xét của giáo viên nhé. Không chia sẻ link cho người khác.`
    },
    copyAll() {
      const text = this.students.filter(s => s.is_active).map(s => `${s.name}: ${this.studentLink(s)}`).join('\n')
      this.copy(text, `Đã copy link của ${this.students.filter(s => s.is_active).length} học viên`)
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
      const done = () => this.$vs.notify({ text: message, color: 'success', iconPack: 'feather', icon: 'icon-check', time: 2000 })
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
      return `${s.name} · Buổi ${a.lesson_no}` + (sub && sub.submitted_at ? ` · nộp ${this.fmtDateTime(sub.submitted_at)}` : '')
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
.hero { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem; padding: 22px 26px; border-radius: 12px; color: #fff; }
.hero.speaking { background: linear-gradient(118deg, #7367f0, #9e95f5); }
.hero.writing { background: linear-gradient(118deg, #ff9f43, #ffc085); }
.hero-title { font-size: 1.8rem; font-weight: 700; }
.hero-chip { font-size: .8rem; background: rgba(255, 255, 255, .25); border-radius: 12px; padding: 2px 10px; vertical-align: middle; }
.hero-sub { opacity: .92; margin-top: 4px; }
.hero-stats { display: flex; gap: 1.8rem; text-align: center; }
.hero-stats b { display: block; font-size: 1.5rem; }
.hero-stats span { font-size: .8rem; opacity: .9; }
.student-list { display: flex; flex-direction: column; gap: 8px; }
.student-row { display: flex; align-items: center; gap: 14px; padding: 10px 14px; border: 1px solid #eee; border-radius: 10px; transition: background .15s; }
.student-row:hover { background: #f8f8ff; }
.student-row.inactive { opacity: .6; }
.avatar { width: 40px; height: 40px; border-radius: 50%; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; flex-shrink: 0; }
.s-info { width: 300px; min-width: 200px; }
.s-name { font-weight: 600; }
.s-sub { font-size: .78rem; color: #999; }
.s-link { flex: 1; min-width: 200px; }
.link-input { width: 100%; padding: 8px 10px; border: 1px dashed #c8c8f0; border-radius: 8px; background: #fafaff; color: #7367f0; font-family: monospace; font-size: .8rem; }
.s-actions { display: flex; gap: 6px; flex-shrink: 0; }
.legend { display: flex; flex-wrap: wrap; gap: 16px; align-items: center; font-size: .85rem; }
.dot { display: inline-block; width: 14px; height: 14px; border-radius: 4px; margin-right: 6px; vertical-align: middle; }
.matrix-wrap { overflow-x: auto; border: 1px solid #eee; border-radius: 10px; }
.matrix { border-collapse: separate; border-spacing: 0; width: 100%; }
.matrix th, .matrix td { padding: 6px 4px; border-bottom: 1px solid #f0f0f0; text-align: center; white-space: nowrap; }
.matrix th { background: #f8f8f8; font-size: .8rem; color: #626262; }
.sticky-col { position: sticky; left: 0; background: #fff; text-align: left !important; padding-left: 12px !important; min-width: 180px; z-index: 1; }
thead .sticky-col { background: #f8f8f8; }
.cell { width: 30px; height: 30px; margin: auto; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: .75rem; font-weight: 700; color: #fff; }
.cell.locked, .dot.locked { background: #f0f0f0; }
.cell.missing, .dot.missing { background: #fff; border: 2px dashed #f5a3a3; }
.cell.submitted, .dot.submitted { background: #ff9f43; cursor: pointer; }
.cell.reviewed, .dot.reviewed { background: #28c76f; cursor: pointer; }
.cell.submitted:hover, .cell.reviewed:hover { transform: scale(1.12); }
.lesson-list { display: flex; flex-direction: column; gap: 8px; }
.lesson-item { display: flex; align-items: center; gap: 14px; padding: 10px 14px; border: 1px solid #eee; border-radius: 10px; }
.lesson-item.locked { background: #fafafa; color: #aaa; }
.lesson-no { width: 44px; height: 44px; border-radius: 10px; background: rgba(var(--vs-primary), .12); color: rgba(var(--vs-primary), 1); display: flex; align-items: center; justify-content: center; font-weight: 700; }
.deadline { display: flex; flex-direction: column; }
.dl-input { border: 1px solid #ddd; border-radius: 6px; padding: 4px 6px; }
</style>
