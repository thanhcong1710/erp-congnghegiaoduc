<template>
  <!-- Bảng Sales Live trình chiếu TV: khung cố định 1920x1080, tự co giãn vừa màn hình, không scroll -->
  <div class="sl-viewport">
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
              <div class="sl-subtitle">{{ periodLabel }} · xếp hạng theo <b>thực thu</b></div>
            </div>
          </div>

          <div class="sl-kpis">
            <div class="sl-kpi">
              <div class="sl-kpi-icon">₫</div>
              <div>
                <div class="sl-kpi-label">TỔNG THỰC THU</div>
                <div class="sl-kpi-value">{{ money(summary.collected) }}</div>
                <div class="sl-up" :class="{ zero: !summary.today_collected }">▲ {{ money(summary.today_collected) }} hôm nay</div>
              </div>
            </div>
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
              <div class="sl-clock-icon">⚡</div>
              <div>
                <div class="sl-clock-label">Bây giờ</div>
                <div class="sl-clock-value">{{ clock }}</div>
                <div class="sl-clock-sub">Cập nhật {{ updatedAt }}</div>
              </div>
            </div>
          </div>
        </header>

        <!-- MÀN A: LIVE BOARD -->
        <main v-show="screen === 0" class="sl-main">
          <section class="sl-card sl-chart-card">
            <div class="sl-card-head">
              <span class="sl-card-icon">▮▮▮</span>
              <span class="sl-card-title">THỰC THU THEO TEAM</span>
              <span class="sl-card-sep"></span>
              <span class="sl-card-note">Tổng: <b>{{ money(summary.collected) }}</b> · {{ num(summary.orders) }} đơn</span>
            </div>
            <div class="sl-bars">
              <div v-for="(t, i) in chartTeams" :key="t.team_id" class="sl-bar-col">
                <div class="sl-bar-area">
                  <div class="sl-bar-value">
                    <span v-if="i === 0" class="sl-crown">👑</span>
                    {{ money(t.collected) }}
                  </div>
                  <div class="sl-bar" :class="{ first: i === 0 }" :style="{ height: barHeight(t) }"></div>
                </div>
                <div class="sl-bar-name" :title="t.team_name">{{ t.team_name }}</div>
                <div class="sl-bar-orders">{{ t.orders }} đơn</div>
              </div>
              <div v-if="!chartTeams.length" class="sl-empty">Chưa có phát sinh trong kỳ</div>
            </div>
          </section>

          <section class="sl-card sl-stars-card">
            <div class="sl-stars-head">⭐ NGÔI SAO TỪNG TEAM</div>
            <div class="sl-stars">
              <div v-for="t in chartTeams" :key="'s' + t.team_id" class="sl-star">
                <div class="sl-star-team" :title="t.team_name">{{ t.team_name }}</div>
                <div class="sl-avatar lg">{{ initials(t.star) }}<img v-if="t.star && t.star.avatar_url" :src="t.star.avatar_url" @error="hideImg"></div>
                <div class="sl-star-name" :title="t.star && t.star.name">{{ t.star && t.star.name }}</div>
                <div class="sl-star-value">{{ money(t.star && t.star.collected) }}</div>
                <div class="sl-small">{{ t.star ? t.star.orders : 0 }} đơn</div>
              </div>
            </div>
          </section>

          <section class="sl-card sl-rank-card">
            <div class="sl-side-head">
              <span class="sl-trophy">🏆</span> TOP TEAM
              <span class="sl-side-note">theo thực thu</span>
            </div>
            <div class="sl-rank-list">
              <div v-for="(t, i) in topTeams" :key="'r' + t.team_id" class="sl-rank-row">
                <div class="sl-medal" :class="'m' + (i + 1)">{{ i + 1 }}</div>
                <div class="sl-rank-body">
                  <div class="sl-rank-line">
                    <span class="sl-rank-name">{{ t.team_name }}</span>
                    <span class="sl-rank-value">{{ money(t.collected) }}</span>
                  </div>
                  <div class="sl-progress"><div :style="{ width: pct(t.collected) }"></div></div>
                  <div class="sl-rank-meta">
                    <span>{{ t.orders }} đơn · {{ t.members }} sale</span>
                    <span v-if="t.today_collected" class="sl-up">▲ {{ money(t.today_collected) }} hôm nay</span>
                  </div>
                </div>
              </div>
            </div>
          </section>

          <section class="sl-card sl-sales-card">
            <div class="sl-side-head"><span class="sl-trophy">⭐</span> TOP SALES TOÀN CÔNG TY</div>
            <div class="sl-sales-list">
              <div v-for="(s, i) in topSales" :key="'p' + s.ec_id" class="sl-sale-row">
                <div class="sl-medal" :class="'m' + (i + 1)">{{ i + 1 }}</div>
                <div class="sl-avatar">{{ initials(s) }}<img v-if="s.avatar_url" :src="s.avatar_url" @error="hideImg"></div>
                <div class="sl-sale-name">
                  <b>{{ s.name }}</b>
                  <span v-if="s.team_name !== s.name">{{ s.team_name }}</span>
                </div>
                <div class="sl-sale-value">
                  {{ money(s.collected) }}
                  <span>{{ s.orders }} đơn</span>
                </div>
              </div>
            </div>
          </section>
        </main>

        <!-- MÀN B: BẢNG XẾP HẠNG ĐẦY ĐỦ -->
        <main v-show="screen === 1" class="sl-full">
          <div class="sl-card sl-full-card">
            <div class="sl-card-head">
              <span class="sl-card-icon">≡</span>
              <span class="sl-card-title">BẢNG XẾP HẠNG TẤT CẢ TEAM</span>
              <span class="sl-card-sep"></span>
              <span class="sl-card-note">{{ teams.length }} team · xếp theo thực thu</span>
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
                    <i class="sl-full-bar" :style="{ width: pct(t.collected) }"></i>
                  </span>
                  <span class="sl-full-money">{{ money(t.collected) }}</span>
                  <span class="sl-small">{{ t.orders }}</span>
                  <span class="sl-small">{{ t.members }}</span>
                </div>
              </div>
            </div>
          </div>
        </main>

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
const REFRESH_MS = 60000
const ROTATE_MS = 20000
const ROWS_PER_COL = 17

