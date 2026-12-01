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

    <!-- ============ Chú thích màu ============ -->
    <div class="tt-legend">
      <span v-for="t in legend" :key="t.key" class="tt-legend__item" :class="'ty-' + t.key">
        <i class="tt-dot"></i>{{ t.label }}<b>{{ summary[t.key] || 0 }}</b>
      </span>
    </div>

    <!-- ============ Danh sách lớp (tên lớp đặt ngoài TKB, trong ô chỉ hiện mã lớp) ============ -->
    <div class="tt-card tt-classes" v-if="classList.length">
      <div class="tt-classes__title">Lớp trong tuần <span>{{ classList.length }}</span></div>
      <div class="tt-classes__list">
        <div
          v-for="c in classList" :key="c.class_id" class="tt-cls"
          :class="{ active: hoverClass === c.class_id }"
          @mouseenter="hoverClass = c.class_id" @mouseleave="hoverClass = null"
        >
          <span class="tt-code" :style="{ background: c.color }">{{ c.code }}</span>
          <div class="tt-cls__info">
            <div class="tt-cls__name" :title="c.cls_name">{{ c.cls_name }}</div>
            <div class="tt-cls__meta">
              <span v-if="c.product_name">{{ c.product_name }}</span>
              <span class="nowrap">{{ c.branch_name }}</span>
            </div>
            <div class="tt-cls__time" :class="{ missing: !c.hasTime }"><i class="fa-regular fa-clock"></i>{{ c.timeText }}</div>
          </div>
        </div>
      </div>
    </div>

    <!-- ============ Lịch tuần: khung giờ × thứ ============ -->
    <div class="tt-card tt-board">
      <div class="tt-tt">
        <div class="tt-tt__corner">Khung giờ</div>
        <div v-for="day in days" :key="'h' + day.date" class="tt-tt__dayhead" :class="{ today: day.date === today }">
          <span class="tt-day__dow">{{ day.dow }}</span>
          <span class="tt-day__date">{{ day.label }}</span>
          <span v-if="day.date === today" class="tt-day__tag">Hôm nay</span>
        </div>

        <template v-for="slot in slots">
          <div :key="'t' + slot.key" class="tt-tt__time" :class="{ none: slot.key === 'none' }">
            <template v-if="slot.key !== 'none'">
              <div class="tt-tt__range">{{ slot.start }}<template v-if="slot.end"> – {{ slot.end }}</template></div>
              <div class="tt-tt__period">{{ slot.period }}</div>
            </template>
            <template v-else>
              <div class="tt-tt__range">Chưa có giờ</div>
              <div class="tt-tt__period">Lớp chưa khai báo ca học</div>
            </template>
          </div>
          <div v-for="day in days" :key="slot.key + day.date" class="tt-tt__cell" :class="{ today: day.date === today }">
            <div
              v-for="it in cellItems(slot.key, day.date)" :key="it.type + '-' + (it.schedule_id || it.class_id)"
              class="tt-item" :class="['ty-' + it.type, it.type === 'holiday' ? '' : (isFuture(it) ? 'future' : 'done-day st-' + itemState(it).cls),
                { clickable: it.type !== 'holiday' && !isFuture(it), hl: hoverClass === it.class_id, dim: hoverClass && hoverClass !== it.class_id }]"
              :title="it.cls_name + (isFuture(it) ? ' – buổi học chưa diễn ra, chưa thể điểm danh / nhận xét' : '')"
              @click="open(it)" @mouseenter="hoverClass = it.class_id" @mouseleave="hoverClass = null"
            >
              <div class="tt-item__top">
                <span class="tt-code" :style="{ background: classColor(it.class_id) }">{{ classCode(it.class_id) }}</span>
                <span class="tt-type">{{ typeLabel[it.type] }}</span>
              </div>
              <div class="tt-item__cls">{{ it.cls_name }}</div>
              <template v-if="it.type === 'holiday'">
                <div class="tt-item__meta"><i class="fa-solid fa-umbrella-beach"></i>{{ it.holiday_name }}</div>
              </template>
              <template v-else>
                <div class="tt-item__meta"><i class="fa-solid fa-book-open"></i>Buổi {{ it.subject_stt || '?' }}</div>
                <div class="tt-item__meta" v-if="it.type === 'replaced' || it.type === 'ta'"><i class="fa-solid fa-user"></i>GV: {{ it.teacher_name || '—' }}</div>
                <div class="tt-st" :class="itemState(it).cls">
                  <i :class="itemState(it).icon"></i><span>{{ itemState(it).text }}</span>
                </div>
              </template>
            </div>
          </div>
        </template>
        <div v-if="!slots.length" class="tt-tt__empty">Tuần này không có lịch dạy</div>
      </div>
    </div>
    <div class="tt-hint"><i class="fa-solid fa-circle-info"></i>Bấm vào buổi học để mở phiếu tuần: điểm danh từng buổi và nhận xét học viên. Buổi chưa diễn ra chỉ xem. Giờ học lấy theo giờ trên phiếu nhận xét, nếu chưa có thì theo ca học khai báo ở thông tin lớp.</div>
  </div>
