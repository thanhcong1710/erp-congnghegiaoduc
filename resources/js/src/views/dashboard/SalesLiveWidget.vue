<template>
  <!-- Bảng Sales Live nhúng Dashboard (mọi role) – responsive: desktop 2 cột, mobile xếp dọc -->
  <div class="slw">
    <div class="slw-head">
      <div class="slw-title">
        <span class="slw-live"><i></i>LIVE</span>
        <div>
          <div class="slw-name">SALES LIVE</div>
          <div class="slw-sub">{{ periodLabel }} · cập nhật {{ updatedAt }}</div>
        </div>
      </div>
      <div class="slw-tabs">
        <button v-for="p in periods" :key="p.value" :class="{ on: period === p.value }" @click="changePeriod(p.value)">{{ p.label }}</button>
      </div>
    </div>

    <div v-if="!board" class="slw-empty">Đang tải dữ liệu...</div>
    <template v-else>
      <!-- KPI -->
      <div class="slw-kpis">
        <div class="slw-kpi">
          <div class="slw-kpi-icon">₫</div>
          <div>
            <div class="slw-kpi-label">Tổng thực thu</div>
            <div class="slw-kpi-value">{{ money(summary.collected) }}</div>
          </div>
        </div>
        <div class="slw-kpi">
          <div class="slw-kpi-icon">🛒</div>
          <div>
            <div class="slw-kpi-label">Đơn phát sinh</div>
            <div class="slw-kpi-value">{{ num(summary.orders) }}</div>
            <div class="slw-kpi-note" :class="{ up: summary.today_orders }">▲ +{{ summary.today_orders || 0 }} hôm nay</div>
          </div>
        </div>
        <div class="slw-kpi">
          <div class="slw-kpi-icon">👥</div>
          <div>
            <div class="slw-kpi-label">Sale có phát sinh</div>
            <div class="slw-kpi-value">{{ summary.active_sales || 0 }}<small>/{{ summary.total_sales || 0 }}</small></div>
            <div class="slw-kpi-note">{{ summary.teams || 0 }} team</div>
          </div>
        </div>
      </div>

      <!-- ĐƠN MỚI NHẤT -->
      <div v-if="latest" :key="latest.id" class="slw-hero" :class="{ flash: flashId === latest.id }">
        <div class="slw-hero-badge">🎉</div>
        <div class="slw-hero-main">
          <div class="slw-hero-kicker">ĐƠN MỚI NHẤT · {{ timeAgo(latest.created_at) }}</div>
          <div class="slw-hero-text">
            Chúc mừng <b>{{ latest.name }}</b> – {{ latest.team_name }}
            đã {{ latest.is_upgrade ? 'nâng cấp' : 'đăng ký' }} thành công
          </div>
          <div class="slw-hero-deal">
            <span class="slw-hero-money">{{ money(latest.amount) }}</span>
            <span class="slw-hero-pkg">{{ latest.package || 'Gói học' }}</span>
          </div>
        </div>
      </div>

      <div class="slw-grid">
        <!-- XẾP HẠNG TEAM -->
        <section class="slw-card">
          <div class="slw-card-head">🏆 Thực thu theo team <span>{{ teams.length }} team</span></div>
          <div class="slw-list">
            <div v-for="(t, i) in teams" :key="'t' + t.team_id" class="slw-row">
              <div class="slw-rank" :class="'m' + (i + 1)">{{ i + 1 }}</div>
              <div class="slw-info">
                <div class="slw-row-top">
                  <span class="slw-row-name">{{ t.team_name }}</span>
                  <span class="slw-row-money">{{ money(t.collected) }}</span>
                </div>
                <div class="slw-bar"><i :style="{ width: pct(t.collected, maxTeam) }"></i></div>
                <div class="slw-row-meta">{{ t.orders }} đơn · {{ t.members }} sale</div>
              </div>
            </div>
            <div v-if="!teams.length" class="slw-empty">Chưa có phát sinh trong kỳ</div>
          </div>
        </section>

        <!-- TOP SALES -->
        <section class="slw-card">
          <div class="slw-card-head">⭐ Top sales toàn công ty <span>{{ sales.length }} sale</span></div>
          <div class="slw-list">
            <div v-for="(s, i) in sales" :key="'s' + s.ec_id" class="slw-row" :class="{ me: s.ec_id === myId }">
              <div class="slw-rank" :class="'m' + (i + 1)">{{ i + 1 }}</div>
              <div class="slw-avatar">{{ initials(s.name) }}<img v-if="s.avatar_url" :src="s.avatar_url" @error="hideImg"></div>
              <div class="slw-info">
                <div class="slw-row-top">
                  <span class="slw-row-name">{{ s.name }} <small>({{ s.team_name }})</small></span>
                  <span class="slw-row-money">{{ money(s.collected) }}</span>
                </div>
                <div class="slw-bar"><i :style="{ width: pct(s.collected, maxSale) }"></i></div>
                <div class="slw-row-meta">{{ s.orders }} đơn</div>
              </div>
            </div>
            <div v-if="!sales.length" class="slw-empty">Chưa có phát sinh</div>
          </div>
        </section>
      </div>

      <!-- CÁC ĐƠN GẦN ĐÂY -->
      <section v-if="olderFeed.length" class="slw-card slw-feed">
        <div class="slw-card-head">🔔 Đơn gần đây</div>
        <div v-for="f in olderFeed" :key="'f' + f.id" class="slw-feed-row">
          <span class="slw-feed-who"><b>{{ f.name }}</b> – {{ f.team_name }}</span>
          <span class="slw-feed-time">{{ timeAgo(f.created_at) }}</span>
          <span class="slw-feed-amt">{{ money(f.amount) }}</span>
        </div>
      </section>
    </template>
  </div>
