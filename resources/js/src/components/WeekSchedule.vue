<template>
  <div class="ws">
    <!-- ============ Dạng lịch: khung giờ × thứ ============ -->
    <div v-if="mode === 'calendar'" class="ws-card ws-board">
      <div class="ws-grid">
        <div class="ws-corner">Khung giờ</div>
        <div v-for="day in days" :key="'h' + day.date" class="ws-dayhead" :class="{ today: day.date === today, past: day.date < today }">
          <div class="ws-dayhead__dow">{{ day.dow }}</div>
          <div class="ws-dayhead__date">{{ day.label }}<span v-if="day.date === today" class="ws-today">Hôm nay</span></div>
        </div>

        <template v-for="slot in slots">
          <div :key="'t' + slot.key" class="ws-time" :class="{ none: slot.key === 'none' }">
            <template v-if="slot.key !== 'none'">
              <div class="ws-time__range">{{ slot.start }}</div>
              <div class="ws-time__end" v-if="slot.end">{{ slot.end }}</div>
              <div class="ws-time__period">{{ slot.period }}</div>
            </template>
            <template v-else>
              <div class="ws-time__range">Chưa có giờ</div>
              <div class="ws-time__period">Lớp chưa khai báo ca</div>
            </template>
          </div>
          <div v-for="day in days" :key="slot.key + day.date" class="ws-cell" :class="{ today: day.date === today }">
            <div v-for="it in cell(slot.key, day.date)" :key="keyOf(it)" class="ws-cell__item">
              <slot name="card" :item="it"></slot>
            </div>
          </div>
        </template>
        <div v-if="!slots.length" class="ws-empty">{{ emptyText }}</div>
      </div>
    </div>

    <!-- ============ Dạng danh sách: nhóm theo ngày ============ -->
    <div v-else class="ws-list">
      <div v-for="day in listDays" :key="'l' + day.date" class="ws-card ws-day" :class="{ today: day.date === today }">
        <div class="ws-day__head">
          <span class="ws-day__dow">{{ day.dow }}</span>
          <span class="ws-day__date">{{ day.label }}</span>
          <span v-if="day.date === today" class="ws-today">Hôm nay</span>
          <span class="ws-day__count">{{ day.items.length }} buổi</span>
        </div>
        <div v-for="it in day.items" :key="keyOf(it)" class="ws-row">
          <div class="ws-row__time" :class="{ none: !it.start_time }">
            <template v-if="it.start_time">{{ it.start_time }}<span v-if="it.end_time"> – {{ it.end_time }}</span></template>
            <template v-else>Chưa có giờ</template>
          </div>
          <div class="ws-row__body"><slot name="row" :item="it"></slot></div>
        </div>
      </div>
      <div v-if="!listDays.length" class="ws-card ws-empty">{{ emptyText }}</div>
    </div>
  </div>
</template>

<script>
// Lịch tuần dùng chung (Dashboard GV, Nhận xét buổi học): 2 chế độ xem lịch (khung giờ × thứ) / danh sách theo ngày.
// items cần: class_date (YYYY-MM-DD), start_time, end_time (HH:MM | null). Nội dung thẻ do trang cha render qua slot card / row.
import moment from 'moment'

const DOW = ['CN', 'Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7']
const slotKey = it => it.start_time ? `${it.start_time}-${it.end_time || ''}` : 'none'

export default {
  name: 'WeekSchedule',
  props: {
    items: { type: Array, default: () => [] },
    weekStart: { type: Object, required: true },
    mode: { type: String, default: 'calendar' },
    itemKey: { type: Function, default: it => it.schedule_id || it.class_id },
    sortItems: { type: Function, default: (a, b) => (a.cls_name || '').localeCompare(b.cls_name || '') },
    emptyText: { type: String, default: 'Không có buổi học nào trong tuần' }
  },
  data() {
    return { today: moment().format('YYYY-MM-DD') }
  },
  computed: {
    days() {
      return Array.from({ length: 7 }, (_, i) => {
        const d = this.weekStart.clone().add(i, 'days')
        return { date: d.format('YYYY-MM-DD'), dow: DOW[d.day()], label: d.format('DD/MM') }
      })
    },
    cells() {
      const map = {}
      this.items.forEach(it => { const k = slotKey(it) + '|' + it.class_date; (map[k] = map[k] || []).push(it) })
      Object.keys(map).forEach(k => map[k].sort(this.sortItems))
      return map
    },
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
    listDays() {
      return this.days.map(d => ({
        ...d,
        items: this.items.filter(it => it.class_date === d.date)
          .sort((a, b) => (a.start_time || '99').localeCompare(b.start_time || '99') || this.sortItems(a, b))
      })).filter(d => d.items.length)
    }
  },
  methods: {
    keyOf(it) { return this.itemKey(it) },
    cell(slot, date) { return this.cells[slot + '|' + date] || [] }
  }
}
</script>

