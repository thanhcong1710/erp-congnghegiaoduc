<template>
  <div class="ct-print">
    <div v-if="error" class="ct-msg ct-msg--err">{{ error }}</div>
    <div v-else-if="!loaded" class="ct-msg">Đang tải phiếu đăng ký nhập học...</div>
    <table v-else class="ct-frame">
      <!-- thead/tfoot lặp lại ở mọi trang khi in -->
      <thead><tr><td><print-header :info="info" @loaded="onImgLoaded" /></td></tr></thead>
      <tfoot><tr><td><div class="ct-foot-space"></div></td></tr></tfoot>
      <tbody>
        <!-- ===================== TRANG 1–2: PHIẾU ĐĂNG KÝ ===================== -->
        <tr><td>
          <h1 class="ct-title">PHIẾU ĐĂNG KÝ NHẬP HỌC</h1>

          <h3 class="ct-h">I. THÔNG TIN HỌC SINH</h3>
          <div class="ct-row">
            <span class="ct-f ct-grow"><b>Họ tên học sinh:</b> <span class="ct-v">{{ c.student_name }}</span></span>
            <span class="ct-f">Giới tính: {{ box(c.gender_code === 'M') }}Nam {{ box(c.gender_code === 'F') }}Nữ</span>
          </div>
          <div class="ct-row">
            <span class="ct-f">Ngày sinh: <span class="ct-v ct-w1">{{ c.date_of_birth }}</span></span>
            <span class="ct-f ct-grow">Đang học tại trường: <span class="ct-v">{{ c.school }}</span></span>
            <span class="ct-f">Lớp: <span class="ct-v ct-w1">{{ c.school_grade }}</span></span>
          </div>
          <div class="ct-row"><span class="ct-f ct-grow">Địa chỉ nhà: <span class="ct-v">{{ c.address }}</span></span></div>
          <div class="ct-row"><span class="ct-f ct-grow">Trung tâm con đã từng theo học về bồi dưỡng kỹ năng (nếu có): <span class="ct-v"></span></span></div>

          <h3 class="ct-h">II. THÔNG TIN PHỤ HUYNH</h3>
          <template v-for="(g, i) in guardians">
            <div class="ct-row" :key="'g1' + i">
              <span class="ct-f ct-grow">{{ i + 1 }}. Họ và tên {{ g.label }}: <span class="ct-v">{{ g.name }}</span></span>
              <span class="ct-f">Ngày sinh: <span class="ct-v ct-w1">{{ g.birth }}</span></span>
              <span class="ct-f">SĐT: <span class="ct-v ct-w2">{{ g.mobile }}</span></span>
            </div>
            <div class="ct-row" :key="'g2' + i">
              <span class="ct-f ct-grow">Email: <span class="ct-v">{{ g.email }}</span></span>
              <span class="ct-f ct-grow">Nghề nghiệp: <span class="ct-v">{{ g.job }}</span></span>
            </div>
          </template>
          <div class="ct-row"><span class="ct-f ct-grow">3. Người giám hộ khác không phải bố/mẹ: <span class="ct-v"></span></span></div>
          <div class="ct-row">
            <span class="ct-f ct-grow">SĐT: <span class="ct-v"></span></span>
            <span class="ct-f ct-grow">Nghề nghiệp: <span class="ct-v"></span></span>
          </div>

          <h3 class="ct-h">III. THÔNG TIN LIÊN HỆ</h3>
          <div class="ct-row ct-opts">Kênh liên lạc với phụ huynh: <span>☐ Zalo</span><span>☐ Email</span><span>☐ Gọi điện</span></div>
          <div class="ct-row ct-opts">Người nhận kết quả học tập của con: <span>☐ Bố</span><span>☐ Mẹ</span><span>☐ Người giám hộ khác</span></div>
          <div class="ct-row"><span class="ct-f ct-grow">Lưu ý đặc biệt: <span class="ct-v"></span></span></div>
          <div class="ct-row">Thông tin người đăng ký đón con:</div>
          <div class="ct-row" v-for="n in 3" :key="'pick' + n">
            <span class="ct-f ct-grow">Người đón con {{ n }}: Họ và tên: <span class="ct-v"></span></span>
            <span class="ct-f">Số điện thoại: <span class="ct-v ct-w2"></span></span>
            <span class="ct-f">Quan hệ: <span class="ct-v ct-w1"></span></span>
          </div>

          <h3 class="ct-h">IV. ĐĂNG KÝ KHOÁ HỌC</h3>
          <div class="ct-row"><span class="ct-f ct-grow">Nay, tôi làm đơn này với nguyện vọng đăng ký cho cháu <span class="ct-v"><b>{{ c.student_name }}</b></span></span></div>
          <div class="ct-row"><span class="ct-f ct-grow">được nhập học tại Trung tâm <span class="ct-v">STEMKey cơ sở {{ info.branch_area }}</span></span></div>

          <table class="ct-course">
            <tr>
              <td rowspan="2" class="ct-course__lbl">Khoá học đăng ký:</td>
              <td>{{ box(hasCourse('TA')) }} Tiếng Anh</td>
              <td>{{ box(hasCourse('TTH')) }} Tiền tiểu học</td>
              <td>
                <div class="ct-center">Phát triển năng lực tư duy toàn diện</div>
                <div class="ct-tdd">
                  <span>{{ box(hasCourse('UCREA')) }} Ucrea</span>
                  <span>{{ box(hasCourse('IG')) }} Bright IG</span>
                  <span>{{ box(hasCourse('BH')) }} Black Hole</span>
                </div>
              </td>
            </tr>
            <tr>
              <td colspan="3">
                <div v-for="(cr, ci) in coursesList" :key="cr.id || ci">
                  <b>{{ cr.product_name }}</b><template v-if="cr.number_of_months"> – gói {{ cr.number_of_months }} tháng</template><template v-if="cr.total_sessions"> ({{ cr.total_sessions }} buổi)</template><template v-if="cr.is_gift"> <i>[Tặng kèm 0đ]</i></template><template v-if="cr.code"> – HĐ {{ cr.code }}</template>
                </div>
              </td>
            </tr>
          </table>
          <div class="ct-box">
            <div class="ct-row"><span class="ct-f ct-grow">Địa điểm học: <span class="ct-v">{{ info.address }}</span></span></div>
            <div class="ct-row">
              <span class="ct-f ct-grow">Thời lượng khoá học: <span class="ct-v">{{ durationText }}</span> (Tổng số buổi học: <b>{{ totalSessionsText }}</b>)</span>
            </div>
            <div class="ct-row">
              <span class="ct-f ct-grow">Ngày dự kiến học: <span class="ct-v">{{ c.start_date }}</span></span>
              <span class="ct-f ct-grow">Ngày dự kiến kết thúc: <span class="ct-v">{{ c.end_date }}</span></span>
            </div>
          </div>
        </td></tr>

        <tr class="ct-break"><td>
          <p class="ct-para">Tôi cam kết thực hiện đúng “Nội quy nhập học” trong thời gian con học tại Trung tâm. Tôi đồng ý cho STEMKey sử dụng thông tin và hình ảnh của con tôi cho các tài liệu truyền thông với điều kiện STEMKey sẽ không gây bất cứ ảnh hưởng nào cho cháu.</p>
          <div class="ct-sign-one">
            <div><i>{{ info.city || 'Hà Nội' }}, ngày {{ dd }} tháng {{ mm }} năm {{ yyyy }}</i></div>
            <b>PHỤ HUYNH</b>
            <i>(Ký và ghi rõ họ tên)</i>
          </div>

          <h3 class="ct-h">V. XÁC NHẬN TỪ TRUNG TÂM</h3>
          <div class="ct-row">
            <span class="ct-f ct-grow">Tư vấn viên: <span class="ct-v">{{ c.ec_name }}</span></span>
            <span class="ct-f">Mã số TVV: <span class="ct-v ct-w1">{{ c.ec_code }}</span></span>
            <span class="ct-f ct-grow">Trung tâm: <span class="ct-v">{{ c.branch_name }}</span></span>
          </div>
          <div class="ct-row">
            <span class="ct-f ct-grow">Mã học sinh: <span class="ct-v">{{ c.lms_code }}</span></span>
            <span class="ct-f ct-grow">Lớp: <span class="ct-v">{{ c.class_name }}</span></span>
          </div>
          <div class="ct-row">
            <span class="ct-f ct-grow">Giá trị khoá học: <span class="ct-v">{{ money(totals.init_tuition_fee_amount) }}</span></span>
            <span class="ct-f ct-grow">Học phí sau ưu đãi: <span class="ct-v">{{ money(totals.must_charge) }}</span></span>
          </div>
          <div class="ct-row" v-if="(c.discounts || []).length"><span class="ct-f ct-grow">Ưu đãi áp dụng: <span class="ct-v">{{ c.discounts.join('; ') }}</span></span></div>
          <div class="ct-row" v-if="(c.materials || []).length">
            <span class="ct-f ct-grow">Sách/học liệu kèm theo: <span class="ct-v">{{ c.materials.map(m => m.material_name + ' (' + money(m.final_price) + ')').join('; ') }}</span></span>
          </div>
          <div class="ct-row">
            <span class="ct-f">Số tiền đã đóng: <span class="ct-v ct-w2">{{ money(totals.total_charged) }}</span></span>
            <span class="ct-f">Số tiền còn lại: <span class="ct-v ct-w2">{{ money(totals.debt_amount) }}</span></span>
            <span class="ct-f ct-grow">Thời gian hoàn phí: <span class="ct-v"></span></span>
          </div>
          <div class="ct-row"><span class="ct-f ct-grow">Thông tin hoá đơn: <span class="ct-v"></span></span></div>
          <div class="ct-pay">
            <div>Phương thức thanh toán: Tiền mặt/chuyển khoản</div>
            <div>+ Tiền mặt: Liên phiếu thu tiền có đủ chữ ký của Phó/Trưởng chi nhánh, đóng dấu trung tâm STEMKey và dấu “Đã thu tiền”</div>
            <div>+ Chuyển khoản: Tài khoản nhận thanh toán học phí:</div>
            <div>{{ info.company }} – Số TK: <b>{{ info.bank_account }}</b></div>
            <div>Tại: {{ info.bank_name }}.</div>
            <div>+ Nội dung chuyển khoản: <b>{{ (c.student_name || '[HỌ TÊN HỌC VIÊN]').toUpperCase() }} – {{ (c.product_name || '[TÊN KHÓA HỌC]').toUpperCase() }}</b></div>
          </div>
          <div class="ct-row">
            <span class="ct-f ct-grow">Lịch học đăng ký: <span class="ct-v">{{ scheduleText }}</span></span>
            <span class="ct-f ct-grow">Người giới thiệu: <span class="ct-v"></span></span>
          </div>
          <div class="ct-row"><span class="ct-f ct-grow">Điểm kiểm tra năng lực tư duy (Placement Test): <span class="ct-v"></span></span></div>
          <div class="ct-row ct-opts">Nguồn khách hàng:
            <span v-for="s in sourceOpts" :key="s">{{ box(sourceIs(s)) }} {{ s }}</span>
          </div>
          <div class="ct-row"><span class="ct-f ct-grow">{{ box(sourceOther !== '') }} Nguồn khác: <span class="ct-v">{{ sourceOther }}</span></span></div>

          <div class="ct-signs">
            <div><b>Tư vấn viên</b><i>(Ký và ghi rõ họ tên)</i><span class="ct-sign-name">{{ c.ec_name }}</span></div>
            <div><b>Thu ngân</b><i>(Ký và ghi rõ họ tên)</i></div>
          </div>
        </td></tr>

        <!-- ===================== TRANG 3–5: QUY ĐỊNH NHẬP HỌC ===================== -->
        <tr class="ct-break"><td>
          <div class="ct-sec"><span class="ct-sec__no">I.</span>HỌC PHÍ</div>
          <table class="ct-fee">
            <tr><th>Khóa học/Thời lượng</th><th>1 tháng</th><th>3 tháng</th><th>6 tháng</th><th>9 tháng</th><th>12 tháng</th><th>24 tháng</th></tr>
            <tr v-for="r in feeRows" :key="r.name">
              <th>{{ r.name }}</th>
              <td v-for="(v, k) in r.prices" :key="k" :class="{ 'is-na': v === '-' }">{{ v }}</td>
            </tr>
          </table>

          <div class="ct-sec"><span class="ct-sec__no">II.</span>CHÍNH SÁCH ƯU ĐÃI &amp; MIỄN GIẢM</div>
          <ul class="ct-rule">
            <li>Tặng balo xinh xắn cho bé.</li>
            <li>Đóng học phí 06 tháng: Giảm 10%.</li>
            <li>Đóng học phí 12 tháng: Giảm 20%. Đóng học phí 24 tháng: Giảm 30%. Học sinh nội khu: Giảm thêm 5%.</li>
            <li>Gia đình có 02 anh/chị/em ruột cùng theo học: Giảm 15% học phí cho bé thứ hai.</li>
            <li>Gia đình có 02 bé sinh đôi hoặc từ 03 anh/chị/em trở lên cùng theo học: Giảm 20% học phí cho mỗi bé.</li>
          </ul>

          <div class="ct-sec"><span class="ct-sec__no">III.</span>NỘI QUY NHẬP HỌC TẠI STEMKEY</div>
          <div class="ct-rule">
            <div>1. Thời lượng chương trình: 02 buổi/tuần</div>
            <div>2. Số lượng Học sinh (HS) tối đa/lớp:</div>
            <ul>
              <li>12 HS/lớp với chương trình Ucrea Level 2</li>
              <li>16 HS/lớp với các Level còn lại của chương trình Ucrea</li>
              <li>18 HS/lớp với chương trình Bright IG (IG), Black Hole (BH)</li>
              <li>15 HS/lớp với chương trình Tiếng Anh (độ tuổi mầm non: 12 HS/lớp)</li>
            </ul>
            <div>3. Để đảm bảo hiệu quả giờ học, HS phải đi học đúng giờ (đến lớp học trước tối thiểu 5 phút).</div>
            <div>4. Trong trường hợp cần thiết, Phụ huynh (PH) trao đổi trực tiếp với giáo viên phụ trách lớp hoặc các bộ phận liên quan tại Trung tâm (TT) để được hỗ trợ.</div>
          </div>
        </td></tr>

        <tr class="ct-break"><td>
          <div class="ct-sec"><span class="ct-sec__no">IV.</span>QUY ĐỊNH ĐẶT CỌC</div>
          <ul class="ct-rule">
            <li>Số tiền đặt cọc tối thiểu bằng 10% giá trị gói học phí, nhưng không thấp hơn 1.000.000 VNĐ.</li>
            <li>Chính sách ưu đãi được áp dụng theo chính sách có trong thời điểm giữ chỗ.</li>
            <li>Trong vòng 60 ngày, phụ huynh được quyền chuyển toàn bộ số tiền đặt cọc ban đầu cho học sinh khác. Học sinh nhận chuyển cọc phải là học sinh mới (chưa đặt cọc/đóng phí tại STEMKEY) hoặc anh/chị/em ruột, và được áp dụng chính sách ưu đãi tại thời điểm giữ chỗ.</li>
            <li>Sau 60 ngày kể từ ngày đặt cọc, nếu phụ huynh chưa hoàn thiện học phí thì khoản tiền đặt cọc tối thiểu sẽ hết hiệu lực và không được hoàn lại. Nếu số tiền đặt cọc lớn hơn mức cọc tối thiểu thì phần chênh lệch chỉ được phép chuyển cho học sinh mới.</li>
            <li>HS nhận cọc được phép chuyển phí.</li>
          </ul>

          <div class="ct-sec"><span class="ct-sec__no">V.</span>QUY ĐỊNH CHUYỂN PHÍ</div>
          <ul class="ct-rule">
            <li>Với HS chưa đi học: Số học phí được chuyển nhượng bằng toàn bộ số học phí đã nộp trừ 1.000.000 VNĐ (phí chuyển nhượng) và các chi phí ngân hàng phát sinh bao gồm phí quẹt thẻ, phí trả góp… (nếu có).</li>
            <li>Với HS đã đi học: Số học phí được chuyển nhượng bằng số phí còn lại (sau khi tính tròn đầu sách) trừ 1.000.000 VNĐ (phí chuyển nhượng) và các chi phí ngân hàng phát sinh bao gồm phí quẹt thẻ, phí trả góp… (nếu có).</li>
            <li>HS nhận chuyển học phí là HS mới (chưa đặt cọc/đóng phí tại STEMKey) hoặc là anh/chị/em ruột của HS đang theo học tại hệ thống trung tâm STEMKey. Chuyển phí chỉ chuyển tiền không chuyển thời lượng học. HS nhận chuyển phí (trừ trường hợp anh/chị/em ruột) sẽ phải đóng thêm tiền cho tròn gói phí và không được nhận chương trình khuyến mãi đặc biệt áp dụng tại thời điểm đăng ký.</li>
            <li>HS đã nhận chuyển phí không được chuyển phí cho HS khác.</li>
            <li>Học bổng chỉ có giá trị chuyển nhượng với trường hợp anh/chị/em ruột.</li>
            <li>STEMKey không áp dụng chính sách rút phí.</li>
          </ul>

          <div class="ct-sec"><span class="ct-sec__no">VI.</span>QUY ĐỊNH HỌC BÙ</div>
          <div class="ct-rule">
            <div>1. Điều kiện: PH thông báo nghỉ học tới STEMKey trước 2-4 tiếng trước khi lớp học bắt đầu.</div>
            <ul>
              <li>Số buổi học bù tối đa: 03 buổi/quý. Trường hợp HS nghỉ học nhưng PH không thông báo cho TT, HS sẽ mất phí buổi học đó và không được sắp xếp học bù.</li>
              <li>Trường hợp HS nghỉ ốm và có xác nhận của bệnh viện: HS sẽ được bù tất cả các buổi đã nghỉ.</li>
            </ul>
            <div>2. Sắp xếp lịch học bù: STEMKey sẽ liên hệ với PH để sắp xếp thời gian phù hợp cho HS và Giáo viên, buổi học bù phải trước buổi học tuần tiếp theo. Nếu HS không đến đúng lịch đã thoả thuận, HS sẽ mất quyền được học bù buổi học đó.</div>
            <div>3. Trong trường hợp xảy ra các sự kiện bất khả kháng (dịch bệnh, thời tiết xấu,…) có công lệnh của Bộ Giáo dục hoặc có thông báo của STEMKey, TT sẽ tổ chức lớp học bù và thông báo tới PH.</div>
          </div>
        </td></tr>

        <tr class="ct-break"><td>
          <div class="ct-sec"><span class="ct-sec__no">VII.</span>QUY ĐỊNH BẢO LƯU</div>
          <div class="ct-rule">
            <div>1. Thủ tục bảo lưu.</div>
            <ul>
              <li>PH có nhu cầu bảo lưu làm đơn bảo lưu. Đơn bảo lưu chỉ được tính là hợp lệ khi có chữ ký xác nhận của PH và đại diện trung tâm.</li>
              <li>Trong trường hợp PH không hoàn thiện đơn bảo lưu, yêu cầu bảo lưu bị huỷ và STEMKey vẫn tiếp tục tính phí cho HS.</li>
            </ul>
            <div>2. Thời hạn bảo lưu:</div>
            <ul>
              <li>STEMKey cho phép đăng ký bảo lưu đối với HS mua gói học 12 tháng trở lên.</li>
              <li>Thời gian bảo lưu 01 lần: Bảo lưu giữ chỗ (tối đa 04 buổi và trong 01 đầu sách); Bảo lưu không giữ chỗ (từ 05 buổi đến tối đa 03 tháng).</li>
              <li>Trong trường hợp PH muốn gia hạn bảo lưu hoặc có đề xuất khác, PH cần liên hệ TT tối thiểu 7 ngày trước ngày kết thúc bảo lưu để được tư vấn và hỗ trợ. Sau thời gian bảo lưu mà HS không quay lại học, STEMKey sẽ tiếp tục tính số phí còn lại đến hết gói phí.</li>
              <li>STEMKey không giới hạn số lần bảo lưu, tuy nhiên tại thời điểm HS quay lại học nếu quá độ tuổi học của STEMKey thì sẽ không được STEMKey hoàn trả số học phí còn lại của gói phí.</li>
              <li>Học sinh quay lại học tính từ đầu sách mới.</li>
            </ul>
          </div>

          <div class="ct-sec"><span class="ct-sec__no">VIII.</span>QUY ĐỊNH VỀ ĐẢM BẢO AN TOÀN CHO HỌC SINH</div>
          <ul class="ct-rule">
            <li>PH đăng ký người đưa/đón HS từ buổi học đầu tiên.</li>
            <li>Người đưa/đón HS phải đưa đón HS ở địa điểm quy định của TT. PH cần đưa đón con đúng giờ. Thời gian đón con không muộn quá 30 phút từ lúc tan ca học. Trường hợp quá 30 phút sau giờ tan lớp, PH chưa thu xếp đến đón con, PH cần gọi điện thông báo qua hotline của TT.</li>
          </ul>

          <div class="ct-agree">
            <div>Tôi là Phụ huynh của cháu: <b>{{ c.student_name }}</b></div>
            <div>Tôi đã đọc và đồng ý với nội dung quy định của Trung tâm STEMKey cơ sở {{ info.branch_area }}.</div>
          </div>
          <div class="ct-signs">
            <div><b>PHỤ HUYNH HỌC SINH</b><i>(Ký và ghi rõ họ tên)</i></div>
            <div><b>ĐẠI DIỆN TRUNG TÂM</b><i>(Ký và ghi rõ họ tên)</i></div>
          </div>
        </td></tr>
      </tbody>
    </table>

    <!-- Chân trang xanh (lặp lại mỗi trang khi in) -->
    <div v-if="loaded && !error" class="ct-footer">
      <span><i class="fa-solid fa-phone"></i> {{ info.hotline }}</span>
      <span><i class="fa-solid fa-globe"></i> {{ info.website }}</span>
      <span><i class="fa-solid fa-envelope"></i> {{ info.email }}</span>
    </div>
  </div>
