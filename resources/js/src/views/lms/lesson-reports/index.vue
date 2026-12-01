<template>
  <div id="page-lesson-reports" class="lr-page mt-5">
    <div v-if="loaded && !ready" class="lr-alert">
      <i class="fa-solid fa-triangle-exclamation"></i>
      Chưa khởi tạo bảng dữ liệu nhận xét. Vui lòng liên hệ quản trị để chạy migration <b>2026_11_18_000001_create_lesson_reports_tables</b> và <b>2026_11_18_000002_lesson_reports_weekly_and_plans</b>.
    </div>

    <!-- ============ BỘ LỌC ============ -->
    <div class="lr-card lr-filter">
      <div class="lr-week">
        <button type="button" class="lr-nav" title="Tuần trước" @click="shiftWeek(-1)"><i class="fa-solid fa-chevron-left"></i></button>
        <div class="lr-week__label">
          <div class="lr-week__range">{{ weekLabel }}</div>
          <div class="lr-week__sub">{{ isCurrentWeek ? 'Tuần này' : 'Tuần ' + weekStart.isoWeek() }}</div>
        </div>
        <button type="button" class="lr-nav" title="Tuần sau" @click="shiftWeek(1)"><i class="fa-solid fa-chevron-right"></i></button>
        <button type="button" class="lr-today" v-if="!isCurrentWeek" @click="goToday">Hôm nay</button>
      </div>
      <button type="button" class="lr-today" @click="$router.push('/lms/lesson-plans')"><i class="fa-solid fa-route mr-1"></i>Lộ trình bài học</button>

      <div class="lr-filter__fields">
        <div class="lr-field" v-if="branches.length > 1">
          <vue-select label="name" placeholder="Tất cả cơ sở" :options="branches" v-model="filter.branch" @input="onBranch"></vue-select>
        </div>
        <div class="lr-field grow">
          <vue-select label="cls_name" placeholder="Tất cả lớp" :options="classOptions" v-model="filter.cls" @input="persistAndLoad"></vue-select>
        </div>
        <div class="lr-field" v-if="!teacherOnly">
          <vue-select label="name" placeholder="Tất cả giáo viên" :options="teachers" v-model="filter.teacher" @input="persistAndLoad"></vue-select>
        </div>
      </div>
    </div>

    <!-- ============ Trạng thái + chế độ xem ============ -->
    <div class="lr-bar">
      <div class="lr-chips">
        <button
          v-for="s in statusTabs" :key="s.value" type="button"
          class="lr-chip" :class="[s.value, { active: filter.status === s.value }]"
          @click="setStatus(s.value)"
        >
          <i :class="s.icon"></i>{{ s.label }}<span class="lr-chip__n">{{ counts[s.value] || 0 }}</span>
        </button>
      </div>
      <div class="ws-mode">
        <button type="button" :class="{ active: viewMode === 'calendar' }" @click="setMode('calendar')"><i class="fa-regular fa-calendar"></i>Lịch</button>
        <button type="button" :class="{ active: viewMode === 'list' }" @click="setMode('list')"><i class="fa-solid fa-list"></i>Danh sách</button>
      </div>
    </div>

    <!-- ============ LỊCH TUẦN ============ -->
    <week-schedule :items="filteredSessions" :week-start="weekStart" :mode="viewMode" :item-key="s => s.schedule_id"
      :empty-text="filter.status === 'all' ? 'Không có buổi học nào trong tuần' : 'Không có buổi nào ở trạng thái này'">
      <!-- Thẻ trong ô lịch -->
      <template #card="{ item: s }">
        <div class="ws-item" :class="'st-' + state(s).cls" :title="sessionTitle(s)" @click="open(s)">
          <div class="ws-item__top">
            <span class="ws-badge"><i v-if="state(s).icon" :class="state(s).icon"></i>{{ state(s).label }}</span>
          </div>
          <div class="ws-item__name">{{ s.cls_name }}</div>
          <div class="ws-item__meta">Buổi {{ s.subject_stt || '?' }}<template v-if="showTeacher"> · {{ s.teacher_name || '—' }}</template></div>
          <div class="ws-item__foot">
            <span class="ws-stat" :class="attCls(s)" title="Điểm danh"><i class="fa-solid fa-clipboard-user"></i>{{ attText(s) }}</span>
            <span v-if="s.is_report_session && !isFuture(s)" class="ws-stat" :class="cmtCls(s)" title="Đã nhận xét"><i class="fa-solid fa-pen"></i>{{ s.commented }}/{{ s.total_students }}</span>
            <i v-if="!isFuture(s)" class="fa-solid fa-arrow-right ws-go"></i>
          </div>
        </div>
      </template>

      <!-- Hàng trong danh sách -->
      <template #row="{ item: s }">
        <div class="ws-li" :class="'st-' + state(s).cls" :title="isFuture(s) ? sessionTitle(s) : ''" @click="open(s)">
          <div class="ws-li__main">
            <div class="ws-li__name">{{ s.cls_name }}</div>
            <div class="ws-li__meta">
              <span><i class="fa-solid fa-book-open"></i>Buổi {{ s.subject_stt || '?' }}<template v-if="s.lesson_title"> · {{ s.lesson_title }}</template></span>
              <span v-if="showTeacher"><i class="fa-solid fa-chalkboard-user"></i>{{ s.teacher_name || '—' }}</span>
              <span v-if="branches.length > 1 && !filter.branch" class="nowrap"><i class="fa-solid fa-building"></i>{{ s.branch_name }}</span>
              <span v-if="!s.is_report_session"><i class="fa-solid fa-share"></i>Nhận xét gộp vào {{ fmtShort(s.report_date) }}</span>
            </div>
          </div>
          <div class="ws-li__side">
            <span class="ws-stat" :class="attCls(s)" title="Điểm danh"><i class="fa-solid fa-clipboard-user"></i>{{ attText(s) }}</span>
            <span class="ws-stat lr-cmt" :class="cmtCls(s)" title="Đã nhận xét">
              <template v-if="s.is_report_session && !isFuture(s)"><i class="fa-solid fa-pen"></i>{{ s.commented }}/{{ s.total_students }}</template>
            </span>
            <span class="ws-badge"><i v-if="state(s).icon" :class="state(s).icon"></i>{{ state(s).label }}</span>
            <i class="fa-solid fa-arrow-right ws-go" :style="{ visibility: isFuture(s) ? 'hidden' : 'visible' }"></i>
          </div>
        </div>
      </template>
    </week-schedule>

    <div class="lr-hint">
      <i class="fa-solid fa-circle-info"></i>Mỗi lớp 1 phiếu nhận xét/tuần, gắn vào buổi cuối tuần. Các buổi “Chỉ điểm danh” mở cùng phiếu tuần đó. Buổi chưa diễn ra chỉ xem.
    </div>
  </div>
