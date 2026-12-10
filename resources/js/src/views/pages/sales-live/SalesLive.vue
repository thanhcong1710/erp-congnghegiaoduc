<template>
  <!-- Bảng Sales Live trình chiếu TV: khung cố định 1920x1080, tự co giãn vừa màn hình, không scroll trang.
       embedded = nhúng trong Dashboard: co theo bề rộng khung chứa, giữ tỉ lệ 16:9 -->
  <div class="sl-viewport" :class="{ embedded }" :style="viewportStyle">
    <div class="sl-stage" :style="stageStyle">
      <div v-if="error" class="sl-error">{{ error }}</div>

      <template v-else>
        <!-- HEADER -->
        <header class="sl-header">
          <div class="sl-brand">
            <div class="sl-logo">CHAM<br>TOEIC</div>
            <div class="sl-divider"></div>
            <div>
              <div class="sl-title">SALES LIVE</div>
              <div class="sl-subtitle">{{ periodLabel }}</div>
            </div>
          </div>

          <div class="sl-kpis">
            <div class="sl-kpi">
              <div class="sl-kpi-icon">🛒</div>
              <div>
                <div class="sl-kpi-label">ĐƠN PHÁT SINH</div>
                <div class="sl-kpi-value">{{ num(summary.orders) }}</div>
                <div class="sl-up" :class="{ zero: !summary.today_orders }">▲ +{{ summary.today_orders || 0 }} hôm nay</div>
              </div>
            </div>
            <div class="sl-kpi">
              <div class="sl-kpi-icon">👥</div>
              <div>
                <div class="sl-kpi-label">SALE CÓ PHÁT SINH</div>
                <div class="sl-kpi-value">{{ summary.active_sales || 0 }}<small>/{{ summary.total_sales || 0 }}</small></div>
                <div class="sl-up zero">{{ summary.teams || 0 }} team</div>
              </div>
            </div>
            <div class="sl-clock">
              <div class="sl-clock-value">{{ clock }}</div>
              <div class="sl-clock-date">{{ today }}</div>
              <div class="sl-clock-sub"><span class="sl-live-dot"></span> Cập nhật {{ updatedAt }}</div>
            </div>
          </div>
        </header>

        <div class="sl-body">
          <!-- CỘT TRÁI: đổi giữa Màn A (biểu đồ + bảng tin) và Màn B (bảng đầy đủ) -->
          <div class="sl-left">
              <div v-if="screen === 0" key="a" class="sl-left-a sl-enter">
                <section class="sl-card sl-chart-card">
                  <div class="sl-card-head">
                    <span class="sl-card-title">THỰC THU THEO TEAM</span>
                  </div>
                  <div class="sl-bars">
                    <div v-for="(t, i) in chartTeams" :key="t.team_id" class="sl-bar-col">
                      <div class="sl-bar-area">
                        <div class="sl-bar-value">
                          <span v-if="i === 0" class="sl-crown">👑</span>{{ money(t.collected) }}
                        </div>
                        <div class="sl-bar" :class="'r' + (i + 1)" :style="{ height: barHeight(t) }">
                          <span class="sl-bar-orders">{{ t.orders }}<small>đơn</small></span>
                        </div>
                      </div>
                      <div class="sl-bar-name" :title="t.team_name">{{ t.team_name }}</div>
                      <div class="sl-bar-rank" :class="'r' + (i + 1)">#{{ i + 1 }}</div>
                    </div>
                    <div v-if="!chartTeams.length" class="sl-empty">Chưa có phát sinh trong kỳ</div>
                  </div>
                </section>

                <!-- BẢNG TIN ĐƠN MỚI -->
                <section class="sl-card sl-feed-card">
                  <div v-if="latest" :key="latest.id" class="sl-feed-hero" :class="{ flash: flashId === latest.id }">
                    <div class="sl-feed-badge">🎉</div>
                    <div class="sl-feed-main">
                      <div class="sl-feed-kicker">ĐƠN MỚI NHẤT · {{ timeAgo(latest.created_at) }}</div>
                      <div class="sl-feed-text">
                        Chúc mừng <b>{{ latest.name }}</b> <span class="sl-feed-team">– {{ latest.team_name }}</span>
                        đã {{ latest.is_upgrade ? 'nâng cấp' : 'đăng ký' }} thành công
                      </div>
                      <div class="sl-feed-deal">
                        <span class="sl-feed-money">{{ money(latest.amount) }}</span>
                        <span class="sl-feed-pkg">{{ latest.package || 'Gói học' }}</span>
                      </div>
                    </div>
                  </div>
                  <div v-else class="sl-empty">Chưa có đơn mới</div>
                  <div class="sl-feed-list">
                    <div v-for="f in olderFeed" :key="f.id" class="sl-feed-row">
                      <span class="sl-feed-time">{{ timeAgo(f.created_at) }}</span>
                      <span class="sl-feed-who"><b>{{ f.name }}</b> – {{ f.team_name }}</span>
                      <span class="sl-feed-amt">{{ money(f.amount) }}</span>
                    </div>
                  </div>
                </section>
              </div>

              <section v-else key="b" class="sl-card sl-full-card sl-enter">
                <div class="sl-card-head">
                  <span class="sl-card-title">BẢNG XẾP HẠNG TẤT CẢ TEAM</span>
                </div>
                <div class="sl-full-cols">
                  <div v-for="(col, ci) in fullColumns" :key="'c' + ci" class="sl-full-col">
                    <div class="sl-full-row sl-full-th">
                      <span>#</span><span>Team</span><span>Thực thu</span><span>Đơn</span><span>Sale</span>
                    </div>
                    <div v-for="t in col" :key="'f' + t.team_id" class="sl-full-row">
                      <span class="sl-full-rank" :class="{ top: t.rank <= 3 }">{{ t.rank }}</span>
                      <span class="sl-full-name">
                        {{ t.team_name }}
                        <i class="sl-full-bar" :style="{ width: pct(t.collected, maxTeam) }"></i>
                      </span>
                      <span class="sl-full-money">{{ money(t.collected) }}</span>
                      <span class="sl-muted">{{ t.orders }}</span>
                      <span class="sl-muted">{{ t.members }}</span>
                    </div>
                  </div>
                </div>
              </section>
          </div>

          <!-- CỘT PHẢI: TOP SALES TOÀN CÔNG TY (cuộn được, tự cuộn chậm khi không có ai thao tác) -->
          <section class="sl-card sl-sales-card">
            <div class="sl-side-head">
              <span class="sl-side-icon">⭐</span>
              <span>TOP SALES TOÀN CÔNG TY</span>
              <span class="sl-side-note">{{ sales.length }} sale</span>
            </div>
            <div
              ref="salesList"
              class="sl-sales-list"
              @mouseenter="pauseScroll"
              @wheel="pauseScroll"
              @touchstart="pauseScroll"
            >
              <div v-for="(s, i) in sales" :key="'p' + s.ec_id" class="sl-sale-row" :class="'r' + (i + 1)">
                <div class="sl-medal" :class="'m' + (i + 1)">{{ i + 1 }}</div>
                <div class="sl-avatar">{{ initials(s) }}<img v-if="s.avatar_url" :src="s.avatar_url" @error="hideImg"></div>
                <div class="sl-sale-info">
                  <div class="sl-sale-name">{{ s.name }} <span>({{ s.team_name }})</span></div>
                  <div class="sl-sale-bar"><i :style="{ width: pct(s.collected, maxSale) }"></i></div>
                </div>
                <div class="sl-sale-value">
                  {{ money(s.collected) }}
                  <span>({{ s.orders }} đơn)</span>
                </div>
              </div>
              <div v-if="!sales.length" class="sl-empty">Chưa có phát sinh</div>
            </div>
          </section>
        </div>

        <footer class="sl-footer">
          <span>★ Liên tục tiến lên – Không ngủ trên chiến thắng!</span>
          <span class="sl-dots">
            <i :class="{ on: screen === 0 }"></i><i :class="{ on: screen === 1 }"></i>
          </span>
        </footer>
      </template>
    </div>
  </div>
