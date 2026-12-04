<template>
  <div class="lrs-sheet">
    <!-- Brand -->
    <div class="lrs-brand">
      <img class="lrs-brand__logo" src="@assets/images/logo/stemkey-logo.png" alt="STEMKEY" />
      <div class="lrs-brand__info">
        <div class="lrs-brand__branch">{{ session.branch_name }}</div>
        <div class="lrs-brand__sub" v-if="session.branch_address"><i class="fa-solid fa-location-dot"></i>{{ session.branch_address }}</div>
        <div class="lrs-brand__sub" v-if="session.branch_hotline"><i class="fa-solid fa-phone"></i>{{ session.branch_hotline }}</div>
      </div>
    </div>

    <div class="lrs-title-wrap">
      <div class="lrs-title">Thông tin lớp học {{ session.cls_name }}</div>
      <div class="lrs-subtitle">{{ isSingle ? 'Nhận xét học tập của ' + students[0].name : 'Báo cáo học tập tuần gửi Quý phụ huynh' }}</div>
    </div>

    <!-- Thông tin buổi -->
    <div class="lrs-info">
      <div class="lrs-info__col">
        <div class="lrs-info__row"><i class="fa-regular fa-calendar"></i><span>{{ dateText }}</span></div>
        <div class="lrs-info__row" v-if="sessionsText"><i class="fa-solid fa-list-check"></i><span>{{ sessionsText }}</span></div>
        <div class="lrs-info__row" v-if="timeText"><i class="fa-regular fa-clock"></i><span>{{ timeText }}</span></div>
        <div class="lrs-info__row"><i class="fa-solid fa-book-open"></i>
          <span><b>Tuần {{ session.week_no || '' }}<template v-if="report.lesson_title">:</template></b> {{ report.lesson_title }}</span>
        </div>
      </div>
      <div class="lrs-info__col">
        <div class="lrs-info__row"><span class="lrs-k">Giáo viên:</span><span class="lrs-link">{{ session.teacher_name || '—' }}</span></div>
        <div class="lrs-info__row" v-if="session.ta_name"><span class="lrs-k">Trợ giảng:</span><span class="lrs-link">{{ session.ta_name }}</span></div>
        <div class="lrs-info__row" v-if="session.cm_name"><span class="lrs-k">CSKH/QLLH:</span><span class="lrs-link">{{ session.cm_name }}</span></div>
      </div>
      <div class="lrs-info__col lrs-stats" v-if="showStats">
        <div class="lrs-stat"><div class="lrs-stat__v">{{ session.total_students }}</div><div class="lrs-stat__k">Sĩ số</div></div>
        <div class="lrs-stat ok"><div class="lrs-stat__v">{{ session.present }}</div><div class="lrs-stat__k">Có điểm danh</div></div>
        <div class="lrs-stat hw"><div class="lrs-stat__v">{{ session.homework_done }}</div><div class="lrs-stat__k">Làm bài tập</div></div>
      </div>
    </div>

    <!-- Nhận xét chung -->
    <div class="lrs-section">
      <div class="lrs-section__title"><i class="fa-solid fa-comment-dots"></i>Nội dung bài học trong tuần</div>
      <div v-if="hasGeneral" class="lrs-rich ql-editor" v-html="report.general_comment"></div>
      <div v-else class="lrs-muted">Chưa có nội dung bài học.</div>
      <div class="lrs-deadline" v-if="report.homework_deadline">
        <i class="fa-solid fa-hourglass-half"></i><b>Thời gian nộp bài:</b> {{ report.homework_deadline }}
      </div>
    </div>

    <!-- Ảnh buổi học -->
    <div class="lrs-section" v-if="imageGroups.length">
      <div class="lrs-section__title"><i class="fa-solid fa-camera"></i>{{ hasVideo ? 'Hình ảnh & video buổi học' : 'Hình ảnh buổi học' }}</div>
      <div v-for="g in imageGroups" :key="'ig' + g.key" class="lrs-photos">
        <div class="lrs-photos__title" v-if="g.title">{{ g.title }}</div>
        <div class="lrs-photos__grid">
          <button v-for="img in g.items" :key="img.id" type="button" class="lrs-photo" :class="{ 'is-video': img.type === 'video' }" @click="openPhoto(img)">
            <template v-if="img.type === 'video'">
              <img v-if="img.poster" :src="img.poster" loading="lazy" alt="Video buổi học" />
              <span class="lrs-photo__play"><i class="fa-solid fa-play"></i></span>
              <span v-if="img.duration" class="lrs-photo__dur">{{ fmtDur(img.duration) }}</span>
            </template>
            <img v-else :src="img.url" loading="lazy" alt="Ảnh buổi học" />
          </button>
        </div>
      </div>
    </div>

    <!-- Bảng học viên -->
    <div class="lrs-section" v-if="!classOnly">
      <div class="lrs-section__title"><i class="fa-solid fa-user-graduate"></i>{{ isSingle ? 'Nhận xét của giáo viên' : 'Nhận xét từng học viên' }}</div>
      <table class="lrs-table">
        <thead>
          <tr>
            <th class="c-name">Học viên</th>
            <th v-for="w in weekSessions" :key="'h' + w.schedule_id" class="c-mid">{{ shortDate(w.class_date) }}</th>
            <th class="c-mid">BTVN</th>
            <th class="c-mid">Điểm BTVN</th>
            <th>Nhận xét</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="st in students" :key="st.student_id">
            <td class="c-name" data-k="Học viên">
              <div class="lrs-stname">{{ st.name }}</div>
              <span v-if="st.is_makeup" class="lrs-tag">Học bù</span>
            </td>
            <td v-for="w in weekSessions" :key="'a' + w.schedule_id" class="c-mid" :data-k="'Điểm danh ' + shortDate(w.class_date)">
              <template v-if="att(st, w)">
                <span v-if="att(st, w).status == 1" class="lrs-ic ok" title="Có mặt"><i class="fa-solid fa-check"></i></span>
                <span v-else-if="att(st, w).status == 2" class="lrs-badge absent">Vắng</span>
                <span v-else-if="att(st, w).status == 4" class="lrs-badge reserve">Bảo lưu</span>
                <span v-else class="lrs-dash">–</span>
                <span v-if="att(st, w).is_makeup" class="lrs-tag">Học bù</span>
              </template>
              <span v-else class="lrs-dash" title="Không có lịch học buổi này">·</span>
            </td>
            <td class="c-mid" data-k="BTVN">
              <span v-if="st.homework_done === 1" class="lrs-ic ok" title="Đã làm"><i class="fa-solid fa-check"></i></span>
              <span v-else-if="st.homework_done === 0" class="lrs-ic no" title="Chưa làm"><i class="fa-solid fa-xmark"></i></span>
              <span v-else class="lrs-dash">–</span>
            </td>
            <td class="c-mid" data-k="Điểm BTVN">
              <span v-if="st.homework_score !== null && st.homework_score !== '' && st.homework_score !== undefined" class="lrs-score">{{ fmtScore(st.homework_score) }}</span>
            </td>
            <td class="c-note" data-k="Nhận xét">{{ st.comment }}</td>
          </tr>
          <tr v-if="!students.length">
            <td :colspan="4 + weekSessions.length" class="lrs-muted c-mid">Tuần học chưa có học viên.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-if="lightbox" class="lrs-lightbox" @click.self="lightbox = null">
      <button type="button" class="lrs-lightbox__close" @click="lightbox = null"><i class="fa-solid fa-xmark"></i></button>
      <button v-if="allImages.length > 1" type="button" class="lrs-lightbox__nav prev" @click="stepPhoto(-1)"><i class="fa-solid fa-chevron-left"></i></button>
      <video v-if="lightbox.type === 'video'" :key="'v' + lightbox.id" :src="lightbox.url" :poster="lightbox.poster || null" controls autoplay playsinline preload="metadata"></video>
      <img v-else :src="lightbox.url" alt="" />
      <button v-if="allImages.length > 1" type="button" class="lrs-lightbox__nav next" @click="stepPhoto(1)"><i class="fa-solid fa-chevron-right"></i></button>
      <div class="lrs-lightbox__count">{{ allImages.indexOf(lightbox) + 1 }} / {{ allImages.length }}</div>
    </div>

    <div class="lrs-footer">
      <img src="@assets/images/logo/stemkey-logo.png" alt="" />
      <span>Cảm ơn Quý phụ huynh đã đồng hành cùng {{ session.branch_name || 'STEMKEY' }}!</span>
    </div>
  </div>