</template>

<script>
import select from 'vue-select'
import moment from 'moment'
import axios from '../../../http/axios.js'
import WeekSchedule from '../../../components/WeekSchedule.vue'

const LS_KEY = 'lesson_reports_filter'
const DOW = ['CN', 'Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7']

export default {
  components: { 'vue-select': select, WeekSchedule },
  data() {
    return {
      loaded: false,
      ready: true,
      teacherOnly: false,
      branches: [],
      classes: [],
      teachers: [],
      sessions: [],
      today: moment().format('YYYY-MM-DD'),
      weekStart: moment().startOf('isoWeek'),
      viewMode: 'calendar',
      filter: { branch: null, cls: null, teacher: null, status: 'all' },
      statusTabs: [
        { value: 'all', label: 'Tất cả buổi', icon: 'fa-solid fa-layer-group' },
        { value: 'todo', label: 'Cần nhận xét', icon: 'fa-solid fa-pen-to-square' },
        { value: 'draft', label: 'Đang làm', icon: 'fa-solid fa-hourglass-half' },
        { value: 'done', label: 'Hoàn thành', icon: 'fa-solid fa-circle-check' },
        { value: 'sent', label: 'Đã gửi PH', icon: 'fa-solid fa-paper-plane' }
      ],
      statusLabel: { none: 'Chưa nhận xét', draft: 'Đang làm', done: 'Hoàn thành', sent: 'Đã gửi PH' }
    }
  },
  computed: {
    weekEnd() { return this.weekStart.clone().add(6, 'days') },
    isCurrentWeek() { return this.weekStart.isSame(moment().startOf('isoWeek'), 'day') },
    weekLabel() { return `${this.weekStart.format('DD/MM')} – ${this.weekEnd.format('DD/MM/YYYY')}` },
    days() {
      return Array.from({ length: 7 }, (_, i) => {
        const d = this.weekStart.clone().add(i, 'days')
        return { date: d.format('YYYY-MM-DD'), dow: DOW[d.day()], label: d.format('DD/MM') }
      })
    },
    classOptions() {
      const b = this.filter.branch
      return b ? this.classes.filter(c => c.branch_id == b.id) : this.classes
    },
    reportSessions() { return this.sessions.filter(s => s.is_report_session) },
    counts() {
      const c = { all: this.sessions.length, todo: 0, draft: 0, done: 0, sent: 0 }
      this.reportSessions.forEach(s => {
        if (s.ui_status === 'none' && s.class_date <= this.today) c.todo++
        if (s.ui_status === 'draft') { c.draft++; if (s.class_date <= this.today) c.todo++ }
        if (s.ui_status === 'done') c.done++
        if (s.ui_status === 'sent') c.sent++
      })
      return c
    },
    filteredSessions() {
      const st = this.filter.status
      if (st === 'all') return this.sessions
      if (st === 'todo') return this.reportSessions.filter(s => ['none', 'draft'].includes(s.ui_status) && s.class_date <= this.today)
      return this.reportSessions.filter(s => s.ui_status === st)
    },
    // Ẩn tên GV khi chỉ xem lịch của 1 GV (tài khoản GV hoặc đã lọc GV)
    showTeacher() { return !this.teacherOnly && !this.filter.teacher }
  },
  created() {
    const saved = this.readSaved()
    if (saved.week && moment(saved.week, 'YYYY-MM-DD', true).isValid()) this.weekStart = moment(saved.week).startOf('isoWeek')
    if (saved.status) this.filter.status = saved.status
    if (saved.view === 'list') this.viewMode = 'list'
    axios.g('/api/lms/lesson-reports/filters').then(res => {
      const d = (res.data && res.data.data) || {}
      this.branches = d.branches || []
      this.classes = d.classes || []
      this.teachers = d.teachers || []
      this.teacherOnly = !!d.teacher_only
      this.ready = d.ready !== false
      this.filter.branch = this.branches.find(b => b.id == saved.branch_id) || null
      this.filter.cls = this.classes.find(c => c.id == saved.class_id) || null
      this.filter.teacher = this.teachers.find(t => t.id == saved.teacher_id) || null
      this.loaded = true
      this.load()
    })
  },
  methods: {
    readSaved() {
      try { return JSON.parse(localStorage.getItem(LS_KEY)) || {} } catch (e) { return {} }
    },
    persist() {
      try {
        localStorage.setItem(LS_KEY, JSON.stringify({
          branch_id: this.filter.branch && this.filter.branch.id,
          class_id: this.filter.cls && this.filter.cls.id,
          teacher_id: this.filter.teacher && this.filter.teacher.id,
          status: this.filter.status,
          week: this.weekStart.format('YYYY-MM-DD'),
          view: this.viewMode
        }))
      } catch (e) { /* ignore */ }
    },
    persistAndLoad() { this.persist(); this.load() },
    onBranch() {
      if (this.filter.cls && this.filter.branch && this.filter.cls.branch_id != this.filter.branch.id) this.filter.cls = null
      this.persistAndLoad()
    },
    setStatus(v) { this.filter.status = v; this.persist() },
    setMode(m) { this.viewMode = m; this.persist() },
    shiftWeek(step) { this.weekStart = this.weekStart.clone().add(step, 'weeks'); this.persistAndLoad() },
    goToday() { this.weekStart = moment().startOf('isoWeek'); this.persistAndLoad() },
    fmtShort(d) { const m = moment(d); return m.isValid() ? `${DOW[m.day()]} ${m.format('DD/MM')}` : '' },
    load() {
      this.$vs.loading()
      axios.p('/api/lms/lesson-reports/sessions', {
        from_date: this.weekStart.format('YYYY-MM-DD'),
        to_date: this.weekEnd.format('YYYY-MM-DD'),
        branch_id: this.filter.branch ? this.filter.branch.id : '',
        class_id: this.filter.cls ? this.filter.cls.id : '',
        teacher_id: this.filter.teacher ? this.filter.teacher.id : ''
      }).then(res => {
        this.$vs.loading.close()
        const d = res.data || {}
        if (d.status === 0) {
          this.$vs.notify({ title: 'Lỗi', text: d.message, color: 'danger' })
          this.sessions = []
          return
        }
        this.ready = d.ready !== false
        this.sessions = d.data || []
      }).catch(() => this.$vs.loading.close())
    },
    isFuture(s) { return s.class_date > this.today },
    // Nhãn trạng thái của buổi (phiếu tuần hoặc buổi chỉ điểm danh)
    state(s) {
      if (this.isFuture(s)) return { cls: 'future', label: 'Chưa học', icon: 'fa-solid fa-lock' }
      if (!s.is_report_session) return s.pending_attendance > 0 ? { cls: 'warn', label: 'Cần điểm danh' } : { cls: 'merged', label: 'Chỉ điểm danh' }
      return { cls: s.ui_status, label: this.statusLabel[s.ui_status] }
    },
    attText(s) {
      if (this.isFuture(s)) return `${s.total_students} HS`
      return s.pending_attendance > 0 ? `Còn ${s.pending_attendance} HS` : `${s.present}/${s.total_students}`
    },
    attCls(s) { return this.isFuture(s) ? '' : (s.pending_attendance > 0 ? 'warn' : 'ok') },
    cmtCls(s) { return s.total_students && s.commented >= s.total_students ? 'ok' : (s.ui_status === 'none' ? 'danger' : '') },
    sessionTitle(s) {
      if (this.isFuture(s)) return 'Buổi học chưa diễn ra – chưa thể điểm danh / nhận xét'
      if (!s.is_report_session) return `Nhận xét gộp vào phiếu tuần – buổi ${this.fmtShort(s.report_date)}`
      return s.week_session_count > 1 ? `Phiếu tuần · gộp ${s.week_session_count} buổi` : ''
    },
    open(s) {
      if (this.isFuture(s)) return
      // Mọi buổi trong tuần đều mở phiếu tuần (gắn buổi cuối tuần) – điểm danh từng buổi nằm trong phiếu
      this.$router.push(`/lms/lesson-reports/${s.report_schedule_id || s.schedule_id}`)
    }
  }
}
</script>

