<template>
  <div class="tt-page">
    <!-- ============ Thanh công cụ ============ -->
    <div class="tt-card tt-toolbar">
      <div class="tt-week">
        <button type="button" class="tt-nav" title="Tuần trước" @click="shiftWeek(-1)"><i class="fa-solid fa-chevron-left"></i></button>
        <div class="tt-week__label">
          <div class="tt-week__range">{{ weekLabel }}</div>
          <div class="tt-week__sub">{{ isCurrentWeek ? 'Tuần này' : 'Tuần ' + weekStart.isoWeek() }}</div>
        </div>
        <button type="button" class="tt-nav" title="Tuần sau" @click="shiftWeek(1)"><i class="fa-solid fa-chevron-right"></i></button>
        <button type="button" class="tt-today" v-if="!isCurrentWeek" @click="goToday">Hôm nay</button>
      </div>

      <div class="tt-teacher">
        <div class="tt-teacher__avatar"><i class="fa-solid fa-chalkboard-user"></i></div>
        <div v-if="teacherId || teacherOnly || !teachers.length" class="tt-teacher__name">{{ teacher ? teacher.name : '—' }}</div>
        <div v-else class="tt-teacher__select">
          <vue-select label="name" placeholder="Chọn giáo viên" :options="teachers" v-model="selectedTeacher" :clearable="false" @input="onTeacher"></vue-select>
        </div>
      </div>

      <div class="tt-kpis">
        <div class="tt-kpi"><div class="tt-kpi__k">Buổi dạy</div><div class="tt-kpi__v">{{ teachingCount }}</div></div>
        <div class="tt-kpi" :class="{ warn: summary.pending_attendance }"><div class="tt-kpi__k">Chưa điểm danh</div><div class="tt-kpi__v">{{ summary.pending_attendance || 0 }}</div></div>
        <div class="tt-kpi" :class="{ danger: summary.report_todo }"><div class="tt-kpi__k">Phiếu cần nhận xét</div><div class="tt-kpi__v">{{ summary.report_todo || 0 }}</div></div>
      </div>
    </div>

    <!-- ============ Thống kê loại buổi + chế độ xem ============ -->
    <div class="tt-bar">
      <div class="tt-legend">
        <span v-for="t in legendShown" :key="t.key" class="tt-legend__item">
          {{ t.label }}<b>{{ summary[t.key] || 0 }}</b>
        </span>
      </div>
      <div class="ws-mode">
        <button type="button" :class="{ active: viewMode === 'calendar' }" @click="setMode('calendar')"><i class="fa-regular fa-calendar"></i>Lịch</button>
        <button type="button" :class="{ active: viewMode === 'list' }" @click="setMode('list')"><i class="fa-solid fa-list"></i>Danh sách</button>
      </div>
    </div>

    <week-schedule :items="items" :week-start="weekStart" :mode="viewMode" :item-key="itemKey" empty-text="Tuần này không có lịch dạy">
      <!-- Thẻ trong ô lịch -->
      <template #card="{ item: it }">
        <div class="ws-item" :class="'st-' + state(it).cls" :title="tooltip(it)" @click="open(it)">
          <div class="ws-item__top">
            <span class="ws-badge"><i v-if="state(it).icon" :class="state(it).icon"></i>{{ state(it).label }}</span>
            <span v-if="it.type !== 'main' && it.type !== 'holiday'" class="ws-pill" :class="it.type">{{ typeLabel[it.type] }}</span>
          </div>
          <div class="ws-item__name">{{ it.cls_name }}</div>
          <div class="ws-item__meta" v-if="it.type === 'holiday'">{{ it.holiday_name }}</div>
          <div class="ws-item__meta" v-else>Buổi {{ it.subject_stt || '?' }}<template v-if="it.type === 'replaced' || it.type === 'ta'"> · GV {{ it.teacher_name || '—' }}</template></div>
          <div class="ws-item__foot" v-if="it.type !== 'holiday'">
            <span class="ws-stat" :class="attCls(it)"><i class="fa-solid fa-clipboard-user"></i>{{ attText(it) }}</span>
            <i v-if="canOpen(it)" class="fa-solid fa-arrow-right ws-go"></i>
          </div>
        </div>
      </template>

      <!-- Hàng trong danh sách -->
      <template #row="{ item: it }">
        <div class="ws-li" :class="'st-' + state(it).cls" :title="tooltip(it)" @click="open(it)">
          <div class="ws-li__main">
            <div class="ws-li__name">{{ it.cls_name }}</div>
            <div class="ws-li__meta">
              <span v-if="it.type === 'holiday'"><i class="fa-solid fa-umbrella-beach"></i>{{ it.holiday_name }}</span>
              <template v-else>
                <span><i class="fa-solid fa-book-open"></i>Buổi {{ it.subject_stt || '?' }}<template v-if="it.product_name"> · {{ it.product_name }}</template></span>
                <span v-if="it.type === 'replaced' || it.type === 'ta'"><i class="fa-solid fa-user"></i>GV {{ it.teacher_name || '—' }}</span>
              </template>
              <span class="nowrap"><i class="fa-solid fa-building"></i>{{ it.branch_name }}</span>
            </div>
          </div>
          <div class="ws-li__side">
            <span v-if="it.type !== 'main' && it.type !== 'holiday'" class="ws-pill" :class="it.type">{{ typeLabel[it.type] }}</span>
            <span v-if="it.type !== 'holiday'" class="ws-stat" :class="attCls(it)"><i class="fa-solid fa-clipboard-user"></i>{{ attText(it) }}</span>
            <span class="ws-badge"><i v-if="state(it).icon" :class="state(it).icon"></i>{{ state(it).label }}</span>
            <i class="fa-solid fa-arrow-right ws-go" :style="{ visibility: canOpen(it) ? 'visible' : 'hidden' }"></i>
          </div>
        </div>
      </template>
    </week-schedule>

    <div class="tt-hint"><i class="fa-solid fa-circle-info"></i>Bấm vào buổi học để mở phiếu tuần: điểm danh từng buổi và nhận xét học viên. Buổi chưa diễn ra chỉ xem.</div>
  </div>
