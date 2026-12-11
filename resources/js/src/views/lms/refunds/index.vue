<template>
  <div id="page-lms-refunds" class="refunds-page">
    <!-- Cảnh báo chưa chạy migration -->
    <div v-if="migrationReady === false" class="refund-alert-warn mb-4">
      <i class="fa-solid fa-triangle-exclamation mr-2"></i>
      Hệ thống chưa khởi tạo bảng dữ liệu <strong>lms_refunds</strong> (chưa chạy migration). Vui lòng liên hệ quản trị viên để chạy migration.
    </div>

    <!-- KPI THỐNG KÊ -->
    <div class="refund-kpi-grid mb-4">
      <div class="refund-kpi-card">
        <div class="refund-kpi-card__label">Tổng đề xuất</div>
        <div class="refund-kpi-card__value">{{ summary.total | formatNumber }}</div>
        <div class="refund-kpi-card__sub">Theo bộ lọc hiện tại</div>
      </div>
      <div class="refund-kpi-card is-warning">
        <div class="refund-kpi-card__label">Chờ phê duyệt</div>
        <div class="refund-kpi-card__value">{{ summary.pending | formatNumber }}</div>
        <div class="refund-kpi-card__sub">Tiền hoàn dự kiến: {{ summary.total_refund_pending | formatNumber }} đ</div>
      </div>
      <div class="refund-kpi-card is-success">
        <div class="refund-kpi-card__label">Đã phê duyệt</div>
        <div class="refund-kpi-card__value">{{ summary.approved | formatNumber }}</div>
        <div class="refund-kpi-card__sub">Từ chối: {{ summary.rejected | formatNumber }} phiếu</div>
      </div>
      <div class="refund-kpi-card is-danger">
        <div class="refund-kpi-card__label">Tổng tiền đã hoàn</div>
        <div class="refund-kpi-card__value">{{ summary.total_refund_approved | formatNumber }} đ</div>
        <div class="refund-kpi-card__sub">Các phiếu đã phê duyệt</div>
      </div>
    </div>

    <!-- BỘ LỌC & HÀNH ĐỘNG -->
    <vx-card no-shadow class="mb-4">
      <div class="refund-toolbar">
        <div class="refund-toolbar__title">
          <h4 class="refund-heading">Danh sách nghỉ học &amp; hoàn phí</h4>
          <span class="refund-sub">Ghi nhận học sinh nghỉ học giữa chừng, hoàn phí và kết thúc hợp đồng</span>
        </div>
        <div class="refund-toolbar__actions">
          <button type="button" class="refund-btn refund-btn--primary" @click="openCreateModal()">
            <i class="fa-solid fa-plus mr-1"></i> Thêm đề xuất nghỉ học / hoàn phí
          </button>
        </div>
      </div>

      <div class="refund-filter-grid mt-4">
        <div class="refund-field">
          <label>Trung tâm</label>
          <vue-select
            v-model="filters.branches"
            :options="branchOptions"
            label="name"
            multiple
            placeholder="Tất cả trung tâm"
            :searchable="true"
            class="refund-vselect"
            @input="onFilterChange"
          />
        </div>
        <div class="refund-field">
          <label>Trạng thái</label>
          <select v-model="filters.status" class="refund-control" @change="onFilterChange">
            <option value="">Tất cả trạng thái</option>
            <option value="1">Chờ duyệt</option>
            <option value="2">Đã duyệt</option>
            <option value="3">Từ chối</option>
          </select>
        </div>
        <div class="refund-field">
          <label>Phân loại</label>
          <select v-model="filters.type" class="refund-control" @change="onFilterChange">
            <option value="">Tất cả phân loại</option>
            <option value="2">Nghỉ học &amp; hoàn phí</option>
            <option value="1">Nghỉ học không hoàn phí</option>
          </select>
        </div>
        <div class="refund-field">
          <label>Ngày nghỉ từ</label>
          <datepicker
            v-model="filters.from_date"
            format="YYYY-MM-DD"
            value-type="format"
            placeholder="Từ ngày"
            class="refund-datepicker"
            @change="onFilterChange"
          />
        </div>
        <div class="refund-field">
          <label>Ngày nghỉ đến</label>
          <datepicker
            v-model="filters.to_date"
            format="YYYY-MM-DD"
            value-type="format"
            placeholder="Đến ngày"
            class="refund-datepicker"
            @change="onFilterChange"
          />
        </div>
        <div class="refund-field refund-field--kw">
          <label>Tìm kiếm</label>
          <div class="refund-kw-wrap">
            <input
              v-model.trim="filters.keyword"
              type="text"
              class="refund-control"
              placeholder="Tên / mã HS, SĐT, mã HĐ, mã phiếu..."
              @keyup.enter="onFilterChange"
            />
            <button type="button" class="refund-btn refund-btn--outline" @click="onFilterChange">
              <i class="fa-solid fa-magnifying-glass"></i>
            </button>
            <button type="button" class="refund-btn refund-btn--ghost" title="Xoá bộ lọc" @click="resetFilters">
              <i class="fa-solid fa-rotate-right"></i>
            </button>
          </div>
        </div>
      </div>
    </vx-card>

    <!-- BẢNG DỮ LIỆU -->
    <vx-card no-shadow>
      <div class="table-responsive">
        <table class="refund-table">
          <thead>
            <tr>
              <th style="width: 52px;">STT</th>
              <th>Mã phiếu</th>
              <th style="min-width: 200px;">Học sinh</th>
              <th style="min-width: 220px;">Trung tâm</th>
              <th style="min-width: 210px;">Hợp đồng &amp; Lớp</th>
              <th style="min-width: 150px;">Phân loại / Ngày nghỉ</th>
              <th style="min-width: 140px; text-align: right;">Số tiền hoàn</th>
              <th style="min-width: 220px;">Lý do &amp; Ghi chú duyệt</th>
              <th style="min-width: 170px;">Người tạo / Duyệt</th>
              <th style="min-width: 120px; text-align: center;">Trạng thái</th>
              <th style="min-width: 170px; text-align: center;">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(item, idx) in list" :key="item.id">
              <td class="text-center">{{ (paging.cpage - 1) * paging.limit + idx + 1 }}</td>
              <td class="font-bold nowrap" style="color: #4f46e5;">{{ item.code }}</td>
              <td>
                <router-link :to="`/lms/students/${item.student_id}/detail`" class="refund-link font-bold">
                  {{ item.student_name }}
                </router-link>
                <div class="refund-meta">
                  {{ item.lms_code }}<span v-if="item.parent_mobile"> · {{ item.parent_mobile }}</span>
                </div>
              </td>
              <td class="nowrap">{{ item.branch_name || '—' }}</td>
              <td>
                <router-link :to="`/lms/contracts/${item.contract_id}/detail`" class="refund-link font-bold">
                  {{ item.contract_code }}
                </router-link>
                <span v-if="item.product_name" class="refund-meta"> · {{ item.product_name }}</span>
                <div class="refund-meta">
                  <span v-if="item.class_name">Lớp: {{ item.class_name }} · </span>
                  Đã học {{ item.done_sessions }}/{{ item.summary_sessions || (item.done_sessions + item.left_sessions) }} (còn {{ item.left_sessions }})
                </div>
                <div class="refund-meta">Đã đóng: {{ item.total_charged | formatNumber }} đ</div>
              </td>
              <td>
                <div>
                  <span class="badge-status-pill" :class="Number(item.type) === 2 ? 'pill-refund' : 'pill-withdraw'">
                    {{ Number(item.type) === 2 ? 'Nghỉ học & hoàn phí' : 'Nghỉ học' }}
                  </span>
                </div>
                <div class="refund-meta mt-1">
                  <i class="fa-regular fa-calendar mr-1"></i>{{ formatDate(item.withdraw_date) }}
                </div>
              </td>
              <td class="text-right nowrap">
                <strong v-if="Number(item.type) === 2" style="color: #dc2626; font-size: 14px;">
                  {{ item.refund_amount | formatNumber }} đ
                </strong>
                <span v-else class="refund-meta">0 đ</span>
              </td>
              <td>
                <div class="refund-reason">{{ item.reason }}</div>
                <div v-if="item.approve_note" class="refund-approve-note mt-1">
                  <strong>Ghi chú duyệt:</strong> {{ item.approve_note }}
                </div>
              </td>
              <td>
                <div class="refund-meta"><strong>Tạo:</strong> {{ item.creator_name || '—' }}</div>
                <div class="refund-meta">{{ formatDateTime(item.created_at) }}</div>
                <div v-if="item.approver_name" class="refund-meta mt-1">
                  <strong>Duyệt:</strong> {{ item.approver_name }}
                </div>
              </td>
              <td class="text-center">
                <span class="badge-status-pill" :class="statusClass(item.status)">
                  {{ statusLabel(item.status) }}
                </span>
              </td>
              <td class="text-center">
                <div class="refund-row-actions">
                  <button
                    v-if="Number(item.status) === 1 && canApprove"
                    type="button"
                    class="refund-btn refund-btn--sm refund-btn--success"
                    @click="openApproveModal(item, 2)"
                  >
                    <i class="fa-solid fa-check mr-1"></i>Duyệt
                  </button>
                  <button
                    v-if="Number(item.status) === 1 && canApprove"
                    type="button"
                    class="refund-btn refund-btn--sm refund-btn--danger"
                    @click="openApproveModal(item, 3)"
                  >
                    <i class="fa-solid fa-xmark mr-1"></i>Từ chối
                  </button>
                  <button
                    v-if="Number(item.status) === 1 && (canApprove || Number(item.creator_id) === currentUserId)"
                    type="button"
                    class="refund-btn refund-btn--sm refund-btn--ghost"
                    title="Xoá phiếu chờ duyệt"
                    @click="confirmDelete(item)"
                  >
                    <i class="fa-regular fa-trash-can"></i>
                  </button>
                  <span v-if="Number(item.status) !== 1" class="refund-meta">—</span>
                </div>
              </td>
            </tr>
            <tr v-if="!loading && !list.length">
              <td colspan="11" class="refund-empty">
                <i class="fa-regular fa-folder-open"></i>
                <div>Chưa có đề xuất nghỉ học / hoàn phí nào khớp bộ lọc</div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- PHÂN TRANG -->
      <div v-if="paging.total > 0" class="refund-paging mt-4">
        <div class="refund-meta">
          Hiển thị {{ list.length }} / {{ paging.total }} bản ghi
        </div>
        <div class="refund-paging__btns">
          <button
            type="button"
            class="refund-btn refund-btn--sm refund-btn--outline"
            :disabled="paging.cpage <= 1"
            @click="changePage(paging.cpage - 1)"
          >
            Trước
          </button>
          <span class="refund-paging__info">Trang {{ paging.cpage }} / {{ paging.lpage || 1 }}</span>
          <button
            type="button"
            class="refund-btn refund-btn--sm refund-btn--outline"
            :disabled="paging.cpage >= (paging.lpage || 1)"
            @click="changePage(paging.cpage + 1)"
          >
            Sau
          </button>
        </div>
      </div>
    </vx-card>

    <!-- MODAL TẠO ĐỀ XUẤT -->
    <vs-popup title="Tạo đề xuất nghỉ học / hoàn phí" :active.sync="createModal.active" class="refund-popup">
      <div class="refund-modal-body">
        <!-- Bước 1: Tìm & chọn học sinh -->
        <div class="refund-field mb-4">
          <label>Học sinh <span class="text-danger">(*)</span></label>
          <div class="refund-search-box">
            <input
              v-model.trim="createModal.studentQuery"
              type="text"
              class="refund-control"
              placeholder="Gõ tên, mã học sinh hoặc SĐT phụ huynh (tối thiểu 2 ký tự)..."
              @input="onStudentSearchInput"
            />
            <div v-if="createModal.studentResults.length" class="refund-search-dropdown">
              <div
                v-for="st in createModal.studentResults"
                :key="st.id"
                class="refund-search-item"
                @click="selectStudent(st)"
              >
                <div class="font-bold">{{ st.name }} <span class="refund-meta">({{ st.lms_code }})</span></div>
                <div class="refund-meta">{{ st.branch_name }}<span v-if="st.gud_mobile1"> · {{ st.gud_mobile1 }}</span></div>
              </div>
            </div>
          </div>
          <div v-if="createModal.selectedStudent" class="refund-selected-chip mt-2">
            <span>
              <strong>{{ createModal.selectedStudent.name }}</strong> ({{ createModal.selectedStudent.lms_code }})
              <span v-if="createModal.selectedStudent.gud_mobile1"> · {{ createModal.selectedStudent.gud_mobile1 }}</span>
            </span>
            <button type="button" class="refund-chip-clear" @click="clearSelectedStudent">Đổi HS</button>
          </div>
        </div>

        <!-- Bước 2: Chọn hợp đồng -->
        <div class="refund-field mb-4">
          <label>Hợp đồng cần kết thúc <span class="text-danger">(*)</span></label>
          <select
            v-model="createModal.form.contract_id"
            class="refund-control"
            :disabled="!createModal.contracts.length"
          >
            <option value="">
              {{ createModal.selectedStudent ? (createModal.contracts.length ? 'Chọn hợp đồng đã đóng phí còn hiệu lực' : 'Học sinh không có hợp đồng đã đóng phí nào đang mở') : 'Vui lòng chọn học sinh trước' }}
            </option>
            <option
              v-for="c in createModal.contracts"
              :key="c.id"
              :value="c.id"
              :disabled="Boolean(c.pending_refund_id)"
            >
              {{ c.code }} - {{ c.product_name || 'Khoá học' }}{{ c.class_name ? ` (${c.class_name})` : '' }} | Đã học {{ c.done_sessions }}/{{ c.summary_sessions }} | Đã đóng {{ formatMoney(c.total_charged) }}đ{{ c.pending_refund_id ? ' [Đang chờ duyệt]' : '' }}
            </option>
          </select>
        </div>

        <!-- Tóm tắt HĐ đã chọn -->
        <div v-if="selectedContractObj" class="refund-contract-box mb-4">
          <div><strong>Trung tâm:</strong> {{ selectedContractObj.branch_name }}</div>
          <div>
            <strong>Khoá học:</strong> {{ selectedContractObj.product_name }}
            <span v-if="selectedContractObj.class_name"> · <strong>Lớp:</strong> {{ selectedContractObj.class_name }}</span>
          </div>
          <div>
            <strong>Số buổi:</strong> Đã học {{ selectedContractObj.done_sessions }} / {{ selectedContractObj.summary_sessions }} (còn {{ selectedContractObj.left_sessions }} buổi)
            · <strong>Đã đóng:</strong> <span class="text-success font-bold">{{ selectedContractObj.total_charged | formatNumber }} đ</span>
          </div>
        </div>

        <!-- Phân loại & ngày nghỉ -->
        <div class="refund-modal-row mb-4">
          <div class="refund-field">
            <label>Phân loại <span class="text-danger">(*)</span></label>
            <select v-model.number="createModal.form.type" class="refund-control" @change="onTypeChange">
              <option :value="2">Nghỉ học &amp; hoàn phí</option>
              <option :value="1">Nghỉ học (không hoàn phí)</option>
            </select>
          </div>
          <div class="refund-field">
            <label>Ngày nghỉ học <span class="text-danger">(*)</span></label>
            <datepicker
              v-model="createModal.form.withdraw_date"
              format="YYYY-MM-DD"
              value-type="format"
              :clearable="false"
              class="refund-datepicker"
            />
          </div>
        </div>

        <!-- Số tiền hoàn -->
        <div v-if="Number(createModal.form.type) === 2" class="refund-field mb-4">
          <label>Số tiền hoàn phí (VNĐ) <span class="text-danger">(*)</span></label>
          <MoneyInput
            v-model="createModal.form.refund_amount"
            class="refund-control"
            placeholder="Nhập số tiền hoàn lại cho phụ huynh"
          />
          <div v-if="selectedContractObj" class="refund-meta mt-1">
            Tối đa bằng số tiền đã đóng: {{ selectedContractObj.total_charged | formatNumber }} đ
          </div>
        </div>

        <!-- Lý do -->
        <div class="refund-field mb-4">
          <label>Lý do nghỉ học / hoàn phí <span class="text-danger">(*)</span></label>
          <textarea
            v-model.trim="createModal.form.reason"
            rows="3"
            class="refund-control refund-textarea"
            placeholder="Ghi rõ lý do phụ huynh xin nghỉ học, cơ sở tính số tiền hoàn (nếu có)..."
          ></textarea>
        </div>

        <div class="refund-modal-footer">
          <button type="button" class="refund-btn refund-btn--outline mr-2" @click="createModal.active = false">Huỷ</button>
          <button type="button" class="refund-btn refund-btn--primary" :disabled="createModal.submitting" @click="submitCreate">
            <i class="fa-solid fa-paper-plane mr-1"></i> {{ createModal.submitting ? 'Đang lưu...' : 'Gửi đề xuất' }}
          </button>
        </div>
      </div>
    </vs-popup>

    <!-- MODAL DUYỆT / TỪ CHỐI -->
    <vs-popup
      :title="approveModal.action === 2 ? 'Xác nhận phê duyệt nghỉ học / hoàn phí' : 'Từ chối đề xuất nghỉ học / hoàn phí'"
      :active.sync="approveModal.active"
      class="refund-popup"
    >
      <div v-if="approveModal.item" class="refund-modal-body">
        <div class="refund-contract-box mb-4">
          <div><strong>Mã phiếu:</strong> {{ approveModal.item.code }}</div>
          <div><strong>Học sinh:</strong> {{ approveModal.item.student_name }} ({{ approveModal.item.lms_code }})</div>
          <div><strong>Hợp đồng:</strong> {{ approveModal.item.contract_code }} · {{ approveModal.item.product_name }}</div>
          <div>
            <strong>Ngày nghỉ:</strong> {{ formatDate(approveModal.item.withdraw_date) }}
            <span v-if="Number(approveModal.item.type) === 2">
              · <strong>Số tiền hoàn:</strong> <span class="text-danger font-bold">{{ approveModal.item.refund_amount | formatNumber }} đ</span>
            </span>
          </div>
          <div><strong>Lý do:</strong> {{ approveModal.item.reason }}</div>
        </div>

        <div v-if="approveModal.action === 2" class="refund-alert-info mb-4">
          <i class="fa-solid fa-circle-info mr-1"></i>
          Sau khi duyệt, hợp đồng sẽ chuyển sang trạng thái <strong>Đã nghỉ học (kết thúc)</strong> và các buổi học chưa điểm danh sau ngày <strong>{{ formatDate(approveModal.item.withdraw_date) }}</strong> sẽ được gỡ khỏi lịch điểm danh.
        </div>

        <div class="refund-field mb-4">
          <label>
            {{ approveModal.action === 2 ? 'Ghi chú phê duyệt (tuỳ chọn)' : 'Lý do từ chối' }}
            <span v-if="approveModal.action === 3" class="text-danger">(*)</span>
          </label>
          <textarea
            v-model.trim="approveModal.note"
            rows="3"
            class="refund-control refund-textarea"
            :placeholder="approveModal.action === 2 ? 'Nhập ghi chú duyệt (VD: Đã hoàn tiền chuyển khoản)...' : 'Nhập lý do từ chối đề xuất...'"
          ></textarea>
        </div>

        <div class="refund-modal-footer">
          <button type="button" class="refund-btn refund-btn--outline mr-2" @click="approveModal.active = false">Huỷ</button>
          <button
            type="button"
            class="refund-btn"
            :class="approveModal.action === 2 ? 'refund-btn--success' : 'refund-btn--danger'"
            :disabled="approveModal.submitting"
            @click="submitApprove"
          >
            <i :class="approveModal.action === 2 ? 'fa-solid fa-check mr-1' : 'fa-solid fa-xmark mr-1'"></i>
            {{ approveModal.submitting ? 'Đang xử lý...' : (approveModal.action === 2 ? 'Xác nhận duyệt' : 'Xác nhận từ chối') }}
          </button>
        </div>
      </div>
    </vs-popup>
  </div>