<style>
.lr-page { font-size: 14px; color: #334155; display: flex; flex-direction: column; gap: 16px; }
.lr-card { background: #fff; border-radius: 10px; box-shadow: 0 2px 10px rgba(15, 23, 42, 0.06); padding: 16px 20px; }
.lr-alert { background: #fff7ed; border: 1px solid #fed7aa; color: #9a3412; border-radius: 10px; padding: 12px 16px; font-size: 14px; }
.lr-alert i { margin-right: 8px; }

/* Filter */
.lr-filter { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; }
.lr-filter__fields { display: flex; gap: 12px; flex: 1; flex-wrap: wrap; justify-content: flex-end; }
.lr-field { width: 220px; }
.lr-field.grow { flex: 1; min-width: 240px; max-width: 360px; }
.lr-week { display: flex; align-items: center; gap: 8px; }
.lr-week__label { min-width: 170px; text-align: center; }
.lr-week__range { font-size: 17px; font-weight: 700; color: #1e293b; white-space: nowrap; }
.lr-week__sub { font-size: 13px; color: #64748b; }
.lr-nav { width: 40px; height: 40px; border-radius: 8px; border: 1.5px solid #cbd5e1; background: #fff; color: #475569; cursor: pointer; font-size: 14px; transition: all .15s; }
.lr-nav:hover { border-color: #7367f0; color: #7367f0; box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.2); }
.lr-today { border: none; background: rgba(115, 103, 240, 0.1); color: #5e50ee; font-weight: 600; font-size: 13px; padding: 0 12px; height: 40px; border-radius: 8px; cursor: pointer; white-space: nowrap; }
.lr-page .v-select .vs__dropdown-toggle { min-height: 40px; background: #fff; border: 1.5px solid #cbd5e1; border-radius: 8px; cursor: pointer; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05); }
.lr-page .v-select .vs__dropdown-toggle:hover, .lr-page .v-select.vs--open .vs__dropdown-toggle { border-color: #7367f0; box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.2); }
.lr-page .v-select .vs__search, .lr-page .v-select .vs__search:focus { border: none !important; background: transparent !important; box-shadow: none !important; font-size: 14px; }
.lr-page .v-select .vs__selected { font-size: 14px; }

/* Chips */
.lr-chips { display: flex; gap: 10px; flex-wrap: wrap; }
.lr-chip { display: inline-flex; align-items: center; gap: 8px; white-space: nowrap; border: 1.5px solid #e2e8f0; background: #fff; color: #475569; font-size: 14px; font-weight: 600; padding: 8px 14px; border-radius: 99px; cursor: pointer; transition: all .15s; }
.lr-chip:hover { border-color: #7367f0; }
.lr-chip__n { background: #f1f5f9; color: #334155; border-radius: 99px; padding: 0 8px; font-size: 13px; min-width: 24px; text-align: center; }
.lr-chip.active { background: #7367f0; border-color: #7367f0; color: #fff; }
.lr-chip.active .lr-chip__n { background: rgba(255, 255, 255, 0.25); color: #fff; }
.lr-chip.todo:not(.active) .lr-chip__n { background: #fee2e2; color: #b91c1c; }

@media (max-width: 600px) { .lr-filter__fields { justify-content: stretch; } .lr-field, .lr-field.grow { width: 100%; max-width: none; } }
.lr-bar { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.lr-cmt { min-width: 52px; }
.lr-hint { font-size: 13px; color: #64748b; }
.lr-hint i { color: #7367f0; margin-right: 6px; }
.nowrap { white-space: nowrap !important; }

</style>