</template>

<script>
import axios from '../../http/axios.js'

const REFRESH_MS = 30000
const FLASH_MS = 8000

export default {
  name: 'SalesLiveWidget',
  data () {
    return {
      board: null,
      period: 'month',
      periods: [
        { value: 'day', label: 'Hôm nay' },
        { value: 'week', label: 'Tuần' },
        { value: 'month', label: 'Tháng' }
      ],
      now: new Date(),
      flashId: null,
      timers: []
    }
  },
  computed: {
    summary () { return this.board.summary || {} },
    teams () { return this.board.teams || [] },
    sales () { return this.board.sales || [] },
    feed () { return (this.board && this.board.feed) || [] },
    latest () { return this.feed[0] || null },
    olderFeed () { return this.feed.slice(1, 6) },
    maxTeam () { return Math.max(1, ...this.teams.map(t => t.collected)) },
    maxSale () { return Math.max(1, ...this.sales.map(s => s.collected)) },
    periodLabel () { return this.board ? this.board.period_label : '' },
    updatedAt () { return this.board ? this.board.updated_at.slice(11, 16) : '--:--' },
    myId () { return Number((this.$store.state.AppActiveUser || {}).uid) || 0 }
  },
  mounted () {
    this.load()
    this.timers.push(setInterval(this.load, REFRESH_MS))
    this.timers.push(setInterval(() => { this.now = new Date() }, 30000))
  },
  beforeDestroy () {
    this.timers.forEach(clearInterval)
  },
  methods: {
    load () {
      axios.g('/api/dashboard/sales-live', { period: this.period }).then(res => {
        if (!res || !res.data || res.data.status !== 1) return
        this.markNewOrder(res.data.data.feed)
        this.board = res.data.data
      })
    },
    changePeriod (p) {
      if (p === this.period) return
      this.period = p
      this.load()
    },
    // Có đơn mới so với lần tải trước → nháy hiệu ứng chúc mừng
    markNewOrder (feed) {
      const newest = feed && feed[0]
      if (this.latest && newest && newest.id !== this.latest.id) {
        this.flashId = newest.id
        setTimeout(() => { this.flashId = null }, FLASH_MS)
      }
    },
    // 28.700.000 → "28,7tr"
    money (v) {
      const tr = (v || 0) / 1e6
      return tr.toLocaleString('vi-VN', { maximumFractionDigits: tr >= 100 ? 0 : 1 }) + 'tr'
    },
    num (v) { return (v || 0).toLocaleString('vi-VN') },
    pct (v, max) { return Math.round((v || 0) * 100 / max) + '%' },
    timeAgo (dt) {
      const t = new Date(String(dt).replace(' ', 'T'))
      const min = Math.floor((this.now - t) / 60000)
      if (min < 1) return 'vừa xong'
      if (min < 60) return `${min} phút trước`
      if (min < 24 * 60) return `${Math.floor(min / 60)} giờ trước`
      const pad = n => String(n).padStart(2, '0')
      return `${pad(t.getDate())}/${pad(t.getMonth() + 1)} ${pad(t.getHours())}:${pad(t.getMinutes())}`
    },
    initials (name) {
      const parts = String(name || '').replace(/meca/i, '').trim().split(/\s+/)
      return parts.slice(-2).map(p => p[0] || '').join('').toUpperCase()
    },
    // Ảnh lỗi thì ẩn để hiện chữ viết tắt bên dưới
    hideImg (e) { e.target.style.display = 'none' }
  }
}
</script>

