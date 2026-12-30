<template>
  <article>
    <!-- TỔNG QUAN -->
    <template v-if="tab === 'overview'">
      <p class="lead">Giáo viên gửi link một lần, học viên làm bài trên điện thoại, AI gợi ý và giáo viên chốt điểm. Hệ thống tự mở bài theo lịch học của lớp.</p>
      <div class="flow">
        <div v-for="(s, i) in flow" :key="i" class="flow-step" :class="s.type">
          <div class="flow-no">{{ i + 1 }}</div>
          <b class="flow-who">{{ s.who }}</b>{{ s.text }}
        </div>
      </div>
      <h2>Hai loại bài tập</h2>
      <div class="grid2">
        <div class="box"><b class="t">TOEIC Speaking</b>Xem video TEST ngay trên trang, quay video trả lời bằng điện thoại và nộp (tối đa 200 MB). Video SAMPLE chỉ mở sau khi đã xem TEST.</div>
        <div class="box"><b class="t">TOEIC Writing</b>Làm từng câu trên trang: tả tranh có ảnh và từ khoá, email có khung From/To/Subject, essay có đếm từ. Bài đang làm tự lưu trên máy.</div>
      </div>
      <guide-figure :src="img('05-trang-hoc-vien.jpg')" alt="Trang học viên trên điện thoại">Trang học viên: tổng quan, bài Speaking và bài Writing. Dữ liệu minh hoạ.</guide-figure>
    </template>

    <!-- GIÁO VIÊN -->
    <template v-if="tab === 'teacher'">
      <p class="lead">Vào <span class="menu-path">LMS → Bài tập về nhà → Bài tập theo lớp</span>. Giáo viên chỉ thấy lớp mình dạy; quản lý thấy mọi lớp theo chi nhánh.</p>
      <guide-step v-for="s in teacherSteps" :key="s.no" :no="s.no" :title="s.title">
        <ul><li v-for="(p, i) in s.points" :key="i" v-html="p"></li></ul>
        <guide-figure :src="img(s.img)" :alt="s.title">{{ s.caption }}</guide-figure>
      </guide-step>
    </template>

    <!-- HỌC VIÊN -->
    <template v-if="tab === 'student'">
      <p class="lead">Mở link giáo viên gửi qua Zalo là làm được bài, không cần tài khoản hay cài ứng dụng.</p>
      <guide-figure :src="img('05-trang-hoc-vien.jpg')" alt="Trang học viên trên điện thoại">Tổng quan (trái), bài Speaking với video TEST (giữa), bài Writing làm từng câu (phải). Dữ liệu minh hoạ.</guide-figure>
      <div class="grid2 with-phone">
        <div>
          <guide-step v-for="s in studentSteps" :key="s.no" :no="s.no" :title="s.title"><p v-html="s.text"></p></guide-step>
        </div>
        <guide-figure phone :src="img('06-hoc-vien-xem-nhan-xet.jpg')" alt="Học viên xem nhận xét">Điểm và nhận xét của giáo viên hiện ngay trên link.</guide-figure>
      </div>
    </template>

    <!-- CHẤM BÀI & AI -->
    <template v-if="tab === 'grading'">
      <p class="lead">Chấm được ngay trên điện thoại. AI chỉ gợi ý, điểm học viên nhận luôn do giáo viên chốt.</p>
      <guide-figure :src="img('04-cham-bai-dien-thoai.jpg')" alt="Trang chấm bài Writing trên điện thoại">Nút AI (trái), câu tả tranh bị hạ điểm vì lỗi chia động từ (giữa), essay với lỗi theo từng câu văn (phải). Bài làm minh hoạ.</guide-figure>
      <div class="grid2">
        <div>
          <guide-step v-for="s in gradingSteps" :key="s.no" :no="s.no" :title="s.title"><p v-html="s.text"></p></guide-step>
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
      <p>Dùng nút ‹ › để chuyển bài, hoặc <b>Bài chờ chấm tiếp theo</b> để chấm liền mạch cả lớp.</p>
      <div class="note warn">AI bắt tốt lỗi ngữ pháp, từ vựng và câu tả tranh. Góp ý về bố cục, mạch ý vẫn cần giáo viên bổ sung.</div>
    </template>

    <!-- QUẢN LÝ (cần đăng nhập) -->
    <template v-if="tab === 'admin'">
      <p class="lead">Quản lý đề bài, mô tả tranh cho AI và theo dõi mức sử dụng.</p>
      <h2>Giáo trình và mô tả tranh</h2>
      <ul>
        <li>Menu <b>Giáo trình bài tập</b>: 2 giáo trình (Speaking, Writing), mỗi giáo trình 19 buổi; sửa đề, từ khoá, video TEST/SAMPLE của từng buổi.</li>
        <li>Câu tả tranh có cột <b>Mô tả tranh cho AI</b>: bấm <b>Tạo bằng AI</b>, kiểm tra rồi <b>Duyệt</b>. Sau khi duyệt, AI chấm dựa vào mô tả thay vì gửi ảnh: nhanh hơn, chính xác như nhau, giảm chi phí.</li>
      </ul>
      <guide-figure :src="img('08-mo-ta-tranh.jpg')" alt="Cột mô tả tranh cho AI">Ba trạng thái của mô tả: Đã duyệt, Bản nháp, Chưa có mô tả.</guide-figure>
      <h2>Thống kê AI</h2>
      <ul>
        <li>Menu <b>Thống kê AI</b>: lượt AI theo tháng, tách TEXT (Writing) và VIDEO (Speaking), theo lớp / giáo viên / ngày, xuất Excel.</li>
        <li>Mục <b>Độ chính xác AI</b>: so điểm AI với điểm giáo viên chốt và tổng hợp các đánh giá 👍/👎.</li>
      </ul>
      <guide-figure :src="img('07-thong-ke-ai.jpg')" alt="Màn Thống kê AI">Thống kê lượt AI theo lớp (số liệu minh hoạ).</guide-figure>
    </template>

    <!-- BẢNG GIÁ -->
    <template v-if="tab === 'pricing'">
      <homework-pricing v-if="price" :price="price" />
      <p v-else class="lead">{{ priceError ? 'Không tải được bảng giá, vui lòng tải lại trang.' : 'Đang tải bảng giá...' }}</p>
    </template>
  </article>
