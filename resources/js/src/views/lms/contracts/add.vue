<template>

  <div id="page-users-list">
    <vx-card no-shadow class="mt-5">
      <div class="vx-row">
        <div class="vx-col md:w-1/2 w-full item-first">
          <h5 class="w-full mb-3"><i class="fa-solid fa-user-graduate mr-1"></i> Thông tin học sinh</h5>
          <div class="vx-row">
            <div class="vx-col w-full mb-4">
              <label>Chọn trung tâm <span class="text-danger"> (*)</span></label>
              <vue-select
                    label="name"
                    placeholder="Chọn trung tâm để giới hạn phạm vi tìm kiếm"
                    :options="html.branches.list"
                    v-model="html.branches.item"
                    :searchable="true"
                    language="tv-VN"
                     @input="saveBranch"
                ></vue-select>
            </div>
            <div class="vx-col w-full mb-4" v-if="contract.branch_id">
              <label> Chọn học sinh <span class="text-danger"> (*)</span></label>
              <search
                  :endpoint="filter.search.link"
                  :suggestStudents="filter.search.find"
                  :onSelectStudent="filter.search.action">
              </search>
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Họ tên</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="student_info.name"
                disabled="true"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Mã học sinh</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="student_info.lms_code"
                disabled="true"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Phụ huynh</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="student_info.gud_name1"
                disabled="true"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Số điện thoại</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="student_info.gud_mobile1"
                disabled="true"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Email</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="student_info.gud_email1"
                disabled="true"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Địa chỉ</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="student_info.address"
                disabled="true"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Trung tâm</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="student_info.student_branch_name"
                disabled="true"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>EC</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="student_info.ec_name"
                disabled="true"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>EC Leader</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="student_info.ec_leader_name"
                disabled="true"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Giám đốc trung tâm</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="student_info.ceo_branch_name"
                disabled="true"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Nguồn khách hàng <span class="text-danger"> (*)</span></label>
              <select class="vs-inputx vs-input--input normal src-select" v-model="contract.source_id" :disabled="!contract.student_id" @change="onSourceChange">
                <option value="">Chọn nguồn khách hàng</option>
                <option v-for="src in html.sources" :key="src.id" :value="src.id">{{ src.name }}</option>
              </select>
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Kênh nguồn ngách</label>
              <select class="vs-inputx vs-input--input normal src-select" v-model="contract.source_detail_id" :disabled="!contract.source_id">
                <option value="">{{ html.source_details.length ? 'Chọn kênh nguồn ngách' : 'Không có kênh nguồn ngách' }}</option>
                <option v-for="sd in html.source_details" :key="sd.id" :value="sd.id">{{ sd.name }}</option>
              </select>
            </div>
            <div class="vx-col w-full mb-4">
              <label><i class="fa-solid fa-bullseye text-warning mr-1"></i>Mong muốn / mục tiêu học tập của gia đình</label>
              <textarea class="vs-inputx vs-input--input normal goal-input" rows="2" maxlength="1000" v-model="contract.aspiration" :disabled="!contract.student_id"
                placeholder="VD: thi vào trường chuyên, tự tin giao tiếp... (Giáo viên & CSKH sẽ thấy để dạy/chăm sóc đúng nguyện vọng)"></textarea>
            </div>
          </div>
        </div>
        <div class="vx-col md:w-1/2 w-full item-last">
          <h5 class="w-full mb-3"><i class="fa-solid fa-file-contract mr-1"></i> Thông tin đăng ký học</h5>
          <div class="vx-row">
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Loại hợp đồng <span class="text-danger"> (*)</span></label>
              <select class="vs-inputx vs-input--input normal" v-model="contract.type" @change="loadTuitionFee();">
                <option value="" disabled>Chọn loại hợp đồng</option>
                <option value="0" v-if="disabled_trial==0">Học thử</option>
                <option value="1">Chính thức</option>
              </select>
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label >Khóa học</label>
              <vue-select
                    label="label"
                    placeholder="Chọn khóa học"
                    :options="html.products.list"
                    v-model="html.products.item"
                    :searchable="true"
                    language="tv-VN"
                    @input="saveProduct"
                    :disabled="!(contract.student_id && contract.type!=='')"
                ></vue-select>
            </div>
            <div class="vx-col w-full mb-4">
              <label >Gói học phí</label>
              <vue-select
                    label="name"
                    placeholder="Chọn gói học phí"
                    :options="html.tuition_fee.list"
                    v-model="html.tuition_fee.item"
                    :searchable="true"
                    language="tv-VN"
                    @input="saveTuitionFee"
                    :disabled="!contract.product_id"
                ></vue-select>
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Giá gốc</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                :value="contract.tuition_fee_amount | formatNumber"
                disabled="true"
              />
            </div>
            <!-- <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Giá bán</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                :value="contract.tuition_fee_receivable | formatNumber"
                disabled="true"
              />
            </div> -->
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Số buổi chính thức</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="contract.tuition_fee_session"
                disabled="true"
              />
            </div>
            <!-- TẠM ẨN: MÃ CHIẾT KHẤU
            <div class="vx-col w-full mb-4">
              <label >Mã chiết khấu</label>
              <vue-select
                    label="name"
                    placeholder="Chọn gói học phí"
                    :options="html.discount_codes.list"
                    v-model="html.discount_codes.item"
                    :searchable="true"
                    language="tv-VN"
                    @input="saveDiscountCode"
                ></vue-select>
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Phần trăm chiết khấu(%)</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="contract.discount_code_percent"
                disabled="true"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Số tiền giảm trừ theo mã chiết khấu</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                :value="contract.discount_code_amount | formatNumber"
                disabled="true"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Số buổi học bổng</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="contract.discount_code_session"
                disabled="true"
              />
            </div>
            -->
            <div class="vx-col md:w-1/2 w-full mb-4" v-if="student_info.count_sibling > 0">
              <label> <input type="checkbox" v-model="contract.sibling" @change="caculatorSession">
                Giảm trừ anh chị em học cùng 5%</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                :value="contract.sibling_discount | formatNumber"
                disabled="true"
              />
            </div>
            <!-- TẠM ẨN: MÃ VOUCHER
            <div class="vx-col w-full mb-4">
              <label>Mã voucher</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="contract.coupon_code"
                @change="checkCoupon"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Số tiền voucher</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                :value="contract.coupon_amount | formatNumber"
                disabled="true"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Số buổi học bổng</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="contract.coupon_session"
                disabled="true"
              />
            </div>
            -->
            <!-- TẠM ẨN: CHÍNH SÁCH B2B
              <div class="vx-col w-full mb-4">
                <label >Chính sách B2B</label>
                <vue-select
                      label="title"
                      placeholder="Chọn chính sách cho đối tác B2B"
                      :options="html.b2b_campaign.list"
                      v-model="html.b2b_campaign.item"
                      :searchable="true"
                      language="tv-VN"
                      @input="saveDiscountB2B"
                  ></vue-select>
              </div>
              <div class="vx-col md:w-1/2 w-full mb-4">
                <label>Số tiền giảm B2B</label>
                <input
                  class="vs-inputx vs-input--input normal"
                  type="text"
                  name="title"
                  :value="contract.b2b_amount | formatNumber"
                  disabled="true"
                />
              </div>
              <div class="vx-col md:w-1/2 w-full mb-4">
                <label>Số buổi học bổng B2B</label>
                <input
                  class="vs-inputx vs-input--input normal"
                  type="text"
                  name="title"
                  v-model="contract.b2b_bonus_session"
                  disabled="true"
                />
              </div>
            -->

            <!-- CHÍNH SÁCH ƯU ĐÃI STEMKEY 2026 -->
            <div class="vx-col w-full mb-4" v-if="contract.tuition_fee_id">
              <vx-card no-shadow style="background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 8px;">
                <h5 class="mb-3 font-semibold text-primary">Chính sách ưu đãi STEMKey 2026</h5>

                <!-- CÁCH TÍNH ƯU ĐÃI -->
                <div class="discount-mode-box">
                  <span class="discount-mode-title">Cách tính ưu đãi:</span>
                  <label class="discount-mode-option">
                    <input type="radio" value="cascade" v-model="contract.discount_mode" @change="caculatorSession">
                    <span><b>Giảm dần</b> – ưu đãi sau tính trên số tiền còn lại</span>
                  </label>
                  <label class="discount-mode-option">
                    <input type="radio" value="base" v-model="contract.discount_mode" @change="caculatorSession">
                    <span><b>Theo giá gốc</b> – mọi ưu đãi tính trên giá gốc rồi cộng dồn</span>
                  </label>
                </div>
                
                <div class="vx-row">
                  <div class="vx-col md:w-1/2 w-full mb-3">
                    <span class="text-sm font-medium">Học bổng theo kỳ hạn:</span>
                    <span class="font-bold text-success ml-2">{{ contract.scholarship_percent }}% (-{{ contract.scholarship_amount | formatNumber }} đ)</span>
                  </div>

                  <div class="vx-col md:w-1/2 w-full mb-3" v-if="contract.gift_note">
                    <span class="text-sm font-medium">Quà tặng kèm:</span>
                    <span class="font-bold text-warning ml-2">{{ contract.gift_note }}</span>
                  </div>

                  <div class="vx-col md:w-1/2 w-full mb-3">
                    <label class="flex items-center cursor-pointer">
                      <input type="checkbox" v-model="contract.is_promo_extra" :disabled="Number(contract.number_of_months) < 6" @change="caculatorSession">
                      <span class="ml-2 font-medium">Ưu đãi tháng 11: Tặng thêm 10% (gói ≥ 6 tháng)</span>
                    </label>
                    <span v-if="contract.is_promo_extra" class="text-xs text-success block">Đã giảm thêm 10%: -{{ contract.promo_extra_amount | formatNumber }} đ</span>
                  </div>

                  <div class="vx-col md:w-1/2 w-full mb-3">
                    <label class="flex items-center cursor-pointer">
                      <input type="checkbox" v-model="contract.is_checkin_group" @change="caculatorSession">
                      <span class="ml-2 font-medium">Đăng ký nhóm 3 / Check-in (-{{ contract.checkin_group_percent }}%)</span>
                    </label>
                    <span v-if="contract.is_checkin_group" class="text-xs text-success block">Đã giảm: -{{ contract.checkin_group_amount | formatNumber }} đ</span>
                  </div>

                  <div class="vx-col md:w-1/2 w-full mb-3">
                    <label class="flex items-center cursor-pointer">
                      <input type="checkbox" v-model="contract.is_resident" @change="caculatorSession">
                      <span class="ml-2 font-medium">Khách hàng nội khu (-5% toàn khóa)</span>
                    </label>
                    <span v-if="contract.is_resident" class="text-xs text-success block">Đã giảm nội khu: -{{ contract.resident_amount | formatNumber }} đ</span>
                  </div>
                </div>

                <!-- GIẢM TRỪ KHÁC (nhập tay để khớp số tiền thu thực tế) -->
                <div class="vx-row other-discount-row">
                  <div class="vx-col md:w-1/3 w-full mb-3">
                    <label class="other-discount-label">Giảm trừ khác (đ)</label>
                    <MoneyInput
                      class="vs-inputx vs-input--input normal other-discount-input"
                      v-model="contract.other_discount_amount"
                      placeholder="0"
                      @input="caculatorSession"
                    />
                    <span v-if="Number(contract.other_discount_amount) > 0" class="other-discount-hint">
                      Đã giảm khác: -{{ contract.other_discount_amount | formatNumber }} đ
                    </span>
                  </div>
                  <div class="vx-col md:w-2/3 w-full mb-3">
                    <label class="other-discount-label">
                      Lý do giảm trừ khác <span v-if="Number(contract.other_discount_amount) > 0" class="text-danger">(*)</span>
                    </label>
                    <input
                      type="text"
                      class="vs-inputx vs-input--input normal other-discount-input"
                      v-model="contract.other_discount_note"
                      placeholder="VD: Chính sách riêng được BGĐ duyệt, làm tròn số tiền thu..."
                    />
                  </div>
                </div>
              </vx-card>
            </div>

            <!-- SÁCH & HỌC LIỆU MUA KÈM -->
            <div class="vx-col w-full mb-4" v-if="contract.product_id">
              <vx-card no-shadow style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px;">
                <h5 class="mb-3 font-semibold text-primary">Sách & Học liệu mua kèm (Phiếu thu gộp chung)</h5>
                <div class="vx-row mb-2">
                  <div class="vx-col md:w-8/12 w-full">
                    <vue-select
                      label="name"
                      placeholder="Chọn bộ sách / học liệu cần mua kèm"
                      :options="html.materials.list"
                      v-model="html.materials.item"
                      :searchable="true"
                      language="tv-VN"
                    ></vue-select>
                  </div>
                  <div class="vx-col md:w-4/12 w-full">
                    <vs-button color="primary" type="border" @click="addMaterial">Thêm sách</vs-button>
                  </div>
                </div>

                <table class="table table-bordered w-full text-sm mt-3" v-if="contract.materials && contract.materials.length > 0" style="width: 100%; border-collapse: collapse;">
                  <thead>
                    <tr style="background: #e2e8f0;">
                      <th style="padding: 6px; border: 1px solid #cbd5e1;">Tên sách/Học liệu</th>
                      <th style="padding: 6px; border: 1px solid #cbd5e1; text-align: center;">SL</th>
                      <th style="padding: 6px; border: 1px solid #cbd5e1; text-align: right;">Giá gốc</th>
                      <th style="padding: 6px; border: 1px solid #cbd5e1; text-align: center;">Chiết khấu</th>
                      <th style="padding: 6px; border: 1px solid #cbd5e1; text-align: right;">Thành tiền</th>
                      <th style="padding: 6px; border: 1px solid #cbd5e1; text-align: center;">Xóa</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(m, idx) in contract.materials" :key="idx">
                      <td style="padding: 6px; border: 1px solid #cbd5e1;">{{ m.material_name }}</td>
                      <td style="padding: 6px; border: 1px solid #cbd5e1; text-align: center;">{{ m.quantity }}</td>
                      <td style="padding: 6px; border: 1px solid #cbd5e1; text-align: right;">{{ m.original_price | formatNumber }} đ</td>
                      <td style="padding: 6px; border: 1px solid #cbd5e1; text-align: center;">{{ m.discount_percent }}%</td>
                      <td style="padding: 6px; border: 1px solid #cbd5e1; text-align: right; font-weight: bold;">
                        <template v-if="isCustomMaterial(m)">
                          <input
                            class="custom-book-price"
                            type="text"
                            inputmode="numeric"
                            placeholder="Nhập số tiền"
                            :value="m.final_price ? formatMoneyInput(m.final_price) : ''"
                            @input="onCustomBookPrice(m, $event)"
                          /> đ
                        </template>
                        <template v-else>{{ m.final_price | formatNumber }} đ</template>
                      </td>
                      <td style="padding: 6px; border: 1px solid #cbd5e1; text-align: center;">
                        <vs-button color="danger" type="flat" size="small" icon-pack="feather" icon="icon-trash" @click="removeMaterial(idx)"></vs-button>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </vx-card>
            </div>

            <vs-divider/>
            <div class="vx-col md:w-1/3 w-full mb-4">
              <label>Học phí thực thu</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                :value="contract.tuition_receivable | formatNumber"
                disabled="true"
                style="font-weight: bold; color: #2563eb;"
              />
            </div>
            <div class="vx-col md:w-1/3 w-full mb-4">
              <label>Tiền sách thực thu</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                :value="contract.book_receivable | formatNumber"
                disabled="true"
                style="font-weight: bold; color: #059669;"
              />
            </div>
            <div class="vx-col md:w-1/3 w-full mb-4">
              <label>Tổng (Học phí + Sách)</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                :value="contract.total_amount | formatNumber"
                disabled="true"
                style="font-weight: bold; color: #dc2626; font-size: 15px;"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Tổng số buổi học</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="contract.total_session"
                disabled="true"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Ngày dự kiến học <span class="text-danger"> (*)</span></label>
              <datepicker class="w-full"
                v-model="contract.start_date"
                placeholder="Chọn ngày dự kiến học"
                :lang="datepickerOptions.lang"
                @change="selectDate"
                :not-before="temp_min_date"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Ngày dự kiến kết thúc</label>
              <div class="end-estimate" :title="'Tính theo ngày dự kiến học + tổng số buổi + ' + (endEstimate.basis === 'class' ? 'lịch của lớp đang học' : 'lịch học đăng ký') + ', trừ ngày nghỉ lễ/bảo lưu'">
                <template v-if="endEstimate.date">
                  <i class="fa-regular fa-flag mr-1"></i><b>{{ endEstimateText }}</b>
                  <span class="end-estimate__basis">({{ endEstimate.basis === 'class' ? 'theo lịch lớp' : 'theo lịch đăng ký' }})</span>
                </template>
                <span v-else class="end-estimate__empty">{{ endEstimate.loading ? 'Đang tính...' : (endEstimate.message || 'Chọn ngày dự kiến học và lịch học đăng ký') }}</span>
              </div>
            </div>
            <div class="vx-col w-full mb-4">
              <label>Lịch học đăng ký <span class="text-gray-500 font-normal">(chọn các ca phù hợp)</span></label>
              <registered-schedule-input v-model="contract.registered_schedule" />
            </div>

            <!-- KHOÁ HỌC ĐI KÈM / KHOÁ TẶNG KÈM (sinh thêm HĐ liên kết trong cùng phiếu nhập học) -->
            <div class="vx-col w-full mb-4" v-if="contract.student_id && contract.type == 1">
              <div class="extra-course-box">
                <div class="extra-course-head">
                  <div>
                    <div class="extra-course-title">
                      <i class="fa-solid fa-layer-group text-primary mr-1"></i>
                      Khoá học đi kèm / Khoá tặng kèm <span class="text-gray-500 font-normal">(tuỳ chọn)</span>
                    </div>
                    <div class="extra-course-sub">
                      Dùng khi phụ huynh đăng ký thêm môn thứ 2 hoặc được tặng khoá phụ 0đ (tự động đẩy sang Xếp lớp và gom chung 1 Phiếu in nhập học)
                    </div>
                  </div>
                  <button type="button" class="extra-course-add" @click="addExtraCourse">
                    <i class="fa-solid fa-plus mr-1"></i> Thêm khoá kèm
                  </button>
                </div>

                <div v-for="(ec, idx) in extraCourses" :key="idx" class="extra-course-item">
                  <div class="extra-course-item__top">
                    <span class="extra-course-badge">Khoá đi kèm #{{ idx + 1 }}</span>
                    <div class="extra-course-modes">
                      <label class="extra-mode-opt">
                        <input type="radio" :name="'ec_mode_' + idx" :value="true" v-model="ec.is_gift" @change="onExtraGiftChange(ec)">
                        <span>Khoá tặng kèm (0đ – Chờ xếp lớp ngay)</span>
                      </label>
                      <label class="extra-mode-opt">
                        <input type="radio" :name="'ec_mode_' + idx" :value="false" v-model="ec.is_gift" @change="onExtraGiftChange(ec)">
                        <span>Mua thêm khoá có phí</span>
                      </label>
                    </div>
                    <button type="button" class="att-doc-del" title="Xoá khoá này" @click="removeExtraCourse(idx)">
                      <i class="fa-solid fa-xmark"></i>
                    </button>
                  </div>

                  <div class="vx-row mt-2">
                    <div class="vx-col md:w-1/2 w-full mb-3">
                      <label>Khoá học <span class="text-danger">(*)</span></label>
                      <select class="vs-inputx vs-input--input normal src-select" v-model="ec.product_id" @change="onExtraProductChange(ec)">
                        <option value="">-- Chọn khoá học --</option>
                        <option v-for="p in html.products.list" :key="p.id" :value="p.id">{{ p.name }}</option>
                      </select>
                    </div>
                    <div class="vx-col md:w-1/2 w-full mb-3">
                      <label>Gói phí tham chiếu</label>
                      <select class="vs-inputx vs-input--input normal src-select" v-model="ec.tuition_fee_id" :disabled="!ec.product_id" @change="onExtraFeeChange(ec)">
                        <option value="">-- Chọn gói (hoặc nhập số buổi tay) --</option>
                        <option v-for="f in ec.feeOptions" :key="f.id" :value="f.id">
                          {{ f.name }} ({{ f.session }} buổi · {{ f.price | formatNumber }}đ)
                        </option>
                      </select>
                    </div>
                    <div class="vx-col md:w-1/3 w-full mb-2">
                      <label>Số buổi học <span class="text-danger">(*)</span></label>
                      <input type="number" min="1" class="vs-inputx vs-input--input normal" v-model.number="ec.total_sessions" placeholder="VD: 32" />
                    </div>
                    <div class="vx-col md:w-1/3 w-full mb-2" v-if="!ec.is_gift">
                      <label>Học phí phải đóng (VNĐ)</label>
                      <MoneyInput v-model="ec.must_charge" class="vs-inputx vs-input--input normal" placeholder="Nhập học phí" />
                    </div>
                    <div class="vx-col md:w-1/3 w-full mb-2" v-else>
                      <label>Học phí</label>
                      <input type="text" class="vs-inputx vs-input--input normal" value="0 đ (Tặng kèm)" disabled="true" />
                    </div>
                    <div class="vx-col md:w-1/3 w-full mb-2">
                      <label>Ghi chú khoá kèm</label>
                      <input type="text" class="vs-inputx vs-input--input normal" v-model.trim="ec.note" placeholder="VD: Tặng 4 tháng TTH" />
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="vx-col w-full mb-4">
              <label>Ghi chú</label>
              <textarea class="vs-inputx vs-input--input normal" v-model="contract.note"></textarea>
            </div>
            <!-- Văn bản ngoài ký kèm (phụ lục ký riêng...) → lưu vào Hồ sơ lưu trữ của HS sau khi tạo HĐ -->
            <div class="vx-col w-full mb-4">
              <label>Văn bản đính kèm <span class="text-gray-500 font-normal">(nếu có – phụ lục ký riêng, cam kết...)</span></label>
              <div class="att-docs">
                <div v-for="(d, i) in attachDocs" :key="i" class="att-doc-row">
                  <i class="fa-solid fa-paperclip text-primary"></i>
                  <span class="att-doc-name" :title="d.file.name">{{ d.file.name }}</span>
                  <input class="vs-inputx vs-input--input normal att-doc-note" type="text" maxlength="250" v-model="d.note" placeholder="Tên văn bản (VD: Phụ lục ưu đãi)" />
                  <button type="button" class="att-doc-del" title="Bỏ tệp" @click="attachDocs.splice(i, 1)"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <label class="att-doc-add">
                  <i class="fa-solid fa-plus mr-1"></i> Chọn tệp
                  <input type="file" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.heic,.doc,.docx,.xls,.xlsx" @change="pickAttachDocs" />
                </label>
                <span class="att-doc-hint">PDF, ảnh, Word, Excel – tối đa 20MB/tệp. Tệp được lưu vào tab "Hồ sơ lưu trữ" của học sinh.</span>
              </div>
            </div>
          </div>

          <vs-alert :active.sync="alert.active" class="mb-5" :color="alert.color" closable icon-pack="feather" close-icon="icon-x">
            <div v-html="alert.body"></div>
          </vs-alert>
        </div>
      </div>

      <!-- LÊN PHIẾU THU LẦN ĐẦU -->
      <vs-divider class="my-5" />
      <div class="vx-row" v-if="contract.total_amount > 0">
        <div class="vx-col w-full">
          <vx-card no-shadow style="background: #f0fdf4; border: 1px solid #86efac; border-radius: 8px;">
            <div class="flex items-center mb-3">
              <input type="checkbox" id="create_first_receipt" v-model="has_first_receipt" class="cursor-pointer mr-2" style="width: 18px; height: 18px;" @change="toggleFirstReceipt" />
              <label for="create_first_receipt" class="font-bold text-success cursor-pointer" style="font-size: 15px;">
                <i class="fa-solid fa-receipt mr-1"></i> Lên phiếu thu tiền ngay khi nhập học (Tạo phiếu thu gửi Kế toán duyệt)
              </label>
            </div>
            <div class="vx-row mt-2" v-if="has_first_receipt">
              <div class="vx-col md:w-1/3 w-full mb-3">
                <label>Số tiền thu lần 1 <span class="text-danger">(*)</span></label>
                <div class="flex items-center">
                  <MoneyInput
                    class="vs-inputx vs-input--input normal flex-1"
                    v-model="contract.initial_payment_amount"
                    placeholder="Nhập số tiền thu"
                  />
                  <vs-button size="small" class="ml-2" type="border" @click="contract.initial_payment_amount = contract.total_amount">Đóng đủ</vs-button>
                </div>
              </div>
              <div class="vx-col md:w-1/3 w-full mb-3">
                <label>Hình thức thanh toán</label>
                <select class="vs-inputx vs-input--input normal" v-model="contract.initial_payment_method">
                  <option :value="0">Tiền mặt</option>
                  <option :value="1">Chuyển khoản</option>
                  <option :value="2">Quẹt thẻ tín dụng</option>
                </select>
              </div>
              <div class="vx-col md:w-1/3 w-full mb-3">
                <label>Ngày thu phí</label>
                <datepicker
                  v-model="contract.initial_payment_date"
                  format="YYYY-MM-DD"
                  value-type="format"
                  style="width: 100%"
                  :clearable="false"
                ></datepicker>
              </div>
              <div class="vx-col w-full mb-2">
                <label>Ghi chú phiếu thu</label>
                <input
                  type="text"
                  class="vs-inputx vs-input--input normal"
                  v-model="contract.initial_payment_note"
                  placeholder="VD: Thu học phí lần 1 / Đặt cọc giữ chỗ..."
                />
              </div>
            </div>
          </vx-card>
        </div>
      </div>

      <div class="vx-row mt-5">
        <div class="vx-col w-full text-right">
          <router-link class="btn btn-danger" :to="`/lms/contracts`">
            <vs-button color="dark" type="border" class="mb-2 mr-3" >Hủy</vs-button>
          </router-link>
          <vs-button class="mb-2" color="success" @click="save">Thêm mới</vs-button>
        </div>
      </div>
    </vx-card>
  </div>