</template>

<script>
import axios from 'axios'

const STAGE_W = 1920
const STAGE_H = 1080
const REFRESH_MS = 30000
const ROTATE_MS = 20000
const ROWS_PER_COL = 17
const SCROLL_STEP_MS = 40
const SCROLL_PAUSE_MS = 15000
const SCROLL_TOP_HOLD_MS = 10000
const WEEKDAYS = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy']

export default {
  name: 'SalesLive',
  props: {
    embedded: { type: Boolean, default: false }
  },
  data () {
    return {
      board: null,
      error: '',
      scale: 1,
      screen: 0,
      now: new Date(),
      flashId: null,
      scrollPausedUntil: 0,
      timers: []
    }
  },
  computed: {
    summary () { return (this.board && this.board.summary) || {} },
    teams () { return (this.board && this.board.teams) || [] },
    sales () { return (this.board && this.board.sales) || [] },
    feed () { return (this.board && this.board.feed) || [] },
    latest () { return this.feed[0] || null },
    olderFeed () { return this.feed.slice(1, 5) },
    chartTeams () { return this.teams.slice(0, 10) },
    maxTeam () { return Math.max(1, ...this.teams.map(t => t.collected)) },
    maxSale () { return Math.max(1, ...this.sales.map(s => s.collected)) },
    periodLabel () { return this.board ? this.board.period_label : '' },
    updatedAt () { return this.board ? this.board.updated_at.slice(11, 16) : '--:--' },
    clock () { return this.now.toLocaleTimeString('vi-VN', { hour12: false }) },
    today () {
      const d = this.now
      const pad = n => String(n).padStart(2, '0')
      return `${WEEKDAYS[d.getDay()]}, ${pad(d.getDate())}/${pad(d.getMonth() + 1)}/${d.getFullYear()}`
    },
    viewportStyle () {
      return this.embedded ? { height: Math.round(STAGE_H * this.scale) + 'px' } : {}
    },
    stageStyle () {
      return { transform: `translate(-50%, -50%) scale(${this.scale})` }
    },
    // Màn B: chia bảng thành 2 cột, mỗi cột tối đa ROWS_PER_COL dòng
    fullColumns () {
      const rows = this.teams.slice(0, ROWS_PER_COL * 2).map((t, i) => ({ ...t, rank: i + 1 }))
      return [rows.slice(0, ROWS_PER_COL), rows.slice(ROWS_PER_COL)].filter(c => c.length)
    }
  },
  mounted () {
    if (!this.embedded) document.body.style.overflow = 'hidden'
    this.fit()
    window.addEventListener('resize', this.fit)
    // Bản nhúng: khung chứa đổi rộng (thu/mở menu) thì co lại theo
    if (this.embedded && window.ResizeObserver) {
      this.resizeObserver = new ResizeObserver(this.fit)
      this.resizeObserver.observe(this.$el)
    }
    // Giữ top 10 đứng yên một lúc rồi mới bắt đầu tự cuộn
    this.scrollPausedUntil = Date.now() + SCROLL_TOP_HOLD_MS
    this.load()
    this.timers.push(setInterval(() => { this.now = new Date() }, 1000))
    this.timers.push(setInterval(this.load, REFRESH_MS))
    this.timers.push(setInterval(this.autoScroll, SCROLL_STEP_MS))
    if (!this.embedded && this.$route.query.rotate !== '0') {
      this.timers.push(setInterval(() => { this.screen = (this.screen + 1) % 2 }, ROTATE_MS))
    }
  },
  beforeDestroy () {
    if (!this.embedded) document.body.style.overflow = ''
    window.removeEventListener('resize', this.fit)
    if (this.resizeObserver) this.resizeObserver.disconnect()
    this.timers.forEach(clearInterval)
  },
  methods: {
    load () {
      const period = (!this.embedded && this.$route.query.period) || 'month'
      axios.get(this.apiUrl(), { params: { period }, headers: this.apiHeaders() })
        .then(res => {
          if (res.data.status !== 1) return
          this.markNewOrder(res.data.data.feed)
          this.board = res.data.data
          this.error = ''
        })
        .catch(err => {
          // Lỗi mạng tạm thời thì giữ dữ liệu cũ; key sai thì báo lỗi
          if (err.response && err.response.status === 404) this.error = 'Link không hợp lệ'
        })
    },
    // Bản TV gọi bằng key trên link; bản nhúng Dashboard gọi API cần đăng nhập
    apiUrl () {
      return this.embedded ? '/api/dashboard/sales-live' : `/api/sales-live/${encodeURIComponent(this.$route.params.key)}`
    },
    apiHeaders () {
      return this.embedded ? { Authorization: `Bearer ${localStorage.getItem('accessToken')}` } : {}
    },
    // Có đơn mới so với lần tải trước → nháy hiệu ứng chúc mừng
    markNewOrder (feed) {
      const newest = feed && feed[0]
      if (this.latest && newest && newest.id !== this.latest.id) {
        this.flashId = newest.id
        setTimeout(() => { this.flashId = null }, 8000)
      }
    },
    fit () {
      if (this.embedded) {
        this.scale = (this.$el ? this.$el.clientWidth : 0) / STAGE_W
        return
      }
      this.scale = Math.min(window.innerWidth / STAGE_W, window.innerHeight / STAGE_H)
    },
    pauseScroll () {
      this.scrollPausedUntil = Date.now() + SCROLL_PAUSE_MS
    },
    // Tự cuộn chậm danh sách sale; hết danh sách thì dừng 3s, quay lại đầu và giữ top 10 thêm 10s
    autoScroll () {
      const el = this.$refs.salesList
      if (!el || Date.now() < this.scrollPausedUntil || el.scrollHeight <= el.clientHeight) return
      if (el.scrollTop + el.clientHeight >= el.scrollHeight - 1) {
        this.scrollPausedUntil = Date.now() + 3000 + SCROLL_TOP_HOLD_MS
        setTimeout(() => { el.scrollTop = 0 }, 3000)
        return
      }
      el.scrollTop += 1
    },
    // Hiển thị tiền theo đơn vị triệu: 28.700.000 → "28,7tr"
    money (v) {
      const tr = (v || 0) / 1e6
      return tr.toLocaleString('vi-VN', { maximumFractionDigits: tr >= 100 ? 0 : 1 }) + 'tr'
    },
    num (v) { return (v || 0).toLocaleString('vi-VN') },
    pct (v, max) { return Math.round((v || 0) * 100 / max) + '%' },
    // Cột thấp nhất vẫn đủ chỗ hiện số đơn ở giữa
    barHeight (t) { return Math.max(12, (t.collected || 0) * 100 / this.maxTeam) + '%' },
    timeAgo (dt) {
      const t = new Date(String(dt).replace(' ', 'T'))
      const min = Math.floor((this.now - t) / 60000)
      if (min < 1) return 'vừa xong'
      if (min < 60) return `${min} phút trước`
      if (min < 24 * 60) return `${Math.floor(min / 60)} giờ trước`
      const pad = n => String(n).padStart(2, '0')
      return `${pad(t.getDate())}/${pad(t.getMonth() + 1)} ${pad(t.getHours())}:${pad(t.getMinutes())}`
    },
    initials (s) {
      if (!s || !s.name) return ''
      const parts = s.name.replace(/meca/i, '').trim().split(/\s+/)
      return parts.slice(-2).map(p => p[0]).join('').toUpperCase()
    },
    // Ảnh lỗi thì ẩn để hiện chữ viết tắt bên dưới
    hideImg (e) {
      e.target.style.display = 'none'
    }
  }
}
</script>

