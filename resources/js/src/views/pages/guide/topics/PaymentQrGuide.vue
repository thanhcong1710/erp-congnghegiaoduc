<template>
  <article>
    <!-- TỔNG QUAN -->
    <template v-if="tab === 'tong-quan'">
      <p class="lead">Học viên chuyển khoản bằng mã QR của hợp đồng. Hệ thống tự nhận tiền, tạo phiếu thu và duyệt; kế toán chỉ xử lý các khoản chưa khớp.</p>

      <div class="flow">
        <div v-for="(s, i) in flow" :key="i" class="flow-step" :class="s.type">
          <div class="flow-no">{{ i + 1 }}</div>
          <b class="flow-who">{{ s.who }}</b>{{ s.text }}
        </div>
      </div>

      <h2>Học viên chuyển bao nhiêu cũng được</h2>
      <p>Mã QR không gắn sẵn số tiền. Hệ thống so số tiền thực nhận với công nợ của hợp đồng:</p>
      <div class="grid3">
        <div class="amount deposit"><small>Ít hơn công nợ</small><b>Đặt cọc</b>Ghi nhận một phần, học viên đóng tiếp sau.</div>
        <div class="amount full"><small>Bằng công nợ</small><b>Đủ phí</b>Hợp đồng chuyển sang thu đủ phí.</div>
        <div class="amount over"><small>Nhiều hơn công nợ</small><b>Cần đối soát</b>Kế toán kiểm tra khoản tiền thừa.</div>
      </div>

      <h2>Cần nhớ</h2>
      <ul>
        <li>Mỗi hợp đồng có <b>một mã chuyển khoản</b> (dạng <code>CHAMxxxxxxxx</code>) và <b>một link thanh toán</b> riêng, không hết hạn.</li>
        <li>Thu phí thủ công (tạo phiếu thu, kế toán duyệt) <b>vẫn dùng bình thường</b> song song.</li>
      </ul>
    </template>

    <!-- EC -->
    <template v-if="tab === 'ec'">
      <p class="lead">Mở mã QR của hợp đồng, copy link và gửi cho học viên. Không cần tạo phiếu thu.</p>

      <guide-step no="1" title="Mở mã QR của hợp đồng">
        <p>Vào <span class="menu-path">LMS → Vận hành → Nhập học</span>, bấm nút QR màu cam ở dòng hợp đồng còn công nợ. Trong trang chi tiết hợp đồng cũng có nút <b>Thanh toán QR</b>.</p>
        <p>Vừa tạo hợp đồng mà chưa nhập phiếu thu? Cửa sổ QR tự mở sau khi lưu.</p>
        <guide-figure :src="img('01-nut-thanh-toan-qr.jpg')" alt="Danh sách nhập học với nút QR màu cam được khoanh đỏ">Nút QR màu cam chỉ hiện khi hợp đồng còn công nợ.</guide-figure>
      </guide-step>

      <guide-step no="2" title="Kiểm tra và chọn cách gửi">
        <guide-figure :src="img('02-cua-so-qr.jpg')" alt="Cửa sổ Thanh toán chuyển khoản QR, đánh số từ 1 đến 5" />
        <ul class="keys">
          <li><i>1</i><span><b>Còn phải đóng:</b> báo học viên số tiền này, hoặc số tiền đặt cọc đã thống nhất.</span></li>
          <li><i>2</i><span><b>Mã QR</b> của riêng hợp đồng.</span></li>
          <li><i>3</i><span><b>Nội dung CK:</b> học viên phải giữ nguyên mã này.</span></li>
          <li><i>4</i><span><b>Copy link</b> (nên dùng): học viên tự xem số tiền, quét QR và thấy ngay khi trung tâm đã nhận tiền.</span></li>
          <li><i>5</i><span><b>Copy ảnh QR</b> để dán vào Zalo bằng <kbd>Ctrl</kbd> + <kbd>V</kbd>, <b>Copy tin nhắn</b> soạn sẵn, hoặc <b>Tải ảnh QR</b> về máy. Trên điện thoại có thêm nút <b>Chia sẻ</b> để chọn Zalo.</span></li>
        </ul>
      </guide-step>

      <guide-step no="3" title="Dán vào Zalo và gửi">
        <p>Bấm <b>Copy tin nhắn</b> rồi dán, học viên nhận được:</p>
        <div class="chat">
          <div class="bubble">THÔNG TIN CHUYỂN KHOẢN HỌC PHÍ<br />
            Học viên: Nguyễn Minh Anh - HĐ HD000012<br />
            Ngân hàng: MB Bank<br />
            Số tài khoản: 0000 1234 5678<br />
            Chủ tài khoản: TRUNG TAM CHAM TOEIC<br />
            Số tiền còn phải đóng: 4.500.000đ (có thể chuyển toàn bộ hoặc một phần)<br />
            Nội dung CK: <b>CHAMDEMO2345</b> (vui lòng giữ nguyên)<br />
            Quét QR / thanh toán tại: <u>https://cham.congnghegiaoduc.com/pay/…</u></div>
          <small>Ví dụ minh hoạ, không phải tài khoản thật.</small>
        </div>
        <div class="note warn"><b>Nhắc học viên giữ nguyên nội dung chuyển khoản.</b> Nếu sửa hoặc xoá mã, hệ thống không tự nhận ra và kế toán phải xử lý tay.</div>
      </guide-step>

      <h2>Có cần tạo phiếu thu không?</h2>
      <div class="grid3">
        <div class="box"><b class="t">Chuyển qua QR</b>Không cần. Hệ thống tự tạo phiếu thu.</div>
        <div class="box"><b class="t">Đã lỡ tạo phiếu chuyển khoản</b>Nếu đúng số tiền học viên chuyển, hệ thống dùng luôn phiếu đó.</div>
        <div class="box"><b class="t">Tiền mặt, quẹt thẻ</b>Tạo phiếu thu thủ công như trước.</div>
      </div>
    </template>

    <!-- HỌC VIÊN -->
    <template v-if="tab === 'hoc-vien'">
      <p class="lead">Mở link trung tâm gửi qua Zalo, quét mã và chuyển khoản. Không cần đăng nhập hay cài thêm ứng dụng.</p>

      <div class="phones">
        <guide-figure phone :src="img('03-hv-mo-link.webp')" alt="Trang thanh toán hiển thị số tiền còn phải đóng và mã QR"><b>1. Mở link</b><br />Kiểm tra tên và số tiền còn phải đóng.</guide-figure>
        <guide-figure phone :src="img('04-hv-thong-tin-ck.webp')" alt="Thông tin chuyển khoản và nội dung cần giữ nguyên"><b>2. Quét QR và chuyển</b><br />Nhập số tiền, giữ nguyên nội dung CK.</guide-figure>
        <guide-figure phone :src="img('05-hv-da-nhan-tien.webp')" alt="Trang báo đã nhận 1.500.000đ và cập nhật số còn lại"><b>3. Xem xác nhận</b><br />Trang tự báo khi trung tâm nhận được tiền.</guide-figure>
      </div>

      <guide-step no="1" title="Quét mã QR">
        <p>Mở ứng dụng ngân hàng và chọn <b>Quét QR</b>. Số tài khoản và nội dung chuyển khoản được điền sẵn.</p>
        <p>Đang xem link trên chính điện thoại đó? Bấm <b>Lưu ảnh QR</b>, rồi chọn "Quét từ ảnh" trong ứng dụng ngân hàng.</p>
      </guide-step>
      <guide-step no="2" title="Nhập số tiền">
        <p>Đóng toàn bộ số còn phải đóng, hoặc một phần để đặt cọc.</p>
      </guide-step>
      <guide-step no="3" title="Giữ nguyên nội dung và xác nhận">
        <p>Mã <code>CHAM…</code> giúp trung tâm biết khoản tiền là của bạn. Không sửa, không xoá.</p>
      </guide-step>
      <guide-step no="4" title="Chờ xác nhận">
        <p>Thường mất vài phút, trang tự cập nhật. Khi đã đóng đủ, trang hiện "Đã đóng đủ học phí".</p>
      </guide-step>
      <div class="note"><b>Không quét được QR?</b> Chuyển khoản thủ công theo số tài khoản và <b>nội dung CK</b> trên trang; bấm <b>Copy</b> cạnh từng dòng để khỏi gõ nhầm.</div>
    </template>

    <!-- KẾ TOÁN -->
    <template v-if="tab === 'ke-toan'">
      <p class="lead">Việc hằng ngày: mở màn Đối soát ngân hàng và xử lý hết mục "Cần đối soát".</p>

      <h2>Đọc màn Đối soát ngân hàng</h2>
      <p>Vào <span class="menu-path">LMS → Kế toán → Đối soát ngân hàng</span>.</p>
      <guide-figure :src="img('07-doi-soat-ngan-hang.jpg')" alt="Màn Đối soát ngân hàng, đánh số từ 1 đến 3" />
      <ul class="keys">
        <li><i>1</i><span><b>Trạng thái:</b> bấm để lọc. Con số là số giao dịch đang có.</span></li>
        <li><i>2</i><span><b>Lý do</b> hệ thống chưa tự khớp. Tra cách xử lý ở bảng bên dưới.</span></li>
        <li><i>3</i><span><b>Thao tác</b> cho từng giao dịch:</span></li>
      </ul>
      <div class="actions">
        <div><span class="ic line"><i class="fa fa-envelope"></i></span><p><b>Xem email gốc</b>Nội dung thông báo của ngân hàng.</p></div>
        <div><span class="ic green"><i class="fa fa-link"></i></span><p><b>Gán vào hợp đồng</b>Chọn đúng hợp đồng rồi duyệt luôn.</p></div>
        <div><span class="ic orange"><i class="fa fa-redo"></i></span><p><b>Chạy lại tự khớp</b>Dùng sau khi đã xử lý nguyên nhân.</p></div>
        <div><span class="ic dark"><i class="fa fa-ban"></i></span><p><b>Bỏ qua</b>Tiền không phải học phí, bắt buộc ghi lý do.</p></div>
      </div>

      <h3>Bốn trạng thái</h3>
      <ul class="states">
        <li><span class="chip danger">Cần đối soát</span>Hệ thống chưa tự xử lý được, kế toán cần kiểm tra.</li>
        <li><span class="chip primary">Mới</span>Vừa nhận, đang chờ xử lý, thường chỉ vài phút.</li>
        <li><span class="chip ok">Đã khớp</span>Đã ghi nhận vào phiếu thu; bấm số phiếu để xem.</li>
        <li><span class="chip dark">Bỏ qua</span>Không phải học phí, tiền ra, hoặc đã đánh dấu bỏ qua.</li>
      </ul>

      <h2>Gán giao dịch vào hợp đồng</h2>
      <guide-figure :src="img('08-gan-hop-dong.jpg')" alt="Cửa sổ Gán giao dịch vào hợp đồng, đánh số từ 1 đến 4" />
      <ul class="keys">
        <li><i>1</i><span>Tìm theo mã HĐ, tên hoặc mã học sinh, số điện thoại.</span></li>
        <li><i>2</i><span>Chọn đúng hợp đồng, đối chiếu số còn nợ.</span></li>
        <li><i>3</i><span>Chọn <b>Tạo phiếu thu mới</b>, hoặc <b>Gắn vào phiếu chờ duyệt</b> nếu phiếu đó chính là khoản tiền này. Chỉ gắn được phiếu cùng số tiền.</span></li>
        <li><i>4</i><span>Bấm <b>Gán và duyệt phiếu thu</b>. Phiếu được duyệt ngay.</span></li>
      </ul>

      <h2>Tra lý do "Cần đối soát"</h2>
      <div class="cases">
        <div v-for="c in cases" :key="c.why" class="case">
          <b>{{ c.why }}</b>
          <p v-html="c.fix"></p>
        </div>
      </div>
      <div class="note"><b>Thấy tiền trên sao kê nhưng không có trong hệ thống?</b> Bấm <b>Thêm GD tay</b> và nhập đúng <b>mã giao dịch ngân hàng</b> để tránh trùng.</div>

      <h2>Phiếu thu tự động</h2>
      <p>Trong <span class="menu-path">LMS → Kế toán → Duyệt đóng phí</span>, phiếu do hệ thống tạo có nhãn <span class="chip ok">Tự động (CK ngân hàng)</span>.</p>
      <guide-figure :src="img('09-phieu-tu-dong.jpg')" alt="Danh sách duyệt đóng phí với nhãn Tự động (CK ngân hàng) được khoanh đỏ">Phiếu tự động cập nhật hợp đồng và in được giống hệt phiếu duyệt tay.</guide-figure>
      <p>Phiếu đã duyệt hoặc đã từ chối thì không sửa, duyệt lại hay từ chối lại được nữa.</p>

      <h2>Cảnh báo thu trùng</h2>
      <p>Khi mở phiếu thủ công chờ duyệt mà hợp đồng <b>đã có chuyển khoản tự động cùng số tiền</b>, khung đỏ này hiện ra:</p>
      <guide-figure :src="img('10-canh-bao-trung.jpg')" alt="Khung cảnh báo đỏ về giao dịch chuyển khoản cùng số tiền">Nếu đúng là trùng, bấm Từ chối phiếu thủ công.</guide-figure>
    </template>

    <!-- FAQ -->
    <template v-if="tab === 'faq'">
      <p class="lead">Bấm vào câu hỏi để xem trả lời.</p>
      <details v-for="(f, i) in faqs" :key="f.q" :open="i === 0"><summary>{{ f.q }}</summary><p>{{ f.a }}</p></details>
    </template>
  </article>