</template>

<script>
import select from 'vue-select'
import moment from 'moment'
import axios from '../../http/axios.js'
import WeekSchedule from '../../components/WeekSchedule.vue'

const LS_KEY = 'dashboard_teacher_timetable'

export default {
  name: 'TeacherTimetable',
  components: { 'vue-select': select, WeekSchedule },
  // teacherId: dashboard cha đã chọn tài khoản GV → dùng luôn, ẩn ô chọn riêng
  props: { teacherId: { type: Number, default: null } },
  data() {
    return {
      weekStart: moment().startOf('isoWeek'),
      today: moment().format('YYYY-MM-DD'),
      viewMode: 'calendar',
      teacher: null,
      teacherOnly: true,
      teachers: [],
      selectedTeacher: null,
      items: [],
      summary: {},
      legend: [
        { key: 'main', label: 'Dạy chính' },
        { key: 'substitute', label: 'Dạy thay' },
        { key: 'ta', label: 'Trợ giảng' },
        { key: 'replaced', label: 'GV khác phụ trách' },
        { key: 'holiday', label: 'Nghỉ lễ / Tết' }
      ],
      typeLabel: { main: 'Dạy chính', substitute: 'Dạy thay', ta: 'Trợ giảng', replaced: 'GV khác dạy', holiday: 'Nghỉ lễ' }
    }
  },
  computed: {
    weekEnd() { return this.weekStart.clone().add(6, 'days') },
    isCurrentWeek() { return this.weekStart.isSame(moment().startOf('isoWeek'), 'day') },
    weekLabel() { return `${this.weekStart.format('DD/MM')} – ${this.weekEnd.format('DD/MM/YYYY')}` },
    teachingCount() { return (this.summary.main || 0) + (this.summary.substitute || 0) + (this.summary.ta || 0) },
    // Chỉ hiện loại buổi có trong tuần (luôn hiện Dạy chính)
    legendShown() { return this.legend.filter(t => t.key === 'main' || this.summary[t.key]) }
  },
  watch: {
    teacherId() { this.load() }
  },
  created() {
    const saved = this.readSaved()
    if (saved.view === 'list') this.viewMode = 'list'
    if (!this.teacherId && saved.teacher_id) this.selectedTeacher = { id: saved.teacher_id }
    this.load()
  },
  methods: {
    readSaved() {
      try { return JSON.parse(localStorage.getItem(LS_KEY)) || {} } catch (e) { return {} }
    },
    persist(patch) {
      try { localStorage.setItem(LS_KEY, JSON.stringify({ ...this.readSaved(), ...patch })) } catch (e) { /* ignore */ }
    },
    setMode(m) { this.viewMode = m; this.persist({ view: m }) },
    shiftWeek(step) { this.weekStart = this.weekStart.clone().add(step, 'weeks'); this.load() },
    goToday() { this.weekStart = moment().startOf('isoWeek'); this.load() },
    onTeacher() {
      this.persist({ teacher_id: this.selectedTeacher && this.selectedTeacher.id })
      this.load()
    },
    load() {
      this.$vs.loading()
      axios.p('/api/lms/lesson-reports/teacher-timetable', {
        from_date: this.weekStart.format('YYYY-MM-DD'),
        to_date: this.weekEnd.format('YYYY-MM-DD'),
        teacher_id: this.teacherId || (this.selectedTeacher ? this.selectedTeacher.id : '')
      }).then(res => {
        this.$vs.loading.close()
        const d = res.data || {}
        if (d.status !== 1) {
          this.$vs.notify({ title: 'Lỗi', text: d.message || 'Không tải được lịch dạy', color: 'danger' })
          return
        }
        const data = d.data
        this.teacher = data.teacher
        this.teacherOnly = !!data.teacher_only
        this.teachers = data.teachers || []
        this.items = data.items || []
        this.summary = data.summary || {}
        if (this.teachers.length && data.teacher) {
          this.selectedTeacher = this.teachers.find(t => t.id === data.teacher.id) || { id: data.teacher.id, name: data.teacher.name }
        }
      }).catch(() => this.$vs.loading.close())
    },
    itemKey(it) { return it.type + '-' + (it.schedule_id || it.class_id) },
    isFuture(it) { return it.type !== 'holiday' && it.class_date > this.today },
    canOpen(it) { return it.type !== 'holiday' && !this.isFuture(it) },
    // Trạng thái gộp điểm danh + nhận xét → 1 nhãn ngắn
    state(it) {
      if (it.type === 'holiday') return { cls: 'holiday', label: 'Nghỉ lễ', icon: 'fa-solid fa-umbrella-beach' }
      if (this.isFuture(it)) return { cls: 'future', label: 'Chưa học', icon: 'fa-solid fa-lock' }
      if (it.roster_missing) return { cls: 'warn', label: 'Chưa có DS lớp' }
      if (it.type === 'replaced') return { cls: 'muted', label: 'GV khác dạy' }
      if (it.pending_attendance > 0) return { cls: 'warn', label: 'Cần điểm danh' }
      if (!it.is_report_session) return { cls: 'ok', label: 'Đã điểm danh' }
      return {
        none: { cls: 'none', label: 'Cần nhận xét' },
        draft: { cls: 'draft', label: 'Đang nhận xét' },
        done: { cls: 'done', label: 'Hoàn thành' },
        sent: { cls: 'sent', label: 'Đã gửi PH' }
      }[it.report_status] || { cls: 'muted', label: '—' }
    },
    attText(it) {
      if (this.isFuture(it) || it.roster_missing) return `${it.total_students || it.expected_students || 0} HS`
      if (it.pending_attendance > 0) return `Còn ${it.pending_attendance} HS`
      return `${it.present}/${it.total_students}`
    },
    attCls(it) {
      if (this.isFuture(it) || it.roster_missing) return ''
      return it.pending_attendance > 0 ? 'warn' : 'ok'
    },
    tooltip(it) {
      if (this.isFuture(it)) return 'Buổi học chưa diễn ra – chưa thể điểm danh / nhận xét'
      if (it.type !== 'holiday' && !it.is_report_session) return 'Nhận xét gộp vào phiếu tuần (buổi cuối tuần)'
      return ''
    },
    open(it) {
      if (!this.canOpen(it)) return
      this.$router.push(`/lms/lesson-reports/${it.report_schedule_id || it.schedule_id}`)
    }
  }
}
</script>

