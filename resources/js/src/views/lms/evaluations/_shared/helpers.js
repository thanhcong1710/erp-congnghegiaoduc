// Helper dùng chung cho các màn hình TEST & Đánh giá

export function initials(name) {
  if (!name) return '?'
  const parts = String(name).replace(/\(.*?\)/g, '').trim().split(/\s+/).filter(Boolean)
  if (parts.length === 0) return '?'
  const last = parts[parts.length - 1]
  const first = parts.length > 1 ? parts[parts.length - 2] : ''
  return ((first ? first[0] : '') + last[0]).toUpperCase()
}

const AVATAR_TONES = [
  ['#ede9fe', '#6d28d9'], ['#e0f2fe', '#0369a1'], ['#dcfce7', '#15803d'],
  ['#fef3c7', '#b45309'], ['#fce7f3', '#be185d'], ['#e0e7ff', '#4338ca']
]
export function avatarStyle(name) {
  const s = String(name || '')
  let h = 0
  for (let i = 0; i < s.length; i++) h = (h * 31 + s.charCodeAt(i)) >>> 0
  const [bg, fg] = AVATAR_TONES[h % AVATAR_TONES.length]
  return { background: bg, color: fg }
}

// yyyy-mm-dd -> dd/mm/yyyy
export function fmtDate(v) {
  if (!v) return '—'
  const s = String(v).substring(0, 10)
  const m = s.match(/^(\d{4})-(\d{2})-(\d{2})$/)
  return m ? `${m[3]}/${m[2]}/${m[1]}` : s
}

export function todayISO() {
  const d = new Date()
  d.setMinutes(d.getMinutes() - d.getTimezoneOffset())
  return d.toISOString().substring(0, 10)
}

// Mở báo cáo với ?print=1 → tự bật hộp thoại in sau khi biểu đồ vẽ xong
export function autoPrintIfRequested(vm, delay = 800) {
  if (vm.$route && vm.$route.query && vm.$route.query.print) {
    setTimeout(() => {
      window.print()
      vm.$router.replace({ query: {} }).catch(() => {})
    }, delay)
  }
}

// Mỗi .ev-sheet = đúng 1 trang A4 khi in (@page margin 0 → không in header/footer trình duyệt).
// Trước khi in: tờ nào cao hơn 1 trang thì thu nhỏ (zoom) VÀ nới rộng tương ứng (width = 210mm / zoom)
// → sau khi thu nhỏ vẫn phủ kín chiều ngang A4, không trống bên phải, không bị đẩy khối sang trang sau.
const MM = 96 / 25.4
const PAGE_W_MM = 210
const PRINT_H = 292 * MM

export function installPrintFit(vm) {
  const sheets = () => (vm.$el && vm.$el.querySelectorAll ? Array.from(vm.$el.querySelectorAll('.ev-sheet')) : [])
  const reset = el => {
    el.style.removeProperty('zoom')
    el.style.removeProperty('width')
    el.style.removeProperty('min-height')
  }
  // Đo chiều cao tự nhiên (chưa zoom) của tờ khi rộng wMm
  const measure = (el, wMm) => {
    el.style.setProperty('width', wMm + 'mm', 'important')
    el.style.setProperty('min-height', '0', 'important')
    return el.scrollHeight
  }
  const before = () => {
    sheets().forEach(el => {
      reset(el)
      const h0 = measure(el, PAGE_W_MM)
      if (h0 <= PRINT_H) { reset(el); return }
      // z0 chắc chắn vừa (nới rộng chỉ làm tờ thấp đi); thử nâng zoom thêm vài bước cho chữ to nhất có thể
      let z = PRINT_H / h0
      for (let i = 0; i < 4; i++) {
        const h = measure(el, PAGE_W_MM / z)
        const next = Math.min(1, PRINT_H / h)
        if (next - z < 0.005) break
        const hNext = measure(el, PAGE_W_MM / next)
        if (hNext * next <= PRINT_H) z = next
        else break
      }
      el.style.setProperty('width', (PAGE_W_MM / z).toFixed(2) + 'mm', 'important')
      el.style.setProperty('min-height', (297 / z - 1).toFixed(2) + 'mm', 'important')
      el.style.zoom = z.toFixed(4)
    })
  }
  const after = () => sheets().forEach(reset)
  window.addEventListener('beforeprint', before)
  window.addEventListener('afterprint', after)
  vm.$once('hook:beforeDestroy', () => {
    window.removeEventListener('beforeprint', before)
    window.removeEventListener('afterprint', after)
  })
}

// Vẽ canvas sắc nét (HiDPI + in ấn): trả về ctx đã scale, kích thước logic giữ nguyên
export function hiDpiCanvas(canvas, w, h, scale = 3) {
  if (!canvas) return null
  canvas.width = w * scale
  canvas.height = h * scale
  canvas.style.width = '100%'
  canvas.style.maxWidth = w + 'px'
  canvas.style.height = 'auto'
  const ctx = canvas.getContext('2d')
  if (!ctx) return null
  ctx.setTransform(scale, 0, 0, scale, 0, 0)
  return ctx
}