</template>

<script>
import GuideFigure from '../components/GuideFigure.vue'
import GuideStep from '../components/GuideStep.vue'

export default {
  components: { GuideFigure, GuideStep },
  props: { tab: { type: String, required: true } },
  // Thuộc tính dùng riêng cho chủ đề khác (vd price) không gắn ra DOM
  inheritAttrs: false,
  data () {
    return {
      flow: [
        { who: 'EC', text: 'Tạo hợp đồng, hệ thống sinh mã QR riêng.' },
        { who: 'EC', text: 'Gửi link hoặc ảnh QR cho học viên qua Zalo.' },
        { who: 'Học viên', text: 'Quét QR, nhập số tiền và chuyển khoản.', type: 'is-student' },
        { who: 'Hệ thống', text: 'Nhận tiền, tự tạo và duyệt phiếu thu.', type: 'is-auto' }
      ],
      cases: [
        { why: 'Không tìm thấy mã thanh toán trong nội dung CK', fix: 'Học viên sửa hoặc ghi sai nội dung. Đối chiếu tên người chuyển và số tiền, rồi <b>Gán vào hợp đồng</b>.' },
        { why: 'Số tiền vượt quá công nợ còn lại', fix: 'Học viên chuyển thừa. Xử lý theo quy trình hoàn / chuyển tiền thừa; nếu là học phí gói khác thì <b>gán</b> vào hợp đồng đó.' },
        { why: 'Hợp đồng đang có phiếu thu chờ duyệt không khớp duy nhất', fix: 'Nếu phiếu chờ duyệt chính là khoản này: <b>Gán</b> và chọn gắn vào phiếu. Nếu không: duyệt hoặc từ chối phiếu kia rồi <b>Chạy lại tự khớp</b>.' },
        { why: 'Đã có phiếu thu CK thủ công cùng số tiền đã duyệt – nghi trùng', fix: 'Khoản này có thể đã được thu tay. Đúng là trùng: <b>Bỏ qua</b>. Là khoản khác: <b>Gán vào hợp đồng</b>.' },
        { why: 'Nghi trùng với giao dịch #…', fix: 'Ngân hàng có thể gửi trùng thông báo. Đối chiếu sao kê; nếu trùng thì <b>Bỏ qua</b>.' },
        { why: 'Phiếu thu #… đã bị từ chối', fix: 'Tiền vẫn đã vào tài khoản. <b>Gán</b> lại đúng hợp đồng, hoặc <b>Bỏ qua</b> kèm lý do.' },
        { why: 'Hợp đồng không còn hiệu lực / gói combo quá hạn', fix: 'Xử lý theo quy định của trung tâm như với phiếu thu tay.' },
        { why: 'Không đọc được số tiền trong email', fix: '<b>Xem email gốc</b>, <b>Thêm GD tay</b> với thông tin đúng, rồi <b>Bỏ qua</b> dòng lỗi.' }
      ],
      faqs: [
        { q: 'Học viên chuyển 2 lần cho cùng một hợp đồng được không?', a: 'Được. Mỗi lần chuyển thành một phiếu thu; khi tổng tiền đủ, hợp đồng chuyển sang thu đủ phí.' },
        { q: 'Mã QR có hết hạn không?', a: 'Không. Mã QR và link dùng được đến khi hợp đồng hết công nợ. Trang thanh toán luôn hiện số tiền còn phải đóng mới nhất.' },
        { q: 'Làm sao biết học viên đặt cọc hay đóng đủ?', a: 'Hệ thống tự xác định theo số tiền thực nhận: ít hơn công nợ là đặt cọc, bằng công nợ là đủ phí, nhiều hơn thì chuyển kế toán đối soát.' },
        { q: 'Sau bao lâu thì hệ thống ghi nhận tiền?', a: 'Thường trong vài phút sau khi ngân hàng gửi thông báo. Nếu quá lâu, kế toán kiểm tra màn Đối soát ngân hàng hoặc dùng "Thêm GD tay".' },
        { q: 'Học viên quên ghi nội dung chuyển khoản thì sao?', a: 'Tiền vẫn vào tài khoản và giao dịch nằm ở mục "Cần đối soát". Kế toán đối chiếu rồi gán vào đúng hợp đồng.' },
        { q: 'Có in được phiếu thu tự động không?', a: 'Có, in tại danh sách Duyệt đóng phí như phiếu thu thường.' }
      ]
    }
  },
  methods: { img (name) { return `/static/guide/payment/${name}` } }
}
</script>