</template>

<script>
import axios from '../../../http/axios.js'
import PrintHeader from './PrintHeader.vue'
import { scheduleLabels } from '../../../until/registeredSchedule.js'

/** Phiếu đăng ký nhập học + Quy định nhập học – theo mẫu giấy STEMKey (A4 dọc). Tự in khi dữ liệu + ảnh đã tải xong. */
export default {
  name: 'PrintContract',
  components: { PrintHeader },
  data() {
    return {
      c: {}, loaded: false, error: '', imgLoaded: false, printed: false,
      sourceOpts: ['Website', 'Facebook', 'Bạn bè', 'Thư của trung tâm', 'Tờ rơi'],
      // Bảng học phí theo mẫu Quy định nhập học (cập nhật khi trung tâm đổi giá)
      feeRows: [
        { name: 'STEMKey MATH', prices: ['2.100.000', '6.300.000', '12.600.000', '-', '25.200.000', '50.400.000'] },
        { name: 'Tiền Tiểu Học CLC', prices: ['1.200.000', '-', '7.200.000', '10.800.000', '-', '-'] },
        { name: 'Tiếng Anh STEM', prices: ['2.500.000', '7.500.000', '15.000.000', '-', '30.000.000', '60.000.000'] },
      ],
    }
  },
  computed: {
    info() { return this.c.print_info || {} },
    pc() { return String(this.c.product_code || '').toUpperCase() },
    coursesList() {
      if (Array.isArray(this.c.courses) && this.c.courses.length) return this.c.courses
      return [{
        id: this.c.id || 0,
        code: this.c.code || '',
        product_code: this.c.product_code || '',
        product_name: this.c.product_name || '',
        number_of_months: this.c.number_of_months || '',
        total_sessions: this.c.total_sessions || 0,
        is_gift: Number(this.c.must_charge || 0) === 0,
      }]
    },
    totals() {
      if (this.coursesList.length > 1 && this.c.group_totals) return this.c.group_totals
      return {
        init_tuition_fee_amount: this.c.init_tuition_fee_amount || this.c.tuition_fee_price || 0,
        must_charge: this.c.must_charge || 0,
        total_charged: this.c.total_charged || 0,
        debt_amount: this.c.debt_amount || 0,
      }
    },
    durationText() {
      if (this.coursesList.length <= 1) return (this.c.number_of_months || '....') + ' tháng'
      return this.coursesList.map(cr => `${cr.product_name}: ${cr.number_of_months || '?'} tháng`).join('; ')
    },
    totalSessionsText() {
      if (this.coursesList.length <= 1) return this.c.total_sessions || '....'
      return this.coursesList.reduce((s, cr) => s + Number(cr.total_sessions || 0), 0)
    },
    dd() { return (this.c.created_at || '').substring(8, 10) },
    mm() { return (this.c.created_at || '').substring(5, 7) },
    yyyy() { return (this.c.created_at || '').substring(0, 4) },
    scheduleText() { return scheduleLabels(this.c.registered_schedule || '').join('; ') },
    /** 2 phụ huynh: xếp Bố trước, Mẹ sau theo giới tính; chưa rõ giới tính ghi "Bố/Mẹ" */
    guardians() {
      const c = this.c
      const list = [1, 2].map(n => ({
        gender: c['gud_gender' + n], name: c['gud_name' + n] || '', birth: c['gud_birth_day' + n] || '',
        mobile: c['gud_mobile' + n] || '', email: c['gud_email' + n] || '', job: c['gud_job' + n] || '',
      }))
      const isF = g => ['F', 'f', '0', 0, 'Nữ'].includes(g.gender)
      const isM = g => ['M', 'm', '1', 1, 'Nam'].includes(g.gender)
      list.sort((a, b) => (isM(b) ? 1 : 0) - (isM(a) ? 1 : 0))
      return list.map(g => Object.assign(g, { label: isM(g) ? 'Bố' : (isF(g) ? 'Mẹ' : 'Bố/Mẹ') }))
    },
    sourceOther() {
      const s = String(this.c.source_name || '').trim()
      return s && !this.sourceOpts.some(o => this.sourceIs(o)) ? s : ''
    },
  },
  created() {
    axios.g(`/api/lms/contracts/print/${this.$route.params.id}`)
      .then(res => {
        const d = res.data || {}
        if (d.status === 0) { this.error = d.message || 'Không tìm thấy hợp đồng'; return }
        this.c = d
        this.loaded = true
        this.tryPrint()
      })
      .catch(() => { this.error = 'Không tải được phiếu đăng ký nhập học' })
  },
  methods: {
    hasCourse(code) {
      const target = String(code || '').toUpperCase()
      return this.coursesList.some(cr => String(cr.product_code || '').toUpperCase() === target)
    },
    box(on) { return on ? '☑' : '☐' },
    money(v) {
      const n = Number(v || 0)
      return n ? n.toLocaleString('vi-VN') + ' đ' : '0 đ'
    },
    sourceIs(opt) {
      const s = String(this.c.source_name || '').toLowerCase()
      return !!s && s.indexOf(opt.toLowerCase()) !== -1
    },
    onImgLoaded() { this.imgLoaded = true; this.tryPrint() },
    tryPrint() {
      if (this.printed || !this.loaded || !this.imgLoaded || this.error) return
      this.printed = true
      this.$nextTick(() => setTimeout(() => window.print(), 150))
    },
  },
}
</script>