</template>

<script>
import moment from 'moment'
import 'quill/dist/quill.core.css'

const WEEKDAYS = ['Chủ nhật', 'Thứ hai', 'Thứ ba', 'Thứ tư', 'Thứ năm', 'Thứ sáu', 'Thứ bảy']
const DOW_SHORT = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7']

export default {
  name: 'LessonReportSheet',
  props: {
    session: { type: Object, required: true },
    report: { type: Object, required: true },
    students: { type: Array, default: () => [] },
    // 'class' = link chung của lớp (chỉ nội dung bài), 'student' = link riêng 1 học sinh, '' = nội bộ
    view: { type: String, default: '' }
  },
  data() {
    return { lightbox: null }
  },
  computed: {
    allImages() {
      // Sắp theo thứ tự buổi trong tuần
      const order = this.weekSessions.map(w => w.schedule_id)
      // Video đang nén ở server chưa hiển thị
      return (this.report.images || []).filter(i => !i.processing).sort((a, b) => {
        const ia = order.indexOf(a.schedule_id), ib = order.indexOf(b.schedule_id)
        return (ia < 0 ? 99 : ia) - (ib < 0 ? 99 : ib)
      })
    },
    hasVideo() { return this.allImages.some(i => i.type === 'video') },
    imageGroups() {
      const groups = []
      this.allImages.forEach(img => {
        const key = img.schedule_id || 0
        let g = groups.find(x => x.key === key)
        if (!g) {
          const w = this.weekSessions.find(x => x.schedule_id === key)
          const m = w ? moment(w.class_date) : null
          g = { key, title: m && m.isValid() ? `${WEEKDAYS[m.day()]}, ${m.format('DD/MM/YYYY')}` : '', items: [] }
          groups.push(g)
        }
        g.items.push(img)
      })
      // Chỉ 1 buổi → không cần tiêu đề ngày
      if (groups.length === 1) groups[0].title = ''
      return groups
    },
    classOnly() { return this.view === 'class' },
    isSingle() { return this.view === 'student' && this.students.length === 1 },
    showStats() { return !this.view && this.session.total_students !== undefined },
    weekSessions() { return this.session.sessions && this.session.sessions.length ? this.session.sessions : [{ schedule_id: this.session.schedule_id, class_date: this.session.class_date }] },
    dateText() {
      const a = moment(this.session.week_start), b = moment(this.session.week_end)
      if (a.isValid() && b.isValid()) return `Tuần ${this.session.week_no || ''} · ${a.format('DD/MM')} – ${b.format('DD/MM/YYYY')}`
      const m = moment(this.session.class_date)
      return m.isValid() ? `${WEEKDAYS[m.day()]}, ${m.format('DD-MM-YYYY')}` : ''
    },
    sessionsText() {
      return (this.session.sessions || []).map(w => {
        const m = moment(w.class_date)
        return `${WEEKDAYS[m.day()]} ${m.format('DD/MM')}`
      }).join(', ')
    },
    timeText() {
      const { start_time: s, end_time: e } = this.report
      if (!s && !e) return ''
      return [s, e].filter(Boolean).join(' - ')
    },
    hasGeneral() {
      const html = this.report.general_comment || ''
      return html.replace(/<[^>]*>/g, '').replace(/&nbsp;/g, ' ').trim() !== ''
    }
  },
  methods: {
    openPhoto(img) { this.lightbox = img },
    fmtDur(s) { s = Number(s) || 0; return `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}` },
    stepPhoto(dir) {
      const list = this.allImages
      const i = list.indexOf(this.lightbox)
      this.lightbox = list[(i + dir + list.length) % list.length]
    },
    shortDate(d) { const m = moment(d); return m.isValid() ? `${DOW_SHORT[m.day()]} ${m.format('DD/MM')}` : '' },
    att(st, w) {
      const a = st.attendance || {}
      return a[w.schedule_id] || a[String(w.schedule_id)] || null
    },
    fmtScore(v) {
      const n = Number(v)
      return isNaN(n) ? v : (Math.round(n * 10) / 10).toString().replace('.', ',')
    }
  }
}
</script>