<style scoped>
.amount { border-radius: 14px; padding: 16px 18px; font-size: 15px; }
.amount small, .amount b { display: block; }
.amount small { font-size: 14px; }
.amount b { font-size: 20px; margin: 2px 0 4px; }
.amount.deposit { background: #fff4dc; color: #6b4700; }
.amount.full { background: #e2f5ea; color: #14563a; }
.amount.over { background: #fde8e6; color: #8c1d18; }
.chat { background: #dfe9f5; border-radius: 14px; padding: 18px; }
.bubble { background: #fff; border-radius: 4px 14px 14px 14px; padding: 12px 16px; max-width: 480px; font-size: 15px; word-break: break-word; }
.bubble u { color: #1e4a7b; }
.chat small { display: block; margin-top: 8px; font-size: 13px; color: #4b5767; }
.actions { display: grid; grid-template-columns: 1fr 1fr; gap: 12px 20px; margin: 0 0 8px 38px; }
.actions > div { display: flex; gap: 12px; }
.actions p { margin: 0; font-size: 15px; }
.actions p b { display: block; }
.ic { width: 34px; height: 34px; border-radius: 8px; color: #fff; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 14px; }
.ic.line { background: #fff; color: #1e4a7b; border: 1px solid #1e4a7b; }
.ic.green { background: #28c76f; } .ic.orange { background: #ff9f43; } .ic.dark { background: #1e1e1e; }
.guide-article ul.states { list-style: none; padding: 0; }
.chip { display: inline-block; padding: 1px 12px; border-radius: 14px; font-size: 14px; font-weight: 600; color: #fff; white-space: nowrap; }
.states .chip { margin-right: 10px; }
.chip.ok { background: #1b7f4b; } .chip.danger { background: #d3393a; } .chip.primary { background: #1e4a7b; } .chip.dark { background: #3f3f46; }
.case { display: grid; grid-template-columns: 2fr 3fr; gap: 6px 24px; padding: 14px 0; border-top: 1px solid #e3e9f1; font-size: 15px; }
.case:last-child { border-bottom: 1px solid #e3e9f1; }
.case p { margin: 0; }
code { background: #eef3f9; color: #1e4a7b; padding: 1px 6px; border-radius: 5px; font-size: .95em; }
kbd { border: 1px solid #b9c4d2; border-radius: 5px; padding: 0 6px; font-size: 14px; background: #f8fafc; color: #1f2937; }
details { border: 1px solid #dfe6ef; border-radius: 12px; margin-bottom: 10px; }
details summary { cursor: pointer; font-weight: 600; padding: 14px 18px; }
details p { margin: 0; padding: 0 18px 16px; color: #4b5767; }
@media (max-width: 768px) {
  .actions { grid-template-columns: 1fr; margin-left: 0; }
  .case { grid-template-columns: 1fr; }
}
</style>