</template>

<script>
import select from 'vue-select'
import datepicker from 'vue2-datepicker'
import moment from 'moment'
import axios from '../../../http/axios.js'
import u from '../../../until/helper.js'
import MoneyInput from '../../../components/MoneyInput.vue'

export default {
  components: {
    'vue-select': select,
    datepicker,
    MoneyInput,
  },
  data() {
    return {
      loading: false,
      migrationReady: true,
      branchOptions: [],
      list: [],
      summary: {
        total: 0,
        pending: 0,
        approved: 0,
        rejected: 0,
        total_refund_approved: 0,
        total_refund_pending: 0,
      },
      paging: {
        cpage: 1,
        limit: 20,
        total: 0,
        lpage: 1,
      },
      filters: {
        branches: [],
        status: '',
        type: '',
        from_date: '',
        to_date: '',
        keyword: '',
      },
      searchTimer: null,
      createModal: {
        active: false,
        submitting: false,
        studentQuery: '',
        studentResults: [],
        selectedStudent: null,
        contracts: [],
        form: {
          contract_id: '',
          type: 2,
          withdraw_date: moment().format('YYYY-MM-DD'),
          refund_amount: '',
          reason: '',
        },
      },
      approveModal: {
        active: false,
        submitting: false,
        item: null,
        action: 2,
        note: '',
      },
    }
  },
  computed: {
    canApprove() {
      return u.checkPermission(this.$store.state.AppActiveUser, 'approve_refund')
    },
    currentUserId() {
      return Number((this.$store.state.AppActiveUser || {}).id || 0)
    },
    selectedContractObj() {
      const id = Number(this.createModal.form.contract_id)
      if (!id) return null
      return this.createModal.contracts.find(c => Number(c.id) === id) || null
    },
  },
  created() {
    this.loadBranches()
    this.loadList()
    this.handlePrefillFromQuery()
  },
  methods: {
    loadBranches() {
      axios.g('/api/system/branches-has-user').then(res => {
        this.branchOptions = Array.isArray(res.data) ? res.data : (res.data && res.data.data ? res.data.data : [])
      }).catch(() => {})
    },
    loadList() {
      this.loading = true
      this.$vs.loading()
      const payload = {
        arr_branch: (this.filters.branches || []).map(b => b.id),
        status: this.filters.status,
        type: this.filters.type,
        from_date: this.filters.from_date,
        to_date: this.filters.to_date,
        keyword: this.filters.keyword,
        pagination: {
          cpage: this.paging.cpage,
          limit: this.paging.limit,
        },
      }
      axios.p('/api/lms/refunds/list', payload).then(res => {
        this.loading = false
        this.$vs.loading.close()
        const body = res.data || {}
        if (body.status === 1 && body.data) {
          this.list = body.data.list || []
          this.paging = Object.assign({ cpage: 1, limit: 20, total: 0, lpage: 1 }, body.data.paging || {})
          this.summary = Object.assign(this.summary, body.data.summary || {})
          this.migrationReady = body.data.migration_ready !== false
        } else {
          this.notify('Lỗi', body.message || 'Không tải được dữ liệu', 'danger')
        }
      }).catch(err => {
        this.loading = false
        this.$vs.loading.close()
        const msg = err.response && err.response.data && err.response.data.message ? err.response.data.message : 'Lỗi tải danh sách hoàn phí'
        this.notify('Lỗi', msg, 'danger')
      })
    },
    onFilterChange() {
      this.paging.cpage = 1
      this.loadList()
    },
    resetFilters() {
      this.filters = { branches: [], status: '', type: '', from_date: '', to_date: '', keyword: '' }
      this.paging.cpage = 1
      this.loadList()
    },
    changePage(page) {
      if (page < 1 || page > (this.paging.lpage || 1)) return
      this.paging.cpage = page
      this.loadList()
    },
    handlePrefillFromQuery() {
      const studentId = Number(this.$route.query.student_id || 0)
      const contractId = Number(this.$route.query.contract_id || 0)
      if (studentId > 0) {
        this.openCreateModal(studentId, contractId)
      }
    },
    openCreateModal(prefillStudentId = 0, prefillContractId = 0) {
      this.createModal = {
        active: true,
        submitting: false,
        studentQuery: '',
        studentResults: [],
        selectedStudent: null,
        contracts: [],
        form: {
          contract_id: '',
          type: 2,
          withdraw_date: moment().format('YYYY-MM-DD'),
          refund_amount: '',
          reason: '',
        },
      }
      if (prefillStudentId > 0) {
        this.loadStudentContracts(prefillStudentId, prefillContractId)
      }
    },
    onStudentSearchInput() {
      clearTimeout(this.searchTimer)
      const kw = this.createModal.studentQuery
      if (!kw || kw.length < 2) {
        this.createModal.studentResults = []
        return
      }
      this.searchTimer = setTimeout(() => {
        axios.p('/api/lms/refunds/search-student', { keyword: kw }).then(res => {
          this.createModal.studentResults = (res.data && res.data.data) ? res.data.data : []
        }).catch(() => {
          this.createModal.studentResults = []
        })
      }, 280)
    },
    selectStudent(st) {
      this.createModal.studentResults = []
      this.createModal.studentQuery = `${st.name} (${st.lms_code})`
      this.loadStudentContracts(st.id)
    },
    clearSelectedStudent() {
      this.createModal.selectedStudent = null
      this.createModal.studentQuery = ''
      this.createModal.contracts = []
      this.createModal.form.contract_id = ''
    },
    loadStudentContracts(studentId, prefillContractId = 0) {
      axios.p('/api/lms/refunds/student-contracts', { student_id: studentId }).then(res => {
        const body = res.data || {}
        if (body.status === 1 && body.data) {
          this.createModal.selectedStudent = body.data.student
          if (body.data.student) {
            this.createModal.studentQuery = `${body.data.student.name} (${body.data.student.lms_code})`
          }
          this.createModal.contracts = body.data.contracts || []
          if (prefillContractId > 0) {
            const found = this.createModal.contracts.find(c => Number(c.id) === Number(prefillContractId) && !c.pending_refund_id)
            if (found) this.createModal.form.contract_id = found.id
          } else {
            const firstAvail = this.createModal.contracts.find(c => !c.pending_refund_id)
            if (firstAvail) this.createModal.form.contract_id = firstAvail.id
          }
        }
      }).catch(() => {})
    },
    onTypeChange() {
      if (Number(this.createModal.form.type) === 1) {
        this.createModal.form.refund_amount = 0
      }
    },
    submitCreate() {
      const f = this.createModal.form
      if (!f.contract_id) {
        return this.notify('Thiếu thông tin', 'Vui lòng chọn học sinh và hợp đồng cần kết thúc', 'warning')
      }
      if (!f.withdraw_date) {
        return this.notify('Thiếu thông tin', 'Vui lòng chọn ngày nghỉ học', 'warning')
      }
      if (Number(f.type) === 2 && (!f.refund_amount || Number(f.refund_amount) <= 0)) {
        return this.notify('Thiếu thông tin', 'Vui lòng nhập số tiền hoàn phí lớn hơn 0', 'warning')
      }
      if (!f.reason) {
        return this.notify('Thiếu thông tin', 'Vui lòng nhập lý do nghỉ học / hoàn phí', 'warning')
      }
      this.createModal.submitting = true
      axios.p('/api/lms/refunds/add', {
        contract_id: f.contract_id,
        type: f.type,
        withdraw_date: f.withdraw_date,
        refund_amount: Number(f.type) === 2 ? f.refund_amount : 0,
        reason: f.reason,
      }).then(res => {
        this.createModal.submitting = false
        const body = res.data || {}
        if (body.status === 1) {
          this.createModal.active = false
          this.notify('Thành công', body.message || 'Đã tạo đề xuất', 'success')
          this.loadList()
        } else {
          this.notify('Không thể lưu', body.message || 'Có lỗi xảy ra', 'danger')
        }
      }).catch(err => {
        this.createModal.submitting = false
        const msg = err.response && err.response.data && err.response.data.message ? err.response.data.message : 'Có lỗi xảy ra'
        this.notify('Lỗi', msg, 'danger')
      })
    },
    openApproveModal(item, action) {
      this.approveModal = {
        active: true,
        submitting: false,
        item,
        action,
        note: '',
      }
    },
    submitApprove() {
      if (this.approveModal.action === 3 && !this.approveModal.note) {
        return this.notify('Thiếu thông tin', 'Vui lòng nhập lý do từ chối', 'warning')
      }
      this.approveModal.submitting = true
      axios.p('/api/lms/refunds/approve', {
        id: this.approveModal.item.id,
        action: this.approveModal.action,
        approve_note: this.approveModal.note,
      }).then(res => {
        this.approveModal.submitting = false
        const body = res.data || {}
        if (body.status === 1) {
          this.approveModal.active = false
          this.notify('Thành công', body.message || 'Đã cập nhật', 'success')
          this.loadList()
        } else {
          this.notify('Lỗi', body.message || 'Không thể xử lý', 'danger')
        }
      }).catch(err => {
        this.approveModal.submitting = false
        const msg = err.response && err.response.data && err.response.data.message ? err.response.data.message : 'Có lỗi xảy ra'
        this.notify('Lỗi', msg, 'danger')
      })
    },
    confirmDelete(item) {
      this.$vs.dialog({
        type: 'confirm',
        color: 'danger',
        title: 'Xoá đề xuất',
        text: `Bạn chắc chắn muốn xoá phiếu ${item.code} của học sinh ${item.student_name}?`,
        acceptText: 'Xoá',
        cancelText: 'Huỷ',
        accept: () => {
          axios.p('/api/lms/refunds/delete', { id: item.id }).then(res => {
            const body = res.data || {}
            if (body.status === 1) {
              this.notify('Thành công', body.message || 'Đã xoá', 'success')
              this.loadList()
            } else {
              this.notify('Lỗi', body.message || 'Không thể xoá', 'danger')
            }
          }).catch(err => {
            const msg = err.response && err.response.data && err.response.data.message ? err.response.data.message : 'Có lỗi xảy ra'
            this.notify('Lỗi', msg, 'danger')
          })
        },
      })
    },
    statusLabel(st) {
      const n = Number(st)
      if (n === 1) return 'Chờ duyệt'
      if (n === 2) return 'Đã duyệt'
      if (n === 3) return 'Từ chối'
      return '—'
    },
    statusClass(st) {
      const n = Number(st)
      if (n === 1) return 'pill-pending'
      if (n === 2) return 'pill-approved'
      if (n === 3) return 'pill-rejected'
      return ''
    },
    formatDate(val) {
      if (!val) return '—'
      return moment(val).format('DD/MM/YYYY')
    },
    formatDateTime(val) {
      if (!val) return '—'
      return moment(val).format('DD/MM/YYYY HH:mm')
    },
    formatMoney(val) {
      return Number(val || 0).toLocaleString('vi-VN')
    },
    notify(title, text, color) {
      this.$vs.notify({ title, text, color })
    },
  },
}
</script>