<style>
.lrs-sheet {
  --lrs-brand: #f05a28; --lrs-brand-soft: #fff1ea; --lrs-ink: #1e293b; --lrs-text: #334155; --lrs-muted: #64748b; --lrs-line: #f3d9cc;
  background: #fff; color: var(--lrs-text); font-size: 14px; line-height: 1.6;
  max-width: 1040px; margin: 0 auto; border-radius: 14px; overflow: hidden;
  box-shadow: 0 6px 24px rgba(15, 23, 42, 0.08);
}
.lrs-brand { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 18px 26px; border-bottom: 3px solid var(--lrs-brand); background: linear-gradient(90deg, #fff 60%, var(--lrs-brand-soft)); }
.lrs-brand__logo { height: 52px; width: auto; object-fit: contain; }
.lrs-brand__info { text-align: right; }
.lrs-brand__branch { font-size: 16px; font-weight: 700; color: var(--lrs-ink); }
.lrs-brand__sub { font-size: 13px; color: var(--lrs-muted); }
.lrs-brand__sub i { color: var(--lrs-brand); margin-right: 6px; }

.lrs-title-wrap { text-align: center; padding: 22px 16px 6px; }
.lrs-title { display: inline-block; background: var(--lrs-brand); color: #fff; font-size: 19px; font-weight: 700; padding: 10px 26px; border-radius: 12px; box-shadow: 0 6px 16px rgba(240, 90, 40, 0.28); }
.lrs-subtitle { font-size: 13px; color: var(--lrs-muted); margin-top: 8px; }

.lrs-info { display: grid; grid-template-columns: 1.25fr 1fr 1fr; gap: 14px 24px; padding: 16px 26px 18px; border-bottom: 1.5px solid #f6b9a3; }
.lrs-info__row { display: flex; gap: 8px; align-items: baseline; padding: 3px 0; font-size: 14px; }
.lrs-info__row > i { color: #94a3b8; width: 16px; text-align: center; flex-shrink: 0; }
.lrs-k { color: var(--lrs-muted); white-space: nowrap; }
.lrs-link { color: #1d7bd8; font-weight: 600; }
.lrs-stats { display: flex; gap: 10px; align-items: stretch; }
.lrs-stat { flex: 1; background: #f8fafc; border: 1px solid #eef2f7; border-radius: 10px; text-align: center; padding: 8px 6px; }
.lrs-stat__v { font-size: 22px; font-weight: 800; color: var(--lrs-ink); line-height: 1.2; }
.lrs-stat__k { font-size: 13px; color: var(--lrs-muted); white-space: nowrap; }
.lrs-stat.ok .lrs-stat__v { color: #16a34a; }
.lrs-stat.hw .lrs-stat__v { color: var(--lrs-brand); }

.lrs-section { padding: 18px 26px; }
.lrs-section + .lrs-section { padding-top: 4px; }
.lrs-photos + .lrs-photos { margin-top: 12px; }
.lrs-photos__title { font-size: 14px; font-weight: 700; color: #334155; margin-bottom: 6px; }
.lrs-photos__grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 8px; }
.lrs-photo { display: block; padding: 0; border: 0; border-radius: 8px; overflow: hidden; background: #f1f5f9; aspect-ratio: 4 / 3; cursor: zoom-in; }
.lrs-photo img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .2s; }
.lrs-photo:hover img { transform: scale(1.04); }
.lrs-lightbox { position: fixed; inset: 0; z-index: 99999; background: rgba(15, 23, 42, .92); display: flex; align-items: center; justify-content: center; padding: 16px; }
.lrs-lightbox img, .lrs-lightbox video { max-width: 100%; max-height: 90vh; border-radius: 6px; }
.lrs-photo.is-video { position: relative; background: #1e293b; }
.lrs-photo__play { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 44px; height: 44px; border-radius: 50%; background: rgba(15, 23, 42, .6); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 16px; padding-left: 3px; }
.lrs-photo__dur { position: absolute; left: 6px; bottom: 6px; font-size: 13px; font-weight: 600; color: #fff; background: rgba(15, 23, 42, .7); border-radius: 4px; padding: 0 6px; }
.lrs-lightbox__close { position: absolute; top: 12px; right: 12px; width: 40px; height: 40px; border-radius: 50%; border: 0; background: rgba(255, 255, 255, .15); color: #fff; font-size: 18px; cursor: pointer; }
.lrs-lightbox__nav { position: absolute; top: 50%; transform: translateY(-50%); width: 44px; height: 44px; border-radius: 50%; border: 0; background: rgba(255, 255, 255, .15); color: #fff; font-size: 18px; cursor: pointer; }
.lrs-lightbox__nav.prev { left: 12px; }
.lrs-lightbox__nav.next { right: 12px; }
.lrs-lightbox__count { position: absolute; bottom: 14px; left: 50%; transform: translateX(-50%); color: #e2e8f0; font-size: 14px; }
.lrs-section__title { font-size: 16px; font-weight: 700; color: #dc3545; text-decoration: underline; text-underline-offset: 4px; margin-bottom: 10px; }
.lrs-section__title i { margin-right: 8px; text-decoration: none; }
.lrs-rich.ql-editor { padding: 0; font-size: 14px; color: var(--lrs-text); line-height: 1.7; white-space: normal; height: auto; overflow: visible; }
.lrs-rich.ql-editor p { margin: 0 0 6px; }
.lrs-rich.ql-editor ul, .lrs-rich.ql-editor ol { padding-left: 1.5em; margin-bottom: 6px; }
.lrs-deadline { margin-top: 10px; display: inline-flex; align-items: center; gap: 8px; background: var(--lrs-brand-soft); color: #9a3412; border: 1px dashed #f6b9a3; border-radius: 8px; padding: 6px 12px; font-size: 14px; }
.lrs-muted { color: #94a3b8; font-size: 14px; }

.lrs-table { width: 100%; border-collapse: collapse; font-size: 14px; }
.lrs-table th { background: #fde3d6; color: var(--lrs-ink); font-weight: 700; text-align: center; padding: 10px 12px; border: 1px solid var(--lrs-line); white-space: nowrap; }
.lrs-table td { background: #fff7f3; border: 1px solid var(--lrs-line); padding: 12px; vertical-align: top; }
.lrs-table tbody tr:nth-child(even) td { background: #fffbf9; }
.lrs-table .c-name { width: 190px; text-align: center; }
.lrs-table .c-mid { width: 100px; text-align: center; white-space: nowrap; }
.lrs-table .c-note { text-align: justify; white-space: pre-line; color: var(--lrs-text); }
.lrs-stname { color: #1d7bd8; font-weight: 600; }
.lrs-tag { display: inline-flex; white-space: nowrap; font-size: 13px; font-weight: 600; color: #7c3aed; background: #f3e8ff; border-radius: 99px; padding: 1px 8px; margin-top: 4px; }
.lrs-ic { display: inline-flex; width: 26px; height: 26px; border-radius: 50%; align-items: center; justify-content: center; font-size: 14px; }
.lrs-ic.ok { color: #1e293b; }
.lrs-ic.no { color: #dc2626; }
.lrs-badge { display: inline-flex; white-space: nowrap; font-size: 13px; font-weight: 700; border-radius: 99px; padding: 2px 10px; }
.lrs-badge.absent { background: #fee2e2; color: #b91c1c; }
.lrs-badge.reserve { background: #fef3c7; color: #b45309; }
.lrs-dash { color: #cbd5e1; }
.lrs-score { display: inline-flex; min-width: 36px; justify-content: center; font-weight: 800; font-size: 15px; color: var(--lrs-brand); background: #fff; border: 1.5px solid #f6b9a3; border-radius: 8px; padding: 1px 8px; }

.lrs-footer { display: flex; align-items: center; justify-content: center; gap: 10px; padding: 14px 20px 20px; color: var(--lrs-muted); font-size: 13px; }
.lrs-footer img { height: 22px; opacity: .8; }

/* ---------- Mobile (phụ huynh mở từ Zalo) ---------- */
@media (max-width: 720px) {
  .lrs-sheet { border-radius: 0; box-shadow: none; }
  .lrs-brand { padding: 14px 16px; }
  .lrs-brand__logo { height: 40px; }
  .lrs-title { font-size: 17px; padding: 8px 18px; }
  .lrs-info { grid-template-columns: 1fr; padding: 14px 16px; }
  .lrs-section { padding: 16px; }
  .lrs-table thead { display: none; }
  .lrs-table, .lrs-table tbody, .lrs-table tr, .lrs-table td { display: block; width: 100% !important; }
  .lrs-table tr { border: 1px solid var(--lrs-line); border-radius: 12px; overflow: hidden; margin-bottom: 12px; background: #fff7f3; }
  .lrs-table td { border: none; border-bottom: 1px dashed var(--lrs-line); text-align: left !important; display: flex; gap: 10px; align-items: center; padding: 8px 12px; background: transparent !important; }
  .lrs-table td:last-child { border-bottom: none; display: block; }
  .lrs-table td::before { content: attr(data-k); font-size: 13px; font-weight: 600; color: var(--lrs-muted); min-width: 84px; }
  .lrs-table td.c-note::before { display: block; margin-bottom: 4px; }
  .lrs-table td.c-name { background: #fde3d6 !important; }
  .lrs-table td.c-name::before { display: none; }
  .lrs-stname { font-size: 15px; }
  .lrs-photos__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px; }
}

/* ---------- In / lưu PDF ---------- */
@media print {
  .lrs-sheet { box-shadow: none; max-width: none; border-radius: 0; }
  .lrs-table tr { page-break-inside: avoid; }
  .lrs-photos__grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
  .lrs-photo { page-break-inside: avoid; }
  .lrs-lightbox { display: none; }
  .lrs-title, .lrs-table th, .lrs-table td, .lrs-brand { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}
</style>