</template>

<script>
import select from 'vue-select'
import moment from 'moment'
import axios from '../../http/axios.js'

const DOW = ['CN', 'Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7']
const LS_KEY = 'dashboard_teacher_timetable'
const CLASS_COLORS = ['#7367f0', '#0ea5e9', '#f97316', '#16a34a', '#e11d48', '#a855f7', '#0d9488', '#ca8a04', '#2563eb', '#db2777', '#65a30d', '#9333ea']
const DOW_SHORT = { 1: 'T2', 2: 'T3', 3: 'T4', 4: 'T5', 5: 'T6', 6: 'T7', 0: 'CN' }
const slotKey = it => it.start_time ? `${it.start_time}-${it.end_time || ''}` : 'none'

export default {
  name: 'TeacherTimetable',
  components: { 'vue-select': select },
  // teacherId: dashboard cha đã chọn tài khoản GV → dùng luôn, ẩn ô chọn riêng
  props: { teacherId: { type: Number, default: null } },
  data() {
    return {
      weekStart: moment().startOf('isoWeek'),
      today: moment().format('YYYY-MM-DD'),
      teacher: null,
      teacherOnly: true,
      teachers: [],
      selectedTeacher: null,
      hoverClass: null,
      items: [],
      summary: {},
      legend: [
        { key: 'main', label: 'Dạy chính' },
        { key: 'substitute', label: 'Dạy thay' },
        { key: 'ta', label: 'Trợ giảng' },
        { key: 'replaced', label: 'GV khác phụ trách' },
        { key: 'holiday', label: 'Nghỉ lễ / Tết' }
      ],
      typeLabel: { main: 'Dạy chính', substitute: 'Dạy thay', ta: 'Trợ giảng', replaced: 'GV khác phụ trách', holiday: 'Nghỉ lễ' },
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
    teachingCount() { return (this.summary.main || 0) + (this.summary.substitute || 0) + (this.summary.ta || 0) },
    // Ô lịch: { 'slotKey|date': [items] }
    cells() {
      const order = { main: 1, substitute: 2, ta: 3, replaced: 4, holiday: 5 }
      const map = {}
      this.items.forEach(it => { const k = slotKey(it) + '|' + it.class_date; (map[k] = map[k] || []).push(it) })
      Object.keys(map).forEach(k => map[k].sort((a, b) => order[a.type] - order[b.type] || a.cls_name.localeCompare(b.cls_name)))
      return map
    },
    // Hàng khung giờ có trong tuần, sắp theo giờ bắt đầu; "Chưa có giờ" cuối cùng
    slots() {
      const map = {}
      this.items.forEach(it => {
        const key = slotKey(it)
        if (map[key]) return
        const h = it.start_time ? parseInt(it.start_time, 10) : 0
        map[key] = { key, start: it.start_time, end: it.end_time, period: h < 12 ? 'Sáng' : (h < 17 ? 'Chiều' : 'Tối') }
      })
      return Object.values(map).sort((a, b) => (a.key === 'none') - (b.key === 'none') || a.key.localeCompare(b.key))
    },
    // Danh sách lớp hiển thị ngoài TKB, mã A, B, C… theo thứ tự xuất hiện trong tuần
    classList() {
      const map = {}
      const sorted = [...this.items].sort((a, b) =>
        (a.start_time || '99').localeCompare(b.start_time || '99') || a.class_date.localeCompare(b.class_date) || a.cls_name.localeCompare(b.cls_name))
      sorted.forEach(it => {
        const c = map[it.class_id] || (map[it.class_id] = { class_id: it.class_id, cls_name: it.cls_name, branch_name: it.branch_name, product_name: it.product_name, sessions: [] })
        if (!c.product_name && it.product_name) c.product_name = it.product_name
        c.sessions.push(it)
      })
      return Object.values(map).map((c, i) => {
        // Gom theo khung giờ: "T3, T5 · 17:30–19:00"
        const byTime = {}
        c.sessions.slice().sort((a, b) => a.class_date.localeCompare(b.class_date)).forEach(it => {
          const t = it.start_time ? it.start_time + (it.end_time ? '–' + it.end_time : '') : ''
          const d = DOW_SHORT[moment(it.class_date).day()]
          const arr = byTime[t] || (byTime[t] = [])
          if (!arr.includes(d)) arr.push(d)
        })
        const parts = Object.keys(byTime).map(t => byTime[t].join(', ') + ' · ' + (t || 'chưa có giờ'))
        return { ...c, code: this.makeCode(i), color: CLASS_COLORS[i % CLASS_COLORS.length], timeText: parts.join('  |  '), hasTime: !byTime[''] }
      })
    },
    classMap() {
      const m = {}
      this.classList.forEach(c => { m[c.class_id] = c })
      return m
    }
  },
  watch: {
    teacherId() { this.load() }
  },
  created() {
    if (this.teacherId) return this.load()
    try {
      const saved = JSON.parse(localStorage.getItem(LS_KEY)) || {}
      if (saved.teacher_id) this.selectedTeacher = { id: saved.teacher_id }
    } catch (e) { /* ignore */ }
    this.load()
  },
  methods: {
    shiftWeek(step) { this.weekStart = this.weekStart.clone().add(step, 'weeks'); this.load() },
    goToday() { this.weekStart = moment().startOf('isoWeek'); this.load() },
    onTeacher() {
      try { localStorage.setItem(LS_KEY, JSON.stringify({ teacher_id: this.selectedTeacher && this.selectedTeacher.id })) } catch (e) { /* ignore */ }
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
    itemState(it) {
      const n = it.total_students || it.expected_students || 0
      if (it.class_date > this.today) return { cls: 'future', icon: 'fa-solid fa-lock', text: `Chưa đến ngày học · ${n} HS` }
      if (it.roster_missing) return { cls: 'warn', icon: 'fa-solid fa-users', text: `${n} HS · chưa có DS điểm danh` }
      const att = `${it.present}/${it.total_students} có mặt`
      if (it.type === 'replaced') return { cls: 'muted', icon: 'fa-solid fa-user', text: att }
      if (it.pending_attendance > 0) return { cls: 'warn', icon: 'fa-solid fa-clipboard-user', text: `Cần điểm danh ${it.pending_attendance} HS` }
      if (!it.is_report_session) return { cls: 'ok', icon: 'fa-solid fa-check', text: `${att} · nhận xét cuối tuần` }
      const rp = { none: ['danger', 'fa-solid fa-pen', 'cần nhận xét'], draft: ['draft', 'fa-solid fa-pen', 'đang nhận xét'],
        done: ['ok', 'fa-solid fa-circle-check', 'đã nhận xét'], sent: ['sent', 'fa-solid fa-paper-plane', 'đã gửi PH'] }[it.report_status] || ['muted', 'fa-solid fa-pen', '']
      return { cls: rp[0], icon: rp[1], text: `${att} · ${rp[2]}` }
    },
    makeCode(i) { return String.fromCharCode(65 + (i % 26)) + (i >= 26 ? Math.floor(i / 26) : '') },
    classCode(id) { return this.classMap[id] ? this.classMap[id].code : '?' },
    classColor(id) { return this.classMap[id] ? this.classMap[id].color : '#94a3b8' },
    cellItems(slot, date) { return this.cells[slot + '|' + date] || [] },
    isFuture(it) { return it.type !== 'holiday' && it.class_date > this.today },
    open(it) {
      if (it.type === 'holiday' || this.isFuture(it)) return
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
.tt-page .v-select .vs__search, .tt-page .v-select .vs__selected { font-size: 14px; }

.tt-kpis { display: flex; gap: 10px; flex-wrap: wrap; }
.tt-kpi { min-width: 110px; background: #f8fafc; border: 1px solid #eef2f7; border-radius: 10px; padding: 6px 12px; }
.tt-kpi__k { font-size: 13px; color: #64748b; font-weight: 600; white-space: nowrap; }
.tt-kpi__v { font-size: 22px; font-weight: 800; color: #1e293b; line-height: 1.25; }
.tt-kpi.warn { background: #fff7ed; border-color: #fed7aa; }
.tt-kpi.warn .tt-kpi__v { color: #ea580c; }
.tt-kpi.danger { background: #fef2f2; border-color: #fecaca; }
.tt-kpi.danger .tt-kpi__v { color: #dc2626; }

/* Màu theo loại buổi */
.ty-main { --ty: #7367f0; --ty-bg: #f3f2fe; }
.ty-substitute { --ty: #f97316; --ty-bg: #fff4ec; }
.ty-ta { --ty: #0ea5e9; --ty-bg: #eef8fe; }
.ty-replaced { --ty: #94a3b8; --ty-bg: #f8fafc; }
.ty-holiday { --ty: #e11d48; --ty-bg: #fff1f3; }

.tt-legend { display: flex; flex-wrap: wrap; gap: 8px; }
.tt-legend__item { display: inline-flex; align-items: center; gap: 7px; white-space: nowrap; background: #fff; border: 1.5px solid #e2e8f0; border-radius: 99px; padding: 5px 12px; font-size: 13px; font-weight: 600; color: #475569; }
.tt-legend__item b { background: var(--ty-bg); color: var(--ty); border-radius: 99px; padding: 0 8px; }
.tt-dot { width: 10px; height: 10px; border-radius: 50%; background: var(--ty); display: inline-block; }

@media (max-width: 600px) { .tt-teacher__select { width: 100%; } }

/* Danh sách lớp ngoài TKB */
.tt-classes__title { font-size: 15px; font-weight: 700; color: #1e293b; margin-bottom: 10px; }
.tt-classes__title span { margin-left: 6px; font-size: 13px; background: rgba(115, 103, 240, 0.12); color: #5e50ee; border-radius: 99px; padding: 1px 9px; }
.tt-classes__list { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 8px; }
.tt-cls { display: flex; gap: 10px; align-items: flex-start; padding: 8px 10px; border: 1px solid #eef2f7; border-radius: 10px; background: #f8fafc; transition: border-color .12s, box-shadow .12s; }
.tt-cls.active { border-color: #7367f0; box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.15); background: #fff; }
.tt-cls__info { min-width: 0; flex: 1; }
.tt-cls__name { font-size: 14px; font-weight: 700; color: #1e293b; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.tt-cls__meta { font-size: 13px; color: #64748b; display: flex; flex-wrap: wrap; gap: 0 10px; }
.tt-cls__time { font-size: 13px; color: #334155; font-weight: 600; margin-top: 2px; }
.tt-cls__time i { color: #7367f0; margin-right: 5px; }
.tt-cls__time.missing { color: #c2410c; }
.tt-cls__time.missing i { color: #f97316; }
.tt-code { flex-shrink: 0; min-width: 26px; height: 26px; padding: 0 6px; border-radius: 7px; color: #fff; font-size: 14px; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; white-space: nowrap; }

/* Lưới khung giờ × thứ (cuộn ngang trong khung khi màn hẹp) */
.tt-board { padding: 0; overflow-x: auto; }
.tt-tt { display: grid; grid-template-columns: 116px repeat(7, minmax(150px, 1fr)); min-width: 1166px; }
.tt-tt__corner, .tt-tt__dayhead { position: sticky; top: 0; background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 10px 12px; }
.tt-tt__corner { font-size: 13px; font-weight: 700; color: #64748b; position: sticky; left: 0; z-index: 2; border-right: 1px solid #e2e8f0; }
.tt-tt__dayhead { display: flex; align-items: baseline; gap: 8px; border-left: 1px solid #eef2f7; }
.tt-tt__dayhead.today { background: #f3f2fe; box-shadow: inset 0 3px 0 #7367f0; }
.tt-day__dow { font-size: 15px; font-weight: 700; color: #1e293b; }
.tt-day__date { font-size: 13px; color: #64748b; font-weight: 600; }
.tt-day__tag { margin-left: auto; font-size: 13px; font-weight: 700; color: #fff; background: #7367f0; border-radius: 99px; padding: 0 8px; white-space: nowrap; }
.tt-tt__time { position: sticky; left: 0; z-index: 1; background: #fff; border-right: 1px solid #e2e8f0; border-bottom: 1px solid #eef2f7; padding: 10px 12px; }
.tt-tt__range { font-size: 14px; font-weight: 700; color: #1e293b; white-space: nowrap; }
.tt-tt__period { font-size: 13px; color: #64748b; }
.tt-tt__time.none { background: #fff7ed; }
.tt-tt__time.none .tt-tt__range { color: #c2410c; }
.tt-tt__cell { border-left: 1px solid #eef2f7; border-bottom: 1px solid #eef2f7; padding: 8px; display: flex; flex-direction: column; gap: 8px; min-height: 64px; }
.tt-tt__cell.today { background: #faf9ff; }
.tt-tt__empty { grid-column: 1 / -1; color: #94a3b8; font-size: 14px; text-align: center; padding: 28px 0; }

.tt-item { background: var(--ty-bg); border: 1px solid #e2e8f0; border-left: 4px solid var(--ty); border-radius: 10px; padding: 8px 10px; transition: transform .12s, box-shadow .12s, opacity .12s; }
.tt-item.clickable { cursor: pointer; }
.tt-item.clickable:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(15, 23, 42, 0.1); border-color: var(--ty); }
.tt-item.ty-replaced { opacity: .8; }
/* Buổi đã/đang diễn ra: nền trắng + vạch trái theo trạng thái (giống màn Nhận xét & đánh giá) để cảnh báo GV */
.tt-item.done-day { background: #fff; opacity: 1; }
.tt-item.st-danger { border-left-color: #ef4444; }
.tt-item.st-warn { border-left-color: #f97316; }
.tt-item.st-draft { border-left-color: #f59e0b; }
.tt-item.st-ok { border-left-color: #22c55e; }
.tt-item.st-sent { border-left-color: #7367f0; }
.tt-item.st-muted { border-left-color: #cbd5e1; }
/* Buổi chưa tới ngày: nền xám, giữ vạch màu loại buổi, không bấm được */
/* Ghi đè màu loại buổi → toàn bộ thẻ xám giống màn Nhận xét & đánh giá */
.tt-item.future { --ty: #cbd5e1; --ty-bg: #f1f5f9; background: #f1f5f9; border: 1px dashed #cbd5e1; border-left: 4px solid #cbd5e1; cursor: not-allowed; }
.tt-item.future .tt-type { color: #94a3b8; }
.tt-item.future .tt-item__meta i { color: #94a3b8; }
.tt-item.future .tt-code { opacity: .6; }
.tt-item.future .tt-item__meta { color: #94a3b8; }
.tt-item.future .tt-st.future { background: #e2e8f0; border: none; color: #64748b; }
.tt-item__top { display: flex; align-items: center; gap: 8px; }
.tt-item__cls { font-size: 14px; font-weight: 700; color: #1e293b; line-height: 1.35; margin-top: 6px; word-break: break-word; }
.tt-item.future .tt-item__cls { color: #64748b; }
.tt-item.hl { box-shadow: 0 0 0 2px #7367f0; }
.tt-item.dim { opacity: .45; }
.tt-type { white-space: nowrap !important; font-size: 13px; font-weight: 700; color: var(--ty); }
.tt-item__meta { font-size: 13px; color: #64748b; margin-top: 3px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.tt-item__meta i { width: 14px; color: var(--ty); margin-right: 6px; }
.tt-st { display: flex; align-items: center; gap: 6px; margin-top: 8px; padding: 4px 9px; border-radius: 7px; font-size: 13px; font-weight: 600; line-height: 1.4; }
.tt-st i { flex-shrink: 0; }
.tt-st.ok { background: #dcfce7; color: #15803d; }
.tt-st.warn { background: #ffedd5; color: #c2410c; }
.tt-st.danger { background: #fee2e2; color: #b91c1c; }
.tt-st.draft { background: #fef3c7; color: #b45309; }
.tt-st.sent { background: rgba(115, 103, 240, 0.12); color: #5e50ee; }
.tt-st.muted { background: #f1f5f9; color: #64748b; }
.tt-st.future { background: #f1f5f9; color: #94a3b8; border: 1px dashed #cbd5e1; }
.tt-hint { font-size: 13px; color: #64748b; }
.tt-hint i { color: #7367f0; margin-right: 6px; }
</style>