<style>
.ws { font-size: 14px; color: #334155; }
.ws-card { background: #fff; border-radius: 12px; box-shadow: 0 2px 10px rgba(15, 23, 42, 0.06); }
.ws-today { display: inline-flex; align-items: center; white-space: nowrap; margin-left: 6px; font-size: 13px; font-weight: 700; color: #fff; background: #7367f0; border-radius: 99px; padding: 0 8px; line-height: 20px; }
.ws-empty { color: #94a3b8; font-size: 14px; text-align: center; padding: 32px 0; }

/* Lịch: cuộn ngang trong khung khi màn hẹp, cột giờ cố định */
.ws-board { overflow-x: auto; }
.ws-grid { display: grid; grid-template-columns: 92px repeat(7, minmax(165px, 1fr)); min-width: 1247px; }
.ws-grid > .ws-empty { grid-column: 1 / -1; }
.ws-corner, .ws-dayhead { background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 10px 12px; }
.ws-corner { font-size: 13px; font-weight: 700; color: #64748b; position: sticky; left: 0; z-index: 2; border-right: 1px solid #e2e8f0; display: flex; align-items: flex-end; }
.ws-dayhead { border-left: 1px solid #eef2f7; white-space: nowrap; }
.ws-dayhead__dow { font-size: 15px; font-weight: 700; color: #1e293b; }
.ws-dayhead__date { font-size: 13px; font-weight: 600; color: #64748b; display: flex; align-items: center; }
.ws-dayhead.past .ws-dayhead__dow { color: #64748b; }
.ws-dayhead.today { background: #f3f2fe; box-shadow: inset 0 3px 0 #7367f0; }
.ws-dayhead.today .ws-dayhead__dow { color: #5e50ee; }
.ws-time { position: sticky; left: 0; z-index: 1; background: #fff; border-right: 1px solid #e2e8f0; border-bottom: 1px solid #eef2f7; padding: 10px 12px; }
.ws-time__range { font-size: 15px; font-weight: 700; color: #1e293b; white-space: nowrap; }
.ws-time__end { font-size: 13px; font-weight: 600; color: #64748b; }
.ws-time__period { font-size: 13px; color: #94a3b8; margin-top: 2px; }
.ws-time.none { background: #fff7ed; }
.ws-time.none .ws-time__range { color: #c2410c; font-size: 14px; }
.ws-cell { border-left: 1px solid #eef2f7; border-bottom: 1px solid #eef2f7; padding: 8px; display: flex; flex-direction: column; gap: 8px; min-height: 72px; }
.ws-cell.today { background: #faf9ff; }

/* Danh sách theo ngày */
.ws-list { display: flex; flex-direction: column; gap: 12px; }
.ws-day { overflow: hidden; }
.ws-day.today { box-shadow: 0 0 0 2px rgba(115, 103, 240, 0.35); }
.ws-day__head { display: flex; align-items: center; gap: 8px; padding: 10px 16px; background: #f8fafc; border-bottom: 1px solid #eef2f7; }
.ws-day__dow { font-size: 15px; font-weight: 700; color: #1e293b; }
.ws-day__date { font-size: 13px; font-weight: 600; color: #64748b; }
.ws-day__count { margin-left: auto; font-size: 13px; color: #64748b; white-space: nowrap; }
.ws-row { display: flex; align-items: stretch; border-bottom: 1px solid #f1f5f9; }
.ws-row:last-child { border-bottom: none; }
.ws-row__time { width: 128px; flex-shrink: 0; padding: 12px 16px; font-size: 14px; font-weight: 700; color: #1e293b; white-space: nowrap; border-right: 1px solid #f1f5f9; }
.ws-row__time span { font-weight: 600; color: #64748b; }
.ws-row__time.none { color: #c2410c; font-size: 13px; }
.ws-row__body { flex: 1; min-width: 0; }
@media (max-width: 600px) {
  .ws-row { flex-direction: column; }
  .ws-row__time { width: auto; border-right: none; padding: 10px 16px 0; }
}

/* ===== Nút chuyển chế độ xem (dùng ở trang cha) ===== */
.ws-mode { display: inline-flex; background: #f1f5f9; border-radius: 10px; padding: 3px; gap: 2px; flex-shrink: 0; }
.ws-mode button { border: none; background: transparent; color: #64748b; font-size: 14px; font-weight: 600; padding: 7px 14px; border-radius: 8px; cursor: pointer; white-space: nowrap; display: inline-flex; align-items: center; gap: 7px; }
.ws-mode button:hover { color: #5e50ee; }
.ws-mode button.active { background: #fff; color: #5e50ee; box-shadow: 0 1px 4px rgba(15, 23, 42, 0.12); }

/* ===== Màu trạng thái dùng chung: --st ===== */
.st-none, .st-danger { --st: #ef4444; --st-bg: #fee2e2; --st-fg: #b91c1c; }
.st-draft { --st: #f59e0b; --st-bg: #fef3c7; --st-fg: #b45309; }
.st-warn { --st: #f97316; --st-bg: #ffedd5; --st-fg: #c2410c; }
.st-done, .st-ok { --st: #22c55e; --st-bg: #dcfce7; --st-fg: #15803d; }
.st-sent { --st: #7367f0; --st-bg: rgba(115, 103, 240, 0.12); --st-fg: #5e50ee; }
.st-merged, .st-muted { --st: #cbd5e1; --st-bg: #f1f5f9; --st-fg: #64748b; }
.st-future { --st: #cbd5e1; --st-bg: #e2e8f0; --st-fg: #64748b; }
.st-holiday { --st: #e11d48; --st-bg: #fff1f3; --st-fg: #be123c; }

.ws-badge { display: inline-flex !important; align-items: center; gap: 5px; white-space: nowrap !important; font-size: 13px; font-weight: 600; border-radius: 99px; padding: 1px 9px; background: var(--st-bg, #f1f5f9); color: var(--st-fg, #64748b); }
.ws-pill { display: inline-flex; align-items: center; white-space: nowrap; font-size: 13px; font-weight: 600; border-radius: 6px; padding: 0 7px; background: #f1f5f9; color: #475569; }
.ws-pill.substitute { background: #fff4ec; color: #c2410c; }
.ws-pill.ta { background: #eef8fe; color: #0369a1; }
.ws-pill.replaced { background: #f1f5f9; color: #64748b; }
.ws-stat { font-size: 13px; font-weight: 600; white-space: nowrap; color: #64748b; }
.ws-stat i { margin-right: 4px; }
.ws-stat.ok { color: #16a34a; }
.ws-stat.warn { color: #ea580c; }
.ws-stat.danger { color: #dc2626; }

/* Thẻ trong ô lịch */
.ws-item { background: #fff; border: 1px solid #e2e8f0; border-left: 4px solid var(--st, #cbd5e1); border-radius: 10px; padding: 8px 10px; cursor: pointer; transition: transform .12s, box-shadow .12s, border-color .12s; }
.ws-item:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(15, 23, 42, 0.1); border-color: #c4bff9; border-left-color: var(--st, #cbd5e1); }
.ws-item__top { display: flex; align-items: center; justify-content: space-between; gap: 6px; flex-wrap: wrap; }
.ws-item__name { font-size: 14px; font-weight: 700; color: #1e293b; line-height: 1.35; margin-top: 6px; word-break: break-word; }
.ws-item__meta { font-size: 13px; color: #64748b; margin-top: 2px; line-height: 1.4; }
.ws-item__foot { display: flex; align-items: center; gap: 10px; margin-top: 6px; }
.ws-go { margin-left: auto; color: #7367f0; font-size: 13px; }
.ws-item.st-merged, .ws-item.st-muted { background: #fcfcfd; }
.ws-item.st-merged .ws-item__name, .ws-item.st-muted .ws-item__name { color: #475569; }
.ws-item.st-future { background: #f8fafc; border-style: dashed; border-left-style: solid; cursor: not-allowed; }
.ws-item.st-future:hover { transform: none; box-shadow: none; border-color: #e2e8f0; border-left-color: #cbd5e1; }
.ws-item.st-future .ws-item__name { color: #64748b; }
.ws-item.st-holiday { background: #fff8f9; cursor: default; }
.ws-item.st-holiday:hover { transform: none; box-shadow: none; }

/* Hàng trong danh sách */
.ws-li { display: flex; align-items: center; gap: 16px; padding: 10px 16px; border-left: 4px solid var(--st, #cbd5e1); cursor: pointer; transition: background .12s; min-height: 100%; }
.ws-li:hover { background: #faf9ff; }
.ws-li.st-future, .ws-li.st-holiday { cursor: not-allowed; background: #fcfcfd; }
.ws-li.st-holiday { cursor: default; }
.ws-li__main { flex: 1; min-width: 0; }
.ws-li__name { font-size: 14px; font-weight: 700; color: #1e293b; word-break: break-word; }
.ws-li.st-future .ws-li__name { color: #64748b; }
.ws-li__meta { font-size: 13px; color: #64748b; display: flex; flex-wrap: wrap; gap: 2px 14px; margin-top: 2px; }
.ws-li__meta i { color: #94a3b8; margin-right: 5px; }
.ws-li__side { display: flex; align-items: center; gap: 14px; flex-shrink: 0; }
.ws-li__side .ws-badge { min-width: 116px; justify-content: center; }
@media (max-width: 768px) {
  .ws-li { flex-wrap: wrap; gap: 8px; }
  .ws-li__side { width: 100%; flex-wrap: wrap; gap: 10px; }
}
</style>