</template>

<script>
import GuideFigure from '../components/GuideFigure.vue'
import GuideStep from '../components/GuideStep.vue'
import HomeworkPricing from './HomeworkPricing.vue'

export default {
  components: { GuideFigure, GuideStep, HomeworkPricing },
  props: { tab: { type: String, required: true }, price: { type: Object, default: null }, priceError: { type: Boolean, default: false } },
  data () {
    return {
      flow: [
        { who: 'Giáo viên', text: 'Gửi link riêng cho từng học viên qua Zalo – gửi 1 lần, dùng cả khoá.', type: '' },
        { who: 'Học viên', text: 'Mở link, xem video TEST / đọc đề, làm bài và nộp ngay trên điện thoại.', type: 'is-student' },
        { who: 'AI', text: 'Gợi ý điểm theo thang ETS, lỗi cần sửa và nhận xét tiếng Việt khi giáo viên bấm.', type: 'is-auto' },
        { who: 'Giáo viên', text: 'Xem gợi ý, sửa nếu cần, chốt điểm và nhận xét, bấm Lưu & trả bài.', type: '' },
        { who: 'Học viên', text: 'Mở lại link xem điểm, nhận xét buổi này và mọi buổi trước.', type: 'is-student' }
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
  methods: { img (name) { return `/static/homework-guide/${name}` } }
}
</script>

<style scoped>
.with-phone { grid-template-columns: 3fr 2fr !important; margin-top: 28px; }
.ai-legend { background: #f5f8fc; border: 1px solid #dfe6ef; border-radius: 14px; padding: 14px 16px; }
.ai-legend b { color: #14263d; font-size: 15px; }
.lg-row { margin-top: 8px; line-height: 1.8; color: #4a4a5e; }
.chip-demo { display: inline-block; font-size: 13px; border-radius: 6px; padding: 0 7px; margin-right: 4px; background: #f0f0f6; color: #55556a; }
.chip-demo.ok { background: #e6f7ee; color: #1f9d57; }
.chip-demo.bad { background: #fdecea; color: #c0392b; }
.chip-demo.sent { background: #e6eef8; color: #1e4a7b; font-weight: 600; }
.chip-demo.gram { background: #fdecea; color: #c0392b; }
.chip-demo.vocab { background: #fff4e0; color: #b9770e; }
.chip-demo.idea { background: #e8f1ff; color: #2f5fc4; }
.chip-demo.rule { background: #fff8e8; color: #b9770e; }
.muted { color: #5b6675; font-size: 13px; margin: 10px 0 0; }
@media (max-width: 768px) { .with-phone { grid-template-columns: 1fr !important; } }
</style>