</template>

<script>

  import select from 'vue-select'
  import axios from '../../../http/axios.js'
  import u from '../../../until/helper.js'
  import MoneyInput from '../../../components/MoneyInput.vue'
  import datepicker from "vue2-datepicker";
  import moment from 'moment';
  import search from '../../../components/StudentSearch'
  import RegisteredScheduleInput from '../../../components/RegisteredScheduleInput.vue'
  import endDateMixin from './endDateMixin.js'
  
  export default {
    mixins: [endDateMixin],
    components: {
      MoneyInput,
      datepicker,
      "vue-select": select,
      search,
      RegisteredScheduleInput
    },
    data() {
      return {
        attachDocs: [],
        datepickerOptions: {
          closed: true,
          value: "",
          minDate: "",
          lang: {
            days: ["CN", "T2", "T3", "T4", "T5", "T6", "T7"],
            months: [
              "Tháng 1",
              "Tháng 2",
              "Tháng 3",
              "Tháng 4",
              "Tháng 5",
              "Tháng 6",
              "Tháng 7",
              "Tháng 8",
              "Tháng 9",
              "Tháng 10",
              "Tháng 11",
              "Tháng 12"
            ]
          }
        },
        calling:false,
        filter: {
          search: {
              link: 0,
              display: 'hidden',
              find: keyword => this.searchSuggestStudent(keyword),
              action: student => this.selectStudent(student)
          }
        },
        html:{
          sources: [],
          source_details: [],
          branches: {
            item: '',
            list: []
          },
          products: {
            item: '',
            list: []
          },
          tuition_fee:{
            item: '',
            list: []
          },
          discount_codes:{
            item: '',
            list: []
          },
          b2b_campaign:{
            item: '',
            list: []
          },
          materials:{
            item: '',
            list: []
          }
        },
        contract:{
          branch_id:'',
          student_id: '',
          product_id: '',
          type:'',
          tuition_fee_id:'', 
          tuition_fee_amount:'',
          tuition_fee_receivable:'',
          tuition_fee_session:'',
          number_of_months: 0,
          tuition_receivable: 0,
          book_receivable: 0,
          scholarship_percent: 0,
          scholarship_amount: 0,
          is_promo_extra: false,
          promo_extra_percent: 0,
          promo_extra_amount: 0,
          is_checkin_group: false,
          checkin_group_percent: 0,
          checkin_group_amount: 0,
          is_resident: false,
          resident_percent: 0,
          resident_amount: 0,
          discount_mode: 'cascade',
          other_discount_amount: 0,
          other_discount_note: '',
          gift_note: '',
          materials: [],
          discount_code_id:'',
          discount_code:'',
          discount_code_amount:'',
          discount_code_percent:'',
          discount_code_session:'',
          coupon_code_check:0,
          coupon_code:'',
          coupon_amount: '',
          coupon_session: '',
          coupon_percent: '',
          total_amount:'',
          total_session:'',
          start_date:'',
          note:'',
          registered_schedule: [],
          b2b_campaign_id:'',
          b2b_amount:'',
          b2b_bonus_session:'',
          sibling_discount:'',
          sibling: false,
          initial_payment_amount: '',
          initial_payment_method: 1,
          initial_payment_date: moment().format('YYYY-MM-DD'),
          initial_payment_note: '',
          source_id: '',
          source_detail_id: '',
          aspiration: '',
        },
        has_first_receipt: false,
        student_info:{

        },
        alert:{
          active: false,
          body: '',
          color:'',
        },
        extraCourses: [],
        disabled_trial : 0,
        temp_min_date:'',
        temp_last_start_date:'',
      }
    },
    created() {
      const qStudentId = this.$route.query.student_id;
      const qBranchId = this.$route.query.branch_id;

      axios.g(`/api/system/branches-has-user`)
        .then(response => {
          this.html.branches.list = response.data
          if (qBranchId && this.html.branches.list && this.html.branches.list.length) {
            const matchedBranch = this.html.branches.list.find(b => b.id == qBranchId)
            if (matchedBranch) {
              this.html.branches.item = matchedBranch
              this.contract.branch_id = matchedBranch.id
            }
          }
          if (qStudentId) {
            this.autoLoadStudent(qStudentId, this.contract.branch_id || qBranchId || 0)
          }
        })
      axios.g(`/api/system/products`)
        .then(response => {
          this.html.products.list = (response.data || []).map(p => Object.assign({}, p, { label: p.group_name ? p.group_name + ' › ' + p.name : p.name }))
        })
      axios.g(`/api/system/sources`)
        .then(response => {
          this.html.sources = response.data || []
        })
    },
    methods: {
      pickAttachDocs(e) {
        const files = Array.from(e.target.files || [])
        files.forEach(f => {
          if (f.size > 20 * 1024 * 1024) {
            this.$vs.notify({ title: 'Tệp quá lớn', text: `${f.name} vượt quá 20MB`, color: 'danger' })
            return
          }
          this.attachDocs.push({ file: f, note: f.name.replace(/\.[^.]+$/, '') })
        })
        e.target.value = ''
      },
      // Tải lần lượt văn bản đính kèm sau khi tạo HĐ; trả về danh sách tệp lỗi
      async uploadAttachDocs(contractId) {
        const failed = []
        for (const d of this.attachDocs) {
          const fd = new FormData()
          fd.append('file', d.file)
          fd.append('note', (d.note || '').trim() || d.file.name)
          fd.append('student_id', this.contract.student_id)
          fd.append('contract_id', contractId)
          try {
            const res = await axios.p('/api/lms/students/upload-file', fd, { headers: { 'Content-Type': 'multipart/form-data' } })
            if (!res.data || res.data.status !== 1) failed.push(d.file.name)
          } catch (err) {
            failed.push(d.file.name)
          }
        }
        return failed
      },
      autoLoadStudent(student_id, branch_id) {
        this.$vs.loading();
        axios.p(`/api/lms/students/search-contract`, {
          student_id: student_id,
          branch_id: branch_id
        }).then(response => {
          this.$vs.loading.close();
          if (response.data && response.data.length > 0) {
            const student = response.data[0];
            if (!this.contract.branch_id && student.student_branch_id) {
              this.contract.branch_id = student.student_branch_id;
              if (this.html.branches.list && this.html.branches.list.length) {
                const matchedBranch = this.html.branches.list.find(b => b.id == student.student_branch_id);
                if (matchedBranch) {
                  this.html.branches.item = matchedBranch;
                }
              }
            }
            this.selectStudent(student);
          }
        }).catch(e => {
          this.$vs.loading.close();
          console.log(e);
        });
      },
      searchSuggestStudent(keyword) {
        if (keyword && keyword.length >= 3 && this.calling === false) {
          this.calling = true
          return new Promise((resolve, reject) => {
            axios.p(`/api/lms/students/search-contract`,{
              branch_id: this.contract.branch_id,
              keyword: keyword
            }).then((response) => {
                const resp = response.data.length ? response.data : [{
                    label: 'Không tìm thấy',
                    branch_name: 'Không có kết quả nào phù hợp'
                }]
                this.calling = false
                resolve(resp)
            }).catch(e => console.log(e))
          })
        }
      },
      selectStudent(student) {
        if (!student || !student.student_id) return;
        this.disabled_trial = student.disabled_trial;
        this.student_info = student
        this.contract.student_id = student.student_id
        this.discount_code_id=''
        this.discount_code=''
        this.discount_code_amount=''
        this.discount_code_percent=''
        this.discount_code_session=''
        this.coupon_code_check=0
        this.coupon_code=''
        this.coupon_amount= ''
        this.coupon_session= ''
        this.coupon_percent= ''
        this.total_amount=''
        this.total_session=''
        this.start_date=''
        this.note=''
        this.b2b_campaign_id=''
        this.b2b_amount=''
        this.b2b_bonus_session=''
        this.sibling_discount=''
        this.sibling= false
        this.contract.type =''
        this.temp_min_date = new Date(student.last_start_date)
        this.temp_last_start_date = student.last_start_date
        this.contract.source_id = student.source_id ? Number(student.source_id) : ''
        this.contract.aspiration = student.aspiration || ''
        this.loadSourceDetails(student.source_detail_id ? Number(student.source_detail_id) : '')
      },
      onSourceChange() {
        this.loadSourceDetails('')
      },
      loadSourceDetails(selectedId) {
        this.contract.source_detail_id = ''
        this.html.source_details = []
        if (!this.contract.source_id) return
        axios.g(`/api/system/source_detail?source_id=${this.contract.source_id}`)
          .then(response => {
            this.html.source_details = response.data || []
            if (selectedId && this.html.source_details.some(x => Number(x.id) === Number(selectedId))) {
              this.contract.source_detail_id = selectedId
            }
          })
      },
      saveBranch(data = null){
        if (data && typeof data === 'object') {
          const branch_id = data.id
          this.contract.branch_id = branch_id
        }else{
          this.contract.branch_id = ""
        }
        this.student_info = {}
        this.contract.student_id=""
        this.contract.source_id = ''
        this.contract.source_detail_id = ''
        this.html.source_details = []
      },
      saveProduct(data = null){
        if (data && typeof data === 'object') {
          const product_id = data.id
          this.contract.product_id = product_id
          this.loadTuitionFee();
          this.loadMaterialsForProduct();
        }else{
          this.contract.product_id = ""
          this.html.tuition_fee.list =[]
          this.html.materials.list = []
        }
        this.resetTuitionFee()
        this.html.tuition_fee.item =''
      },
      resetTuitionFee(){
        this.contract.tuition_fee_id = ''
        this.contract.tuition_fee_amount = ''
        this.contract.tuition_fee_receivable = ''
        this.contract.session = ''
        this.contract.number_of_months = 0
        this.contract.scholarship_percent = 0
        this.contract.scholarship_amount = 0
        this.contract.promo_extra_amount = 0
        this.contract.checkin_group_amount = 0
        this.contract.resident_amount = 0
        this.contract.gift_note = ''
        this.contract.materials = []
      },
      saveTuitionFee(data = null){
        if (data && typeof data === 'object') {
          const tuition_fee_id = data.id
          this.contract.tuition_fee_id = tuition_fee_id
          this.contract.tuition_fee_amount = data.price
          this.contract.tuition_fee_receivable = data.receivable
          this.contract.tuition_fee_session = data.session
          this.contract.number_of_months = data.number_of_months || 0
          this.applyStemkeyPolicy(data.number_of_months, this.contract.product_id)
          this.loadMaterialsForProduct()
          this.loadDiscountCode();
          this.caculatorSession();
          this.loadB2BCampaign();
        }else{
          this.contract.tuition_fee_id = ""
          this.contract.number_of_months = 0
          this.contract.scholarship_percent = 0
          this.contract.gift_note = ''
        }
      },
      // Nhóm sản phẩm (TTD Toán tư duy = Ucrea/I.G/Black Hole, TA, TTH) – lấy từ /api/system/products, chưa có thì theo id cũ
      productGroupOf(productId) {
        const p = (this.html.products.list || []).find(x => x.id == productId)
        if (p && p.group_code) return p.group_code
        return ({ 1: 'TTD', 2: 'TTD', 5: 'TTD', 3: 'TA', 4: 'TTH' })[Number(productId)] || ''
      },
      applyStemkeyPolicy(months, productId) {
        let scholarship = 0;
        let checkin = 0;
        let gift = '';
        months = Number(months);
        productId = Number(productId);

        const group = this.productGroupOf(productId);
        if (group === 'TTD') {
          if (months === 3) {
            scholarship = 0; checkin = 5; gift = '';
          } else if (months === 6) {
            scholarship = 10; checkin = 5; gift = '2 buổi/tuần/3 tháng STEMKey homework';
          } else if (months === 12) {
            scholarship = 20; checkin = 5; gift = '2 buổi/tuần/6 tháng STEMKey homework';
          } else if (months === 24) {
            scholarship = 30; checkin = 10; gift = '2 buổi/tuần/12 tháng STEMKey homework';
          }
        } else if (group === 'TTH') {
          if (months === 1) {
            scholarship = 0; checkin = 0; gift = '';
          } else if (months === 6) {
            scholarship = 10; checkin = 3; gift = '';
          } else if (months === 9) {
            scholarship = 10; checkin = 5; gift = '';
          }
        } else if (group === 'TA') {
          if (months === 4) {
            scholarship = 5; checkin = 5; gift = '2 buổi/tuần/3 tháng kèm bài tập';
          } else if (months === 6) {
            scholarship = 10; checkin = 5; gift = '';
          } else if (months === 8) {
            scholarship = 10; checkin = 5; gift = '2 buổi/tuần/6 tháng kèm bài tập';
          } else if (months === 12) {
            scholarship = 20; checkin = 5; gift = '2 buổi/tuần/10 tháng kèm bài tập';
          } else if (months === 24) {
            scholarship = 30; checkin = 5; gift = '2 buổi/tuần/12 tháng kèm bài tập';
          }
        }

        this.contract.scholarship_percent = scholarship;
        this.contract.checkin_group_percent = checkin;
        this.contract.gift_note = gift;
      },
      loadMaterialsForProduct() {
        if (!this.contract.product_id) {
          this.html.materials.list = [];
          return;
        }
        axios.p('/api/lms/contracts/load-materials', {
          product_id: this.contract.product_id,
          package_months: this.contract.number_of_months || null
        }).then(res => {
          this.html.materials.list = res.data;
        }).catch(err => console.log(err));
      },
      addMaterial() {
        const item = this.html.materials.item;
        if (!item || !item.id) {
          this.$vs.notify({
            title: 'Chưa chọn sách',
            text: 'Vui lòng chọn bộ sách trước khi bấm thêm!',
            color: 'warning'
          });
          return;
        }
        if (this.isCustomMaterial(item)) {
          // Tiền sách tự điền: không chiết khấu, người lên HĐ nhập số tiền ở cột Thành tiền
          this.contract.materials.push({
            material_id: item.id,
            material_name: item.name,
            material_code: item.code,
            quantity: 1,
            package_months: Number(this.contract.number_of_months) || 0,
            original_price: 0,
            discount_percent: 0,
            final_price: 0
          });
          this.html.materials.item = '';
          this.caculatorSession();
          return;
        }
        let discountRate = 0;
        const months = Number(this.contract.number_of_months) || Number(item.package_months) || 3;
        if (months >= 24) discountRate = 20;
        else if (months >= 12) discountRate = 15;
        else if (months >= 6) discountRate = 10;
        else if (months >= 3) {
          discountRate = (this.productGroupOf(this.contract.product_id) === 'TTH') ? 10 : 5;
        }

        const origPrice = Number(item.unit_price) || 0;
        const finalPrice = Math.round(origPrice * (1 - discountRate / 100));

        this.contract.materials.push({
          material_id: item.id,
          material_name: item.name,
          quantity: 1,
          package_months: months,
          original_price: origPrice,
          discount_percent: discountRate,
          final_price: finalPrice
        });

        this.html.materials.item = '';
        this.caculatorSession();
      },
      isCustomMaterial(m) {
        return !!m && (m.material_code === 'BK_CUSTOM' || m.code === 'BK_CUSTOM');
      },
      formatMoneyInput(v) {
        return String(Math.round(Number(v) || 0)).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
      },
      onCustomBookPrice(m, e) {
        const amount = Number(String(e.target.value || '').replace(/\D/g, '')) || 0;
        m.original_price = amount;
        m.final_price = amount;
        e.target.value = amount ? this.formatMoneyInput(amount) : '';
        this.caculatorSession();
      },
      removeMaterial(index) {
        this.contract.materials.splice(index, 1);
        this.caculatorSession();
      },
      loadTuitionFee(){
        if (this.contract.type == 0){
          this.temp_min_date = new Date()
        } else {
          this.temp_min_date = new Date(this.temp_last_start_date)
        }
        if(this.contract.product_id){
          this.$vs.loading();
          axios.p(`/api/lms/contracts/load-tuition-fee`,{
            branch_id: this.contract.branch_id,
            product_id: this.contract.product_id,
            type_contract: this.contract.type
          }).then((response) => {
            this.$vs.loading.close();
            this.html.tuition_fee.list = response.data
          }).catch(e => console.log(e))
        }
      },
      loadDiscountCode(){
        this.$vs.loading();
        axios.p(`/api/lms/contracts/load-discount-code`,{
          tuition_fee_id: this.contract.tuition_fee_id
        }).then((response) => {
          this.$vs.loading.close();
          this.html.discount_codes.list = response.data
        }).catch(e => console.log(e))
      },
      saveDiscountCode(data = null){
        if (data && typeof data === 'object') {
          const discount_code_id = data.id
          this.contract.discount_code_id = discount_code_id
          this.contract.discount_code = data.code
          this.contract.discount_code_percent = data.percent
          this.contract.discount_code_amount = data.discount
          this.contract.discount_code_session = data.bonus_sessions
        }else{
          this.contract.discount_code_id = ""
          this.contract.discount_code_percent = ""
          this.contract.discount_code = ""
          this.contract.discount_code_amount = ""
          this.contract.discount_code_session = ""
        }
        this.caculatorSession()
      },
      saveDiscountB2B(data = null){
        console.log(data);
        if (data && typeof data === 'object') {
          const b2b_campaign_id = data.id
          this.contract.b2b_campaign_id = b2b_campaign_id
          this.contract.b2b_amount = data.amount
          this.contract.b2b_bonus_session = data.bonus_session
        }else{
          this.contract.b2b_campaign_id = ""
          this.contract.b2b_amount = ""
          this.contract.b2b_bonus_session = ""
        }
        this.caculatorSession()
      },
      loadB2BCampaign(){
        this.$vs.loading();
        axios.p(`/api/marketing/b2b/campaigns/load-b2b-campaign`,{
          tuition_fee_id: this.contract.tuition_fee_id,
          student_id: this.contract.student_id
        }).then((response) => {
          this.$vs.loading.close();
          this.html.b2b_campaign.list = response.data
        }).catch(e => console.log(e))
      },
      checkCoupon(){
        if(this.contract.coupon_code){
          this.$vs.loading.close();
          this.contract.coupon_code_check = 0;
          axios.p(`/api/lms/contracts/check-coupon`,{
            coupon_code: this.contract.coupon_code,
            student_id: this.contract.student_id,
          }).then((response) => {
            this.$vs.loading.close();
            if(response.data.status == 0){
              this.$vs.notify({
                title: 'Lỗi',
                text: response.data.message,
                iconPack: 'feather',
                icon: 'icon-alert-circle',
                color: 'warning'
              })
              this.contract.coupon_amount = 0
              this.contract.coupon_session = 0
              this.contract.coupon_percent = 0,
              this.caculatorSession()
            }else{
              this.contract.coupon_code_check = 1;
              this.contract.coupon_amount = response.data.data.coupon_amount
              this.contract.coupon_session = response.data.data.coupon_session
              this.contract.coupon_percent = response.data.data.coupon_percent
              this.caculatorSession()
            }
          }).catch(e => console.log(e))
        }else{
          this.contract.coupon_amount = 0
          this.contract.coupon_session = 0
          this.contract.coupon_percent = 0,
          this.caculatorSession()
        }
      },
      selectDate(date){
        if (date) {
          this.contract.start_date = moment(date).format("YYYY-MM-DD");
        }
      },
      caculatorSession(){
        const basePrice = Number(this.contract.tuition_fee_amount) || 0;
        
        // Cách tính ưu đãi STEMKey: 'cascade' = Giảm dần (mỗi ưu đãi tính trên số còn lại sau ưu đãi trước)
        //                          'base'    = Theo giá gốc (mọi ưu đãi đều tính trên giá gốc rồi cộng dồn)
        const isBaseMode = this.contract.discount_mode === 'base';
        let currentTuition = basePrice;
        const calcDiscount = (percent) => {
          const discountBase = isBaseMode ? basePrice : currentTuition;
          return Math.round(discountBase * percent / 100);
        };

        // 1. Học bổng kỳ hạn
        const scholarshipPercent = Number(this.contract.scholarship_percent) || 0;
        const scholarshipAmount = calcDiscount(scholarshipPercent);
        this.contract.scholarship_amount = scholarshipAmount;
        currentTuition = Math.max(0, currentTuition - scholarshipAmount);

        // 2. Ưu đãi tháng 11 (Tặng thêm 10% nếu gói >= 6 tháng)
        let promoExtraAmount = 0;
        if (this.contract.is_promo_extra && Number(this.contract.number_of_months) >= 6) {
          this.contract.promo_extra_percent = 10;
          promoExtraAmount = calcDiscount(10);
        } else {
          this.contract.promo_extra_percent = 0;
        }
        this.contract.promo_extra_amount = promoExtraAmount;
        currentTuition = Math.max(0, currentTuition - promoExtraAmount);

        // 3. Đăng ký nhóm 3 / Check-in
        let checkinAmount = 0;
        if (this.contract.is_checkin_group && Number(this.contract.checkin_group_percent) > 0) {
          checkinAmount = calcDiscount(Number(this.contract.checkin_group_percent));
        }
        this.contract.checkin_group_amount = checkinAmount;
        currentTuition = Math.max(0, currentTuition - checkinAmount);

        // 4. Cư dân nội khu (5%)
        let residentAmount = 0;
        if (this.contract.is_resident) {
          this.contract.resident_percent = 5;
          residentAmount = calcDiscount(5);
        } else {
          this.contract.resident_percent = 0;
        }
        this.contract.resident_amount = residentAmount;
        currentTuition = Math.max(0, currentTuition - residentAmount);

        // 5. Giảm trừ anh chị em học cùng (5%)
        if (this.contract.sibling) {
          this.contract.sibling_discount = Math.round(currentTuition * 5 / 100);
        } else {
          this.contract.sibling_discount = 0;
        }
        currentTuition = Math.max(0, currentTuition - Number(this.contract.sibling_discount || 0));

        // 6. Voucher / Coupon
        if (this.contract.coupon_percent && Number(this.contract.coupon_percent) > 0) {
          this.contract.coupon_amount = Math.round(currentTuition * Number(this.contract.coupon_percent) / 100);
        }
        currentTuition = Math.max(0, currentTuition - Number(this.contract.coupon_amount || 0));

        // 7. B2B
        currentTuition = Math.max(0, currentTuition - Number(this.contract.b2b_amount || 0));

        // 8. Mã chiết khấu thủ công
        currentTuition = Math.max(0, currentTuition - Number(this.contract.discount_code_amount || 0));

        // 9. Giảm trừ khác (nhập tay, không vượt quá học phí còn lại)
        let otherDiscount = Math.max(0, Math.round(Number(this.contract.other_discount_amount) || 0));
        if (otherDiscount > currentTuition) {
          otherDiscount = currentTuition;
          this.contract.other_discount_amount = otherDiscount;
        }
        currentTuition = currentTuition - otherDiscount;

        this.contract.tuition_receivable = currentTuition;

        // 9. Tiền sách & Học liệu mua kèm
        let bookReceivable = 0;
        if (this.contract.materials && this.contract.materials.length > 0) {
          bookReceivable = this.contract.materials.reduce((sum, item) => sum + Number(item.final_price || 0), 0);
        }
        this.contract.book_receivable = bookReceivable;

        // Tổng tiền thanh toán (Học phí + Sách)
        this.contract.total_amount = this.contract.tuition_receivable + this.contract.book_receivable;

        // Số tiền thu lần 1: không tự điền (sale tự nhập), chỉ chặn khi vượt tổng mới
        const initPay = Number(this.contract.initial_payment_amount) || 0;
        if (initPay > this.contract.total_amount) {
          this.contract.initial_payment_amount = this.contract.total_amount;
        }

        // Tổng số buổi học
        this.contract.total_session = Number(this.contract.tuition_fee_session || 0) + 
          Number(this.contract.discount_code_session || 0) + 
          Number(this.contract.coupon_session || 0) + 
          Number(this.contract.b2b_bonus_session || 0);
      },
      toggleFirstReceipt() {
        // Không tự điền số tiền thu lần 1 – sale tự nhập để tránh nhầm
      },
      addExtraCourse() {
        this.extraCourses.push({
          is_gift: true,
          product_id: '',
          tuition_fee_id: '',
          feeOptions: [],
          total_sessions: '',
          must_charge: 0,
          note: '',
        });
      },
      removeExtraCourse(idx) {
        this.extraCourses.splice(idx, 1);
      },
      onExtraGiftChange(ec) {
        if (ec.is_gift) {
          ec.must_charge = 0;
        } else if (ec.tuition_fee_id) {
          const f = (ec.feeOptions || []).find(x => String(x.id) === String(ec.tuition_fee_id));
          if (f) ec.must_charge = Number(f.receivable || f.price || 0);
        }
      },
      onExtraProductChange(ec) {
        ec.tuition_fee_id = '';
        ec.feeOptions = [];
        if (!ec.product_id || !this.contract.branch_id) return;
        axios.p('/api/lms/contracts/load-tuition-fee', {
          branch_id: this.contract.branch_id,
          product_id: ec.product_id,
          type_contract: 1,
        }).then(res => {
          ec.feeOptions = Array.isArray(res.data) ? res.data : [];
        }).catch(() => {
          ec.feeOptions = [];
        });
      },
      onExtraFeeChange(ec) {
        const f = (ec.feeOptions || []).find(x => String(x.id) === String(ec.tuition_fee_id));
        if (!f) return;
        ec.total_sessions = Number(f.session || 0);
        ec.must_charge = ec.is_gift ? 0 : Number(f.receivable || f.price || 0);
      },
      save() {
        let mess = "";
        let resp = true;
        if (this.contract.branch_id == "") {
          mess += " - Trung tâm không được để trống<br/>";
          resp = false;
        }
        if (this.contract.student_id == "") {
          mess += " - Học sinh không được để trống<br/>";
          resp = false;
        }
        if (this.contract.student_id != "" && !this.contract.source_id) {
          mess += " - Nguồn khách hàng không được để trống<br/>";
          resp = false;
        }
        if (this.contract.type == "") {
          mess += " - Loại hợp đồng không được để trống<br/>";
          resp = false;
        }
        if (this.contract.product_id == "") {
          mess += " - Khóa học không được để trống<br/>";
          resp = false;
        }
        if (this.contract.tuition_fee_id == "") {
          mess += " - Gói học phí không được để trống<br/>";
          resp = false;
        }
        if (this.contract.start_date == "") {
          mess += " - Ngày dự kiến học không được để trống<br/>";
          resp = false;
        }
        if (this.has_first_receipt && !(Number(this.contract.initial_payment_amount) > 0)) {
          mess += " - Vui lòng nhập Số tiền thu lần 1<br/>";
          resp = false;
        }
        if (this.has_first_receipt && Number(this.contract.initial_payment_amount) > Number(this.contract.total_amount)) {
          mess += " - Số tiền thu lần 1 không được vượt quá tổng thanh toán<br/>";
          resp = false;
        }
        if (Number(this.contract.other_discount_amount) > 0 && !String(this.contract.other_discount_note || '').trim()) {
          mess += " - Vui lòng nhập lý do giảm trừ khác<br/>";
          resp = false;
        }
        if ((this.contract.materials || []).some(m => this.isCustomMaterial(m) && !(Number(m.final_price) > 0))) {
          mess += " - Vui lòng nhập số tiền cho mục Tiền sách (tự điền)<br/>";
          resp = false;
        }
        if (!resp) {
          this.alert.color = 'danger'
          this.alert.body = mess;
          this.alert.active = true;
          return false;
        }
        for (let i = 0; i < this.extraCourses.length; i++) {
          const ec = this.extraCourses[i];
          if (!ec.product_id || !Number(ec.total_sessions) || Number(ec.total_sessions) <= 0) {
            this.$vs.notify({
              title: 'Thiếu thông tin khoá đi kèm',
              text: `Vui lòng chọn khoá học và nhập số buổi (> 0) cho Khoá đi kèm #${i + 1}`,
              color: 'warning',
            });
            return false;
          }
        }
        if (!this.has_first_receipt) {
          this.contract.initial_payment_amount = 0;
        }
        const payload = Object.assign({}, this.contract, {
          extra_courses: this.extraCourses.map(ec => ({
            is_gift: !!ec.is_gift,
            product_id: Number(ec.product_id),
            tuition_fee_id: ec.tuition_fee_id ? Number(ec.tuition_fee_id) : 0,
            total_sessions: Number(ec.total_sessions),
            must_charge: ec.is_gift ? 0 : Number(ec.must_charge || 0),
            note: ec.note || '',
          })),
        });
        this.$vs.loading()
        axios.p("/api/lms/contracts/add", payload)
        .then(async (response) => {
          const contractId = response.data && response.data.contract_id
          let failed = []
          if (contractId && this.attachDocs.length) failed = await this.uploadAttachDocs(contractId)
          this.$vs.loading.close();
          this.$vs.notify({
            title: 'Thành Công',
            text: response.data.message,
            color: 'success',
            iconPack: 'feather',
            icon: 'icon-check'
          })
          if (failed.length) {
            this.$vs.notify({ title: 'Chưa tải được văn bản', text: failed.join(', ') + ' – vui lòng tải lại ở trang chi tiết hợp đồng', color: 'warning', time: 8000 })
            this.$router.push(`/lms/contracts/${contractId}/detail`)
            return
          }
          this.$router.push('/lms/contracts')
        })
        .catch((e) => {
          console.log(e);
          this.$vs.loading.close();
        });
      }
    },
  }