<style>
@page { size: A4 portrait; margin: 8mm 12mm 6mm; }
@media print {
  html, body, #app, .layout--full-page { margin: 0 !important; padding: 0 !important; height: auto !important; min-height: 0 !important; }
}
</style>
<style scoped>
.ct-print { background: #fff; color: #111; font-family: 'Times New Roman', Times, serif; font-size: 15px; line-height: 1.45; }
.ct-msg { padding: 40px; text-align: center; color: #64748b; font-size: 15px; }
.ct-msg--err { color: #dc2626; }
.ct-frame { width: 100%; max-width: 190mm; margin: 0 auto; border-collapse: collapse; }
.ct-frame > thead > tr > td, .ct-frame > tbody > tr > td, .ct-frame > tfoot > tr > td { padding: 0; border: 0; vertical-align: top; }
.ct-foot-space { height: 14mm; }
.ct-title { text-align: center; font-size: 24px; font-weight: 700; margin: 10px 0 6px; }
.ct-h { font-size: 16px; font-weight: 700; margin: 8px 0 2px; }
.ct-row { display: flex; align-items: flex-end; gap: 10px; margin: 3px 0; }
.ct-f { display: inline-flex; align-items: flex-end; white-space: nowrap; }
.ct-grow { flex: 1; min-width: 0; }
.ct-v { flex: 1; min-width: 20px; border-bottom: 1px dotted #444; padding: 0 4px; white-space: normal; }
.ct-w1 { flex: none; min-width: 90px; }
.ct-w2 { flex: none; min-width: 120px; }
.ct-opts span { margin-left: 28px; white-space: nowrap; }
.ct-course { width: 100%; border-collapse: collapse; margin: 6px 0 4px; }
.ct-course td { border: 1px solid #333; padding: 5px 8px; vertical-align: top; }
.ct-course__lbl { width: 22%; vertical-align: middle !important; }
.ct-center { text-align: center; }
.ct-tdd { display: flex; justify-content: space-around; flex-wrap: wrap; gap: 6px; margin-top: 3px; }
.ct-box { border: 1px solid #333; padding: 4px 8px; }
.ct-para { margin: 10px 0; text-align: justify; }
.ct-sign-one { margin-left: auto; width: 50%; text-align: center; display: flex; flex-direction: column; min-height: 32mm; }
.ct-pay { margin: 4px 0; }
.ct-signs { display: flex; justify-content: space-around; text-align: center; margin-top: 12px; min-height: 34mm; }
.ct-signs > div { display: flex; flex-direction: column; }
.ct-signs i { font-size: 14px; }
.ct-sign-name { margin-top: auto; font-weight: 700; }
.ct-sec { display: inline-flex; align-items: center; gap: 10px; margin: 10px 0 6px; padding: 4px 18px 4px 10px; background: #1fa64a; color: #fff; font-weight: 700; font-size: 15px; clip-path: polygon(0 0, 100% 0, 96% 100%, 0 100%); -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.ct-sec__no { font-size: 17px; }
.ct-rule { border: 1px solid #333; padding: 6px 10px 6px 24px; margin: 0 0 4px; text-align: justify; }
.ct-rule ul { padding-left: 18px; margin: 2px 0; }
.ct-rule li { margin: 2px 0; }
div.ct-rule { padding-left: 10px; }
div.ct-rule ul { padding-left: 32px; list-style: disc; }
ul.ct-rule { list-style: disc; }
.ct-fee { width: 100%; border-collapse: collapse; text-align: center; font-weight: 700; }
.ct-fee th, .ct-fee td { border: 1px solid #333; padding: 8px 4px; }
.ct-fee tr:first-child th { background: #d9f2e1; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.ct-fee td.is-na { background: #d9d9d9; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.ct-agree { margin-top: 14px; }
.ct-footer { display: none; }
@media print {
  .ct-break { break-before: page; page-break-before: always; }
  .ct-footer { display: flex; position: fixed; left: 0; right: 0; bottom: 0; height: 10mm; align-items: center; justify-content: space-around; background: #1fa64a; color: #fff; font-size: 13px; font-weight: 700; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  .ct-footer i { margin-right: 6px; }
}
</style>