<style>
.tt-page { font-size: 14px; color: #334155; display: flex; flex-direction: column; gap: 14px; }
.tt-card { background: #fff; border-radius: 10px; box-shadow: 0 2px 10px rgba(15, 23, 42, 0.06); padding: 14px 18px; }
.nowrap { white-space: nowrap !important; }

.tt-toolbar { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; }
.tt-week { display: flex; align-items: center; gap: 8px; }
.tt-week__label { min-width: 170px; text-align: center; }
.tt-week__range { font-size: 17px; font-weight: 700; color: #1e293b; white-space: nowrap; }
.tt-week__sub { font-size: 13px; color: #64748b; }
.tt-nav { width: 40px; height: 40px; border-radius: 8px; border: 1.5px solid #cbd5e1; background: #fff; color: #475569; cursor: pointer; font-size: 14px; }
.tt-nav:hover { border-color: #7367f0; color: #7367f0; box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.2); }
.tt-today { border: none; background: rgba(115, 103, 240, 0.1); color: #5e50ee; font-weight: 600; font-size: 13px; padding: 0 12px; height: 40px; border-radius: 8px; cursor: pointer; white-space: nowrap; }

.tt-teacher { display: flex; align-items: center; gap: 10px; flex: 1; min-width: 260px; }
.tt-teacher__avatar { width: 42px; height: 42px; border-radius: 12px; background: linear-gradient(135deg, #7367f0, #9e95f5); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0; }
.tt-teacher__name { font-size: 16px; font-weight: 700; color: #1e293b; }
.tt-teacher__select { width: 280px; max-width: 100%; }
.tt-page .v-select .vs__dropdown-toggle { min-height: 40px; background: #fff; border: 1.5px solid #cbd5e1; border-radius: 8px; cursor: pointer; }
.tt-page .v-select .vs__dropdown-toggle:hover { border-color: #7367f0; box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.2); }
.tt-page .v-select .vs__search { border: none !important; background: transparent !important; box-shadow: none !important; }
.tt-page .v-select .vs__search, .tt-page .v-select .vs__selected { font-size: 14px; }

.tt-kpis { display: flex; gap: 10px; flex-wrap: wrap; }
.tt-kpi { min-width: 110px; background: #f8fafc; border: 1px solid #eef2f7; border-radius: 10px; padding: 6px 12px; }
.tt-kpi__k { font-size: 13px; color: #64748b; font-weight: 600; white-space: nowrap; }
.tt-kpi__v { font-size: 22px; font-weight: 800; color: #1e293b; line-height: 1.25; }
.tt-kpi.warn { background: #fff7ed; border-color: #fed7aa; }
.tt-kpi.warn .tt-kpi__v { color: #ea580c; }
.tt-kpi.danger { background: #fef2f2; border-color: #fecaca; }
.tt-kpi.danger .tt-kpi__v { color: #dc2626; }

.tt-bar { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
.tt-legend { display: flex; flex-wrap: wrap; gap: 8px; }
.tt-legend__item { display: inline-flex; align-items: center; gap: 7px; white-space: nowrap; background: #fff; border: 1.5px solid #e2e8f0; border-radius: 99px; padding: 5px 12px; font-size: 13px; font-weight: 600; color: #475569; }
.tt-legend__item b { background: #f1f5f9; color: #334155; border-radius: 99px; padding: 0 8px; }
.tt-hint { font-size: 13px; color: #64748b; }
.tt-hint i { color: #7367f0; margin-right: 6px; }
</style>
