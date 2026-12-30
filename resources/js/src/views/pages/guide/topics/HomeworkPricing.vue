<template>
  <!-- Bảng giá AI chấm bài – mức dùng thực tế chỉ có khi đã đăng nhập -->
  <div class="pricing">
    <p class="lead">Giá mỗi gói <b>đã gồm phí lưu trữ video</b> – trung tâm chỉ trả đúng một con số mỗi tháng (cộng lượt vượt nếu có). {{ price.pricing.vat_note }}</p>

    <!-- Các gói -->
    <div class="packages">
      <div v-for="p in price.pricing.packages" :key="p.code" :class="['pkg', { rec: p.recommended, active: p.code === price.active_code }]">
        <div v-if="p.code === price.active_code" class="pkg-badge active">Đang dùng</div>
        <div v-else-if="p.recommended" class="pkg-badge">Đề xuất</div>
        <div class="pkg-name">{{ p.name }}</div>
        <div class="pkg-price">{{ money(p.total_vnd) }}<small>/tháng</small></div>
        <div class="pkg-total">Đã gồm lưu trữ</div>
        <div v-if="p.free" class="pkg-free">🎁 Tặng {{ num(p.text) }} lượt TEXT + {{ num(p.video) }} lượt VIDEO mỗi tháng</div>
        <ul>
          <li>💾 Lưu trữ video bài nộp {{ storageTb }} TB</li>
          <li>📝 <b>{{ num(p.text) }}</b> lượt TEXT (Writing){{ p.free ? ' miễn phí' : '' }}</li>
          <li>🎬 <b>{{ num(p.video) }}</b> lượt VIDEO (Speaking){{ p.free ? ' miễn phí' : '' }}</li>
          <li v-if="!p.free">💸 Phần AI rẻ hơn <b>{{ saving(p) }}%</b> so với tính lẻ</li>
          <li v-if="extraSaving(p)" class="pkg-extra">📉 Mỗi lượt rẻ hơn thêm <b>{{ extraSaving(p).pct }}%</b> so với gói {{ extraSaving(p).name }}</li>
        </ul>
        <div class="pkg-fit">{{ p.fit }}</div>
      </div>
    </div>
    <p class="muted">Vượt lượt của gói: {{ money(price.over.text) }}/lượt TEXT · {{ money(price.over.video) }}/lượt VIDEO.</p>

    <!-- So sánh các gói -->
    <h4 class="sub-title">So sánh các gói</h4>
    <div class="cmp-wrap">
      <table class="cmp">
        <thead>
          <tr><th>Gói</th><th class="r">Lượt TEXT / VIDEO</th><th class="r">Giá trọn gói</th><th class="r">Phần AI</th><th class="r">Nếu tính lẻ</th><th class="r">Tiết kiệm</th></tr>
        </thead>
        <tbody>
          <tr v-for="p in price.pricing.packages" :key="p.code">
            <td class="nw"><b>{{ p.name }}</b></td>
            <td class="r nw">{{ num(p.text) }} / {{ num(p.video) }}</td>
            <td class="r nw">{{ money(p.total_vnd) }}</td>
            <td class="r nw">{{ p.free ? 'Tặng' : money(p.total_vnd - price.pricing.storage_vnd) }}</td>
            <td class="r nw">{{ money(retail(p)) }}</td>
            <td class="r nw">
              <span v-if="p.free" class="tag free">Miễn phí</span>
              <template v-else>
                <span class="tag">−{{ saving(p) }}%</span>
                <span v-if="extraSaving(p)" class="tag extra">thêm −{{ extraSaving(p).pct }}% so với {{ extraSaving(p).name }}</span>
              </template>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <ul class="rules">
      <li>Giá trọn gói = <b>{{ money(price.pricing.storage_vnd) }}</b> lưu trữ video + phần AI. "Nếu tính lẻ" = số lượt × đơn giá vượt ({{ money(price.over.text) }}/TEXT, {{ money(price.over.video) }}/VIDEO).</li>
      <li v-if="topExtra"><b>Gói càng lớn, mỗi lượt càng rẻ:</b> gói {{ topExtra.pkg }} rẻ hơn thêm khoảng <b>{{ topExtra.pct }}%</b> mỗi lượt so với gói {{ topExtra.name }}.</li>
      <li><b>Chọn gói:</b> mới dùng thử → Cơ bản; giáo viên chấm AI phần lớn bài → Tiêu chuẩn; dùng AI cho mọi bài, trung tâm đông học viên → Nâng cao.<span v-if="price.usage"> Xem mục "Mức dùng thực tế" bên dưới để biết gói nào rẻ nhất với số lượt đã dùng.</span></li>
    </ul>

    <!-- Mức dùng thực tế -->
    <template v-if="price.usage">
    <h4 class="sub-title">Mức dùng thực tế</h4>
    <div class="usage">
      <div v-for="u in price.usage" :key="u.month" class="usage-card">
        <div class="u-month">Tháng {{ u.month.split('-').reverse().join('/') }} · gói {{ u.active.name }}</div>
        <div v-for="k in ['text', 'video']" :key="k" class="u-bar">
          <span class="u-lbl">{{ k === 'text' ? 'TEXT' : 'VIDEO' }}</span>
          <div class="bar"><div :class="['fill', { warn: ratio(u.active, k) >= 0.8 }]" :style="{ width: Math.min(100, ratio(u.active, k) * 100) + '%' }"></div></div>
          <span class="u-val">{{ num(u.active.used[k]) }}/{{ num(u.active.included[k]) }}</span>
        </div>
        <div class="u-total">Thành tiền: <b>{{ money(u.active.total_vnd) }}</b>
          <span v-if="u.active.over.vnd"> (gồm vượt {{ money(u.active.over.vnd) }})</span></div>
        <div v-if="u.best.code !== u.active.code" class="u-best">💡 Với mức dùng này, gói <b>{{ u.best.name }}</b> rẻ hơn: {{ money(u.best.total_vnd) }}</div>
      </div>
    </div>
    </template>

    <!-- Lưu trữ -->
    <h4 class="sub-title">Lưu trữ video bài nộp (đã gồm trong mọi gói)</h4>
    <table class="spec">
      <tr><td>Dung lượng</td><td><b>{{ storageTb }} TB</b> – khoảng {{ num(storageVideos) }} video (trung bình {{ price.pricing.storage.avg_video_mb }} MB/video)</td></tr>
      <tr><td>Băng thông xem lại</td><td><b>Không giới hạn</b> – giáo viên chấm, học viên xem lại bao nhiêu lần cũng không tính thêm phí</td></tr>
      <tr><td>Dung lượng 1 lần nộp</td><td>Tối đa <b>{{ price.upload.max_mb }} MB</b> (video điện thoại 5–10 phút)</td></tr>
      <tr><td>Định dạng</td><td>Video MP4, MOV, WEBM · ghi âm M4A, MP3, WAV</td></tr>
      <tr><td>Giới hạn nộp</td><td>{{ price.upload.per_day }} lần/học viên/ngày (chống spam)</td></tr>
      <tr><td>Thời gian lưu</td><td>Ít nhất <b>{{ price.pricing.storage.retention_months }} tháng</b> sau khi khoá học kết thúc</td></tr>
      <tr><td>An toàn</td><td>Cloudflare R2, dữ liệu lưu nhiều bản sao; link xem video chỉ có hiệu lực ngắn, chỉ giáo viên và học viên có link mới mở được</td></tr>
      <tr v-if="price.storage_now"><td>Hiện tại</td><td>{{ num(price.storage_now.files) }} bài có file (~{{ price.storage_now.used_gb }} GB); dự kiến thêm ~{{ price.storage_now.per_month_gb }} GB/tháng → đủ chỗ khoảng <b>{{ price.storage_now.months_left }} tháng</b></td></tr>
    </table>

    <!-- Cách tính lượt -->
    <h4 class="sub-title">Cách tính lượt AI</h4>
    <ul class="rules">
      <li><b>1 lượt TEXT</b> = toàn bộ bài Writing của 1 học viên trong 1 buổi (mọi câu nhỏ: tả tranh, email, essay), dù chấm cả bài hay từng câu.</li>
      <li><b>1 lượt VIDEO</b> = 1 bài Speaking dài tối đa {{ price.video_minutes_per_unit }} phút; mỗi {{ price.video_minutes_per_unit }} phút tiếp theo tính thêm 1 lượt.</li>
      <li><b>Không tính lượt:</b> chấm lại bài chưa đổi nội dung, nâng band, lần AI bị lỗi.</li>
      <li>Học viên sửa bài và nộp lại (nội dung khác) thì lần chấm sau tính 1 lượt mới.</li>
    </ul>
  </div>