<style scoped>
.sl-viewport {
  position: fixed;
  top: 0; left: 0; right: 0; bottom: 0;
  overflow: hidden;
  z-index: 9999;
  background:
    radial-gradient(circle at 12% -10%, #ffffff 0%, rgba(255, 255, 255, 0) 45%),
    linear-gradient(160deg, #fff5f6 0%, #fde6ea 55%, #f8d3d9 100%);
  font-family: 'Montserrat', 'Segoe UI', Helvetica, Arial, sans-serif;
  color: #2b1a1d;
}
.sl-viewport.embedded {
  position: relative; top: auto; left: auto; right: auto; bottom: auto; z-index: auto;
  width: 100%; border-radius: 16px; box-shadow: 0 6px 20px rgba(215, 26, 42, .15);
}
.sl-stage {
  position: absolute;
  top: 50%; left: 50%;
  width: 1920px; height: 1080px;
  transform-origin: center center;
  padding: 22px 32px 0;
  box-sizing: border-box;
  display: flex;
  flex-direction: column;
}
.sl-error { margin: auto; font-size: 48px; font-weight: 800; color: #d71a2a; }
.sl-muted { font-size: 16px; color: #8b6c70; font-weight: 600; }
.sl-empty { margin: auto; font-size: 24px; color: #9b8a8c; }

/* ---------- HEADER ---------- */
.sl-header { display: flex; align-items: center; justify-content: space-between; height: 140px; }
.sl-brand { display: flex; align-items: center; gap: 24px; flex-shrink: 0; }
.sl-logo { font-size: 42px; line-height: 1; font-weight: 900; color: #d71a2a; letter-spacing: 1px; }
.sl-divider { width: 3px; height: 92px; background: #d71a2a; border-radius: 2px; }
.sl-title {
  font-size: 74px; font-weight: 900; font-style: italic; line-height: 1;
  color: #d71a2a; white-space: nowrap; text-shadow: 0 4px 12px rgba(215, 26, 42, .2);
}
.sl-subtitle { white-space: nowrap; font-size: 26px; font-style: italic; font-weight: 800; margin-top: 8px; color: #2b1a1d; }

.sl-kpis { display: flex; gap: 16px; }
.sl-kpi {
  display: flex; align-items: center; gap: 16px;
  height: 120px; min-width: 250px; padding: 0 24px; border-radius: 22px;
  background: linear-gradient(180deg, #fff 0%, #fdebee 100%);
  box-shadow: 0 6px 18px rgba(215, 26, 42, .12);
}
.sl-kpi-icon {
  width: 58px; height: 58px; border-radius: 16px; flex-shrink: 0;
  display: flex; align-items: center; justify-content: center;
  font-size: 30px; font-weight: 900; color: #d71a2a; background: #fde0e4;
}
.sl-kpi-label, .sl-up, .sl-kpi-value { white-space: nowrap; }
.sl-kpi-label { font-size: 16px; font-weight: 800; letter-spacing: .5px; color: #5c4044; }
.sl-kpi-value { font-size: 44px; font-weight: 900; color: #d71a2a; line-height: 1.1; }
.sl-kpi-value small { font-size: 24px; color: #8b6c70; font-weight: 700; }
.sl-up { font-size: 15px; font-weight: 700; color: #16a34a; }
.sl-up.zero { color: #9b8a8c; }
.sl-clock {
  height: 120px; min-width: 250px; padding: 0 26px; border-radius: 22px; box-sizing: border-box;
  display: flex; flex-direction: column; justify-content: center; align-items: center;
  background: linear-gradient(135deg, #e3192b, #a80d1a); color: #fff;
  box-shadow: 0 8px 20px rgba(168, 13, 26, .3);
}
.sl-clock-value { font-size: 46px; font-weight: 900; line-height: 1; font-variant-numeric: tabular-nums; }
.sl-clock-date { font-size: 18px; font-weight: 700; margin-top: 6px; white-space: nowrap; }
.sl-clock-sub { font-size: 13px; opacity: .85; margin-top: 4px; display: flex; align-items: center; gap: 6px; }
.sl-live-dot {
  width: 8px; height: 8px; border-radius: 50%; background: #7dff9b;
  animation: sl-pulse 1.6s infinite;
}
@keyframes sl-pulse { 0% { box-shadow: 0 0 0 0 rgba(125, 255, 155, .8); } 100% { box-shadow: 0 0 0 10px rgba(125, 255, 155, 0); } }

/* ---------- BODY ---------- */
.sl-body {
  flex: 1; min-height: 0;
  display: grid; grid-template-columns: 1fr 620px; gap: 20px;
  padding: 14px 0 14px;
}
.sl-left { min-height: 0; display: flex; }
.sl-left-a { flex: 1; display: grid; grid-template-rows: 1fr 250px; gap: 20px; min-height: 0; }
.sl-card {
  background: #fff; border-radius: 24px;
  box-shadow: 0 8px 24px rgba(215, 26, 42, .10);
  overflow: hidden; min-height: 0;
  display: flex; flex-direction: column;
}
.sl-card-head {
  display: flex; align-items: center; gap: 18px; align-self: flex-start;
  padding: 14px 44px 14px 28px;
  background: linear-gradient(90deg, #c8101f, #ef2b3c);
  color: #fff; border-bottom-right-radius: 40px;
}
.sl-card-title { font-size: 28px; font-weight: 900; font-style: italic; }

/* Hiệu ứng khi đổi màn (chạy lúc phần tử được gắn vào DOM, không phụ thuộc transitionend) */
.sl-enter { animation: sl-enter .5s ease; }
@keyframes sl-enter { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: none; } }

/* Biểu đồ cột */
.sl-chart-card { min-height: 0; }
.sl-bars { flex: 1; display: flex; gap: 18px; padding: 44px 28px 16px; min-height: 0; }
.sl-bar-col { flex: 1; display: flex; flex-direction: column; min-width: 0; }
.sl-bar-area { flex: 1; display: flex; flex-direction: column; justify-content: flex-end; min-height: 0; }
.sl-bar-value { text-align: center; font-size: 25px; font-weight: 900; color: #c8101f; margin-bottom: 8px; position: relative; white-space: nowrap; }
.sl-crown { position: absolute; left: 50%; top: -38px; transform: translateX(-50%); font-size: 30px; }
.sl-bar {
  position: relative;
  border-radius: 12px 12px 4px 4px;
  background: linear-gradient(180deg, #f2394a 0%, #c8101f 100%);
  box-shadow: inset 0 -14px 20px rgba(0, 0, 0, .08), 0 6px 14px rgba(200, 16, 31, .18);
  transition: height .8s ease;
}
.sl-bar.r1 { background: linear-gradient(180deg, #ff5a68 0%, #a80d1a 100%); }
.sl-bar-orders {
  position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
  padding: 4px 10px; border-radius: 14px; white-space: nowrap;
  background: rgba(255, 255, 255, .92); color: #a80d1a;
  font-size: 18px; font-weight: 900; line-height: 1.1;
}
.sl-bar-orders small { font-size: 12px; font-weight: 700; margin-left: 3px; }
.sl-bar-name {
  margin-top: 10px; text-align: center; font-size: 17px; font-weight: 800; line-height: 1.15;
  height: 40px; overflow: hidden;
  display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;
}
.sl-bar-rank {
  align-self: center; margin-top: 6px; min-width: 44px; padding: 2px 10px; border-radius: 12px;
  text-align: center; font-size: 16px; font-weight: 900; color: #a80d1a; background: #fde0e4;
}
.sl-bar-rank.r1 { background: linear-gradient(135deg, #ffd65a, #e0a400); color: #fff; }
.sl-bar-rank.r2 { background: linear-gradient(135deg, #e6e9ee, #9ea4ad); color: #fff; }
.sl-bar-rank.r3 { background: linear-gradient(135deg, #ffbe85, #c76a2a); color: #fff; }

/* Bảng tin đơn mới */
.sl-feed-card { flex-direction: row; gap: 0; }
.sl-feed-hero {
  flex: 1.25; min-width: 0; display: flex; align-items: center; gap: 22px;
  padding: 16px 28px;
  background: linear-gradient(120deg, #c8101f 0%, #ef2b3c 70%, #ff6b5a 100%);
  color: #fff; animation: sl-slide-in .6s ease;
}
.sl-feed-hero.flash { animation: sl-slide-in .6s ease, sl-glow 1.2s ease-in-out 1s 5; }
@keyframes sl-slide-in { from { opacity: 0; transform: translateX(-30px); } to { opacity: 1; transform: none; } }
@keyframes sl-glow { 50% { filter: brightness(1.25); } }
.sl-feed-badge {
  width: 96px; height: 96px; border-radius: 50%; flex-shrink: 0;
  display: flex; align-items: center; justify-content: center; font-size: 52px;
  background: rgba(255, 255, 255, .18); border: 3px solid rgba(255, 255, 255, .5);
}
.sl-feed-main { min-width: 0; }
.sl-feed-kicker { font-size: 15px; font-weight: 800; letter-spacing: 1px; opacity: .85; }
.sl-feed-text { font-size: 24px; font-weight: 600; margin-top: 4px; line-height: 1.25; }
.sl-feed-text b { font-weight: 900; }
.sl-feed-team { opacity: .9; }
.sl-feed-deal { display: flex; align-items: center; gap: 14px; margin-top: 10px; min-width: 0; }
.sl-feed-money {
  flex-shrink: 0; padding: 4px 16px; border-radius: 14px;
  background: #fff; color: #c8101f; font-size: 30px; font-weight: 900;
}
/* Tên gói hiện đầy đủ, tối đa 2 dòng */
.sl-feed-pkg {
  font-size: 17px; font-weight: 700; line-height: 1.25; opacity: .95;
  overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;
}
.sl-feed-list { flex: 1; min-width: 0; display: flex; flex-direction: column; justify-content: space-around; padding: 12px 24px; }
.sl-feed-row {
  display: grid; grid-template-columns: 130px 1fr auto; gap: 12px; align-items: center;
  font-size: 17px; padding: 6px 0; border-bottom: 1px dashed #f3d2d7;
}
.sl-feed-row:last-child { border-bottom: none; }
.sl-feed-time { font-size: 14px; color: #8b6c70; font-weight: 600; white-space: nowrap; }
.sl-feed-who { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #5c4044; }
.sl-feed-who b { color: #2b1a1d; }
.sl-feed-amt { font-weight: 900; color: #c8101f; font-size: 19px; }

/* ---------- CỘT PHẢI: TOP SALES ---------- */
.sl-sales-card { min-height: 0; }
.sl-side-head {
  display: flex; align-items: center; gap: 12px; flex-shrink: 0;
  padding: 16px 24px; font-size: 27px; font-weight: 900; font-style: italic;
  background: linear-gradient(90deg, #c8101f, #ef2b3c); color: #fff;
}
.sl-side-icon { font-style: normal; font-size: 30px; }
.sl-side-note {
  margin-left: auto; padding: 3px 12px; border-radius: 12px;
  font-size: 16px; font-weight: 700; font-style: normal; background: rgba(255, 255, 255, .2);
}
.sl-sales-list {
  flex: 1; min-height: 0; overflow-y: auto; padding: 8px 16px 12px;
  scrollbar-width: thin; scrollbar-color: #f3b6be transparent;
}
.sl-sales-list::-webkit-scrollbar { width: 6px; }
.sl-sales-list::-webkit-scrollbar-thumb { background: #f3b6be; border-radius: 3px; }
.sl-sale-row {
  display: flex; align-items: center; gap: 12px;
  height: 58px; padding: 0 10px; border-radius: 14px;
  border-bottom: 1px solid #f8e4e7;
}
.sl-sale-row.r1 { background: linear-gradient(90deg, #fff6d6, #fff); }
.sl-sale-row.r2 { background: linear-gradient(90deg, #f1f3f6, #fff); }
.sl-sale-row.r3 { background: linear-gradient(90deg, #ffeadb, #fff); }
.sl-medal {
  width: 36px; height: 36px; border-radius: 50%; flex-shrink: 0;
  display: flex; align-items: center; justify-content: center;
  font-size: 16px; font-weight: 900; color: #6b5a5c; background: #f3eced;
}
.sl-medal.m1 { background: radial-gradient(circle at 30% 30%, #ffe07a, #e0a400); color: #fff; }
.sl-medal.m2 { background: radial-gradient(circle at 30% 30%, #f2f2f2, #9ea4ad); color: #fff; }
.sl-medal.m3 { background: radial-gradient(circle at 30% 30%, #ffc08a, #c76a2a); color: #fff; }
.sl-avatar {
  position: relative; overflow: hidden; flex-shrink: 0;
  width: 40px; height: 40px; border-radius: 50%;
  background: linear-gradient(135deg, #f2394a, #b5101f);
  color: #fff; font-weight: 800; font-size: 15px;
  display: flex; align-items: center; justify-content: center;
  border: 2px solid #fff; box-shadow: 0 2px 6px rgba(0, 0, 0, .15);
}
.sl-avatar img { position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; background: #fff; }
.sl-sale-info { flex: 1; min-width: 0; }
.sl-sale-name { font-size: 18px; font-weight: 800; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.sl-sale-name span { font-size: 15px; font-weight: 600; color: #8b6c70; }
.sl-sale-bar { height: 5px; border-radius: 3px; background: #fbe6e9; margin-top: 5px; overflow: hidden; }
.sl-sale-bar i { display: block; height: 100%; border-radius: 3px; background: linear-gradient(90deg, #f78a96, #e3192b); transition: width .8s ease; }
.sl-sale-value { font-size: 22px; font-weight: 900; color: #c8101f; white-space: nowrap; text-align: right; }
.sl-sale-value span { font-size: 14px; color: #8b6c70; font-weight: 600; }

/* ---------- MÀN B ---------- */
.sl-full-card { flex: 1; }
.sl-full-cols { flex: 1; display: grid; grid-template-columns: 1fr 1fr; gap: 36px; padding: 10px 28px; min-height: 0; }
.sl-full-col { display: flex; flex-direction: column; }
.sl-full-row {
  display: grid; grid-template-columns: 44px 1fr 110px 50px 46px; align-items: center; gap: 10px;
  height: 41px; border-bottom: 1px solid #f6dfe2; font-size: 18px;
}
.sl-full-th { font-size: 15px; font-weight: 800; color: #8b6c70; height: 34px; }
.sl-full-rank {
  width: 32px; height: 32px; border-radius: 50%; background: #f3eced;
  display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 15px;
}
.sl-full-rank.top { background: #e3192b; color: #fff; }
.sl-full-name { position: relative; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; padding-bottom: 6px; }
.sl-full-bar { position: absolute; left: 0; bottom: 0; height: 4px; border-radius: 2px; background: linear-gradient(90deg, #f78a96, #e3192b); }
.sl-full-money { font-weight: 900; color: #c8101f; text-align: right; }

/* ---------- FOOTER ---------- */
.sl-footer {
  height: 54px; margin: 0 -32px; padding: 0 48px; flex-shrink: 0;
  display: flex; align-items: center; justify-content: space-between;
  background: linear-gradient(90deg, #b5101f, #ef2b3c 60%, #b5101f);
  color: #fff; font-size: 22px; font-weight: 700; font-style: italic;
}
.sl-dots i { display: inline-block; width: 12px; height: 12px; border-radius: 50%; background: rgba(255, 255, 255, .4); margin-left: 8px; transition: background .3s; }
.sl-dots i.on { background: #fff; }
</style>
