<template>

  <div id="page-users-list">
    <vx-card no-shadow class="mt-5">
      <div class="vx-row">
        <div class="vx-col md:w-1/2 w-full item-first">
          <h5 class="w-full mb-3"><i class="fa-solid fa-user-graduate mr-1"></i> Thông tin học sinh</h5>
          <div class="vx-row">
            <div class="vx-col w-full mb-4">
              <label>Chọn trung tâm <span class="text-danger"> (*)</span></label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="contract.branch_name"
                disabled="true"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Họ tên</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="contract.name"
                disabled="true"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Mã học sinh</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="contract.lms_code"
                disabled="true"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Phụ huynh</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="contract.gud_name1"
                disabled="true"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Số điện thoại</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="contract.gud_mobile1"
                disabled="true"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Email</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="contract.gud_email1"
                disabled="true"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Địa chỉ</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="contract.address"
                disabled="true"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Trung tâm</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="contract.branch_name"
                disabled="true"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>EC</label>
              <vue-select
                v-if="contract.can_edit_all"
                label="label"
                placeholder="Chọn EC"
                :options="html.ecs.list"
                v-model="html.ecs.ec"
                :searchable="true"
                :clearable="false"
                @input="selectEc"
              ></vue-select>
              <input
                v-else
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="contract.ec_name"
                disabled="true"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>EC Leader</label>
              <vue-select
                v-if="contract.can_edit_all"
                label="label"
                placeholder="Chọn EC Leader"
                :options="ecLeaderOptions"
                v-model="html.ecs.leader"
                :searchable="true"
                :clearable="false"
                @input="selectEcLeader"
              ></vue-select>
              <input
                v-else
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="contract.ec_leader_name"
                disabled="true"
              />
            </div>
            <div class="vx-col w-full mb-4" v-if="contract.can_edit_all && ecChanged">
              <div class="ec-transfer-note">
                <i class="fa-solid fa-right-left mr-1"></i>
                Đổi EC: hợp đồng, doanh thu đã thu (phiếu thu đã duyệt) và các báo cáo tổng hợp của hợp đồng này sẽ chuyển sang EC mới.
              </div>
              <label class="ec-transfer-check">
                <input type="checkbox" v-model="contract.transfer_student_owner" />
                Chuyển luôn quyền quản lý học sinh sang EC mới
              </label>
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Giám đốc trung tâm</label>
              <input
                class="vs-inputx vs-input--input normal"
                type="text"
                name="title"
                v-model="contract.ceo_branch_name"
                disabled="true"
              />
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Nguồn khách hàng <span class="text-danger"> (*)</span></label>
              <select class="vs-inputx vs-input--input normal" v-model="contract.source_id" @change="loadSourceDetails('')">
                <option value="">Chọn nguồn khách hàng</option>
                <option v-for="src in html.sources" :key="src.id" :value="src.id">{{ src.name }}</option>
              </select>
            </div>
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Kênh nguồn ngách</label>
              <select class="vs-inputx vs-input--input normal" v-model="contract.source_detail_id" :disabled="!contract.source_id">
                <option value="">{{ html.source_details.length ? 'Chọn kênh nguồn ngách' : 'Không có kênh nguồn ngách' }}</option>
                <option v-for="sd in html.source_details" :key="sd.id" :value="sd.id">{{ sd.name }}</option>
              </select>
            </div>
          </div>
        </div>
        <div class="vx-col md:w-1/2 w-full item-last">
          <vs-alert color="warning" icon="icon-lock" icon-pack="feather" class="mb-4" v-if="contract.can_edit_all === false">
            <strong>Phân quyền:</strong> Tài khoản Sale chỉ được phép cập nhật <strong>Sách & Học liệu mua kèm</strong> và <strong>Phiếu thu</strong>. Quyền sửa thông tin đăng ký học chỉ cấp cho Ban Giám đốc và Kế toán.
          </vs-alert>
          <h5 class="w-full mb-3"><i class="fa-solid fa-file-contract mr-1"></i> Thông tin đăng ký học</h5>
          <div class="vx-row">
            <div class="vx-col md:w-1/2 w-full mb-4">
              <label>Loại hợp đồng <span class="text-danger"> (*)</span></label>
              <select class="vs-inputx vs-input--input normal" v-model="contract.type" :disabled="!contract.can_edit_all" @change="loadTuitionFee();">
                <option value="" disabled>Chọn loại hợp đồng</option>
                <option value="0">Học thử</option>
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
                    :disabled="!contract.can_edit_all"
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
                    :disabled="!contract.can_edit_all || !contract.product_id"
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
            <div class="vx-col md:w-1/2 w-full mb-4" v-if="contract.count_sibling > 0">
              <label> <input type="checkbox" v-model="contract.sibling" :disabled="!contract.can_edit_all" @change="caculatorSession">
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
                    <input type="radio" value="cascade" v-model="contract.discount_mode" :disabled="!contract.can_edit_all" @change="caculatorSession">
                    <span><b>Giảm dần</b> – ưu đãi sau tính trên số tiền còn lại</span>
                  </label>
                  <label class="discount-mode-option">
                    <input type="radio" value="base" v-model="contract.discount_mode" :disabled="!contract.can_edit_all" @change="caculatorSession">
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
                      <input type="checkbox" v-model="contract.is_promo_extra" :disabled="!contract.can_edit_all || Number(contract.number_of_months) < 6" @change="caculatorSession">
                      <span class="ml-2 font-medium">Ưu đãi tháng 11: Tặng thêm 10% (gói ≥ 6 tháng)</span>
                    </label>
                    <span v-if="contract.is_promo_extra" class="text-xs text-success block">Đã giảm thêm 10%: -{{ contract.promo_extra_amount | formatNumber }} đ</span>
                  </div>

                  <div class="vx-col md:w-1/2 w-full mb-3">
                    <label class="flex items-center cursor-pointer">
                      <input type="checkbox" v-model="contract.is_checkin_group" :disabled="!contract.can_edit_all" @change="caculatorSession">
                      <span class="ml-2 font-medium">Đăng ký nhóm 3 / Check-in (-{{ contract.checkin_group_percent }}%)</span>
                    </label>
                    <span v-if="contract.is_checkin_group" class="text-xs text-success block">Đã giảm: -{{ contract.checkin_group_amount | formatNumber }} đ</span>
                  </div>

                  <div class="vx-col md:w-1/2 w-full mb-3">
                    <label class="flex items-center cursor-pointer">
                      <input type="checkbox" v-model="contract.is_resident" :disabled="!contract.can_edit_all" @change="caculatorSession">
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
                      :disabled="!contract.can_edit_all"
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
                      :disabled="!contract.can_edit_all"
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
                :disabled="!contract.can_edit_all"
                @change="selectDate"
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
            <div class="vx-col w-full mb-4">
              <label>Ghi chú</label>
              <textarea class="vs-inputx vs-input--input normal" v-model="contract.note"></textarea>
            </div>
          </div>

          <vs-alert :active.sync="alert.active" class="mb-5" :color="alert.color" closable icon-pack="feather" close-icon="icon-x">
            <div v-html="alert.body"></div>
          </vs-alert>
        </div>
      </div>

      <!-- KHỐI PHIẾU THU TIỀN -->
      <vs-divider class="my-5" />
      <div class="vx-row">
        <div class="vx-col w-full">
          <div class="flex justify-between items-center mb-3">
            <h5 class="font-bold text-primary"><i class="fa-solid fa-receipt mr-1"></i> Lịch sử Phiếu thu & Đóng phí</h5>
            <vs-button size="small" color="success" v-if="contract.debt_amount > 0" @click="openReceiptModal">
              <i class="fa-solid fa-plus mr-1"></i> Lên phiếu thu mới
            </vs-button>
          </div>
          <div class="overflow-x-auto">
            <table class="table table-bordered w-full text-sm" style="width: 100%; border-collapse: collapse;">
              <thead>
                <tr style="background: #f1f5f9; text-align: center;">
                  <th style="padding: 8px; border: 1px solid #cbd5e1;">STT</th>
                  <th style="padding: 8px; border: 1px solid #cbd5e1;">Mã phiếu thu</th>
                  <th style="padding: 8px; border: 1px solid #cbd5e1;">Ngày thu</th>
                  <th style="padding: 8px; border: 1px solid #cbd5e1;">Số tiền thu</th>
                  <th style="padding: 8px; border: 1px solid #cbd5e1;">Hình thức</th>
                  <th style="padding: 8px; border: 1px solid #cbd5e1;">Người tạo (Sale)</th>
                  <th style="padding: 8px; border: 1px solid #cbd5e1;">Trạng thái</th>
                  <th style="padding: 8px; border: 1px solid #cbd5e1;">Người duyệt (Kế toán)</th>
                  <th style="padding: 8px; border: 1px solid #cbd5e1;">Ghi chú</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!contract.receipts || contract.receipts.length === 0">
                  <td colspan="9" class="text-center py-4 text-muted">Chưa có phiếu thu nào được tạo cho hợp đồng này.</td>
                </tr>
                <tr v-for="(rc, idx) in contract.receipts" :key="idx" style="text-align: center;">
                  <td style="padding: 8px; border: 1px solid #cbd5e1;">{{ idx + 1 }}</td>
                  <td style="padding: 8px; border: 1px solid #cbd5e1; font-weight: bold; color: #2563eb;">{{ rc.code }}</td>
                  <td style="padding: 8px; border: 1px solid #cbd5e1;">{{ rc.charge_date }}</td>
                  <td style="padding: 8px; border: 1px solid #cbd5e1; font-weight: bold; color: #dc2626;">{{ rc.charge_amount | formatNumber }} đ</td>
                  <td style="padding: 8px; border: 1px solid #cbd5e1;">
                    {{ rc.method == 0 ? 'Tiền mặt' : (rc.method == 1 ? 'Chuyển khoản' : 'Thẻ tín dụng') }}
                  </td>
                  <td style="padding: 8px; border: 1px solid #cbd5e1;">{{ rc.creator_name }}</td>
                  <td style="padding: 8px; border: 1px solid #cbd5e1;">
                    <span v-if="rc.status == 0" class="badge" style="background: #fef3c7; color: #b45309; padding: 3px 8px; border-radius: 4px; font-weight: bold;">
                      Chờ Kế toán duyệt
                    </span>
                    <span v-else-if="rc.status == 1" class="badge" style="background: #dcfce7; color: #15803d; padding: 3px 8px; border-radius: 4px; font-weight: bold;">
                      Kế toán đã duyệt
                    </span>
                    <span v-else-if="rc.status == 2" class="badge" style="background: #fee2e2; color: #b91c1c; padding: 3px 8px; border-radius: 4px; font-weight: bold;">
                      Từ chối duyệt
                    </span>
                  </td>
                  <td style="padding: 8px; border: 1px solid #cbd5e1;">
                    <span v-if="rc.approver_name">{{ rc.approver_name }} ({{ rc.approved_at }})</span>
                    <span v-else class="text-muted">-</span>
                  </td>
                  <td style="padding: 8px; border: 1px solid #cbd5e1; text-align: left;">{{ rc.note || '-' }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="vx-row mt-5">
        <div class="vx-col w-full text-right">
          <router-link class="btn btn-danger" :to="`/lms/contracts/${contract.id}/detail`">
            <vs-button color="dark" type="border" class="mb-2 mr-3" >Hủy</vs-button>
          </router-link>
          <vs-button class="mb-2 mr-3" color="primary" v-if="contract.debt_amount > 0" @click="openReceiptModal">
            <i class="fa-solid fa-receipt mr-1"></i> Lên phiếu thu
          </vs-button>
          <vs-button class="mb-2" color="success" @click="save">Lưu</vs-button>
        </div>
      </div>
    </vx-card>

    <!-- MODAL LÊN PHIẾU THU -->
    <vs-popup title="Lên Phiếu Thu Tiền" :active.sync="receiptModal.active">
      <div class="vx-row">
        <div class="vx-col w-full mb-3" style="background: #f8fafc; padding: 12px; border-radius: 6px; border: 1px solid #e2e8f0;">
          <p class="mb-1"><strong>Học sinh:</strong> {{ contract.name }} (Mã: {{ contract.lms_code }})</p>
          <p class="mb-1"><strong>Hợp đồng:</strong> {{ contract.code }} - {{ contract.product_name }}</p>
          <p class="mb-1"><strong>Phải đóng:</strong> {{ contract.total_amount | formatNumber }} đ | <strong>Đã thu:</strong> <span class="text-success font-bold">{{ contract.total_charged | formatNumber }} đ</span></p>
          <p class="mb-0"><strong>Công nợ hiện tại:</strong> <span class="text-danger font-bold" style="font-size: 15px;">{{ contract.debt_amount | formatNumber }} đ</span></p>
        </div>
        <div class="vx-col w-full mb-3">
          <label class="vs-input--label">Số tiền thu <span class="text-danger">(*)</span></label>
          <div class="flex items-center">
            <MoneyInput
              class="vs-inputx vs-input--input normal flex-1"
              v-model="receiptModal.amount"
              placeholder="Nhập số tiền thu"
            />
            <vs-button size="small" class="ml-2" type="border" @click="receiptModal.amount = contract.debt_amount">Đóng hết nợ</vs-button>
          </div>
        </div>
        <div class="vx-col md:w-1/2 w-full mb-3">
          <label class="vs-input--label">Phương thức đóng phí</label>
          <select class="vs-inputx vs-input--input normal" v-model="receiptModal.method">
            <option :value="0">Tiền mặt</option>
            <option :value="1">Chuyển khoản</option>
            <option :value="2">Quẹt thẻ tín dụng</option>
          </select>
        </div>
        <div class="vx-col md:w-1/2 w-full mb-3">
          <label class="vs-input--label">Ngày thu phí</label>
          <datepicker
            v-model="receiptModal.charge_date"
            format="YYYY-MM-DD"
            value-type="format"
            style="width: 100%"
            :clearable="false"
          ></datepicker>
        </div>
        <div class="vx-col w-full mb-4">
          <label class="vs-input--label">Ghi chú</label>
          <textarea class="vs-inputx vs-input--input normal" v-model="receiptModal.note" placeholder="Nhập ghi chú thu phí (VD: Đóng học phí lần 2, Đặt cọc...)"></textarea>
        </div>
        <div class="vx-col w-full text-right">
          <vs-button color="dark" type="border" class="mr-2" @click="receiptModal.active = false">Hủy</vs-button>
          <vs-button color="success" @click="submitReceipt"><i class="fa fa-save mr-1"></i> Tạo phiếu thu</vs-button>
        </div>
      </div>
    </vs-popup>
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
  import { parseSchedule } from '../../../until/registeredSchedule.js'
  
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
        origin_ec_id: 0,
        origin_ec_leader_id: 0,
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
          ecs: {
            list: [],
            ec: null,
            leader: null
          },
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
        },
        student_info:{

        },
        alert:{
          active: false,
          body: '',
          color:'',
        },
        tmp_tuition_fee_id:'',
        tmp_discount_code_id:'',
        receiptModal: {
          active: false,
          amount: 0,
          method: 1,
          charge_date: moment().format('YYYY-MM-DD'),
          note: '',
        },
      }
    },
    async created() {
      axios.g(`/api/system/branches-has-user`)
        .then(response => {
        this.html.branches.list = response.data
      })
      axios.g(`/api/system/sources`)
        .then(response => {
          this.html.sources = response.data || []
        })
      await axios.g(`/api/system/products`)
        .then(response => {
        this.html.products.list = (response.data || []).map(p => Object.assign({}, p, { label: p.group_name ? p.group_name + ' › ' + p.name : p.name }))
      })
      this.loadDetail();
    },
    computed: {
      // EC Leader chỉ lấy trưởng nhóm kinh doanh (role ec_leader); giữ leader hiện tại để không mất dữ liệu cũ
      ecLeaderOptions() {
        return this.html.ecs.list.filter(i => Number(i.is_leader) === 1 || Number(i.id) === this.origin_ec_leader_id)
      },
      ecChanged() {
        return Number(this.contract.ec_id || 0) !== this.origin_ec_id || Number(this.contract.ec_leader_id || 0) !== this.origin_ec_leader_id
      }
    },
    methods: {
      endDateContractId() { return Number(this.$route.params.id) || 0 },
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
          this.html.b2b_campaign.item = this.html.b2b_campaign.list.filter(item => item.id == this.contract.b2b_campaign_id)[0]
        }).catch(e => console.log(e))
      },
      loadDetail(){
        this.$vs.loading();
        axios.g(`/api/lms/contracts/show/${this.$route.params.id}`)
          .then(response => {
          this.$vs.loading.close();
          // Gộp với giá trị mặc định để các key như is_promo_extra / is_resident / other_discount_* vẫn reactive
          this.contract = Object.assign({}, this.contract, response.data)
          this.contract.registered_schedule = parseSchedule(response.data.registered_schedule)
          this.contract.total_amount = response.data.must_charge
          this.contract.total_session = response.data.total_sessions
          this.contract.tuition_fee_amount = response.data.init_tuition_fee_amount
          this.contract.tuition_fee_session = response.data.init_tuition_fee_session
          this.contract.tuition_fee_receivable = response.data.init_tuition_fee_receivable
          this.contract.sibling = response.data.sibling_discount > 0 ? true : false;
          if(this.contract.coupon_code){
            this.contract.coupon_code_check=1
          }
          this.contract.materials = response.data.materials || [];
          this.contract.tuition_receivable = response.data.tuition_receivable || response.data.must_charge;
          this.contract.book_receivable = response.data.book_receivable || 0;
          this.contract.scholarship_percent = response.data.scholarship_percent || 0;
          this.contract.promo_extra_percent = response.data.promo_extra_percent || 0;
          this.contract.is_promo_extra = (response.data.promo_extra_percent > 0);
          this.contract.checkin_group_percent = response.data.checkin_group_percent || 0;
          this.contract.is_checkin_group = (response.data.checkin_group_percent > 0);
          this.contract.resident_percent = response.data.resident_percent || 0;
          this.contract.is_resident = (response.data.resident_percent > 0);
          this.contract.gift_note = response.data.gift_note || '';
          this.contract.discount_mode = response.data.discount_mode === 'base' ? 'base' : 'cascade';
          this.$set(this.contract, 'other_discount_amount', Number(response.data.other_discount_amount) || 0);
          this.$set(this.contract, 'other_discount_note', response.data.other_discount_note || '');
          this.contract.can_edit_all = (response.data.can_edit_all !== undefined) ? response.data.can_edit_all : true;
          this.contract.receipts = response.data.receipts || [];
          this.$set(this.contract, 'transfer_student_owner', false);
          this.$set(this.contract, 'source_id', response.data.source_id ? Number(response.data.source_id) : '');
          this.$set(this.contract, 'source_detail_id', '');
          this.loadSourceDetails(response.data.source_detail_id ? Number(response.data.source_detail_id) : '');
          this.origin_ec_id = Number(response.data.ec_id) || 0;
          this.origin_ec_leader_id = Number(response.data.ec_leader_id) || 0;
          if (this.contract.can_edit_all) this.loadEcs(response.data);
          this.tmp_tuition_fee_id = response.data.tuition_fee_id
          this.tmp_discount_code_id = response.data.discount_code_id
          this.html.products.item = this.html.products.list.filter(item => item.id == response.data.product_id)[0]
          this.loadTuitionFee();
          this.loadMaterialsForProduct();
          this.loadB2BCampaign();
          this.caculatorSession();
        })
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
      loadEcs(info) {
        axios.g(`/api/system/ecs/${Number(info.branch_id) || 0}`).then(res => {
          const list = Array.isArray(res.data) ? res.data : []
          // EC/EC leader hiện tại có thể đã nghỉ hoặc khác chi nhánh → vẫn hiển thị để không mất dữ liệu
          ;[[info.ec_id, info.ec_name], [info.ec_leader_id, info.ec_leader_name]].forEach(([id, name]) => {
            if (Number(id) && !list.some(i => Number(i.id) === Number(id))) list.push({ id: Number(id), label: name || `#${id}`, manager_id: 0, is_leader: 0 })
          })
          this.html.ecs.list = list
          this.html.ecs.ec = list.find(i => Number(i.id) === Number(info.ec_id)) || null
          this.html.ecs.leader = list.find(i => Number(i.id) === Number(info.ec_leader_id)) || null
        }).catch(e => console.log(e))
      },
      selectEc(item) {
        this.contract.ec_id = item ? item.id : this.origin_ec_id
        // Tự gợi ý EC leader = quản lý trực tiếp của EC mới (vẫn sửa tay được)
        // EC mới là trưởng nhóm → leader là chính họ; ngược lại lấy quản lý trực tiếp (nếu là trưởng nhóm)
        const leaderId = item ? (Number(item.is_leader) === 1 ? Number(item.id) : Number(item.manager_id)) : 0
        const leader = leaderId ? this.ecLeaderOptions.find(i => Number(i.id) === leaderId) : null
        if (leader) this.html.ecs.leader = leader
        this.contract.ec_leader_id = this.html.ecs.leader ? this.html.ecs.leader.id : this.origin_ec_leader_id
      },
      selectEcLeader(item) {
        this.contract.ec_leader_id = item ? item.id : this.origin_ec_leader_id
      },
      openReceiptModal() {
        this.receiptModal = {
          active: true,
          amount: '',
          method: 1,
          charge_date: moment().format('YYYY-MM-DD'),
          note: '',
        };
      },
      submitReceipt() {
        if (!this.receiptModal.amount || Number(this.receiptModal.amount) <= 0) {
          this.$vs.notify({
            title: 'Lỗi',
            text: 'Số tiền thu phải lớn hơn 0',
            color: 'danger',
            iconPack: 'feather',
            icon: 'icon-alert-circle'
          });
          return;
        }
        if (Number(this.receiptModal.amount) > Number(this.contract.debt_amount)) {
          this.$vs.notify({
            title: 'Lỗi',
            text: 'Số tiền thu không được vượt quá công nợ hiện tại',
            color: 'danger',
            iconPack: 'feather',
            icon: 'icon-alert-circle'
          });
          return;
        }
        this.$vs.loading();
        axios.p('/api/lms/contracts/add-receipt', {
          contract_id: this.contract.id || this.contract.contract_id,
          amount: this.receiptModal.amount,
          method: this.receiptModal.method,
          charge_date: this.receiptModal.charge_date,
          note: this.receiptModal.note
        }).then(response => {
          this.$vs.loading.close();
          this.receiptModal.active = false;
          this.$vs.notify({
            title: 'Thành công',
            text: response.data.message,
            color: 'success',
            iconPack: 'feather',
            icon: 'icon-check'
          });
          this.loadDetail();
        }).catch(err => {
          this.$vs.loading.close();
          this.$vs.notify({
            title: 'Lỗi',
            text: err.response && err.response.data && err.response.data.message ? err.response.data.message : 'Có lỗi xảy ra khi tạo phiếu thu',
            color: 'danger',
            iconPack: 'feather',
            icon: 'icon-alert-circle'
          });
        });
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
          this.caculatorSession()
        }else{
          this.contract.tuition_fee_id = ""
          this.contract.number_of_months = 0
          this.contract.scholarship_percent = 0
          this.contract.gift_note = ''
        }
      },
      // Khi mở màn sửa: gán bằng code không kích hoạt @input của vue-select → tự nạp lại số tháng gói
      // và % chính sách, nhưng GIỮ % học bổng / trạng thái checkbox đã lưu trong hợp đồng.
      restorePolicyFromTuitionFee(fee) {
        if (!fee) return;
        const savedScholarship = Number(this.contract.scholarship_percent) || 0;
        const savedCheckin = Number(this.contract.checkin_group_percent) || 0;
        const savedGift = this.contract.gift_note;
        this.$set(this.contract, 'number_of_months', fee.number_of_months || 0);
        this.applyStemkeyPolicy(fee.number_of_months, this.contract.product_id);
        this.contract.scholarship_percent = savedScholarship;
        if (savedCheckin > 0) this.contract.checkin_group_percent = savedCheckin;
        if (savedGift) this.contract.gift_note = savedGift;
        this.caculatorSession();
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
        if(this.contract.product_id){
          this.$vs.loading();
          axios.p(`/api/lms/contracts/load-tuition-fee`,{
            branch_id: this.contract.branch_id,
            product_id: this.contract.product_id,
            type_contract: this.contract.type
          }).then((response) => {
            this.$vs.loading.close();
            this.html.tuition_fee.list = response.data
            if(this.tmp_tuition_fee_id){
              this.html.tuition_fee.item = this.html.tuition_fee.list.filter(item => item.id == this.tmp_tuition_fee_id)[0]
              this.restorePolicyFromTuitionFee(this.html.tuition_fee.item)
              this.loadDiscountCode()
            }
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
          if(this.tmp_discount_code_id){
            this.html.discount_codes.item = this.html.discount_codes.list.filter(item => item.id == this.tmp_discount_code_id)[0]
          }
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
      checkCoupon(){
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
            this.contract.coupon_amount = ''
            this.contract.coupon_session = ''
            this.contract.coupon_percent
          }else{
            this.contract.coupon_code_check = 1;
            this.contract.coupon_amount = response.data.data.coupon_amount
            this.contract.coupon_session = response.data.data.coupon_session
            this.contract.coupon_percent = response.data.data.coupon_percent
          }
          this.caculatorSession()
        }).catch(e => console.log(e))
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

        // Tổng số buổi học
        this.contract.total_session = Number(this.contract.tuition_fee_session || 0) + 
          Number(this.contract.discount_code_session || 0) + 
          Number(this.contract.coupon_session || 0) + 
          Number(this.contract.b2b_bonus_session || 0);
      },
      save() {
        let mess = "";
        let resp = true;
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
        if (this.contract.can_edit_all && Number(this.contract.other_discount_amount) > 0 && !String(this.contract.other_discount_note || '').trim()) {
          mess += " - Vui lòng nhập lý do giảm trừ khác<br/>";
          resp = false;
        }
        if ((this.contract.materials || []).some(m => this.isCustomMaterial(m) && !(Number(m.final_price) > 0))) {
          mess += " - Vui lòng nhập số tiền cho mục Tiền sách (tự điền)<br/>";
          resp = false;
        }
        if (!this.contract.source_id) {
          mess += " - Nguồn khách hàng không được để trống<br/>";
          resp = false;
        }
        if (!resp) {
          this.alert.color = 'danger'
          this.alert.body = mess;
          this.alert.active = true;
          return false;
        }
        this.$vs.loading()
        axios.p("/api/lms/contracts/update",this.contract)
        .then((response) => {
          this.$vs.loading.close();
          this.$vs.notify({
            title: 'Thành Công',
            text: response.data.message,
            color: 'success',
            iconPack: 'feather',
            icon: 'icon-check'
          })
          this.$router.push(`/lms/contracts/${this.contract.id}/detail`)
        })
        .catch((e) => {
          console.log(e);
          this.$vs.loading.close();
        });
      }
    },
  }
</script>
<style>
.end-estimate { min-height: 38px; display: flex; align-items: center; flex-wrap: wrap; gap: 4px; padding: 6px 10px; font-size: 14px; color: #3730a3; background: #f1f5f9; border: 1px dashed #cbd5e1; border-radius: 5px; cursor: not-allowed; }
.end-estimate__basis { font-size: 13px; color: #64748b; }
.end-estimate__empty { font-size: 13px; color: #94a3b8; font-style: italic; }
  .ec-transfer-note {
    font-size: 13px;
    color: #9a6700;
    background: #fff8e6;
    border: 1px solid #f5d48a;
    border-radius: 6px;
    padding: 8px 10px;
    margin-bottom: 6px;
  }
  .ec-transfer-check {
    font-size: 14px;
    cursor: pointer;
  }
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
  th{
    text-align: center;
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