</template>

<script>
export default {
  props: { price: { type: Object, required: true } },
  computed: {
    storageTb() {
      return Math.round(this.price.pricing.storage.capacity_gb / 1024 * 10) / 10
    },
    topExtra() {
      const pk = this.price.pricing.packages
      const top = pk[pk.length - 1]
      const e = top ? this.extraSaving(top) : null
      return e ? { ...e, pkg: top.name } : null
    },
    storageVideos() {
      return Math.floor(this.price.pricing.storage.capacity_gb * 1024 / this.price.pricing.storage.avg_video_mb / 1000) * 1000
    }
  },
  methods: {
    money(v) {
      return Number(v || 0).toLocaleString('vi-VN') + ' đ'
    },
    num(v) {
      return Number(v || 0).toLocaleString('vi-VN')
    },
    // Phần AI của gói (giá trọn gói − lưu trữ) rẻ hơn bao nhiêu % so với mua lẻ cùng số lượt
    saving(p) {
      const retail = p.text * this.price.over.text + p.video * this.price.over.video
      const ai = p.total_vnd - this.price.pricing.storage_vnd
      return retail ? Math.round((1 - ai / retail) * 100) : 0
    },
    retail(p) {
      return p.text * this.price.over.text + p.video * this.price.over.video
    },
    // Gói trả phí lớn hơn rẻ hơn thêm bao nhiêu % mỗi lượt so với gói trả phí liền trước (so tỉ lệ phần AI / giá lẻ)
    extraSaving(p) {
      const paid = this.price.pricing.packages.filter(x => !x.free)
      const i = paid.findIndex(x => x.code === p.code)
      if (i < 1) return null
      const rate = x => {
        const retail = x.text * this.price.over.text + x.video * this.price.over.video
        return retail ? (x.total_vnd - this.price.pricing.storage_vnd) / retail : 0
      }
      const prev = paid[i - 1]
      const pct = rate(prev) ? Math.round((1 - rate(p) / rate(prev)) * 100) : 0
      return pct > 0 ? { pct, name: prev.name } : null
    },
    ratio(bill, k) {
      return bill.included[k] ? bill.used[k] / bill.included[k] : 0
    }
  }
}
</script>