export default {
  name: 'SalesLive',
  data () {
    return {
      board: null,
      error: '',
      scale: 1,
      screen: 0,
      clock: '',
      timers: []
    }
  },
  computed: {
    summary () { return (this.board && this.board.summary) || {} },
    teams () { return (this.board && this.board.teams) || [] },
    chartTeams () { return this.teams.slice(0, 10) },
    topTeams () { return this.teams.slice(0, 5) },
    topSales () { return (this.board && this.board.top_sales) || [] },
    maxCollected () { return Math.max(1, ...this.teams.map(t => t.collected)) },
    periodLabel () { return this.board ? this.board.period_label : '' },
    updatedAt () { return this.board ? this.board.updated_at.slice(11, 16) : '--:--' },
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
    document.body.style.overflow = 'hidden'
    this.fit()
    window.addEventListener('resize', this.fit)
    this.tick()
    this.load()
    this.timers.push(setInterval(this.tick, 1000))
    this.timers.push(setInterval(this.load, REFRESH_MS))
    if (this.$route.query.rotate !== '0') {
      this.timers.push(setInterval(() => { this.screen = (this.screen + 1) % 2 }, ROTATE_MS))
    }
  },
  beforeDestroy () {
    document.body.style.overflow = ''
    window.removeEventListener('resize', this.fit)
    this.timers.forEach(clearInterval)
  },
  methods: {
    load () {
      const period = this.$route.query.period || 'month'
      axios.get(`/api/sales-live/${encodeURIComponent(this.$route.params.key)}`, { params: { period } })
        .then(res => {
          if (res.data.status === 1) {
            this.board = res.data.data
            this.error = ''
          }
        })
        .catch(err => {
          // Lỗi mạng tạm thời thì giữ dữ liệu cũ; key sai thì báo lỗi
          if (err.response && err.response.status === 404) this.error = 'Link không hợp lệ'
        })
    },
    fit () {
      this.scale = Math.min(window.innerWidth / STAGE_W, window.innerHeight / STAGE_H)
    },
    tick () {
      this.clock = new Date().toLocaleTimeString('vi-VN', { hour12: false })
    },
    // Hiển thị tiền theo đơn vị triệu: 28.700.000 → "28,7tr"
    money (v) {
      const tr = (v || 0) / 1e6
      return tr.toLocaleString('vi-VN', { maximumFractionDigits: tr >= 100 ? 0 : 1 }) + 'tr'
    },
    num (v) { return (v || 0).toLocaleString('vi-VN') },
    pct (v) { return Math.round((v || 0) * 100 / this.maxCollected) + '%' },
    barHeight (t) { return Math.max(2, (t.collected || 0) * 100 / this.maxCollected) + '%' },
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
  inset: 0;
  top: 0; left: 0; right: 0; bottom: 0;
  overflow: hidden;
  z-index: 9999;
  background: radial-gradient(circle at 20% 0%, #fff 0%, #fdecef 55%, #f9d7dd 100%);
  font-family: 'Montserrat', 'Segoe UI', Helvetica, Arial, sans-serif;
  color: #2b1a1d;
}
.sl-stage {
  position: absolute;
  top: 50%; left: 50%;
  width: 1920px; height: 1080px;
  transform-origin: center center;
  padding: 24px 32px 0;
  box-sizing: border-box;
  display: flex;
  flex-direction: column;
}
.sl-error {
  margin: auto;
  font-size: 48px;
  font-weight: 800;
  color: #d71a2a;
}

/* ---------- HEADER ---------- */
.sl-header { display: flex; align-items: center; justify-content: space-between; height: 150px; }
.sl-brand { display: flex; align-items: center; gap: 24px; flex-shrink: 0; }
.sl-logo { font-size: 44px; line-height: 1; font-weight: 900; color: #d71a2a; letter-spacing: 1px; }
.sl-divider { width: 3px; height: 96px; background: #d71a2a; border-radius: 2px; }
.sl-title {
  font-size: 72px; font-weight: 900; font-style: italic; line-height: 1;
  color: #d71a2a; white-space: nowrap; text-shadow: 0 4px 10px rgba(215, 26, 42, .18);
}
.sl-subtitle { white-space: nowrap; font-size: 21px; font-style: italic; font-weight: 600; margin-top: 8px; }
.sl-subtitle b { color: #d71a2a; }

.sl-kpis { display: flex; gap: 16px; }
.sl-kpi, .sl-clock {
  display: flex; align-items: center; gap: 16px;
  height: 124px; padding: 0 22px; border-radius: 22px;
  background: linear-gradient(180deg, #fff 0%, #fde8eb 100%);
  box-shadow: 0 6px 18px rgba(215, 26, 42, .12);
}
.sl-kpi { min-width: 240px; }
.sl-kpi-label, .sl-up, .sl-kpi-value, .sl-clock-label, .sl-clock-sub { white-space: nowrap; }
.sl-kpi-icon { font-size: 40px; color: #d71a2a; font-weight: 900; width: 56px; text-align: center; }
.sl-kpi-label { font-size: 17px; font-weight: 800; letter-spacing: .5px; }
.sl-kpi-value { font-size: 44px; font-weight: 900; color: #d71a2a; line-height: 1.1; }
.sl-kpi-value small { font-size: 24px; color: #8b6c70; font-weight: 700; }
.sl-up { font-size: 16px; font-weight: 700; color: #16a34a; }
.sl-up.zero { color: #9b8a8c; }
.sl-clock { background: linear-gradient(135deg, #e3192b, #b5101f); color: #fff; min-width: 230px; }
.sl-clock-icon { font-size: 46px; }
.sl-clock-label { font-size: 18px; font-weight: 600; opacity: .9; }
.sl-clock-value { font-size: 44px; font-weight: 900; line-height: 1.1; font-variant-numeric: tabular-nums; }
.sl-clock-sub { font-size: 15px; opacity: .85; }

/* ---------- LAYOUT MÀN A ---------- */
.sl-main {
  flex: 1;
  display: grid;
  grid-template-columns: 1fr 540px;
  grid-template-rows: 1fr 290px;
  gap: 20px;
  padding: 14px 0 12px;
  min-height: 0;
}
.sl-card {
  background: #fff; border-radius: 24px;
  box-shadow: 0 8px 24px rgba(215, 26, 42, .10);
  overflow: hidden; min-height: 0;
  display: flex; flex-direction: column;
}
.sl-card-head {
  display: flex; align-items: center; gap: 18px;
  align-self: flex-start;
  padding: 14px 44px 14px 28px;
  background: linear-gradient(90deg, #c8101f, #ef2b3c);
  color: #fff; border-bottom-right-radius: 40px;
}
.sl-card-icon { font-size: 24px; letter-spacing: -4px; font-weight: 900; }
.sl-card-title { font-size: 30px; font-weight: 900; font-style: italic; }
.sl-card-sep { width: 2px; height: 30px; background: rgba(255, 255, 255, .6); }
.sl-card-note { font-size: 22px; font-weight: 600; }

/* Biểu đồ cột */
.sl-chart-card { grid-column: 1; grid-row: 1; }
.sl-bars {
  flex: 1; display: flex; gap: 18px; align-items: stretch;
  padding: 18px 28px 14px; min-height: 0;
}
.sl-bar-col { flex: 1; display: flex; flex-direction: column; min-width: 0; }
.sl-bar-area { flex: 1; display: flex; flex-direction: column; justify-content: flex-end; min-height: 0; }
.sl-bar-value { text-align: center; font-size: 26px; font-weight: 900; color: #c8101f; margin-bottom: 6px; position: relative; }
.sl-crown { position: absolute; left: 50%; top: -38px; transform: translateX(-50%); font-size: 32px; }
.sl-bar {
  border-radius: 10px 10px 0 0;
  background: linear-gradient(180deg, #f2394a 0%, #c8101f 100%);
  transition: height .8s ease;
  box-shadow: inset 0 -12px 18px rgba(0, 0, 0, .08);
}
.sl-bar.first { background: linear-gradient(180deg, #ff5a68 0%, #a80d1a 100%); }
.sl-bar-name {
  margin-top: 8px; text-align: center; font-size: 17px; font-weight: 800; line-height: 1.15;
  height: 40px; overflow: hidden;
  display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;
}
.sl-bar-orders { text-align: center; font-size: 15px; color: #8b6c70; font-weight: 600; }
.sl-empty { margin: auto; font-size: 28px; color: #9b8a8c; }

/* Ngôi sao từng team */
.sl-stars-card { grid-column: 1; grid-row: 2; background: linear-gradient(180deg, #fde3e7, #fff); }
.sl-stars-head { font-size: 24px; font-weight: 900; padding: 14px 28px 8px; }
.sl-stars { flex: 1; display: grid; grid-template-columns: repeat(10, 1fr); gap: 12px; padding: 0 22px 16px; min-height: 0; }
.sl-star {
  background: #fff; border-radius: 16px; padding: 10px 8px;
  display: flex; flex-direction: column; align-items: center; min-width: 0;
  box-shadow: 0 4px 12px rgba(215, 26, 42, .08);
}
.sl-star-team {
  max-width: 100%; padding: 3px 12px; border-radius: 12px; background: #fbd3d8;
  font-size: 15px; font-weight: 800; color: #a80d1a;
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.sl-star-name { margin-top: 8px; font-size: 16px; font-weight: 700; max-width: 100%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.sl-star-value { font-size: 24px; font-weight: 900; color: #c8101f; line-height: 1.2; }

/* Avatar */
.sl-avatar {
  width: 52px; height: 52px; border-radius: 50%; flex-shrink: 0;
  background: linear-gradient(135deg, #f2394a, #b5101f) center / cover no-repeat;
  color: #fff; font-weight: 800; font-size: 19px;
  display: flex; align-items: center; justify-content: center;
  border: 3px solid #fff; box-shadow: 0 2px 8px rgba(0, 0, 0, .15);
  position: relative; overflow: hidden;
}
.sl-avatar img { position: absolute; inset: 0; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; background: #fff; }
.sl-avatar.lg { width: 76px; height: 76px; font-size: 26px; margin-top: 10px; }
.sl-small { font-size: 15px; color: #8b6c70; font-weight: 600; }

/* Cột phải */
.sl-rank-card { grid-column: 2; grid-row: 1; }
.sl-sales-card { grid-column: 2; grid-row: 2; }
.sl-side-head {
  display: flex; align-items: center; gap: 12px;
  padding: 14px 24px; font-size: 28px; font-weight: 900; font-style: italic;
  background: linear-gradient(90deg, #c8101f, #ef2b3c); color: #fff;
}
.sl-trophy { font-style: normal; font-size: 32px; }
.sl-side-note { margin-left: auto; font-size: 18px; font-weight: 600; font-style: normal; opacity: .9; }
.sl-rank-list { flex: 1; display: flex; flex-direction: column; justify-content: space-around; padding: 6px 24px 10px; }
.sl-rank-row { display: flex; align-items: center; gap: 16px; }
.sl-medal {
  width: 46px; height: 46px; border-radius: 50%; flex-shrink: 0;
  display: flex; align-items: center; justify-content: center;
  font-size: 22px; font-weight: 900; color: #6b5a5c; background: #f3eced; border: 2px solid #e2d6d8;
}
.sl-medal.m1 { background: radial-gradient(circle at 30% 30%, #ffe07a, #e0a400); color: #fff; border-color: #f5c400; }
.sl-medal.m2 { background: radial-gradient(circle at 30% 30%, #f2f2f2, #9ea4ad); color: #fff; border-color: #c5cad1; }
.sl-medal.m3 { background: radial-gradient(circle at 30% 30%, #ffc08a, #c76a2a); color: #fff; border-color: #e08b4a; }
.sl-rank-body { flex: 1; min-width: 0; }
.sl-rank-line { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; }
.sl-rank-name { font-size: 22px; font-weight: 800; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.sl-rank-value { font-size: 28px; font-weight: 900; color: #c8101f; white-space: nowrap; }
.sl-progress { height: 10px; border-radius: 6px; background: #fbe1e4; margin: 6px 0 4px; overflow: hidden; }
.sl-progress div { height: 100%; border-radius: 6px; background: linear-gradient(90deg, #f78a96, #e3192b); transition: width .8s ease; }
.sl-rank-meta { display: flex; justify-content: space-between; font-size: 15px; color: #8b6c70; font-weight: 600; }

.sl-sales-list { flex: 1; display: flex; flex-direction: column; justify-content: space-around; padding: 4px 24px 8px; }
.sl-sale-row { display: flex; align-items: center; gap: 14px; }
.sl-sale-row .sl-medal { width: 38px; height: 38px; font-size: 18px; }
.sl-sale-row .sl-avatar { width: 40px; height: 40px; font-size: 15px; border-width: 2px; }
.sl-sale-name { flex: 1; min-width: 0; display: flex; align-items: baseline; gap: 8px; white-space: nowrap; overflow: hidden; }
.sl-sale-name b { font-size: 20px; overflow: hidden; text-overflow: ellipsis; }
.sl-sale-name span { font-size: 15px; color: #8b6c70; overflow: hidden; text-overflow: ellipsis; }
.sl-sale-value { font-size: 24px; font-weight: 900; color: #c8101f; white-space: nowrap; }
.sl-sale-value span { font-size: 14px; color: #8b6c70; font-weight: 600; margin-left: 4px; }

/* ---------- MÀN B ---------- */
.sl-full { flex: 1; padding: 14px 0 12px; min-height: 0; display: flex; }
.sl-full-card { flex: 1; }
.sl-full-cols { flex: 1; display: grid; grid-template-columns: 1fr 1fr; gap: 40px; padding: 10px 32px 10px; min-height: 0; }
.sl-full-col { display: flex; flex-direction: column; }
.sl-full-row {
  display: grid; grid-template-columns: 52px 1fr 140px 70px 60px; align-items: center; gap: 12px;
  height: 39px; border-bottom: 1px solid #f6dfe2; font-size: 20px;
}
.sl-full-th { font-size: 16px; font-weight: 800; color: #8b6c70; height: 36px; }
.sl-full-rank {
  width: 34px; height: 34px; border-radius: 50%; background: #f3eced;
  display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 17px;
}
.sl-full-rank.top { background: #e3192b; color: #fff; }
.sl-full-name { position: relative; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; padding-bottom: 6px; }
.sl-full-bar { position: absolute; left: 0; bottom: 0; height: 4px; border-radius: 2px; background: linear-gradient(90deg, #f78a96, #e3192b); }
.sl-full-money { font-weight: 900; color: #c8101f; text-align: right; }

/* ---------- FOOTER ---------- */
.sl-footer {
  height: 58px; margin: 0 -32px; padding: 0 48px;
  display: flex; align-items: center; justify-content: space-between;
  background: linear-gradient(90deg, #b5101f, #ef2b3c 60%, #b5101f);
  color: #fff; font-size: 24px; font-weight: 700; font-style: italic;
}
.sl-dots i { display: inline-block; width: 12px; height: 12px; border-radius: 50%; background: rgba(255, 255, 255, .4); margin-left: 8px; }
.sl-dots i.on { background: #fff; }
</style>
