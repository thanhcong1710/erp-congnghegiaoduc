/**
 * Lịch học đăng ký (contracts.registered_schedule) – lưu chuỗi mã "T2-1,T7-2,CN-1"
 * T2–T6: ca 1 17h30–19h00, ca 2 19h00–20h30 · T7: ca 1–5 · CN: ca 1–2, 4–5
 */
const EVENING = [
  { no: 1, time: '17h30 – 19h00' },
  { no: 2, time: '19h00 – 20h30' },
]
const WEEKEND = [
  { no: 1, time: '8h30 – 10h00' },
  { no: 2, time: '10h00 – 11h30' },
]
const WEEKEND_EVENING = [
  { no: 4, time: '17h30 – 19h00' },
  { no: 5, time: '19h00 – 20h30' },
]

export const SCHEDULE_DAYS = [
  { key: 'T2', label: 'Thứ 2', shifts: EVENING },
  { key: 'T3', label: 'Thứ 3', shifts: EVENING },
  { key: 'T4', label: 'Thứ 4', shifts: EVENING },
  { key: 'T5', label: 'Thứ 5', shifts: EVENING },
  { key: 'T6', label: 'Thứ 6', shifts: EVENING },
  { key: 'T7', label: 'Thứ 7', shifts: WEEKEND.concat([{ no: 3, time: '14h30 – 16h00' }], WEEKEND_EVENING) },
  { key: 'CN', label: 'Chủ nhật', shifts: WEEKEND.concat(WEEKEND_EVENING) },
]

const MAP = {}
SCHEDULE_DAYS.forEach((d, di) => d.shifts.forEach(s => {
  MAP[`${d.key}-${s.no}`] = { day: d.key, dayLabel: d.label, no: s.no, time: s.time, order: di * 10 + s.no }
}))

/** Chuỗi/array mã → array mã hợp lệ, đã sắp xếp theo thứ trong tuần */
export function parseSchedule(value) {
  const arr = Array.isArray(value) ? value : String(value || '').split(',')
  return arr.map(x => String(x).trim()).filter(x => MAP[x])
    .filter((x, i, a) => a.indexOf(x) === i)
    .sort((a, b) => MAP[a].order - MAP[b].order)
}

/** Danh sách nhãn ngắn để hiển thị: ["T2 · 17h30 – 19h00", ...] */
export function scheduleLabels(value) {
  return parseSchedule(value).map(code => {
    const m = MAP[code]
    return `${m.day} · Ca ${m.no} (${m.time})`
  })
}

export default { SCHEDULE_DAYS, parseSchedule, scheduleLabels }
