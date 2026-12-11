<template>
  <div id="page-hw-guide" class="gd mt-5">
    <!-- Đầu trang -->
    <div class="hero">
      <div class="hero-icon">📘</div>
      <div class="min-w-0">
        <h2>Hướng dẫn sử dụng Bài tập về nhà</h2>
        <p>Giao bài TOEIC Speaking & Writing qua link riêng cho từng học viên, chấm trên điện thoại với AI gợi ý, học viên xem lại nhận xét mọi buổi.</p>
      </div>
    </div>

    <!-- Tab -->
    <div class="tabs">
      <button v-for="t in visibleTabs" :key="t.key" :class="['tab', { active: tab === t.key }]" @click="setTab(t.key)">
        <span>{{ t.icon }}</span> {{ t.text }}
      </button>
    </div>

    <!-- TỔNG QUAN -->
    <section v-if="tab === 'overview'" class="panel">
      <h3>Quy trình một buổi bài tập</h3>
      <p class="lead">Chỉ bước 1 và bước 4 cần giáo viên thao tác; hệ thống tự mở bài buổi N theo lịch học của lớp.</p>
      <div class="flow">
        <div v-for="(s, i) in flow" :key="i" class="flow-step">
          <div class="flow-no" :style="{ background: s.color }">{{ i + 1 }}</div>
          <div class="flow-who">{{ s.who }}</div>
          <div class="flow-text">{{ s.text }}</div>
        </div>
      </div>
      <div class="grid2 mt-6">
        <div class="note-card">
          <b>🎤 TOEIC Speaking</b>
          <p>Học viên xem video TEST ngay trên trang, quay video trả lời bằng điện thoại và nộp (tối đa 200 MB). Video SAMPLE chỉ mở sau khi đã xem TEST.</p>
        </div>
        <div class="note-card">
          <b>✍️ TOEIC Writing</b>
          <p>Đề hiện từng câu trên trang: tả tranh có ảnh và từ khoá, email có khung From/To/Subject, essay có đếm từ. Bài đang làm tự lưu trên máy.</p>
        </div>
      </div>
    </section>

    <!-- GIÁO VIÊN -->
    <section v-if="tab === 'teacher'" class="panel">
      <h3>Dành cho giáo viên</h3>
      <p class="lead">Vào menu <b>Bài tập về nhà → Bài tập theo lớp</b>. Giáo viên chỉ thấy lớp mình dạy; quản lý thấy mọi lớp theo chi nhánh.</p>
      <div v-for="s in teacherSteps" :key="s.title" class="step">
        <div class="step-head"><span class="step-no">{{ s.no }}</span>{{ s.title }}</div>
        <ul><li v-for="(p, i) in s.points" :key="i" v-html="p"></li></ul>
        <figure v-if="s.img">
          <img :src="img(s.img)" :alt="s.title" @click="zoom = img(s.img)" />
          <figcaption>{{ s.caption }}</figcaption>
        </figure>
      </div>
    </section>

    <!-- HỌC VIÊN -->
    <section v-if="tab === 'student'" class="panel">
      <h3>Dành cho học viên</h3>
      <p class="lead">Học viên chỉ cần mở link giáo viên gửi qua Zalo – không cần tài khoản, không cài ứng dụng. Có thể gửi phần này cho học viên đọc.</p>
      <div class="grid2">
        <div>
          <div v-for="s in studentSteps" :key="s.title" class="step compact">
            <div class="step-head"><span class="step-no">{{ s.no }}</span>{{ s.title }}</div>
            <p v-html="s.text"></p>
          </div>
        </div>
        <figure class="phone">
          <img :src="img('06-hoc-vien-xem-nhan-xet.jpg')" alt="Học viên xem nhận xét" @click="zoom = img('06-hoc-vien-xem-nhan-xet.jpg')" />
          <figcaption>Học viên xem điểm và nhận xét của giáo viên ngay trên link.</figcaption>
        </figure>
      </div>
      <figure>
        <img :src="img('05-trang-hoc-vien.jpg')" alt="Trang học viên" @click="zoom = img('05-trang-hoc-vien.jpg')" />
        <figcaption>Trang học viên trên điện thoại: tổng quan (trái), bài Speaking với video TEST (giữa), bài Writing làm từng câu (phải). Dữ liệu minh hoạ.</figcaption>
      </figure>
    </section>

    <!-- CHẤM BÀI & AI -->
    <section v-if="tab === 'grading'" class="panel">
      <h3>Chấm bài trên điện thoại với AI gợi ý</h3>
      <p class="lead">Trang chấm không dùng popup, cuộn dọc trên điện thoại; nút ‹ › chuyển bài, nút <b>Bài chờ chấm tiếp theo</b> giúp chấm liền mạch cả lớp.</p>
      <div class="grid2">
        <div>
          <div v-for="s in gradingSteps" :key="s.title" class="step compact">
            <div class="step-head"><span class="step-no">{{ s.no }}</span>{{ s.title }}</div>
            <p v-html="s.text"></p>
          </div>
        </div>
        <div class="ai-legend">
          <b>Đọc gợi ý của AI</b>
          <div class="lg-row"><span class="chip-demo ok">✓ từ khoá</span> các kiểm tra đạt / <span class="chip-demo bad">✗ đúng tranh</span> chưa đạt</div>
          <div class="lg-row"><span class="chip-demo sent">Câu 4</span> lỗi ở câu văn thứ 4 của bài</div>
          <div class="lg-row"><span class="chip-demo gram">Ngữ pháp</span><span class="chip-demo vocab">Từ vựng</span><span class="chip-demo idea">Nội dung</span> loại lỗi</div>
          <div class="lg-row"><span class="chip-demo rule">AI chấm 4 → hạ điểm</span> hệ thống tự hạ điểm khi AI chấm cao hơn lỗi tìm thấy</div>
          <div class="lg-row"><span class="chip-demo">👍 👎</span> đánh giá gợi ý đúng/sai để cải tiến AI</div>
          <p class="muted">Thang điểm ETS: tả tranh 0–3, email 0–4, essay 0–5. Điểm học viên nhận luôn do giáo viên chốt.</p>
        </div>
      </div>
      <figure>
        <img :src="img('04-cham-bai-dien-thoai.jpg')" alt="Trang chấm bài" @click="zoom = img('04-cham-bai-dien-thoai.jpg')" />
        <figcaption>Trang chấm Writing trên điện thoại: nút AI (trái), câu tả tranh bị hạ điểm vì lỗi chia động từ (giữa), essay với lỗi theo từng câu văn (phải). Bài làm minh hoạ.</figcaption>
      </figure>
      <div class="tip">💡 AI bắt tốt lỗi ngữ pháp, từ vựng và câu tả tranh; góp ý về bố cục, mạch ý vẫn cần giáo viên bổ sung.</div>
    </section>

    <!-- QUẢN LÝ -->
    <section v-if="tab === 'admin'" class="panel">
      <h3>Dành cho quản lý</h3>
      <div class="step">
        <div class="step-head"><span class="step-no">1</span>Giáo trình và mô tả tranh</div>
        <ul>
          <li>Menu <b>Giáo trình bài tập</b>: 2 giáo trình (Speaking, Writing), mỗi giáo trình 19 buổi; sửa đề, từ khoá, video TEST/SAMPLE của từng buổi.</li>
          <li>Câu tả tranh có cột <b>Mô tả tranh cho AI</b>: bấm <b>🤖 Tạo bằng AI</b> → kiểm tra → <b>✓ Duyệt</b>. Sau khi duyệt, AI chấm dựa vào mô tả thay vì gửi ảnh: nhanh hơn, chính xác như nhau, giảm chi phí.</li>
        </ul>
        <figure>
          <img :src="img('08-mo-ta-tranh.jpg')" alt="Mô tả tranh" @click="zoom = img('08-mo-ta-tranh.jpg')" />
          <figcaption>Cột mô tả tranh: Đã duyệt, Bản nháp, Chưa có mô tả.</figcaption>
        </figure>
      </div>
      <div class="step">
        <div class="step-head"><span class="step-no">2</span>Thống kê AI</div>
        <ul>
          <li>Menu <b>Thống kê AI</b>: lượt AI theo tháng, tách TEXT (Writing) và VIDEO (Speaking), theo lớp / giáo viên / ngày, xuất Excel.</li>
          <li>Mục <b>Độ chính xác AI</b>: so điểm AI với điểm giáo viên chốt và tổng hợp các đánh giá 👍/👎.</li>
        </ul>
        <figure>
          <img :src="img('07-thong-ke-ai.jpg')" alt="Thống kê AI" @click="zoom = img('07-thong-ke-ai.jpg')" />
          <figcaption>Thống kê lượt AI theo lớp (số liệu minh hoạ).</figcaption>
        </figure>
      </div>
    </section>

    <!-- BẢNG GIÁ (admin/CEO) -->
    <section v-if="tab === 'pricing' && price" class="panel">
      <h3>Bảng giá trọn gói</h3>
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
        <li><b>Chọn gói:</b> mới dùng thử → Cơ bản; giáo viên chấm AI phần lớn bài → Tiêu chuẩn; dùng AI cho mọi bài, trung tâm đông học viên → Nâng cao. Xem mục "Mức dùng thực tế" bên dưới để biết gói nào rẻ nhất với số lượt đã dùng.</li>
      </ul>

      <!-- Mức dùng thực tế -->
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
        <tr><td>Hiện tại</td><td>{{ num(price.storage_now.files) }} bài có file (~{{ price.storage_now.used_gb }} GB); dự kiến thêm ~{{ price.storage_now.per_month_gb }} GB/tháng → đủ chỗ khoảng <b>{{ price.storage_now.months_left }} tháng</b></td></tr>
      </table>

      <!-- Cách tính lượt -->
      <h4 class="sub-title">Cách tính lượt AI</h4>
      <ul class="rules">
        <li><b>1 lượt TEXT</b> = toàn bộ bài Writing của 1 học viên trong 1 buổi (mọi câu nhỏ: tả tranh, email, essay), dù chấm cả bài hay từng câu.</li>
        <li><b>1 lượt VIDEO</b> = 1 bài Speaking dài tối đa {{ price.video_minutes_per_unit }} phút; mỗi {{ price.video_minutes_per_unit }} phút tiếp theo tính thêm 1 lượt.</li>
        <li><b>Không tính lượt:</b> chấm lại bài chưa đổi nội dung, nâng band, lần AI bị lỗi.</li>
        <li>Học viên sửa bài và nộp lại (nội dung khác) thì lần chấm sau tính 1 lượt mới.</li>
      </ul>
    </section>

    <div v-if="zoom" class="zoom" @click="zoom = null"><img :src="zoom" /></div>
  </div>