</script>

<style scoped>
.att-docs { display: flex; flex-direction: column; gap: 8px; }
.att-doc-row { display: flex; align-items: center; gap: 8px; padding: 6px 10px; border: 1.5px solid #cbd5e1; border-radius: 8px; background: #fff; }
.att-doc-name { font-size: 14px; font-weight: 600; color: #334155; max-width: 260px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.att-doc-note { flex: 1; min-width: 160px; }
.att-doc-del { width: 30px; height: 30px; border-radius: 6px; border: 1.5px solid #fecaca; background: #fef2f2; color: #dc2626; cursor: pointer; font-size: 14px; flex-shrink: 0; }
.att-doc-del:hover { background: #fee2e2; }
.att-doc-add { align-self: flex-start; display: inline-flex; align-items: center; height: 36px; padding: 0 14px; border: 1.5px dashed #7367f0; border-radius: 8px; color: #5e50ee; font-size: 14px; font-weight: 600; cursor: pointer; background: #fff; }
.att-doc-add:hover { background: rgba(115, 103, 240, 0.08); }
.att-doc-add input { display: none; }
.att-doc-hint { font-size: 13px; color: #64748b; }
.extra-course-box { border: 1.5px dashed #a5b4fc; background: #f8fafc; border-radius: 10px; padding: 14px; }
.extra-course-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.extra-course-title { font-size: 15px; font-weight: 700; color: #1e293b; }
.extra-course-sub { font-size: 13px; color: #64748b; margin-top: 2px; }
.extra-course-add { display: inline-flex; align-items: center; height: 36px; padding: 0 14px; border: 1.5px solid #7367f0; border-radius: 8px; background: #7367f0; color: #fff; font-size: 13.5px; font-weight: 600; cursor: pointer; white-space: nowrap; }
.extra-course-add:hover { background: #5e50ee; }
.extra-course-item { margin-top: 12px; padding: 12px; background: #ffffff; border: 1.5px solid #e2e8f0; border-radius: 8px; }
.extra-course-item__top { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; padding-bottom: 8px; border-bottom: 1px solid #f1f5f9; }
.extra-course-badge { display: inline-flex; align-items: center; padding: 3px 10px; border-radius: 999px; background: #ede9fe; color: #5b21b6; font-size: 13px; font-weight: 700; white-space: nowrap; }
.extra-course-modes { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; flex: 1; }
.extra-mode-opt { display: inline-flex; align-items: center; gap: 6px; font-size: 13.5px; font-weight: 600; color: #334155; cursor: pointer; margin: 0; }
.end-estimate { min-height: 38px; display: flex; align-items: center; flex-wrap: wrap; gap: 4px; padding: 6px 10px; font-size: 14px; color: #3730a3; background: #f1f5f9; border: 1px dashed #cbd5e1; border-radius: 5px; cursor: not-allowed; }
.end-estimate__basis { font-size: 13px; color: #64748b; }
.end-estimate__empty { font-size: 13px; color: #94a3b8; font-style: italic; }
.goal-input { width: 100%; font-size: 14px; resize: vertical; }
.src-select { font-size: 14px; background: #ffffff; border: 1.5px solid #cbd5e1; cursor: pointer; }
.src-select:focus { border-color: #7367f0; box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.15); }
.src-select:disabled { background: #f1f5f9; border: 1px dashed #cbd5e1; color: #94a3b8; cursor: not-allowed; }
  .discount-mode-box {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px 20px;
    margin-bottom: 14px;
    padding: 10px 12px;
    background: #ffffff;
    border: 1.5px solid #cbd5e1;
    border-radius: 6px;
    font-size: 14px;
  }
  .discount-mode-title {
    font-weight: 600;
    white-space: nowrap;
  }
  .discount-mode-option {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
  }
  .discount-mode-option input[type="radio"] {
    width: 16px;
    height: 16px;
    cursor: pointer;
  }
  .discount-mode-option input[type="radio"]:disabled {
    cursor: not-allowed;
  }
  .other-discount-row {
    margin-top: 8px;
    padding-top: 12px;
    border-top: 1px dashed #cbd5e1;
  }
  .other-discount-label {
    display: block;
    font-size: 14px;
    font-weight: 500;
    margin-bottom: 4px;
  }
  .other-discount-input {
    width: 100%;
    font-size: 14px;
    background: #ffffff;
    border: 1.5px solid #cbd5e1 !important;
  }
  .other-discount-input:focus {
    border-color: #7367f0 !important;
    box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.15);
  }
  .other-discount-input:disabled {
    background: #f1f5f9;
    border: 1px dashed #cbd5e1 !important;
    color: #94a3b8;
    cursor: not-allowed;
  }
  .other-discount-hint {
    display: block;
    margin-top: 4px;
    font-size: 13px;
    color: #16a34a;
  }

.custom-book-price {
  width: 130px;
  padding: 4px 8px;
  font-size: 14px;
  font-weight: bold;
  text-align: right;
  background: #ffffff;
  border: 1.5px solid #cbd5e1;
  border-radius: 6px;
  cursor: text;
}
.custom-book-price:focus {
  outline: none;
  border: 2px solid #7367f0;
  box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.15);
}
</style>
