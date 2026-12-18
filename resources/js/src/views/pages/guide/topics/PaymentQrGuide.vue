<template>
  <article class="guide-article">
    <h1>💳 Thanh toán QR & đối soát tự động</h1>
    <p class="lead">Học viên chuyển khoản bằng mã QR của hợp đồng. Hệ thống tự nhận tiền, tạo phiếu thu và duyệt,
      kế toán chỉ cần xử lý các khoản chưa khớp.</p>

    <!-- Mục lục -->
    <nav class="toc">
      <a href="#tong-quan" @click.prevent="go('tong-quan')">1. Tổng quan</a>
      <a href="#ec" @click.prevent="go('ec')">2. Dành cho EC / Tư vấn</a>
      <a href="#hoc-vien" @click.prevent="go('hoc-vien')">3. Dành cho Học viên / Phụ huynh</a>
      <a href="#ke-toan" @click.prevent="go('ke-toan')">4. Dành cho Kế toán</a>
      <a href="#faq" @click.prevent="go('faq')">5. Câu hỏi thường gặp</a>
    </nav>

    <!-- 1. Tổng quan -->
    <section id="tong-quan">
      <h2>1. Tổng quan</h2>
      <div class="flow">
        <div class="flow-step"><b>1</b><span>EC tạo hợp đồng → hệ thống sinh mã QR</span></div>
        <div class="flow-arrow">→</div>
        <div class="flow-step"><b>2</b><span>Gửi QR / link cho học viên qua Zalo</span></div>
        <div class="flow-arrow">→</div>
        <div class="flow-step"><b>3</b><span>Học viên quét QR, chuyển khoản</span></div>
        <div class="flow-arrow">→</div>
        <div class="flow-step"><b>4</b><span>Hệ thống tự tạo & duyệt phiếu thu</span></div>
      </div>
      <ul>
        <li>Mỗi hợp đồng có <b>một mã chuyển khoản riêng</b> (dạng <code>CHAMxxxxxxxx</code>) và <b>một link thanh toán riêng</b>. Link không hết hạn.</li>
        <li>Mã QR <b>không gắn sẵn số tiền</b>: học viên tự nhập số tiền khi chuyển, có thể chuyển <b>toàn bộ</b> hoặc <b>một phần</b> (không vượt quá công nợ).
          Hệ thống tự xác định <b>đặt cọc</b> hay <b>đã đủ phí</b> theo số tiền thực nhận.</li>
        <li>Luồng thu phí thủ công (tạo phiếu thu → kế toán duyệt) <b>vẫn dùng bình thường</b> song song.</li>
      </ul>
    </section>

    <!-- 2. EC -->
    <section id="ec">
      <h2>2. Dành cho EC / Tư vấn</h2>

      <h3>2.1. Lấy mã QR cho hợp đồng</h3>
      <ol>
        <li>Tạo hợp đồng như bình thường. Nếu <b>không</b> nhập phiếu thu ngay, sau khi lưu hệ thống tự mở trang chi tiết hợp đồng kèm cửa sổ <b>"Thanh toán chuyển khoản QR"</b>.</li>
        <li>Với hợp đồng đã có: vào <b>LMS → Danh sách nhập học</b> → mở chi tiết hợp đồng → bấm nút <span class="btn-like warn">Thanh toán QR</span>.</li>
        <li>Cửa sổ hiển thị mã QR, số tài khoản, <b>số tiền còn phải đóng</b> và nội dung chuyển khoản. <b>Không cần chọn</b> đặt cọc hay đóng đủ –
          báo học viên số tiền cần chuyển, hệ thống tự ghi nhận theo số tiền thực nhận.</li>
      </ol>

      <h3>2.2. Gửi cho học viên qua Zalo</h3>
      <table class="tbl">
        <tr><th>Nút</th><th>Tác dụng</th></tr>
        <tr><td><span class="btn-like">Copy nội dung CK</span></td><td>Copy đoạn tin gồm ngân hàng, số tài khoản, số tiền còn phải đóng, nội dung chuyển khoản và link thanh toán → dán vào Zalo.</td></tr>
        <tr><td><span class="btn-like ok">Copy ảnh QR</span></td><td>Copy ảnh mã QR → mở Zalo (máy tính / web) và nhấn <kbd>Ctrl</kbd>+<kbd>V</kbd> để gửi.</td></tr>
        <tr><td><span class="btn-like warn">Chia sẻ (Zalo...)</span></td><td>Trên điện thoại: mở danh sách ứng dụng, chọn Zalo để gửi kèm ảnh QR.</td></tr>
        <tr><td><span class="btn-like line">Tải ảnh QR</span></td><td>Lưu ảnh QR về máy.</td></tr>
        <tr><td><span class="btn-like line">Copy link thanh toán</span></td><td>Link để học viên tự mở trang thanh toán, xem số tiền còn phải đóng và quét QR.</td></tr>
      </table>

      <div class="note warn">
        <b>Quan trọng:</b> nhắc học viên <b>giữ nguyên nội dung chuyển khoản</b> (mã <code>CHAM…</code>). Nếu sửa hoặc xoá nội dung,
        hệ thống không tự nhận ra được và kế toán phải xử lý tay.
      </div>

      <h3>2.3. Có cần tạo phiếu thu không?</h3>
      <ul>
        <li><b>Không cần.</b> Khi học viên chuyển qua QR, hệ thống tự tạo phiếu thu.</li>
        <li>Nếu đã lỡ tạo phiếu thu <b>chuyển khoản</b> đúng bằng số tiền học viên chuyển, hệ thống sẽ <b>dùng luôn phiếu đó</b>, không tạo thêm phiếu.</li>
        <li>Tiền mặt / quẹt thẻ: vẫn tạo phiếu thu thủ công như trước.</li>
      </ul>
    </section>

    <!-- 3. Học viên -->
    <section id="hoc-vien">
      <h2>3. Dành cho Học viên / Phụ huynh</h2>
      <ol>
        <li>Mở link thanh toán trung tâm gửi qua Zalo (không cần đăng nhập). Trang hiển thị tên học viên, học phí và <b>số tiền còn phải đóng</b>.</li>
        <li>Mở ứng dụng ngân hàng → <b>Quét mã QR</b>. Số tài khoản và nội dung chuyển khoản được điền sẵn.</li>
        <li><b>Nhập số tiền</b> muốn đóng: toàn bộ số còn phải đóng hoặc một phần (đặt cọc).</li>
        <li><b>Không sửa nội dung chuyển khoản</b>, xác nhận chuyển.</li>
        <li>Sau khi chuyển thành công, hệ thống tự xác nhận trong vài phút. Có thể mở lại link để xem số tiền còn lại.</li>
      </ol>
      <div class="note">Nếu không quét được QR, có thể chuyển khoản thủ công theo đúng số tài khoản và <b>nội dung chuyển khoản</b> hiển thị trên trang.</div>
    </section>

    <!-- 4. Kế toán -->
    <section id="ke-toan">
      <h2>4. Dành cho Kế toán</h2>

      <h3>4.1. Phiếu thu tự động</h3>
      <ul>
        <li>Phiếu do hệ thống tạo từ giao dịch ngân hàng có nhãn <span class="chip ok">Tự động (CK ngân hàng)</span> trong <b>LMS → Thu phí → Duyệt đóng phí</b>, hình thức "Chuyển khoản", ghi chú có mã giao dịch ngân hàng.</li>
        <li>Phiếu được ghi nhận và cập nhật hợp đồng (đặt cọc / thu đủ, công nợ, phân bổ gói học) <b>giống hệt phiếu duyệt tay</b>; in phiếu thu như bình thường.</li>
        <li>Phiếu <b>đã duyệt hoặc đã từ chối</b> thì không sửa / duyệt lại / từ chối lại được nữa (tránh lệch số liệu).</li>
      </ul>

      <h3>4.2. Màn "Đối soát ngân hàng"</h3>
      <p>Vào <b>LMS → Thu phí → Đối soát ngân hàng</b>. Các trạng thái:</p>
      <table class="tbl">
        <tr><th>Trạng thái</th><th>Ý nghĩa</th></tr>
        <tr><td><span class="chip danger">Cần đối soát</span></td><td>Hệ thống chưa tự xử lý được → kế toán cần kiểm tra. <b>Việc hằng ngày là xử lý hết mục này.</b></td></tr>
        <tr><td><span class="chip primary">Mới</span></td><td>Vừa nhận, đang chờ xử lý (thường chỉ vài phút).</td></tr>
        <tr><td><span class="chip ok">Đã khớp</span></td><td>Đã ghi nhận vào phiếu thu (bấm số phiếu để xem).</td></tr>
        <tr><td><span class="chip dark">Bỏ qua</span></td><td>Không phải tiền học phí, tiền ra, hoặc đã được đánh dấu bỏ qua.</td></tr>
      </table>

      <p>Các thao tác trên mỗi giao dịch:</p>
      <ul>
        <li>✉️ <b>Xem email gốc</b>: xem nội dung thông báo ngân hàng.</li>
        <li>🔗 <b>Gán vào hợp đồng</b>: tìm hợp đồng (mã HĐ, tên / mã HS, SĐT) → chọn <b>Tạo phiếu thu mới</b> hoặc <b>Gắn vào phiếu chờ duyệt</b> cùng số tiền → hệ thống tạo phiếu và duyệt luôn.</li>
        <li>🔄 <b>Chạy lại tự khớp</b>: dùng sau khi đã xử lý nguyên nhân (vd đã duyệt/từ chối phiếu thủ công liên quan).</li>
        <li>⛔ <b>Bỏ qua</b>: tiền không phải học phí, bắt buộc ghi lý do.</li>
        <li>➕ <b>Thêm GD tay</b>: khi thấy tiền trên sao kê nhưng hệ thống chưa nhận được thông báo. Nhập đúng <b>mã giao dịch ngân hàng</b> để tránh trùng.</li>
      </ul>

      <h3>4.3. Các trường hợp "Cần đối soát" và cách xử lý</h3>
      <table class="tbl">
        <tr><th>Lý do hiển thị</th><th>Cách xử lý</th></tr>
        <tr><td>Không tìm thấy mã thanh toán trong nội dung CK</td><td>Học viên sửa / ghi sai nội dung. Đối chiếu tên người chuyển, số tiền → <b>Gán vào hợp đồng</b>.</td></tr>
        <tr><td>Số tiền vượt quá công nợ còn lại</td><td>Học viên chuyển thừa. Liên hệ xử lý theo quy trình hoàn / chuyển tiền thừa; nếu đúng là học phí gói khác thì gán vào hợp đồng đó.</td></tr>
        <tr><td>Hợp đồng đang có phiếu thu chờ duyệt không khớp duy nhất</td><td>Có phiếu thu thủ công chờ duyệt. Kiểm tra: nếu phiếu đó chính là khoản này → <b>Gán</b> và chọn gắn vào phiếu; nếu không → duyệt/từ chối phiếu kia rồi <b>Chạy lại</b>.</td></tr>
        <tr><td>Đã có phiếu thu CK thủ công cùng số tiền đã duyệt – nghi trùng</td><td>Khoản tiền này có thể đã được thu tay. Nếu đúng là trùng → <b>Bỏ qua</b>; nếu là khoản khác → <b>Gán</b>.</td></tr>
        <tr><td>Nghi trùng với giao dịch #…</td><td>Ngân hàng gửi trùng thông báo. Đối chiếu sao kê; nếu trùng → <b>Bỏ qua</b>.</td></tr>
        <tr><td>Phiếu thu #… đã bị từ chối</td><td>Phiếu tự động bị từ chối nhưng tiền vẫn đã vào tài khoản → gán lại cho đúng hợp đồng hoặc bỏ qua kèm lý do.</td></tr>
        <tr><td>Hợp đồng không còn hiệu lực / gói combo quá hạn</td><td>Xử lý theo quy định của trung tâm như với phiếu thu tay.</td></tr>
        <tr><td>Không đọc được số tiền trong email</td><td>Xem email gốc → <b>Thêm GD tay</b> với thông tin đúng → <b>Bỏ qua</b> dòng lỗi.</td></tr>
      </table>

      <h3>4.4. Cảnh báo thu trùng</h3>
      <p>Khi mở một phiếu thu thủ công chờ duyệt mà hợp đồng <b>đã có tiền chuyển khoản tự động cùng số tiền</b>, màn duyệt hiện
        <span class="chip danger">cảnh báo đỏ</span>. Kiểm tra kỹ; nếu trùng hãy <b>Từ chối</b> phiếu thủ công.</p>
    </section>

    <!-- 5. FAQ -->
    <section id="faq">
      <h2>5. Câu hỏi thường gặp</h2>
      <details><summary>Học viên chuyển 2 lần cho cùng một hợp đồng được không?</summary>
        <p>Được. Mỗi lần chuyển được ghi nhận thành một phiếu thu; khi tổng tiền đủ, hợp đồng chuyển sang trạng thái thu đủ phí.</p></details>
      <details><summary>Mã QR có hết hạn không?</summary>
        <p>Không. Mã QR / link dùng được đến khi hợp đồng hết công nợ. Trang thanh toán luôn hiển thị số tiền còn phải đóng mới nhất.</p></details>
      <details><summary>Làm sao biết học viên đặt cọc hay đóng đủ?</summary>
        <p>Hệ thống tự xác định theo số tiền thực nhận: nhỏ hơn công nợ → ghi nhận đặt cọc; bằng công nợ → hợp đồng thu đủ phí; lớn hơn công nợ → chuyển kế toán đối soát.</p></details>
      <details><summary>Sau bao lâu thì hệ thống ghi nhận tiền?</summary>
        <p>Thường trong vài phút sau khi ngân hàng gửi thông báo. Nếu quá lâu, kế toán kiểm tra màn Đối soát ngân hàng hoặc dùng "Thêm GD tay".</p></details>
      <details><summary>Học viên quên ghi nội dung chuyển khoản thì sao?</summary>
        <p>Tiền vẫn vào tài khoản, giao dịch nằm ở mục "Cần đối soát". Kế toán đối chiếu và gán vào đúng hợp đồng.</p></details>
      <details><summary>Có in được phiếu thu tự động không?</summary>
        <p>Có, in tại danh sách Duyệt đóng phí như phiếu thu thường.</p></details>
    </section>
  </article>