</template>

<script>
import axios from '../../../../http/axios.js'

const BASE = '/static/homework-guide/'

export default {
  data() {
    return {
      tab: 'overview',
      zoom: null,
      price: null,
      tabs: [
        { key: 'overview', icon: '🚀', text: 'Tổng quan' },
        { key: 'teacher', icon: '👩‍🏫', text: 'Giáo viên' },
        { key: 'student', icon: '🎓', text: 'Học viên' },
        { key: 'grading', icon: '🤖', text: 'Chấm bài & AI' },
        { key: 'admin', icon: '⚙️', text: 'Quản lý' },
        { key: 'pricing', icon: '💰', text: 'Bảng giá', adminOnly: true }
      ],
      flow: [
        { who: 'Giáo viên', text: 'Gửi link riêng cho từng học viên qua Zalo – gửi 1 lần, dùng cả khoá.', color: '#7367f0' },
        { who: 'Học viên', text: 'Mở link, xem video TEST / đọc đề, làm bài và nộp ngay trên điện thoại.', color: '#c0392b' },
        { who: 'AI', text: 'Gợi ý điểm theo thang ETS, lỗi cần sửa và nhận xét tiếng Việt khi giáo viên bấm.', color: '#9e95f5' },
        { who: 'Giáo viên', text: 'Xem gợi ý, sửa nếu cần, chốt điểm và nhận xét, bấm Lưu & trả bài.', color: '#7367f0' },
        { who: 'Học viên', text: 'Mở lại link xem điểm, nhận xét buổi này và mọi buổi trước.', color: '#c0392b' }
      ],
      teacherSteps: [
        { no: 1, title: 'Chọn lớp', img: '01-danh-sach-lop.jpg', caption: 'Danh sách lớp – lọc theo Speaking / Writing, Đang học / Đã kết thúc.',
          points: ['Mỗi thẻ lớp cho biết đang ở buổi mấy, số học viên, số bài đã nộp và số bài <b>chờ chấm</b>.', 'Lớp có bài chờ chấm được đưa lên đầu; có thể chuyển sang dạng bảng ở góc phải.'] },
        { no: 2, title: 'Gửi link cho học viên qua Zalo', img: '02-link-hoc-vien.jpg', caption: 'Tab Link học viên – mỗi học viên một link riêng, không cần tài khoản.',
          points: ['<b>Gửi Zalo</b>: copy sẵn tin nhắn chào + link, dán vào Zalo của học viên.', '<b>Copy link cả lớp</b>: gửi một lần vào nhóm Zalo lớp.', 'Link dùng <b>cả khoá</b>. Nếu học viên để lộ link, bấm ↻ để tạo link mới, link cũ hết hiệu lực.'] },
        { no: 3, title: 'Theo dõi nộp bài và mở trang chấm', img: '03-bang-nop-bai.jpg', caption: 'Bảng nộp bài – biết ngay ai chưa nộp, bài nào chờ chấm.',
          points: ['Ô <b>cam</b> = chờ chấm, ô <b>xanh</b> = đã chấm, ô viền đỏ = chưa nộp. Bấm ô cam để chấm.', 'Tab <b>Lịch bài tập</b> chỉnh ngày mở bài và hạn nộp khi lớp học bù hoặc đổi lịch.'] }
      ],
      studentSteps: [
        { no: 1, title: 'Mở link giáo viên gửi', text: 'Trang hiện tên, lớp, số bài đã nộp / đã chấm và nút <b>Làm ngay</b> tới bài cần làm tiếp theo.' },
        { no: 2, title: 'Làm bài Speaking', text: 'Xem video TEST ngay trên trang và tự trả lời thành tiếng; sau đó xem SAMPLE để đối chiếu. Quay video bằng điện thoại rồi bấm <b>Chọn video</b> để nộp.' },
        { no: 3, title: 'Làm bài Writing', text: 'Làm từng câu trên trang rồi bấm <b>Nộp bài</b>. Bài đang làm tự lưu, mất mạng không mất bài.' },
        { no: 4, title: 'Xem nhận xét', text: 'Buổi đã chấm hiện <b>Đã chấm</b>: mở ra xem điểm và nhận xét của giáo viên. Buổi chưa tới ngày hiện <b>Chưa mở</b>.' }
      ],
      gradingSteps: [
        { no: 1, title: 'Bấm AI chấm', text: '<b>AI chấm</b> cả bài hoặc <b>Gợi ý AI cho câu này</b>. Writing có kết quả sau vài giây; Speaking khoảng 30–90 giây.' },
        { no: 2, title: 'Dùng gợi ý', text: '<b>Dùng gợi ý</b> chép điểm và nhận xét sang ô của giáo viên để sửa tiếp. <b>✨ Nâng band</b> cho bài mẫu viết lại ở mức cao hơn 1 bậc.' },
        { no: 3, title: 'Đánh giá AI', text: 'Bấm 👍 / 👎 cạnh lỗi hoặc điểm AI nêu. Dữ liệu này dùng để đo và cải tiến độ chính xác.' },
        { no: 4, title: 'Lưu & tiếp', text: 'Điểm tổng tự cộng từ điểm từng câu. Bấm <b>Lưu & tiếp</b> để sang bài chờ chấm kế tiếp.' }
      ]
    }
  },
  computed: {
    visibleTabs() {
      return this.tabs.filter(t => !t.adminOnly || this.price)
    },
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
  created() {
    const t = this.$route.query.tab
    if (t && this.tabs.some(x => x.key === t)) this.tab = t
    // Bảng giá chỉ trả về cho admin/CEO; người khác không thấy tab này
    axios.g('/api/homework/classes/guide/pricing').then(res => {
      if (res.data.status == 1) this.price = res.data.data
      else if (this.tab === 'pricing') this.tab = 'overview'
    })
  },
  methods: {
    setTab(key) {
      this.tab = key
      if (this.$route.query.tab !== key) this.$router.replace({ query: { tab: key } }).catch(() => {})
    },
    img(name) {
      return BASE + name
    },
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
/* Cỡ chữ tối thiểu 13px cho module bài tập về nhà */
.gd { font-size: 14px; color: #3a3a4a; }
.mt-6 { margin-top: 20px; }
.min-w-0 { min-width: 0; }
.hero { display: flex; gap: 16px; align-items: center; background: linear-gradient(135deg, #7367f0, #9e95f5); color: #fff; border-radius: 16px; padding: 20px 22px; box-shadow: 0 6px 20px rgba(115, 103, 240, .25); }
.hero-icon { width: 56px; height: 56px; border-radius: 16px; background: rgba(255, 255, 255, .2); display: flex; align-items: center; justify-content: center; font-size: 28px; flex-shrink: 0; }
.hero h2 { color: #fff; font-size: 22px; font-weight: 700; margin: 0 0 4px; }
.hero p { margin: 0; font-size: 14px; opacity: .95; line-height: 1.5; }
.tabs { display: flex; gap: 6px; margin: 16px 0 12px; overflow-x: auto; padding-bottom: 2px; }
.tab { flex-shrink: 0; padding: 9px 16px; border-radius: 10px; border: 1px solid #e6e4fb; background: #fff; color: #5a5a72; font-size: 14px; font-weight: 600; cursor: pointer; }
.tab.active { background: #7367f0; border-color: #7367f0; color: #fff; }
.panel { background: #fff; border-radius: 16px; padding: 20px 22px; box-shadow: 0 2px 12px rgba(30, 30, 60, .05); }
.panel h3 { font-size: 19px; font-weight: 700; color: #2b2b3c; margin: 0 0 6px; }
.lead { color: #5a5a72; line-height: 1.6; margin: 0 0 16px; }
.flow { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; }
.flow-step { position: relative; background: #fafaff; border: 1px solid #ecebfb; border-radius: 14px; padding: 14px; }
.flow-no { width: 30px; height: 30px; border-radius: 50%; color: #fff; font-weight: 700; display: flex; align-items: center; justify-content: center; }
.flow-who { margin-top: 8px; font-weight: 700; color: #2b2b3c; }
.flow-text { margin-top: 4px; color: #5a5a72; line-height: 1.5; font-size: 14px; }
.grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; align-items: start; }
.note-card { background: #fafaff; border: 1px solid #ecebfb; border-radius: 14px; padding: 14px 16px; }
.note-card b { color: #2b2b3c; font-size: 15px; }
.note-card p { margin: 6px 0 0; line-height: 1.6; color: #5a5a72; }
.step { border-top: 1px solid #f0f0f6; padding: 16px 0 6px; }
.step:first-of-type { border-top: none; }
.step.compact { border-top: none; padding: 0 0 14px; }
.step-head { display: flex; align-items: center; gap: 10px; font-size: 16px; font-weight: 700; color: #2b2b3c; }
.step-no { width: 28px; height: 28px; border-radius: 50%; background: #ebe9ff; color: #5a4fd8; font-size: 14px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.step ul { margin: 8px 0 0 38px; padding: 0; line-height: 1.7; color: #4a4a5e; }
.step p { margin: 6px 0 0 38px; line-height: 1.6; color: #4a4a5e; }
figure { margin: 14px 0 4px; }
figure img { width: 100%; border-radius: 12px; border: 1px solid #ececf3; box-shadow: 0 4px 16px rgba(30, 30, 60, .08); cursor: zoom-in; display: block; }
figure.phone { margin: 0; }
figure.phone img { max-width: 320px; margin: 0 auto; }
figcaption { margin-top: 8px; font-size: 13px; color: #8a8aa0; text-align: center; }
.ai-legend { background: #f7f6ff; border: 1px solid #e2dffd; border-radius: 14px; padding: 14px 16px; }
.ai-legend b { color: #4a42c4; font-size: 15px; }
.lg-row { margin-top: 8px; line-height: 1.8; color: #4a4a5e; }
.chip-demo { display: inline-block; font-size: 13px; border-radius: 6px; padding: 0 7px; margin-right: 4px; background: #f0f0f6; color: #55556a; }
.chip-demo.ok { background: #e6f7ee; color: #1f9d57; }
.chip-demo.bad { background: #fdecea; color: #c0392b; }
.chip-demo.sent { background: #ebe9ff; color: #5a4fd8; font-weight: 600; }
.chip-demo.gram { background: #fdecea; color: #c0392b; }
.chip-demo.vocab { background: #fff4e0; color: #b9770e; }
.chip-demo.idea { background: #e8f1ff; color: #2f5fc4; }
.chip-demo.rule { background: #fff8e8; color: #b9770e; }
.muted { color: #8a8aa0; font-size: 13px; margin: 10px 0 0; }
.tip { margin-top: 14px; background: #fff8e8; border: 1px solid #fde7b5; color: #8a6111; border-radius: 12px; padding: 10px 14px; }
.usage { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 12px; margin-bottom: 18px; }
.usage-card { background: #f7f6ff; border: 1px solid #e2dffd; border-radius: 12px; padding: 12px 14px; }
.u-month { font-size: 13px; color: #8a8aa0; }
.u-nums { margin-top: 2px; color: #2b2b3c; }
.u-best { margin-top: 4px; color: #4a42c4; }
.packages { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 14px; }
.pkg { position: relative; border: 1px solid #ececf3; border-radius: 16px; padding: 18px; background: #fff; }
.pkg.rec { border: 2px solid #7367f0; box-shadow: 0 8px 24px rgba(115, 103, 240, .18); }
.pkg-badge { position: absolute; top: -11px; right: 16px; background: #7367f0; color: #fff; font-size: 13px; font-weight: 700; border-radius: 20px; padding: 2px 12px; }
.pkg-name { font-size: 17px; font-weight: 700; color: #2b2b3c; }
.pkg-price { margin-top: 6px; font-size: 24px; font-weight: 800; color: #5a4fd8; }
.pkg-price small { font-size: 13px; font-weight: 500; color: #8a8aa0; margin-left: 2px; }
.pkg-total { font-size: 13px; color: #6b6b80; margin-top: 2px; }
.pkg ul { list-style: none; margin: 12px 0; padding: 0; line-height: 1.9; }
.pkg-fit { font-size: 13px; color: #6b6b80; background: #fafafc; border-radius: 8px; padding: 6px 10px; }
.pkg-extra { color: #1e8a4c; }
.cmp-wrap { overflow-x: auto; }
.cmp { width: 100%; border-collapse: collapse; font-size: 14px; }
.cmp th, .cmp td { padding: 8px 10px; border-bottom: 1px solid #ececf3; text-align: left; }
.cmp th { background: #f6f5ff; color: #5a4fd8; font-weight: 700; white-space: nowrap; }
.cmp .r { text-align: right; }
.cmp .nw { white-space: nowrap !important; }
.tag { display: inline-block; white-space: nowrap !important; font-size: 13px; font-weight: 600; padding: 2px 8px; border-radius: 10px; background: #ebe9ff; color: #5a4fd8; margin-left: 4px; }
.tag.extra { background: #e3f6ea; color: #1e8a4c; }
.tag.free { background: #fff4e0; color: #9a5b00; }
.sub-title { font-size: 16px; font-weight: 700; color: #2b2b3c; margin: 24px 0 10px; }
.pkg.active { border: 2px solid #1f9d57; }
.pkg-badge.active { background: #1f9d57; }
.pkg-free { margin-top: 10px; background: #fff4e0; color: #9a5b00; border-radius: 8px; padding: 6px 10px; font-size: 13px; font-weight: 600; }
.u-bar { display: flex; align-items: center; gap: 8px; margin-top: 6px; }
.u-lbl { width: 46px; font-size: 13px; color: #6b6b80; }
.u-val { width: 80px; text-align: right; font-size: 13px; color: #3a3a4a; }
.bar { flex: 1; height: 8px; background: #ebe9ff; border-radius: 8px; overflow: hidden; }
.fill { height: 100%; background: #7367f0; border-radius: 8px; }
.fill.warn { background: #e8890c; }
.u-total { margin-top: 8px; color: #2b2b3c; }
.spec { width: 100%; border-collapse: collapse; }
.spec td { padding: 9px 12px; border-bottom: 1px solid #f0f0f6; vertical-align: top; line-height: 1.6; }
.spec td:first-child { width: 190px; color: #6b6b80; font-weight: 600; }
.rules { margin: 0; padding-left: 20px; line-height: 1.8; color: #4a4a5e; }
.zoom { position: fixed; inset: 0; z-index: 99999; background: rgba(20, 20, 30, .85); display: flex; align-items: center; justify-content: center; padding: 20px; cursor: zoom-out; }
.zoom img { max-width: 100%; max-height: 100%; border-radius: 10px; }
@media (max-width: 768px) {
  .grid2 { grid-template-columns: 1fr; }
  .hero { padding: 16px; }
  .hero h2 { font-size: 19px; }
  .panel { padding: 16px; }
  .step ul, .step p { margin-left: 0; padding-left: 18px; }
  .step p { padding-left: 0; }
}
</style>