<style scoped>
.slw { margin-bottom: 2rem; color: #2b1a1d; }
.slw-empty { padding: 24px; text-align: center; color: #9b8a8c; }

/* Header */
.slw-head {
  display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;
  padding: 14px 20px; border-radius: 14px; margin-bottom: 14px; color: #fff;
  background: linear-gradient(90deg, #b5101f, #ef2b3c 70%, #ff6b5a);
  box-shadow: 0 6px 18px rgba(200, 16, 31, .25);
}
.slw-title { display: flex; align-items: center; gap: 14px; min-width: 0; }
.slw-name { font-size: 22px; font-weight: 900; font-style: italic; line-height: 1.1; }
.slw-sub { font-size: 13px; opacity: .9; }
.slw-live {
  display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 20px;
  font-size: 12px; font-weight: 800; background: rgba(255, 255, 255, .2);
}
.slw-live i { width: 8px; height: 8px; border-radius: 50%; background: #7dff9b; animation: slw-pulse 1.6s infinite; }
@keyframes slw-pulse { 0% { box-shadow: 0 0 0 0 rgba(125, 255, 155, .8); } 100% { box-shadow: 0 0 0 8px rgba(125, 255, 155, 0); } }
.slw-tabs { display: flex; background: rgba(255, 255, 255, .18); border-radius: 10px; padding: 3px; }
.slw-tabs button {
  border: 0; background: transparent; color: #fff; cursor: pointer;
  padding: 6px 14px; border-radius: 8px; font-size: 13px; font-weight: 700;
}
.slw-tabs button.on { background: #fff; color: #c8101f; }

/* KPI */
.slw-kpis { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-bottom: 14px; }
.slw-kpi {
  display: flex; align-items: center; gap: 14px; padding: 16px 18px; border-radius: 14px;
  background: linear-gradient(180deg, #fff 0%, #fdf0f2 100%); box-shadow: 0 4px 14px rgba(215, 26, 42, .1);
}
.slw-kpi-icon {
  width: 46px; height: 46px; border-radius: 12px; flex-shrink: 0;
  display: flex; align-items: center; justify-content: center;
  font-size: 22px; font-weight: 900; color: #d71a2a; background: #fde0e4;
}
.slw-kpi-label { font-size: 12px; font-weight: 800; text-transform: uppercase; color: #5c4044; }
.slw-kpi-value { font-size: 28px; font-weight: 900; color: #d71a2a; line-height: 1.15; white-space: nowrap; }
.slw-kpi-value small { font-size: 16px; color: #8b6c70; }
.slw-kpi-note { font-size: 12px; font-weight: 700; color: #9b8a8c; }
.slw-kpi-note.up { color: #16a34a; }

/* Đơn mới nhất */
.slw-hero {
  display: flex; align-items: center; gap: 16px; padding: 16px 20px; margin-bottom: 14px;
  border-radius: 14px; color: #fff;
  background: linear-gradient(120deg, #c8101f 0%, #ef2b3c 70%, #ff6b5a 100%);
  animation: slw-in .6s ease;
}
.slw-hero.flash { animation: slw-in .6s ease, slw-glow 1.2s ease-in-out 1s 5; }
@keyframes slw-in { from { opacity: 0; transform: translateY(-8px); } to { opacity: 1; transform: none; } }
@keyframes slw-glow { 50% { filter: brightness(1.25); } }
.slw-hero-badge {
  width: 64px; height: 64px; border-radius: 50%; flex-shrink: 0; font-size: 32px;
  display: flex; align-items: center; justify-content: center;
  background: rgba(255, 255, 255, .18); border: 2px solid rgba(255, 255, 255, .5);
}
.slw-hero-main { min-width: 0; }
.slw-hero-kicker { font-size: 12px; font-weight: 800; letter-spacing: 1px; opacity: .85; }
.slw-hero-text { font-size: 17px; line-height: 1.3; margin-top: 2px; }
.slw-hero-deal { display: flex; align-items: center; flex-wrap: wrap; gap: 6px 12px; margin-top: 8px; }
.slw-hero-money { padding: 2px 12px; border-radius: 10px; background: #fff; color: #c8101f; font-size: 20px; font-weight: 900; }
.slw-hero-pkg { font-size: 13px; font-weight: 600; opacity: .95; }

/* Bảng xếp hạng */
.slw-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px; }
.slw-card { background: #fff; border-radius: 14px; box-shadow: 0 4px 14px rgba(215, 26, 42, .08); overflow: hidden; min-width: 0; }
.slw-card-head {
  display: flex; align-items: center; gap: 8px; padding: 12px 16px;
  font-size: 15px; font-weight: 800; color: #c8101f; border-bottom: 1px solid #f8e4e7;
}
.slw-card-head span {
  margin-left: auto; padding: 2px 10px; border-radius: 10px;
  font-size: 12px; font-weight: 700; color: #a80d1a; background: #fde0e4;
}
.slw-list { max-height: 520px; overflow-y: auto; padding: 4px 10px 8px; }
.slw-row { display: flex; align-items: center; gap: 10px; padding: 8px 6px; border-bottom: 1px solid #fbeef0; border-radius: 10px; }
.slw-row:last-child { border-bottom: none; }
.slw-row.me { background: #fff6d6; }
.slw-rank {
  width: 28px; height: 28px; border-radius: 50%; flex-shrink: 0;
  display: flex; align-items: center; justify-content: center;
  font-size: 13px; font-weight: 900; color: #6b5a5c; background: #f3eced;
}
.slw-rank.m1 { background: radial-gradient(circle at 30% 30%, #ffe07a, #e0a400); color: #fff; }
.slw-rank.m2 { background: radial-gradient(circle at 30% 30%, #f2f2f2, #9ea4ad); color: #fff; }
.slw-rank.m3 { background: radial-gradient(circle at 30% 30%, #ffc08a, #c76a2a); color: #fff; }
.slw-avatar {
  position: relative; overflow: hidden; flex-shrink: 0;
  width: 34px; height: 34px; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 12px; font-weight: 800; color: #fff; background: linear-gradient(135deg, #f2394a, #b5101f);
}
.slw-avatar img { position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; background: #fff; }
.slw-info { flex: 1; min-width: 0; }
.slw-row-top { display: flex; align-items: baseline; gap: 8px; }
.slw-row-name { flex: 1; min-width: 0; font-size: 14px; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.slw-row-name small { font-weight: 500; color: #8b6c70; }
.slw-row-money { font-size: 15px; font-weight: 900; color: #c8101f; white-space: nowrap; }
.slw-bar { height: 5px; border-radius: 3px; background: #fbe6e9; margin-top: 4px; overflow: hidden; }
.slw-bar i { display: block; height: 100%; border-radius: 3px; background: linear-gradient(90deg, #f78a96, #e3192b); transition: width .8s ease; }
.slw-row-meta { font-size: 12px; color: #8b6c70; margin-top: 2px; }

/* Đơn gần đây */
.slw-feed-row {
  display: grid; grid-template-columns: 1fr auto auto; gap: 12px; align-items: center;
  padding: 10px 16px; border-bottom: 1px dashed #f3d2d7; font-size: 14px;
}
.slw-feed-row:last-child { border-bottom: none; }
.slw-feed-who { min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #5c4044; }
.slw-feed-time { font-size: 12px; color: #8b6c70; white-space: nowrap; }
.slw-feed-amt { font-weight: 900; color: #c8101f; white-space: nowrap; }

/* ---------- Tablet ---------- */
@media (max-width: 991px) {
  .slw-grid { grid-template-columns: 1fr; }
  .slw-list { max-height: 420px; }
}
/* ---------- Mobile ---------- */
@media (max-width: 576px) {
  .slw-head { padding: 12px 14px; }
  .slw-tabs { width: 100%; }
  .slw-tabs button { flex: 1; }
  .slw-kpis { grid-template-columns: 1fr 1fr; gap: 10px; }
  .slw-kpi { padding: 12px; gap: 10px; }
  .slw-kpi:first-child { grid-column: 1 / -1; }
  .slw-kpi-icon { width: 38px; height: 38px; font-size: 18px; }
  .slw-kpi-value { font-size: 22px; }
  .slw-hero { padding: 14px; gap: 12px; align-items: flex-start; }
  .slw-hero-badge { width: 44px; height: 44px; font-size: 22px; }
  .slw-hero-text { font-size: 15px; }
  .slw-hero-money { font-size: 17px; }
  .slw-list { max-height: 360px; }
  .slw-feed-row { grid-template-columns: 1fr auto; gap: 2px 10px; }
  .slw-feed-time { grid-row: 2; }
}
</style>