</template>

<script>
export default {
  mounted () {
    // Mở từ link có #muc (vd /huong-dan/thanh-toan-qr#ke-toan) → cuộn tới mục đó
    const id = (window.location.hash || '').replace('#', '')
    if (id) this.$nextTick(() => setTimeout(() => this.go(id), 100))
  },
  methods: {
    go (id) {
      const el = document.getElementById(id)
      if (el) window.scrollTo({ top: el.getBoundingClientRect().top + window.pageYOffset - 80, behavior: 'smooth' })
    }
  }
}
</script>

<style scoped>
.guide-article { line-height: 1.65; }
.guide-article h1 { font-size: 1.6rem; font-weight: 700; margin-bottom: 6px; }
.guide-article h2 { font-size: 1.3rem; font-weight: 700; margin: 32px 0 12px; padding-top: 8px; border-top: 1px solid #eee; }
.guide-article h3 { font-size: 1.05rem; font-weight: 700; margin: 20px 0 8px; }
.guide-article ul, .guide-article ol { padding-left: 22px; margin-bottom: 10px; }
.guide-article ul { list-style: disc; }
.guide-article ol { list-style: decimal; }
.guide-article li { margin-bottom: 4px; }
.lead { color: #666; }
.toc { display: flex; flex-wrap: wrap; gap: 8px; margin: 16px 0 8px; }
.toc a { padding: 6px 12px; background: #f4f3ff; color: #7367f0; border-radius: 16px; font-size: .9rem; }
.flow { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin: 12px 0 16px; }
.flow-step { flex: 1; min-width: 150px; display: flex; gap: 8px; align-items: center; background: #f8f8fc; border: 1px solid #ecebfb; border-radius: 10px; padding: 10px 12px; }
.flow-step b { background: #7367f0; color: #fff; border-radius: 50%; width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: .85rem; }
.flow-arrow { color: #bbb; font-size: 1.2rem; }
.tbl { width: 100%; border-collapse: collapse; margin: 8px 0 14px; font-size: .95rem; }
.tbl th, .tbl td { border: 1px solid #eee; padding: 8px 10px; text-align: left; vertical-align: top; }
.tbl th { background: #fafafa; }
.tbl td:first-child { width: 34%; }
.note { background: #f1f7ff; border-left: 4px solid #3b82f6; padding: 10px 14px; border-radius: 6px; margin: 12px 0; }
.note.warn { background: #fff8eb; border-color: #ff9f43; }
.btn-like { display: inline-block; padding: 2px 10px; border-radius: 6px; background: #7367f0; color: #fff; font-size: .85rem; white-space: nowrap; }
.btn-like.ok { background: #28c76f; }
.btn-like.warn { background: #ff9f43; }
.btn-like.line { background: #fff; color: #7367f0; border: 1px solid #7367f0; }
.chip { display: inline-block; padding: 1px 10px; border-radius: 12px; font-size: .85rem; color: #fff; white-space: nowrap; }
.chip.ok { background: #28c76f; } .chip.danger { background: #ea5455; } .chip.primary { background: #7367f0; } .chip.dark { background: #4b4b4b; }
code { background: #f4f4f4; padding: 1px 6px; border-radius: 4px; }
kbd { border: 1px solid #ccc; border-radius: 4px; padding: 0 5px; font-size: .85rem; background: #fafafa; }
details { border: 1px solid #eee; border-radius: 8px; padding: 10px 14px; margin-bottom: 8px; }
details summary { cursor: pointer; font-weight: 600; }
details p { margin: 8px 0 0; color: #555; }
@media (max-width: 768px) {
  .flow-arrow { display: none; }
  .tbl td:first-child { width: 40%; }
}
</style>