<style scoped>
.refunds-page {
  font-size: 14px;
  color: #1e293b;
}

.refund-alert-warn {
  background: #fef3c7;
  border: 1px solid #f59e0b;
  color: #92400e;
  padding: 12px 16px;
  border-radius: 8px;
  font-size: 14px;
}

.refund-alert-info {
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  color: #1e40af;
  padding: 10px 14px;
  border-radius: 8px;
  font-size: 13.5px;
  line-height: 1.5;
}

.refund-kpi-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 14px;
}

@media (max-width: 1024px) {
  .refund-kpi-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

.refund-kpi-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-left: 4px solid #6366f1;
  border-radius: 10px;
  padding: 14px 16px;
  box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}
.refund-kpi-card.is-warning { border-left-color: #f59e0b; }
.refund-kpi-card.is-success { border-left-color: #10b981; }
.refund-kpi-card.is-danger { border-left-color: #ef4444; }

.refund-kpi-card__label {
  font-size: 13px;
  font-weight: 600;
  color: #64748b;
  margin-bottom: 4px;
}
.refund-kpi-card__value {
  font-size: 20px;
  font-weight: 700;
  color: #0f172a;
}
.refund-kpi-card__sub {
  font-size: 13px;
  color: #64748b;
  margin-top: 4px;
}

.refund-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}
.refund-heading {
  font-size: 18px;
  font-weight: 700;
  color: #0f172a;
  margin: 0;
}
.refund-sub {
  font-size: 13px;
  color: #64748b;
}

.refund-filter-grid {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 12px;
  align-items: end;
}
@media (max-width: 1280px) {
  .refund-filter-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}
@media (max-width: 768px) {
  .refund-filter-grid {
    grid-template-columns: 1fr;
  }
}

.refund-field > label {
  display: block;
  font-size: 13px;
  font-weight: 600;
  color: #475569;
  margin-bottom: 6px;
}

.refund-control {
  width: 100%;
  min-height: 38px;
  padding: 7px 11px;
  font-size: 14px;
  color: #0f172a;
  background: #ffffff;
  border: 1.5px solid #cbd5e1;
  border-radius: 6px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
  transition: border-color 0.15s, box-shadow 0.15s;
}
.refund-control:hover,
.refund-control:focus {
  outline: none;
  border-color: #7367f0;
  box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.18);
}
.refund-control:disabled {
  background-color: #f1f5f9 !important;
  border: 1px dashed #cbd5e1 !important;
  color: #94a3b8 !important;
  cursor: not-allowed !important;
  box-shadow: none !important;
}
.refund-textarea {
  min-height: 78px;
  resize: vertical;
}

.refund-datepicker {
  width: 100%;
}
.refund-datepicker >>> .mx-input {
  height: 38px;
  font-size: 14px;
  background: #ffffff;
  border: 1.5px solid #cbd5e1;
  border-radius: 6px;
  color: #0f172a;
  cursor: pointer;
}
.refund-vselect >>> .vs__dropdown-toggle {
  min-height: 38px;
  background: #ffffff;
  border: 1.5px solid #cbd5e1;
  border-radius: 6px;
  font-size: 14px;
}
.refund-vselect >>> .vs__search {
  border: none !important;
  background: transparent !important;
  box-shadow: none !important;
  font-size: 14px;
}

.refund-kw-wrap {
  display: flex;
  gap: 6px;
}

.refund-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 8px 14px;
  font-size: 13.5px;
  font-weight: 600;
  border-radius: 6px;
  border: 1px solid transparent;
  cursor: pointer;
  white-space: nowrap;
  transition: all 0.15s;
}
.refund-btn:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}
.refund-btn--sm {
  padding: 5px 10px;
  font-size: 13px;
}
.refund-btn--primary {
  background: #7367f0;
  color: #ffffff;
}
.refund-btn--primary:hover:not(:disabled) { background: #5e50ee; }
.refund-btn--success {
  background: #10b981;
  color: #ffffff;
}
.refund-btn--success:hover:not(:disabled) { background: #059669; }
.refund-btn--danger {
  background: #ef4444;
  color: #ffffff;
}
.refund-btn--danger:hover:not(:disabled) { background: #dc2626; }
.refund-btn--outline {
  background: #ffffff;
  color: #334155;
  border-color: #cbd5e1;
}
.refund-btn--outline:hover:not(:disabled) {
  border-color: #7367f0;
  color: #7367f0;
}
.refund-btn--ghost {
  background: #f8fafc;
  color: #64748b;
  border-color: #e2e8f0;
}
.refund-btn--ghost:hover:not(:disabled) {
  background: #fee2e2;
  color: #dc2626;
  border-color: #fca5a5;
}

.table-responsive {
  overflow-x: auto;
}
.refund-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13.5px;
}
.refund-table th {
  background: #f8fafc;
  color: #334155;
  font-size: 13px;
  font-weight: 700;
  padding: 10px 12px;
  border-bottom: 1.5px solid #e2e8f0;
  white-space: nowrap;
  text-align: left;
}
.refund-table td {
  padding: 11px 12px;
  border-bottom: 1px solid #f1f5f9;
  vertical-align: top;
  color: #1e293b;
}
.refund-table tr:hover td {
  background: #fafbff;
}

.nowrap {
  white-space: nowrap !important;
}
.refund-link {
  color: #4f46e5;
  text-decoration: none;
}
.refund-link:hover {
  text-decoration: underline;
}
.refund-meta {
  font-size: 13px;
  color: #64748b;
}
.refund-reason {
  font-size: 13.5px;
  color: #1e293b;
  white-space: pre-line;
  max-width: 280px;
}
.refund-approve-note {
  font-size: 13px;
  color: #475569;
  background: #f8fafc;
  padding: 4px 8px;
  border-radius: 4px;
}

.badge-status-pill {
  display: inline-flex !important;
  align-items: center;
  white-space: nowrap !important;
  padding: 3px 10px;
  border-radius: 999px;
  font-size: 13px;
  font-weight: 600;
}
.pill-pending { background: #fef3c7; color: #b45309; }
.pill-approved { background: #dcfce7; color: #15803d; }
.pill-rejected { background: #fee2e2; color: #b91c1c; }
.pill-refund { background: #ffe4e6; color: #be123c; }
.pill-withdraw { background: #e2e8f0; color: #334155; }

.refund-row-actions {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  flex-wrap: nowrap;
}

.refund-empty {
  text-align: center;
  padding: 40px 16px !important;
  color: #94a3b8;
  font-size: 14px;
}
.refund-empty i {
  font-size: 32px;
  margin-bottom: 8px;
  display: block;
}

.refund-paging {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 10px;
}
.refund-paging__btns {
  display: flex;
  align-items: center;
  gap: 10px;
}
.refund-paging__info {
  font-size: 13.5px;
  font-weight: 600;
  color: #334155;
}

.refund-modal-body {
  font-size: 14px;
}
.refund-modal-row {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}
.refund-modal-footer {
  display: flex;
  justify-content: flex-end;
  padding-top: 8px;
  border-top: 1px solid #f1f5f9;
}

.refund-search-box {
  position: relative;
}
.refund-search-dropdown {
  position: absolute;
  top: calc(100% + 4px);
  left: 0;
  right: 0;
  z-index: 50;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  max-height: 220px;
  overflow-y: auto;
  box-shadow: 0 8px 20px rgba(15, 23, 42, 0.12);
}
.refund-search-item {
  padding: 9px 12px;
  cursor: pointer;
  border-bottom: 1px solid #f1f5f9;
}
.refund-search-item:hover {
  background: #f5f3ff;
}
.refund-selected-chip {
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: #f5f3ff;
  border: 1px solid #ddd6fe;
  border-radius: 6px;
  padding: 7px 12px;
  font-size: 13.5px;
}
.refund-chip-clear {
  background: transparent;
  border: none;
  color: #dc2626;
  font-weight: 600;
  font-size: 13px;
  cursor: pointer;
}

.refund-contract-box {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 12px 14px;
  font-size: 13.5px;
  line-height: 1.6;
}
</style>