<style scoped>
.pricing { font-size: 15px; }
.lead { color: #5a5a72; line-height: 1.6; margin: 0 0 16px; }
.muted { color: #8a8aa0; font-size: 13px; margin: 10px 0 0; }
.usage { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 12px; margin-bottom: 18px; }
.usage-card { background: #f5f8fc; border: 1px solid #dbe5f1; border-radius: 12px; padding: 12px 14px; }
.u-month { font-size: 13px; color: #8a8aa0; }
.u-best { margin-top: 4px; color: #1e4a7b; }
.packages { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 14px; }
.pkg { position: relative; border: 1px solid #ececf3; border-radius: 16px; padding: 18px; background: #fff; }
.pkg.rec { border: 2px solid #1e4a7b; box-shadow: 0 8px 24px rgba(30, 74, 123, .14); }
.pkg-badge { position: absolute; top: -11px; right: 16px; background: #1e4a7b; color: #fff; font-size: 13px; font-weight: 700; border-radius: 20px; padding: 2px 12px; }
.pkg-name { font-size: 17px; font-weight: 700; color: #2b2b3c; }
.pkg-price { margin-top: 6px; font-size: 24px; font-weight: 800; color: #1e4a7b; }
.pkg-price small { font-size: 13px; font-weight: 500; color: #8a8aa0; margin-left: 2px; }
.pkg-total { font-size: 13px; color: #6b6b80; margin-top: 2px; }
.pkg ul { list-style: none; margin: 12px 0; padding: 0; line-height: 1.9; }
.pkg-fit { font-size: 13px; color: #6b6b80; background: #fafafc; border-radius: 8px; padding: 6px 10px; }
.pkg-extra { color: #1e8a4c; }
.cmp-wrap { overflow-x: auto; }
.cmp { width: 100%; border-collapse: collapse; font-size: 14px; }
.cmp th, .cmp td { padding: 8px 10px; border-bottom: 1px solid #ececf3; text-align: left; }
.cmp th { background: #f5f8fc; color: #1e4a7b; font-weight: 700; white-space: nowrap; }
.cmp .r { text-align: right; }
.cmp .nw { white-space: nowrap !important; }
.tag { display: inline-block; white-space: nowrap !important; font-size: 13px; font-weight: 600; padding: 2px 8px; border-radius: 10px; background: #e6eef8; color: #1e4a7b; margin-left: 4px; }
.tag.extra { background: #e3f6ea; color: #1e8a4c; }
.tag.free { background: #fff4e0; color: #9a5b00; }
.sub-title { font-size: 16px; font-weight: 700; color: #2b2b3c; margin: 24px 0 10px; }
.pkg.active { border: 2px solid #1f9d57; }
.pkg-badge.active { background: #1f9d57; }
.pkg-free { margin-top: 10px; background: #fff4e0; color: #9a5b00; border-radius: 8px; padding: 6px 10px; font-size: 13px; font-weight: 600; }
.u-bar { display: flex; align-items: center; gap: 8px; margin-top: 6px; }
.u-lbl { width: 46px; font-size: 13px; color: #6b6b80; }
.u-val { width: 80px; text-align: right; font-size: 13px; color: #3a3a4a; }
.bar { flex: 1; height: 8px; background: #e6eef8; border-radius: 8px; overflow: hidden; }
.fill { height: 100%; background: #1e4a7b; border-radius: 8px; }
.fill.warn { background: #e8890c; }
.u-total { margin-top: 8px; color: #2b2b3c; }
.spec { width: 100%; border-collapse: collapse; }
.spec td { padding: 9px 12px; border-bottom: 1px solid #f0f0f6; vertical-align: top; line-height: 1.6; }
.spec td:first-child { width: 190px; color: #6b6b80; font-weight: 600; }
.rules { margin: 0; padding-left: 20px; line-height: 1.8; color: #4a4a5e; }
</style>
