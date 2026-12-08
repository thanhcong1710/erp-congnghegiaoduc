<template>
  <div id="lms-unified-reports" class="report-page-wrapper">
    <!-- ======================================================================= -->
    <!-- MÀN HÌNH 1: DANH SÁCH BÁO CÁO (HIỂN THỊ DẠNG DANH SÁCH NHƯ ẢNH MẪU)      -->
    <!-- ======================================================================= -->
    <vx-card v-if="!activeReport" no-shadow class="report-directory-card mt-4">
      <div class="directory-header">
        <div class="directory-header-left">
          <div class="directory-header-icon">
            <i class="fa-solid fa-file-contract"></i>
          </div>
          <div>
            <h4 class="directory-title">DANH SÁCH BÁO CÁO</h4>
            <p class="directory-subtitle">
              <span v-if="catalogMeta.is_admin">
                Quyền xem: <strong>Admin – tất cả báo cáo, toàn hệ thống</strong>
              </span>
              <span v-else>
                Vai trò: <strong>{{ catalogMeta.roles.join(', ') || '—' }}</strong>
                <template v-if="hasSaleReports">
                  <span class="mx-1">•</span>
                  <span v-if="filterMeta.scope === 'self'">Báo cáo Sale: <strong>Cá nhân</strong></span>
                  <span v-else-if="filterMeta.scope === 'team'">Báo cáo Sale: <strong>Đội nhóm</strong></span>
                  <span v-else>Báo cáo Sale: <strong>Các cơ sở được phân quyền</strong></span>
                </template>
              </span>
            </p>
          </div>
        </div>

        <div class="directory-header-right">
          <button
            v-if="canManageKpi"
            type="button"
            class="btn-action btn-kpi"
            @click="openKpiModal"
          >
            <i class="fa fa-bullseye mr-1"></i> Thiết lập KPI tháng {{ kpiForm.month }}/{{ kpiForm.year }}
          </button>
        </div>
      </div>

      <hr class="directory-divider" />

      <div v-if="catalogLoading" class="td-empty">
        <i class="fa fa-spinner fa-spin mr-2"></i> Đang tải danh sách báo cáo...
      </div>
      <div v-else-if="!catalogGroups.length" class="td-empty">
        Tài khoản của bạn chưa được phân quyền xem báo cáo nào.
      </div>

      <!-- Danh sách báo cáo chia theo nhóm vai trò -->
      <div v-for="grp in catalogGroups" :key="grp.key" class="report-group">
        <div class="report-group-header">
          <i :class="grp.icon" class="report-group-icon"></i>
          <span class="report-group-title">{{ grp.label }}</span>
          <span class="report-group-count">{{ grp.reports.length }} báo cáo</span>
        </div>
        <div class="report-directory-list">
          <div
            v-for="rep in grp.reports"
            :key="rep.code"
            class="report-list-item"
            @click="openReport(rep.code)"
          >
            <div class="report-item-left">
              <span class="report-item-number">{{ rep.number }}</span>
              <div class="report-item-info">
                <div class="report-item-title">{{ rep.number }}. {{ rep.title }}</div>
                <div class="report-item-desc">{{ rep.description }}</div>
                <div v-if="catalogMeta.is_admin" class="report-item-roles">
                  Dành cho: <span v-for="r in rep.role_names" :key="r" class="report-role-chip">{{ r }}</span>
                </div>
              </div>
            </div>
            <div class="report-item-right">
              <span class="report-item-tag" :class="rep.tagClass">{{ rep.tag }}</span>
              <span class="report-item-arrow">
                Xem báo cáo <i class="fa fa-arrow-right ml-1"></i>
              </span>
            </div>
          </div>
        </div>
      </div>
    </vx-card>

    <!-- ======================================================================= -->
    <!-- BÁO CÁO THEO VAI TRÒ (05+): Marketing / CSKH / Giáo viên / Kế toán      -->
    <!-- ======================================================================= -->
    <role-report
      v-else-if="!isSaleReport && activeReportInfo"
      :report="activeReportInfo"
      :meta="catalogMeta"
      @back="backToDirectory"
    />

    <!-- ======================================================================= -->
    <!-- MÀN HÌNH 2: CHI TIẾT TỪNG BÁO CÁO (CÓ NÚT QUAY LẠI & PHÂN TRANG CŨ)      -->
    <!-- ======================================================================= -->
    <div v-else>
      <!-- Thanh tiêu đề báo cáo & nút Quay lại danh sách -->
      <div class="report-header-card">
        <div class="report-header-top">
          <div class="flex items-center flex-wrap gap-3">
            <button type="button" class="btn-back-list" @click="backToDirectory">
              <i class="fa fa-arrow-left mr-1"></i> Danh sách báo cáo
            </button>
            <div>
              <h2 class="report-main-title">{{ currentReportTitle }}</h2>
              <p class="report-subtitle">
                <span v-if="filterMeta.scope === 'self'">
                  Phạm vi hiển thị: <strong>Cá nhân Sale ({{ filterMeta.current_user.full_name }})</strong>
                </span>
                <span v-else-if="filterMeta.scope === 'team'">
                  Phạm vi hiển thị: <strong>Đội nhóm ({{ 'Team ' + filterMeta.current_user.full_name }})</strong>
                </span>
                <span v-else>
                  Phạm vi hiển thị: <strong>Toàn hệ thống / Các cơ sở được phân quyền</strong>
                </span>
              </p>
            </div>
          </div>

          <div class="report-header-actions">
            <button
              v-if="canManageKpi"
              type="button"
              class="btn-action btn-kpi"
              @click="openKpiModal"
            >
              <i class="fa fa-bullseye mr-1"></i> Thiết lập KPI tháng {{ kpiForm.month }}/{{ kpiForm.year }}
            </button>
            <button
              type="button"
              class="btn-action btn-export"
              @click="exportCurrentReportCsv"
            >
              <i class="fa fa-file-excel mr-1"></i> Export Excel
            </button>
          </div>
        </div>
      </div>

      <!-- ===================================================================== -->
      <!-- BÁO CÁO 01 & 02: DOANH THU - TỔNG QUAN / DOANH THU - ĐỘI NHÓM         -->
      <!-- ===================================================================== -->
      <vx-card
        v-if="isOverviewFamily"
        no-shadow
        class="report-body-card"
      >
        <!-- Bộ lọc Tổng quan / Đội nhóm -->
        <div v-if="activeReport === 'overview_contracts' && contractBackTo" class="cd-drill-bar">
          <button type="button" class="btn-back-list" @click="backFromContracts">
            <i class="fa fa-arrow-left mr-1"></i> Quay lại {{ contractBackTo === 'team' ? 'Báo cáo 02' : 'Báo cáo 01' }}
          </button>
          <span>Đang xem {{ contractMode === 'debt' ? 'phiếu thu nợ' : 'hợp đồng' }} của: <strong>{{ contractStaffName || 'Tất cả nhân viên' }}</strong></span>
        </div>
        <div v-if="activeReport === 'overview_contracts'" class="cd-mode-tabs">
          <button type="button" class="cd-mode-tab" :class="{ active: contractMode !== 'debt' }" @click="switchContractMode('contracts')">
            <i class="fa fa-file-contract mr-1"></i> Hợp đồng trong kỳ
          </button>
          <button type="button" class="cd-mode-tab" :class="{ active: contractMode === 'debt' }" @click="switchContractMode('debt')">
            <i class="fa fa-money-bill-wave mr-1"></i> Phiếu thu nợ (HĐ cũ)
          </button>
        </div>
        <div class="filter-grid-overview">
          <div v-if="activeReport === 'overview_contracts'" class="filter-cell">
            <input
              v-model="contractKeyword"
              type="text"
              class="erp-control"
              :placeholder="contractMode === 'debt' ? 'Mã phiếu thu, mã HĐ, học sinh, phụ huynh, SĐT...' : 'Mã HĐ, học sinh, phụ huynh, SĐT, sản phẩm...'"
              @keyup.enter="onSearchOverview"
            />
          </div>
          <!-- Khoảng ngày lọc -->
          <div class="filter-cell">
            <date-picker
              v-model="overviewFilters.dateRange"
              range
              format="YYYY-MM-DD"
              :clearable="true"
              :lang="datepickerLang"
              placeholder="Từ ngày - Đến ngày"
              class="report-datepicker"
              style="width: 100%"
            />
          </div>

          <!-- Loại ngày -->
          <div class="filter-cell">
            <select v-model="overviewFilters.date_type" class="erp-control">
              <option value="created_at">Ngày tạo data</option>
              <option value="last_assign_date">Ngày nhận bàn giao</option>
              <option value="care_date">Ngày chăm sóc</option>
            </select>
          </div>

          <!-- Trường lọc Đội Nhóm (Chỉ hiển thị ở Báo cáo 02 - Đội nhóm) -->
          <div v-if="activeReport === 'team' || activeReport === 'overview_contracts'" class="filter-cell">
            <select
              v-model="overviewFilters.team_leader_id"
              class="erp-control erp-control-highlight"
              :disabled="filterMeta.scope === 'self' || filterMeta.scope === 'team'"
              @change="onOverviewTeamChange"
            >
              <option :value="0">- Chọn Đội Nhóm (Leader Sale) -</option>
              <option v-for="t in filterMeta.teams" :key="t.id" :value="t.id">
                {{ t.label }}
              </option>
            </select>
          </div>

          <!-- Chọn người quản lý -->
          <div class="filter-cell">
            <select
              v-model="overviewFilters.owner_id"
              class="erp-control"
              :disabled="filterMeta.scope === 'self'"
            >
              <option :value="0">- Chọn người quản lý -</option>
              <option v-for="s in filteredOverviewSales" :key="s.id" :value="s.id">
                {{ s.display_name }}
              </option>
            </select>
          </div>

          <!-- Quản lý đầu tiên -->
          <div class="filter-cell">
            <select v-model="overviewFilters.first_owner_id" class="erp-control">
              <option :value="0">- Quản lý đầu tiên -</option>
              <option v-for="u in filterMeta.creators" :key="u.id" :value="u.id">
                {{ u.full_name }}
              </option>
            </select>
          </div>

          <!-- Chọn loại hợp đồng -->
          <div class="filter-cell">
            <select v-model="overviewFilters.contract_type" class="erp-control">
              <option value="">- Chọn loại hợp đồng -</option>
              <option value="new">Hợp đồng mới</option>
              <option value="renew">Hợp đồng tái phí</option>
              <option value="trial">Học thử</option>
            </select>
          </div>

          <!-- Khoảng ngày hóa đơn -->
          <div class="filter-cell">
            <date-picker
              v-model="overviewFilters.invoiceDateRange"
              range
              format="YYYY-MM-DD"
              :clearable="true"
              :lang="datepickerLang"
              placeholder="Từ ngày hóa đơn - Đến ngày hóa đơn"
              class="report-datepicker"
              style="width: 100%"
            />
          </div>

          <!-- Đang pacing -->
          <div class="filter-cell">
            <select v-model="overviewFilters.pacing" class="erp-control">
              <option value="">- Đang pacing -</option>
              <option value="1">Đang chăm sóc (Đang khóa)</option>
              <option value="0">Hết hạn chăm sóc (Mở khóa)</option>
            </select>
          </div>

          <!-- Học thử -->
          <div class="filter-cell">
            <select v-model="overviewFilters.trial_status" class="erp-control">
              <option value="">- Học thử -</option>
              <option value="1">Đã Check-in / Học thử</option>
              <option value="0">Chưa học thử</option>
            </select>
          </div>

          <!-- Phân loại -->
          <div class="filter-cell">
            <select v-model="overviewFilters.status" class="erp-control">
              <option value="">- Phân loại -</option>
              <option v-for="st in filterMeta.statuses" :key="st.id" :value="st.id">
                {{ st.name }}
              </option>
            </select>
          </div>

          <!-- Chọn nguồn -->
          <div class="filter-cell">
            <select
              v-model="overviewFilters.source_id"
              class="erp-control"
              @change="overviewFilters.source_detail_id = 0"
            >
              <option :value="0">- Chọn nguồn -</option>
              <option v-for="src in filterMeta.sources" :key="src.id" :value="src.id">
                {{ src.name }}
              </option>
            </select>
          </div>

          <!-- Chọn kênh (Kênh nguồn ngách) -->
          <div class="filter-cell">
            <select v-model="overviewFilters.source_detail_id" class="erp-control">
              <option :value="0">- Chọn kênh -</option>
              <option v-for="sd in filteredOverviewSourceDetails" :key="sd.id" :value="sd.id">
                {{ sd.name }}
              </option>
            </select>
          </div>

          <!-- Chọn người tạo -->
          <div class="filter-cell">
            <select v-model="overviewFilters.creator_id" class="erp-control">
              <option :value="0">- Chọn người tạo -</option>
              <option v-for="u in filterMeta.creators" :key="u.id" :value="u.id">
                {{ u.full_name }}
              </option>
            </select>
          </div>

          <!-- Trung tâm / Cơ sở -->
          <div class="filter-cell">
            <select v-model="overviewFilters.branch_id" class="erp-control">
              <option :value="0">- Tất cả cơ sở -</option>
              <option v-for="b in filterMeta.branches" :key="b.id" :value="b.id">
                {{ b.name }}
              </option>
            </select>
          </div>

          <!-- Nút Lọc & Đặt lại -->
          <div class="filter-actions-cell">
            <button
              type="button"
              class="btn-filter-green"
              :disabled="loading"
              @click="onSearchOverview"
            >
              <i v-if="loading" class="fa fa-spinner fa-spin mr-1"></i>
              Lọc
            </button>
            <button
              type="button"
              class="btn-filter-reset"
              :disabled="loading"
              @click="resetOverviewFilters"
            >
              Đặt lại
            </button>
          </div>
        </div>

        <!-- Báo cáo 01B – chế độ Phiếu thu nợ: phiếu thu trong kỳ của HĐ tạo trước kỳ -->
        <template v-if="activeReport === 'overview_contracts' && contractMode === 'debt'">
          <div class="cd-summary">
            <div class="cd-card"><div class="cd-card-label">Số phiếu thu</div><div class="cd-card-value">{{ formatNumber(debtSummary.payment_count) }}</div></div>
            <div class="cd-card"><div class="cd-card-label">Số hợp đồng cũ</div><div class="cd-card-value">{{ formatNumber(debtSummary.contract_count) }}</div></div>
            <div class="cd-card"><div class="cd-card-label">Doanh số Thu nợ</div><div class="cd-card-value text-warning">{{ formatNumber(debtSummary.debt_collection) }}</div></div>
          </div>
          <div class="cd-note">Phiếu thu đã duyệt có ngày thu trong kỳ, thuộc hợp đồng tạo trước "Từ ngày". Cột riêng, không cộng vào Doanh số thực thu / KPI.</div>
          <div class="report-table-container">
            <table class="report-dark-header-table">
              <thead>
                <tr>
                  <th class="col-stt">STT</th>
                  <th>Mã phiếu thu</th>
                  <th>Ngày thu</th>
                  <th>Mã HĐ</th>
                  <th>Ngày tạo HĐ</th>
                  <th>Học sinh</th>
                  <th>Phụ huynh</th>
                  <th>Sản phẩm</th>
                  <th>Cơ sở</th>
                  <th>Nhân viên Sale</th>
                  <th class="col-num">Số tiền thu</th>
                  <th class="col-num">HĐ còn nợ</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="loading">
                  <td colspan="12" class="td-empty"><i class="fa fa-spinner fa-spin mr-2"></i> Đang tải dữ liệu báo cáo...</td>
                </tr>
                <tr v-else-if="debtRows.length === 0">
                  <td colspan="12" class="td-empty">{{ debtMessage || 'Không có phiếu thu nợ phù hợp với bộ lọc đã chọn.' }}</td>
                </tr>
                <tr v-else v-for="(d, i) in debtRows" :key="d.payment_id + '-' + d.staff_id">
                  <td class="col-stt">{{ i + 1 + (pagination.cpage - 1) * pagination.limit }}</td>
                  <td class="cd-nowrap">{{ d.payment_code || ('#' + d.payment_id) }}</td>
                  <td class="cd-nowrap">{{ formatDateVi(d.charge_date) }}</td>
                  <td class="cd-nowrap">
                    <router-link :to="`/lms/contracts/${d.contract_id}/detail`" target="_blank" class="drill-link">
                      {{ d.contract_code || ('#' + d.contract_id) }}
                    </router-link>
                  </td>
                  <td class="cd-nowrap">{{ formatDateVi(d.contract_created_at) }}</td>
                  <td>
                    <div class="font-semibold">{{ d.student_name || '-' }}</div>
                    <div v-if="d.lms_code" class="cd-sub">{{ d.lms_code }}</div>
                  </td>
                  <td>
                    <router-link v-if="d.parent_id" :to="`/crm/parent/${d.parent_id}/detail`" target="_blank" class="drill-link">{{ d.parent_name || '-' }}</router-link>
                    <span v-else>-</span>
                    <div v-if="d.parent_mobile" class="cd-sub">{{ d.parent_mobile }}</div>
                  </td>
                  <td>{{ d.product_name || '-' }}</td>
                  <td class="cd-nowrap cd-branch">{{ d.branch_name || '-' }}</td>
                  <td class="cd-nowrap">{{ d.staff_name || '-' }}</td>
                  <td class="col-num text-warning font-semibold">{{ formatNumber(d.amount) }}</td>
                  <td class="col-num" :class="{ 'text-danger': d.debt_amount > 0 }">{{ formatNumber(d.debt_amount) }}</td>
                </tr>
              </tbody>
              <tfoot v-if="debtRows.length > 0">
                <tr class="summary-total-row">
                  <td colspan="10" class="col-staff font-bold">Tổng ({{ formatNumber(debtSummary.payment_count) }} phiếu thu)</td>
                  <td class="col-num font-bold">{{ formatNumber(debtSummary.debt_collection) }}</td>
                  <td></td>
                </tr>
              </tfoot>
            </table>
          </div>
        </template>

        <!-- Bảng dữ liệu Báo cáo 01B: chi tiết hợp đồng -->
        <template v-else-if="activeReport === 'overview_contracts'">
          <div class="cd-summary">
            <div class="cd-card"><div class="cd-card-label">Số hợp đồng</div><div class="cd-card-value">{{ formatNumber(contractSummary.contract_count) }}</div></div>
            <div class="cd-card"><div class="cd-card-label">Doanh số tạm tính</div><div class="cd-card-value">{{ formatNumber(contractSummary.provisional_revenue) }}</div></div>
            <div class="cd-card"><div class="cd-card-label">Doanh số thực thu</div><div class="cd-card-value text-success">{{ formatNumber(contractSummary.actual_revenue) }}</div></div>
            <div class="cd-card"><div class="cd-card-label">Tổng nợ cần thu</div><div class="cd-card-value text-danger">{{ formatNumber(contractSummary.debt_amount) }}</div></div>
          </div>
          <div class="report-table-container">
            <table class="report-dark-header-table">
              <thead>
                <tr>
                  <th class="col-stt">STT</th>
                  <th>Mã HĐ</th>
                  <th>Ngày tạo</th>
                  <th>Loại</th>
                  <th>Học sinh</th>
                  <th>Phụ huynh</th>
                  <th>Sản phẩm / Gói phí</th>
                  <th>Cơ sở</th>
                  <th>Nhân viên Sale</th>
                  <th class="col-num">Tạm tính</th>
                  <th class="col-num">Thực thu</th>
                  <th class="col-num">Còn nợ</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="loading">
                  <td colspan="12" class="td-empty"><i class="fa fa-spinner fa-spin mr-2"></i> Đang tải dữ liệu báo cáo...</td>
                </tr>
                <tr v-else-if="contractRows.length === 0">
                  <td colspan="12" class="td-empty">Không có hợp đồng phù hợp với bộ lọc đã chọn.</td>
                </tr>
                <tr v-else v-for="(c, i) in contractRows" :key="c.contract_id + '-' + c.staff_id">
                  <td class="col-stt">{{ i + 1 + (pagination.cpage - 1) * pagination.limit }}</td>
                  <td class="cd-nowrap">
                    <router-link :to="`/lms/contracts/${c.contract_id}/detail`" target="_blank" class="drill-link">
                      {{ c.code || ('#' + c.contract_id) }}
                    </router-link>
                  </td>
                  <td class="cd-nowrap">{{ formatDateVi(c.created_at) }}</td>
                  <td class="cd-nowrap">
                    <span class="cd-badge" :class="{ 'cd-badge-new': c.type_label === 'Mới', 'cd-badge-renew': c.type_label === 'Tái tục', 'cd-badge-trial': c.type_label === 'Học thử' }">{{ c.type_label }}</span>
                  </td>
                  <td>
                    <div class="font-semibold">{{ c.student_name || '-' }}</div>
                    <div v-if="c.lms_code" class="cd-sub">{{ c.lms_code }}</div>
                  </td>
                  <td>
                    <router-link v-if="c.parent_id" :to="`/crm/parent/${c.parent_id}/detail`" target="_blank" class="drill-link">{{ c.parent_name || '-' }}</router-link>
                    <span v-else>-</span>
                    <div v-if="c.parent_mobile" class="cd-sub">{{ c.parent_mobile }}</div>
                  </td>
                  <td>
                    <div>{{ c.product_name || '-' }}</div>
                    <div v-if="c.tuition_fee_name" class="cd-sub">{{ c.tuition_fee_name }}</div>
                  </td>
                  <td class="cd-nowrap cd-branch">{{ c.branch_name || '-' }}</td>
                  <td class="cd-nowrap">{{ c.staff_name || '-' }}</td>
                  <td class="col-num">{{ formatNumber(c.must_charge) }}</td>
                  <td class="col-num text-success">{{ formatNumber(c.actual_charged) }}</td>
                  <td class="col-num" :class="{ 'text-danger': c.debt_amount > 0 }">{{ formatNumber(c.debt_amount) }}</td>
                </tr>
              </tbody>
              <tfoot v-if="contractRows.length > 0">
                <tr class="summary-total-row">
                  <td colspan="9" class="col-staff font-bold">Tổng ({{ formatNumber(contractSummary.contract_count) }} hợp đồng)</td>
                  <td class="col-num font-bold">{{ formatNumber(contractSummary.provisional_revenue) }}</td>
                  <td class="col-num font-bold">{{ formatNumber(contractSummary.actual_revenue) }}</td>
                  <td class="col-num font-bold">{{ formatNumber(contractSummary.debt_amount) }}</td>
                </tr>
              </tfoot>
            </table>
          </div>
        </template>

        <!-- Bảng dữ liệu Báo cáo 01 / 02 -->
        <div v-else class="report-table-container">
          <table class="report-dark-header-table">
            <thead>
              <tr>
                <th class="col-stt">STT</th>
                <th class="col-staff">Họ tên nhân viên</th>
                <th class="col-num">Lượng data</th>
                <th class="col-num">Hợp đồng (%)</th>
                <th class="col-num">Doanh số tạm tính</th>
                <th class="col-num">Doanh số thực thu</th>
                <th class="col-num">Doanh số thực thu/data</th>
                <th class="col-num">Tổng nợ cần thu</th>
                <th class="col-num" title="Phiếu thu trong kỳ của hợp đồng tạo trước kỳ (không cộng vào thực thu/KPI)">Doanh số Thu nợ</th>
                <!-- 3 cột cuối bảng khi xem Báo cáo 02 - Đội nhóm -->
                <th v-if="activeReport === 'team'" class="col-num col-kpi-header">Chỉ tiêu</th>
                <th v-if="activeReport === 'team'" class="col-num col-kpi-header">Thực đạt</th>
                <th v-if="activeReport === 'team'" class="col-num col-kpi-header">Phần trăm hoàn thành</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="loading">
                <td ":colspan="activeReport === 'team' ? 12 : 9" class="td-empty">
                  <i class="fa fa-spinner fa-spin mr-2"></i> Đang tải dữ liệu báo cáo...
                </td>
              </tr>
              <tr v-else-if="overviewData.rows.length === 0">
                <td ":colspan="activeReport === 'team' ? 12 : 9" class="td-empty">
                  Không có dữ liệu phù hợp với bộ lọc đã chọn.
                </td>
              </tr>
              <tr v-else v-for="(row, index) in overviewData.rows" :key="row.user_id">
                <td class="col-stt font-semibold">
                  {{ index + 1 + (pagination.cpage - 1) * pagination.limit }}
                </td>
                <td class="col-staff">
                  <div class="staff-name-main">{{ row.full_name }}</div>
                  <div v-if="row.team_name" class="staff-team-sub">{{ row.team_name }}</div>
                </td>
                <td class="col-num font-semibold">{{ formatNumber(row.data_count) }}</td>
                <td class="col-num font-semibold">
                  <a v-if="row.contract_count > 0" class="drill-link" title="Xem chi tiết hợp đồng" @click="goContractReport(row)">
                    {{ formatNumber(row.contract_count) }} ({{ formatPercent(row.conversion_rate) }}%)
                  </a>
                  <span v-else>0</span>
                </td>
                <td class="col-num font-semibold">
                  <a v-if="row.contract_count > 0" class="drill-link" @click="goContractReport(row)">{{ formatNumber(row.provisional_revenue) }}</a>
                  <span v-else>{{ formatNumber(row.provisional_revenue) }}</span>
                </td>
                <td class="col-num font-semibold">
                  <a v-if="row.contract_count > 0" class="drill-link" @click="goContractReport(row)">{{ formatNumber(row.actual_revenue) }}</a>
                  <span v-else>{{ formatNumber(row.actual_revenue) }}</span>
                </td>
                <td class="col-num font-semibold">{{ formatNumber(row.revenue_per_data) }}</td>
                <td class="col-num font-semibold">
                  <a v-if="row.contract_count > 0" class="drill-link" @click="goContractReport(row)">{{ formatNumber(row.debt_amount) }}</a>
                  <span v-else>{{ formatNumber(row.debt_amount) }}</span>
                </td>
                <td class="col-num font-semibold">
                  <a v-if="row.debt_collection > 0" class="drill-link text-warning" title="Xem chi tiết phiếu thu nợ" @click="goContractReport(row, 'debt')">{{ formatNumber(row.debt_collection) }}</a>
                  <span v-else>0</span>
                </td>

                <!-- 3 cột cuối của Báo cáo Đội nhóm -->
                <td v-if="activeReport === 'team'" class="col-num font-semibold text-primary">
                  {{ formatNumber(row.target_amount) }}
                </td>
                <td v-if="activeReport === 'team'" class="col-num font-semibold text-success">
                  {{ formatNumber(row.actual_achieved) }}
                </td>
                <td v-if="activeReport === 'team'" class="col-num">
                  <span class="kpi-badge" :class="getKpiBadgeClass(row.completion_percent)">
                    {{ formatPercent(row.completion_percent) }}%
                  </span>
                </td>
              </tr>
            </tbody>
            <tfoot v-if="overviewData.rows.length > 0">
              <tr class="summary-total-row">
                <td colspan="2" class="col-staff font-bold">Tổng</td>
                <td class="col-num font-bold">{{ formatNumber(overviewData.summary.data_count) }}</td>
                <td class="col-num font-bold">
                  <a v-if="overviewData.summary.contract_count > 0" class="drill-link" title="Xem chi tiết toàn bộ hợp đồng" @click="goContractReport(null)">
                    {{ formatNumber(overviewData.summary.contract_count) }} ({{ formatPercent(overviewData.summary.conversion_rate) }}%)
                  </a>
                  <span v-else>0</span>
                </td>
                <td class="col-num font-bold">{{ formatNumber(overviewData.summary.provisional_revenue) }}</td>
                <td class="col-num font-bold">{{ formatNumber(overviewData.summary.actual_revenue) }}</td>
                <td class="col-num font-bold">{{ formatNumber(overviewData.summary.revenue_per_data) }}</td>
                <td class="col-num font-bold">{{ formatNumber(overviewData.summary.debt_amount) }}</td>
                <td class="col-num font-bold">
                  <a v-if="overviewData.summary.debt_collection > 0" class="drill-link text-warning" title="Xem chi tiết toàn bộ phiếu thu nợ" @click="goContractReport(null, 'debt')">{{ formatNumber(overviewData.summary.debt_collection) }}</a>
                  <span v-else>0</span>
                </td>
                <td v-if="activeReport === 'team'" class="col-num font-bold text-primary">
                  {{ formatNumber(overviewData.summary.target_amount) }}
                </td>
                <td v-if="activeReport === 'team'" class="col-num font-bold text-success">
                  {{ formatNumber(overviewData.summary.actual_achieved) }}
                </td>
                <td v-if="activeReport === 'team'" class="col-num font-bold">
                  <span class="kpi-badge" :class="getKpiBadgeClass(overviewData.summary.completion_percent)">
                    {{ formatPercent(overviewData.summary.completion_percent) }}%
                  </span>
                </td>
              </tr>
            </tfoot>
          </table>
        </div>

        <!-- Phân trang giống hệt cơ chế các báo cáo cũ -->
        <div class="flex flex-wrap items-center mt-5">
          <vs-dropdown vs-trigger-click class="cursor-pointer mr-4 items-per-page-handler">
            <div class="p-4 border border-solid d-theme-border-grey-light rounded-full d-theme-dark-bg cursor-pointer flex items-center justify-between font-medium">
              <span class="mr-2">
                {{ pagination.total > 0 ? pagination.cpage * pagination.limit - (pagination.limit - 1) : 0 }}
                -
                {{ pagination.total - pagination.cpage * pagination.limit > 0 ? pagination.cpage * pagination.limit : pagination.total }}
                of {{ pagination.total }}
              </span>
              <feather-icon icon="ChevronDownIcon" svgClasses="h-4 w-4" />
            </div>
            <vs-dropdown-menu>
              <vs-dropdown-item
                v-for="(item, index) in limitSource"
                :key="index"
                @click="changePageLimit(item)"
              >
                <span>{{ item }}</span>
              </vs-dropdown-item>
            </vs-dropdown-menu>
          </vs-dropdown>
          <vs-pagination
            style="width: calc(100% - 160px);"
            v-if="Math.ceil(pagination.total / pagination.limit) > 1"
            :total="Math.ceil(pagination.total / pagination.limit)"
            :max="7"
            v-model="pagination.cpage"
            @change="changePage()"
          />
        </div>
      </vx-card>

      <!-- ===================================================================== -->
      <!-- BÁO CÁO 03 & 04: KINH DOANH THEO NGUỒN, KPI & THEO TỪNG SẢN PHẨM      -->
      <!-- ===================================================================== -->
      <vx-card
        v-if="activeReport === 'business_source' || activeReport === 'business_product'"
        no-shadow
        class="report-body-card"
      >
        <!-- Thanh chọn cấp độ nhóm dữ liệu (Áp dụng cho Báo cáo 03) -->
        <div v-if="activeReport === 'business_source'" class="group-mode-bar">
          <span class="group-mode-label">Chế độ xem báo cáo:</span>
          <div class="group-mode-pills">
            <button
              type="button"
              class="mode-pill"
              :class="{ active: businessFilters.group_by === 'sale' }"
              @click="changeBusinessGroupBy('sale')"
            >
              <i class="fa fa-user mr-1"></i> Từng cá nhân Sale
            </button>
            <button
              v-if="filterMeta.scope !== 'self'"
              type="button"
              class="mode-pill"
              :class="{ active: businessFilters.group_by === 'team' }"
              @click="changeBusinessGroupBy('team')"
            >
              <i class="fa fa-users mr-1"></i> Từng Team
            </button>
            <button
              v-if="filterMeta.scope === 'all'"
              type="button"
              class="mode-pill"
              :class="{ active: businessFilters.group_by === 'branch' }"
              @click="changeBusinessGroupBy('branch')"
            >
              <i class="fa fa-building mr-1"></i> Từng Cơ sở
            </button>
            <button
              v-if="filterMeta.scope === 'all'"
              type="button"
              class="mode-pill"
              :class="{ active: businessFilters.group_by === 'center' }"
              @click="changeBusinessGroupBy('center')"
            >
              <i class="fa fa-globe mr-1"></i> Tổng của Trung tâm
            </button>
          </div>
        </div>

        <!-- Bộ lọc Báo cáo Kinh doanh -->
        <div class="filter-grid-business">
          <div class="filter-cell">
            <date-picker
              v-model="businessFilters.dateRange"
              range
              format="YYYY-MM-DD"
              :clearable="true"
              :lang="datepickerLang"
              placeholder="Từ ngày - Đến ngày"
              class="report-datepicker"
              style="width: 100%"
            />
          </div>

          <div class="filter-cell">
            <select v-model="businessFilters.branch_id" class="erp-control">
              <option :value="0">- Tất cả cơ sở -</option>
              <option v-for="b in filterMeta.branches" :key="b.id" :value="b.id">
                {{ b.name }}
              </option>
            </select>
          </div>

          <div class="filter-cell">
            <select
              v-model="businessFilters.team_leader_id"
              class="erp-control"
              :disabled="filterMeta.scope === 'self' || filterMeta.scope === 'team'"
              @change="businessFilters.owner_id = 0"
            >
              <option :value="0">- Tất cả Đội nhóm (Team) -</option>
              <option v-for="t in filterMeta.teams" :key="t.id" :value="t.id">
                {{ t.label }}
              </option>
            </select>
          </div>

          <div class="filter-cell">
            <select
              v-model="businessFilters.owner_id"
              class="erp-control"
              :disabled="filterMeta.scope === 'self'"
            >
              <option :value="0">- Tất cả Nhân viên Sale -</option>
              <option v-for="s in filteredBusinessSales" :key="s.id" :value="s.id">
                {{ s.display_name }}
              </option>
            </select>
          </div>

          <div class="filter-cell">
            <select
              v-model="businessFilters.source_id"
              class="erp-control"
              @change="businessFilters.source_detail_id = 0"
            >
              <option :value="0">- Nguồn khách hàng -</option>
              <option v-for="src in filterMeta.sources" :key="src.id" :value="src.id">
                {{ src.name }}
              </option>
            </select>
          </div>

          <div class="filter-cell">
            <select v-model="businessFilters.source_detail_id" class="erp-control">
              <option :value="0">- Kênh nguồn ngách -</option>
              <option v-for="sd in filteredBusinessSourceDetails" :key="sd.id" :value="sd.id">
                {{ sd.name }}
              </option>
            </select>
          </div>

          <div class="filter-cell">
            <select v-model="businessFilters.product_id" class="erp-control">
              <option :value="0">- Tất cả Sản phẩm -</option>
              <option v-for="prd in filterMeta.products" :key="prd.id" :value="prd.id">
                {{ prd.name }}
              </option>
            </select>
          </div>

          <div class="filter-actions-cell">
            <button
              type="button"
              class="btn-filter-green"
              :disabled="loading"
              @click="onSearchBusiness"
            >
              <i v-if="loading" class="fa fa-spinner fa-spin mr-1"></i>
              Lọc
            </button>
            <button
              type="button"
              class="btn-filter-reset"
              :disabled="loading"
              @click="resetBusinessFilters"
            >
              Đặt lại
            </button>
          </div>
        </div>

        <!-- BẢNG BÁO CÁO 03: DOANH THU THEO NGUỒN KHÁCH HÀNG, KPI & TỶ LỆ CHUYỂN ĐỔI -->
        <div v-if="activeReport === 'business_source'" class="report-table-container">
          <table class="report-dark-header-table">
            <thead>
              <tr>
                <th rowspan="2" class="col-stt">STT</th>
                <th rowspan="2" class="col-staff">{{ businessGroupHeaderLabel }}</th>
                <th rowspan="2" class="col-num">Lượng data</th>
                <th rowspan="2" class="col-num">Hợp đồng &amp; % Chuyển đổi</th>
                <th :colspan="businessData.sources.length || 1" class="col-center-group">
                  Doanh thu thực thu theo Nguồn khách hàng (VNĐ)
                </th>
                <th rowspan="2" class="col-num">Doanh số tạm tính</th>
                <th rowspan="2" class="col-num">Doanh thu thực thu</th>
                <th rowspan="2" class="col-num">Công nợ</th>
                <th rowspan="2" class="col-num col-kpi-header">KPI tháng</th>
                <th rowspan="2" class="col-num col-kpi-header">% Đạt KPI</th>
              </tr>
              <tr>
                <th
                  v-for="src in businessData.sources"
                  :key="'hdr-src-' + src.id"
                  class="col-num col-sub-source"
                >
                  {{ src.name }}
                </th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="loading">
                <td :colspan="9 + businessData.sources.length" class="td-empty">
                  <i class="fa fa-spinner fa-spin mr-2"></i> Đang tải dữ liệu báo cáo kinh doanh...
                </td>
              </tr>
              <tr v-else-if="businessData.rows.length === 0">
                <td :colspan="9 + businessData.sources.length" class="td-empty">
                  Không có dữ liệu phù hợp với bộ lọc đã chọn.
                </td>
              </tr>
              <tr v-else v-for="(row, index) in businessData.rows" :key="row.group_key">
                <td class="col-stt font-semibold">
                  {{ index + 1 + (pagination.cpage - 1) * pagination.limit }}
                </td>
                <td class="col-staff">
                  <div class="staff-name-main">{{ row.group_name }}</div>
                  <div v-if="row.sub_label" class="staff-team-sub">{{ row.sub_label }}</div>
                </td>
                <td class="col-num font-semibold">{{ formatNumber(row.data_count) }}</td>
                <td class="col-num font-semibold">
                  <span v-if="row.contract_count > 0" class="conv-highlight">
                    {{ formatNumber(row.contract_count) }} ({{ formatPercent(row.conversion_rate) }}%)
                  </span>
                  <span v-else>0 (0%)</span>
                </td>
                <td
                  v-for="src in businessData.sources"
                  :key="row.group_key + '-src-' + src.id"
                  class="col-num"
                >
                  {{ formatNumber(row.source_revenues[src.id] || 0) }}
                </td>
                <td class="col-num font-semibold">{{ formatNumber(row.provisional_revenue) }}</td>
                <td class="col-num font-semibold text-success">{{ formatNumber(row.actual_revenue) }}</td>
                <td class="col-num font-semibold text-danger">{{ formatNumber(row.debt_amount) }}</td>
                <td class="col-num font-semibold text-primary">{{ formatNumber(row.target_amount) }}</td>
                <td class="col-num">
                  <span class="kpi-badge" :class="getKpiBadgeClass(row.completion_percent)">
                    {{ formatPercent(row.completion_percent) }}%
                  </span>
                </td>
              </tr>
            </tbody>
            <tfoot v-if="businessData.rows.length > 0">
              <tr class="summary-total-row">
                <td colspan="2" class="col-staff font-bold">Tổng cộng</td>
                <td class="col-num font-bold">{{ formatNumber(businessData.summary.data_count) }}</td>
                <td class="col-num font-bold">
                  {{ formatNumber(businessData.summary.contract_count) }} ({{ formatPercent(businessData.summary.conversion_rate) }}%)
                </td>
                <td
                  v-for="src in businessData.sources"
                  :key="'sum-src-' + src.id"
                  class="col-num font-bold"
                >
                  {{ formatNumber(businessData.summary.source_revenues[src.id] || 0) }}
                </td>
                <td class="col-num font-bold">{{ formatNumber(businessData.summary.provisional_revenue) }}</td>
                <td class="col-num font-bold text-success">{{ formatNumber(businessData.summary.actual_revenue) }}</td>
                <td class="col-num font-bold text-danger">{{ formatNumber(businessData.summary.debt_amount) }}</td>
                <td class="col-num font-bold text-primary">{{ formatNumber(businessData.summary.target_amount) }}</td>
                <td class="col-num font-bold">
                  <span class="kpi-badge" :class="getKpiBadgeClass(businessData.summary.completion_percent)">
                    {{ formatPercent(businessData.summary.completion_percent) }}%
                  </span>
                </td>
              </tr>
            </tfoot>
          </table>
        </div>

        <!-- BẢNG BÁO CÁO 04: DOANH THU THEO TỪNG SẢN PHẨM (UCREA, BRIGHT I.G...) -->
        <div v-if="activeReport === 'business_product'" class="report-table-container">
          <table class="report-dark-header-table">
            <thead>
              <tr>
                <th class="col-stt">STT</th>
                <th class="col-staff">Tên Sản phẩm / Chương trình học</th>
                <th class="col-num">Số hợp đồng</th>
                <th class="col-num">Tỷ trọng HĐ (%)</th>
                <th
                  v-for="src in businessData.sources"
                  :key="'prd-hdr-src-' + src.id"
                  class="col-num col-sub-source"
                >
                  {{ src.name }}
                </th>
                <th class="col-num">Doanh số tạm tính</th>
                <th class="col-num">Doanh thu thực thu</th>
                <th class="col-num">Công nợ</th>
                <th class="col-num">Tỷ trọng Doanh số (%)</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="loading">
                <td :colspan="8 + businessData.sources.length" class="td-empty">
                  <i class="fa fa-spinner fa-spin mr-2"></i> Đang tải dữ liệu báo cáo sản phẩm...
                </td>
              </tr>
              <tr v-else-if="businessData.product_breakdown.length === 0">
                <td :colspan="8 + businessData.sources.length" class="td-empty">
                  Không có dữ liệu phù hợp với bộ lọc đã chọn.
                </td>
              </tr>
              <tr v-else v-for="(prd, idx) in businessData.product_breakdown" :key="prd.product_id">
                <td class="col-stt font-semibold">
                  {{ idx + 1 + (pagination.cpage - 1) * pagination.limit }}
                </td>
                <td class="col-staff font-semibold">{{ prd.product_name }}</td>
                <td class="col-num font-semibold">{{ formatNumber(prd.contract_count) }}</td>
                <td class="col-num">{{ formatPercent(prd.contract_share_percent) }}%</td>
                <td
                  v-for="src in businessData.sources"
                  :key="'prd-' + prd.product_id + '-src-' + src.id"
                  class="col-num"
                >
                  {{ formatNumber((prd.source_revenues && prd.source_revenues[src.id]) || 0) }}
                </td>
                <td class="col-num font-semibold">{{ formatNumber(prd.provisional_revenue) }}</td>
                <td class="col-num font-semibold text-success">{{ formatNumber(prd.actual_revenue) }}</td>
                <td class="col-num font-semibold text-danger">{{ formatNumber(prd.debt_amount) }}</td>
                <td class="col-num">
                  <span class="kpi-badge kpi-badge-info">{{ formatPercent(prd.revenue_share_percent) }}%</span>
                </td>
              </tr>
            </tbody>
            <tfoot v-if="businessData.product_breakdown.length > 0">
              <tr class="summary-total-row">
                <td colspan="2" class="col-staff font-bold">Tổng toàn bộ sản phẩm</td>
                <td class="col-num font-bold">{{ formatNumber(businessData.summary.contract_count) }}</td>
                <td class="col-num font-bold">100%</td>
                <td
                  v-for="src in businessData.sources"
                  :key="'prd-sum-src-' + src.id"
                  class="col-num font-bold"
                >
                  {{ formatNumber(businessData.summary.source_revenues[src.id] || 0) }}
                </td>
                <td class="col-num font-bold">{{ formatNumber(businessData.summary.provisional_revenue) }}</td>
                <td class="col-num font-bold text-success">{{ formatNumber(businessData.summary.actual_revenue) }}</td>
                <td class="col-num font-bold text-danger">{{ formatNumber(businessData.summary.debt_amount) }}</td>
                <td class="col-num font-bold">100%</td>
              </tr>
            </tfoot>
          </table>
        </div>

        <!-- Phân trang giống hệt cơ chế các báo cáo cũ -->
        <div class="flex flex-wrap items-center mt-5">
          <vs-dropdown vs-trigger-click class="cursor-pointer mr-4 items-per-page-handler">
            <div class="p-4 border border-solid d-theme-border-grey-light rounded-full d-theme-dark-bg cursor-pointer flex items-center justify-between font-medium">
              <span class="mr-2">
                {{ pagination.total > 0 ? pagination.cpage * pagination.limit - (pagination.limit - 1) : 0 }}
                -
                {{ pagination.total - pagination.cpage * pagination.limit > 0 ? pagination.cpage * pagination.limit : pagination.total }}
                of {{ pagination.total }}
              </span>
              <feather-icon icon="ChevronDownIcon" svgClasses="h-4 w-4" />
            </div>
            <vs-dropdown-menu>
              <vs-dropdown-item
                v-for="(item, index) in limitSource"
                :key="index"
                @click="changePageLimit(item)"
              >
                <span>{{ item }}</span>
              </vs-dropdown-item>
            </vs-dropdown-menu>
          </vs-dropdown>
          <vs-pagination
            style="width: calc(100% - 160px);"
            v-if="Math.ceil(pagination.total / pagination.limit) > 1"
            :total="Math.ceil(pagination.total / pagination.limit)"
            :max="7"
            v-model="pagination.cpage"
            @change="changePage()"
          />
        </div>
      </vx-card>
    </div>

    <!-- ======================================================================= -->
    <!-- MODAL THIẾT LẬP CHỈ TIÊU KPI THÁNG CHO NHÂN VIÊN SALE / ĐỘI NHÓM         -->
    <!-- ======================================================================= -->
    <div v-if="showKpiModal" class="kpi-modal-backdrop" @click.self="showKpiModal = false">
      <div class="kpi-modal-dialog">
        <div class="kpi-modal-header">
          <h3 class="kpi-modal-title">
            <i class="fa fa-bullseye mr-2 text-primary"></i>
            Thiết lập Chỉ tiêu KPI Doanh thu Tháng {{ kpiForm.month }}/{{ kpiForm.year }}
          </h3>
          <button type="button" class="kpi-close-btn" @click="showKpiModal = false">&times;</button>
        </div>

        <div class="kpi-modal-body">
          <div class="kpi-period-selector mb-4">
            <div>
              <label class="erp-label">Tháng:</label>
              <select
                v-model.number="kpiForm.month"
                class="erp-control"
                style="width: 120px; display: inline-block;"
              >
                <option v-for="m in 12" :key="m" :value="m">Tháng {{ m }}</option>
              </select>
            </div>
            <div>
              <label class="erp-label">Năm:</label>
              <select
                v-model.number="kpiForm.year"
                class="erp-control"
                style="width: 120px; display: inline-block;"
              >
                <option v-for="y in [2025, 2026, 2027]" :key="y" :value="y">{{ y }}</option>
              </select>
            </div>
          </div>

          <div class="report-table-container" style="max-height: 420px; overflow-y: auto;">
            <table class="report-dark-header-table">
              <thead>
                <tr>
                  <th class="col-stt">STT</th>
                  <th class="col-staff">Nhân viên Kinh doanh</th>
                  <th class="col-staff">Đội nhóm (Team)</th>
                  <th class="col-num" style="width: 240px;">Chỉ tiêu KPI tháng (VNĐ)</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(item, idx) in kpiForm.items" :key="item.user_id">
                  <td class="col-stt">{{ idx + 1 }}</td>
                  <td class="col-staff font-semibold">{{ item.full_name }}</td>
                  <td class="col-staff">{{ item.team_name || '-' }}</td>
                  <td class="col-num">
                    <input
                      v-model.number="item.target_amount"
                      type="number"
                      min="0"
                      step="1000000"
                      class="erp-control text-right font-semibold"
                      placeholder="Nhập chỉ tiêu VNĐ..."
                    />
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="kpi-modal-footer">
          <button type="button" class="btn-filter-reset" @click="showKpiModal = false">Đóng</button>
          <button
            type="button"
            class="btn-filter-green"
            :disabled="savingKpi"
            @click="saveKpiTargets"
          >
            <i v-if="savingKpi" class="fa fa-spinner fa-spin mr-1"></i>
            Lưu chỉ tiêu KPI
          </button>
        </div>
      </div>
    </div>

  </div>
</template>

<script>
import DatePicker from 'vue2-datepicker'
import axios from '../../../http/axios.js'
import u from '../../../until/helper.js'
import RoleReport from './RoleReport.vue'

const SALE_REPORT_CODES = ['overview', 'overview_contracts', 'team', 'business_source', 'business_product']

export default {
  name: 'LmsUnifiedReports',
  components: {
    DatePicker,
    RoleReport
  },
  data() {
    const now = new Date()
    const yyyy = now.getFullYear()
    const mm = String(now.getMonth() + 1).padStart(2, '0')
    const dd = String(now.getDate()).padStart(2, '0')
    const firstDayOfMonth = `${yyyy}-${mm}-01`
    const todayStr = `${yyyy}-${mm}-${dd}`
    const firstDayDate = new Date(yyyy, now.getMonth(), 1)
    const todayDate = new Date(yyyy, now.getMonth(), now.getDate())

    return {
      // null = hiển thị màn hình Danh sách báo cáo như ảnh mẫu
      activeReport: null, // null | 'overview' | 'team' | 'business_source' | 'business_product'
      loading: false,
      savingKpi: false,
      showKpiModal: false,
      // Báo cáo 01B – Chi tiết hợp đồng
      contractKeyword: '',
      contractRows: [],
      contractSummary: { contract_count: 0, provisional_revenue: 0, actual_revenue: 0, debt_amount: 0 },
      contractBackTo: null, // 'overview' | 'team' khi mở từ báo cáo 01/02
      contractMode: 'contracts', // 'contracts' | 'debt' (phiếu thu nợ của HĐ cũ)
      debtRows: [],
      debtSummary: { payment_count: 0, contract_count: 0, debt_collection: 0 },
      debtMessage: '',
      contractStaffName: '',
      contractPrevOwnerId: 0,
      defaultStartDate: firstDayOfMonth,
      defaultEndDate: todayStr,
      datepickerLang: {
        days: ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'],
        months: ['Th1', 'Th2', 'Th3', 'Th4', 'Th5', 'Th6', 'Th7', 'Th8', 'Th9', 'Th10', 'Th11', 'Th12'],
        pickers: ['7 ngày tới', '30 ngày tới', '7 ngày trước', '30 ngày trước'],
        placeholder: {
          date: 'Chọn ngày',
          dateRange: 'Từ ngày - Đến ngày'
        }
      },

      // Danh mục báo cáo theo nhóm vai trò – lấy từ API (phân quyền tại App\Services\ReportAccess)
      catalogLoading: true,
      catalogGroups: [],
      catalogMeta: {
        is_admin: false,
        roles: [],
        branches: [],
        sources: [],
        products: [],
        methods: [],
        staff_by_report: {}
      },

      // Cấu hình phân trang giống hệt các báo cáo cũ
      limitSource: [20, 50, 100, 500],
      pagination: {
        url: '',
        id: '',
        style: 'line',
        class: '',
        spage: 1,
        ppage: 1,
        npage: 0,
        lpage: 1,
        cpage: 1,
        total: 0,
        limit: 20,
        pages: [],
        init: 0
      },

      filterMeta: {
        scope: 'all',
        can_manage_kpi: false,
        current_user: {
          id: 0,
          full_name: '',
          hrm_id: '',
          role_id: 0,
          manager_id: 0
        },
        branches: [],
        teams: [],
        sales: [],
        sources: [],
        source_details: [],
        products: [],
        creators: [],
        statuses: []
      },

      overviewFilters: {
        dateRange: [new Date(firstDayDate.getTime()), new Date(todayDate.getTime())],
        date_type: 'created_at',
        branch_id: 0,
        team_leader_id: 0,
        owner_id: 0,
        first_owner_id: 0,
        contract_type: '',
        invoiceDateRange: null,
        pacing: '',
        trial_status: '',
        status: '',
        source_id: 0,
        source_detail_id: 0,
        creator_id: 0
      },

      overviewData: {
        rows: [],
        summary: {
          data_count: 0,
          contract_count: 0,
          conversion_rate: 0,
          provisional_revenue: 0,
          actual_revenue: 0,
          revenue_per_data: 0,
          debt_amount: 0,
          target_amount: 0,
          actual_achieved: 0,
          completion_percent: 0
        },
        period: {
          year: yyyy,
          month: now.getMonth() + 1
        }
      },

      businessFilters: {
        group_by: 'sale', // 'sale' | 'team' | 'branch' | 'center'
        dateRange: [new Date(firstDayDate.getTime()), new Date(todayDate.getTime())],
        branch_id: 0,
        team_leader_id: 0,
        owner_id: 0,
        source_id: 0,
        source_detail_id: 0,
        product_id: 0
      },

      businessData: {
        group_by: 'sale',
        sources: [],
        rows: [],
        summary: {
          data_count: 0,
          contract_count: 0,
          conversion_rate: 0,
          provisional_revenue: 0,
          actual_revenue: 0,
          debt_amount: 0,
          target_amount: 0,
          completion_percent: 0,
          source_revenues: {}
        },
        product_breakdown: [],
        period: {
          year: yyyy,
          month: now.getMonth() + 1
        }
      },

      kpiForm: {
        year: yyyy,
        month: now.getMonth() + 1,
        items: []
      }
    }
  },
  computed: {
    isOverviewFamily() {
      return ['overview', 'team', 'overview_contracts'].indexOf(this.activeReport) !== -1
    },
    reportCatalog() {
      return this.catalogGroups.reduce((acc, g) => acc.concat(g.reports), [])
    },
    activeReportInfo() {
      return this.reportCatalog.find(r => r.code === this.activeReport) || null
    },
    isSaleReport() {
      return SALE_REPORT_CODES.indexOf(this.activeReport) !== -1
    },
    hasSaleReports() {
      return this.reportCatalog.some(r => r.code === 'overview' || r.code === 'team')
    },
    canManageKpi() {
      return !!this.filterMeta.can_manage_kpi && this.hasSaleReports
    },
    currentReportTitle() {
      const found = this.reportCatalog.find(r => r.code === this.activeReport)
      return found ? `${found.number}. ${found.title}` : 'BÁO CÁO'
    },
    filteredOverviewSales() {
      const leaderId = Number(this.overviewFilters.team_leader_id || 0)
      if (!leaderId) {
        return this.filterMeta.sales
      }
      return this.filterMeta.sales.filter(
        s => Number(s.id) === leaderId || Number(s.manager_id) === leaderId
      )
    },
    filteredOverviewSourceDetails() {
      const srcId = Number(this.overviewFilters.source_id || 0)
      if (!srcId) {
        return this.filterMeta.source_details
      }
      return this.filterMeta.source_details.filter(sd => Number(sd.source_id) === srcId)
    },
    filteredBusinessSales() {
      const leaderId = Number(this.businessFilters.team_leader_id || 0)
      if (!leaderId) {
        return this.filterMeta.sales
      }
      return this.filterMeta.sales.filter(
        s => Number(s.id) === leaderId || Number(s.manager_id) === leaderId
      )
    },
    filteredBusinessSourceDetails() {
      const srcId = Number(this.businessFilters.source_id || 0)
      if (!srcId) {
        return this.filterMeta.source_details
      }
      return this.filterMeta.source_details.filter(sd => Number(sd.source_id) === srcId)
    },
    businessGroupHeaderLabel() {
      if (this.businessData.group_by === 'team') return 'Đội nhóm (Team Sale)'
      if (this.businessData.group_by === 'branch') return 'Cơ sở / Trung tâm'
      if (this.businessData.group_by === 'center') return 'Toàn Trung tâm'
      return 'Họ tên nhân viên Sale'
    }
  },
  async created() {
    await Promise.all([this.loadCatalog(), this.loadInitFilters()])
    if (this.$route && this.$route.query && this.$route.query.type) {
      this.openReport(this.$route.query.type)
    }
  },
  methods: {
    async loadCatalog() {
      this.catalogLoading = true
      try {
        const res = await axios.g('/api/lms/reports/catalog')
        if (res && res.data && res.data.status === 1) {
          const d = res.data.data
          this.catalogGroups = d.catalog || []
          this.catalogMeta = { ...this.catalogMeta, ...d }
        }
      } catch (e) {
        console.error('Lỗi tải danh mục báo cáo:', e)
      } finally {
        this.catalogLoading = false
      }
    },

    async loadInitFilters() {
      try {
        const res = await axios.g('/api/lms/reports/init-filters')
        if (res && res.data && res.data.status === 1) {
          this.filterMeta = res.data.data
          if (this.filterMeta.scope === 'self') {
            this.overviewFilters.owner_id = this.filterMeta.current_user.id
            this.businessFilters.owner_id = this.filterMeta.current_user.id
          } else if (this.filterMeta.scope === 'team') {
            this.overviewFilters.team_leader_id = this.filterMeta.current_user.id
            this.businessFilters.team_leader_id = this.filterMeta.current_user.id
          }
        }
      } catch (e) {
        console.error('Lỗi tải bộ lọc báo cáo:', e)
      }
    },

    openReport(reportCode) {
      if (!this.reportCatalog.some(r => r.code === reportCode)) return
      this.activeReport = reportCode
      if (SALE_REPORT_CODES.indexOf(reportCode) === -1) return
      this.pagination.cpage = 1
      if (reportCode === 'overview_contracts') {
        this.contractBackTo = null
        this.contractMode = 'contracts'
        this.fetchContractReport()
      } else if (reportCode === 'overview') {
        if (this.filterMeta.scope === 'all') {
          this.overviewFilters.team_leader_id = 0
        }
        this.fetchOverviewReport()
      } else if (reportCode === 'team') {
        if (this.filterMeta.scope === 'team') {
          this.overviewFilters.team_leader_id = this.filterMeta.current_user.id
        }
        this.fetchOverviewReport()
      } else if (reportCode === 'business_source' || reportCode === 'business_product') {
        this.fetchBusinessReport()
      }
    },

    backToDirectory() {
      this.activeReport = null
    },

    changePage() {
      if (this.pagination.init) {
        if (this.activeReport === 'overview_contracts') {
          this.fetchContractReport()
        } else if (this.activeReport === 'overview' || this.activeReport === 'team') {
          this.fetchOverviewReport()
        } else {
          this.fetchBusinessReport()
        }
      }
      this.pagination.init = 1
    },

    changePageLimit(limit) {
      this.pagination.cpage = 1
      this.pagination.limit = limit
      if (this.activeReport === 'overview_contracts') {
        this.fetchContractReport()
      } else if (this.activeReport === 'overview' || this.activeReport === 'team') {
        this.fetchOverviewReport()
      } else {
        this.fetchBusinessReport()
      }
    },

    onSearchOverview() {
      this.pagination.cpage = 1
      if (this.activeReport === 'overview_contracts') {
        const s = this.filterMeta.sales.find(x => Number(x.id) === Number(this.overviewFilters.owner_id))
        this.contractStaffName = s ? (s.full_name || s.display_name) : ''
        this.fetchContractReport()
        return
      }
      this.fetchOverviewReport()
    },

    onOverviewTeamChange() {
      this.overviewFilters.owner_id = 0
      this.pagination.cpage = 1
      this.fetchOverviewReport()
    },

    createDefaultDateRange() {
      const now = new Date()
      return [
        new Date(now.getFullYear(), now.getMonth(), 1),
        new Date(now.getFullYear(), now.getMonth(), now.getDate())
      ]
    },

    extractDateRange(range) {
      if (!Array.isArray(range) || range.length < 2 || !range[0] || !range[1]) {
        return ['', '']
      }
      return [u.dateToString(range[0]) || '', u.dateToString(range[1]) || '']
    },

    buildOverviewPayload() {
      const { dateRange, invoiceDateRange, ...restFilters } = this.overviewFilters
      const [startDate, endDate] = this.extractDateRange(dateRange)
      const [invoiceStartDate, invoiceEndDate] = this.extractDateRange(invoiceDateRange)
      const payload = {
        ...restFilters,
        start_date: startDate,
        end_date: endDate,
        invoice_start_date: invoiceStartDate,
        invoice_end_date: invoiceEndDate
      }
      if (this.activeReport === 'overview' && this.filterMeta.scope === 'all') {
        payload.team_leader_id = 0
      }
      return payload
    },

    // Bấm số liệu ở Báo cáo 01/02 → chuyển sang Báo cáo 01B, giữ nguyên bộ lọc, lọc theo nhân viên của dòng
    goContractReport(row, mode) {
      if (!this.reportCatalog.some(r => r.code === 'overview_contracts')) return
      this.contractMode = mode === 'debt' ? 'debt' : 'contracts'
      this.contractBackTo = this.activeReport
      this.contractPrevOwnerId = this.overviewFilters.owner_id
      if (row) this.overviewFilters.owner_id = row.user_id
      this.contractStaffName = row ? row.full_name : ''
      this.contractKeyword = ''
      this.activeReport = 'overview_contracts'
      this.pagination.cpage = 1
      this.fetchContractReport()
    },

    backFromContracts() {
      const back = this.contractBackTo || 'overview'
      this.overviewFilters.owner_id = this.contractPrevOwnerId
      this.contractBackTo = null
      this.activeReport = back
      this.pagination.cpage = 1
      this.fetchOverviewReport()
    },

    switchContractMode(mode) {
      if (this.contractMode === mode) return
      this.contractMode = mode
      this.pagination.cpage = 1
      this.fetchContractReport()
    },

    async fetchDebtReport(limit) {
      const isExport = limit === 0
      if (!isExport) this.loading = true
      try {
        const res = await axios.p('/api/lms/reports/overview-debt-payments', {
          ...this.buildOverviewPayload(),
          keyword: this.contractKeyword,
          pagination: isExport ? { cpage: 1, limit: 0 } : this.pagination
        })
        if (!(res && res.data && res.data.status === 1)) return null
        const d = res.data.data
        if (isExport) return d.rows || []
        this.debtRows = d.rows || []
        this.debtSummary = d.summary || this.debtSummary
        this.debtMessage = res.data.message || ''
        this.pagination = d.pagination
          ? { ...this.pagination, ...d.pagination, init: 1 }
          : { ...this.pagination, total: 0, init: 1 }
      } catch (e) {
        console.error('Lỗi tải chi tiết doanh số thu nợ:', e)
      } finally {
        if (!isExport) this.loading = false
      }
      return null
    },

    async fetchContractReport(limit) {
      if (this.contractMode === 'debt') return this.fetchDebtReport(limit)
      const isExport = limit === 0
      if (!isExport) this.loading = true
      try {
        const res = await axios.p('/api/lms/reports/overview-contracts', {
          ...this.buildOverviewPayload(),
          keyword: this.contractKeyword,
          pagination: isExport ? { cpage: 1, limit: 0 } : this.pagination
        })
        if (!(res && res.data && res.data.status === 1)) return null
        const d = res.data.data
        if (isExport) return d.rows || []
        this.contractRows = d.rows || []
        this.contractSummary = d.summary || this.contractSummary
        this.pagination = d.pagination
          ? { ...this.pagination, ...d.pagination, init: 1 }
          : { ...this.pagination, total: 0, init: 1 }
      } catch (e) {
        console.error('Lỗi tải báo cáo chi tiết hợp đồng:', e)
      } finally {
        if (!isExport) this.loading = false
      }
      return null
    },

    formatDateVi(v) {
      if (!v) return '-'
      const d = String(v).slice(0, 10).split('-')
      return d.length === 3 ? `${d[2]}/${d[1]}/${d[0]}` : v
    },

    async fetchOverviewReport() {
      this.loading = true
      try {
        const payload = { ...this.buildOverviewPayload(), pagination: this.pagination }
        const res = await axios.p('/api/lms/reports/overview', payload)
        if (res && res.data && res.data.status === 1) {
          this.overviewData = res.data.data
          if (res.data.data.pagination) {
            this.pagination = {
              ...this.pagination,
              ...res.data.data.pagination,
              init: 1
            }
          }
          if (res.data.data.period) {
            this.kpiForm.year = res.data.data.period.year
            this.kpiForm.month = res.data.data.period.month
          }
        }
      } catch (e) {
        console.error('Lỗi tải báo cáo tổng quan / đội nhóm:', e)
      } finally {
        this.loading = false
      }
    },

    resetOverviewFilters() {
      this.pagination.cpage = 1
      this.overviewFilters = {
        dateRange: this.createDefaultDateRange(),
        date_type: 'created_at',
        branch_id: 0,
        team_leader_id: this.filterMeta.scope === 'team' ? this.filterMeta.current_user.id : 0,
        owner_id: this.filterMeta.scope === 'self' ? this.filterMeta.current_user.id : 0,
        first_owner_id: 0,
        contract_type: '',
        invoiceDateRange: null,
        pacing: '',
        trial_status: '',
        status: '',
        source_id: 0,
        source_detail_id: 0,
        creator_id: 0
      }
      this.fetchOverviewReport()
    },

    onSearchBusiness() {
      this.pagination.cpage = 1
      this.fetchBusinessReport()
    },

    changeBusinessGroupBy(mode) {
      this.businessFilters.group_by = mode
      this.pagination.cpage = 1
      this.fetchBusinessReport()
    },

    async fetchBusinessReport() {
      this.loading = true
      try {
        const { dateRange, ...restFilters } = this.businessFilters
        const [startDate, endDate] = this.extractDateRange(dateRange)
        const payload = {
          ...restFilters,
          start_date: startDate,
          end_date: endDate,
          pagination: this.pagination
        }
        const res = await axios.p('/api/lms/reports/business', payload)
        if (res && res.data && res.data.status === 1) {
          this.businessData = res.data.data
          const pg =
            this.activeReport === 'business_product'
              ? res.data.data.product_pagination
              : res.data.data.pagination
          if (pg) {
            this.pagination = {
              ...this.pagination,
              ...pg,
              init: 1
            }
          }
          if (res.data.data.period) {
            this.kpiForm.year = res.data.data.period.year
            this.kpiForm.month = res.data.data.period.month
          }
        }
      } catch (e) {
        console.error('Lỗi tải báo cáo kinh doanh:', e)
      } finally {
        this.loading = false
      }
    },

    resetBusinessFilters() {
      this.pagination.cpage = 1
      this.businessFilters = {
        group_by: this.businessFilters.group_by,
        dateRange: this.createDefaultDateRange(),
        branch_id: 0,
        team_leader_id: this.filterMeta.scope === 'team' ? this.filterMeta.current_user.id : 0,
        owner_id: this.filterMeta.scope === 'self' ? this.filterMeta.current_user.id : 0,
        source_id: 0,
        source_detail_id: 0,
        product_id: 0
      }
      this.fetchBusinessReport()
    },

    openKpiModal() {
      const existingMap = {}
      this.overviewData.rows.forEach(r => {
        existingMap[r.user_id] = r.target_amount || 0
      })
      this.kpiForm.items = this.filterMeta.sales.map(s => ({
        user_id: s.id,
        full_name: s.full_name,
        team_name: s.team_label,
        target_amount: existingMap[s.id] !== undefined ? existingMap[s.id] : 0
      }))
      this.showKpiModal = true
    },

    async saveKpiTargets() {
      this.savingKpi = true
      try {
        const res = await axios.p('/api/lms/reports/save-targets', {
          year: this.kpiForm.year,
          month: this.kpiForm.month,
          targets: this.kpiForm.items
        })
        if (res && res.data && res.data.status === 1) {
          this.$vs &&
            this.$vs.notify({
              title: 'Thành công',
              text: res.data.message,
              color: 'success'
            })
          this.showKpiModal = false
          if (this.activeReport === 'business_source' || this.activeReport === 'business_product') {
            this.fetchBusinessReport()
          } else if (this.activeReport === 'overview' || this.activeReport === 'team') {
            this.fetchOverviewReport()
          } else if (this.activeReport === 'overview_contracts') {
            this.fetchContractReport()
          }
        }
      } catch (e) {
        console.error('Lỗi lưu KPI:', e)
      } finally {
        this.savingKpi = false
      }
    },

    formatNumber(val) {
      const num = Number(val || 0)
      if (!num) return '0'
      return num.toLocaleString('en-US', { maximumFractionDigits: 0 })
    },

    formatPercent(val) {
      const num = Number(val || 0)
      if (!num) return '0.00'
      return num.toFixed(2)
    },

    getKpiBadgeClass(pct) {
      const n = Number(pct || 0)
      if (n >= 100) return 'kpi-badge-success'
      if (n >= 50) return 'kpi-badge-warning'
      return 'kpi-badge-neutral'
    },

    async exportCurrentReportCsv() {
      let headers = []
      let rows = []
      let filename = `bao-cao-${this.activeReport}-${new Date().toISOString().slice(0, 10)}.csv`

      if (this.activeReport === 'overview_contracts' && this.contractMode === 'debt') {
        const all = (await this.fetchDebtReport(0)) || []
        filename = `bao-cao-thu-no-${new Date().toISOString().slice(0, 10)}.csv`
        headers = ['STT', 'Mã phiếu thu', 'Ngày thu', 'Mã HĐ', 'Ngày tạo HĐ', 'Học sinh', 'Mã HS', 'Phụ huynh', 'SĐT phụ huynh', 'Sản phẩm', 'Cơ sở', 'Nhân viên Sale', 'Số tiền thu', 'HĐ còn nợ']
        all.forEach((d, idx) => {
          rows.push([idx + 1, d.payment_code, this.formatDateVi(d.charge_date), d.contract_code, this.formatDateVi(d.contract_created_at), d.student_name, d.lms_code,
            d.parent_name, d.parent_mobile, d.product_name, d.branch_name, d.staff_name, d.amount, d.debt_amount])
        })
      } else if (this.activeReport === 'overview_contracts') {
        const all = (await this.fetchContractReport(0)) || []
        headers = ['STT', 'Mã HĐ', 'Ngày tạo', 'Loại', 'Học sinh', 'Mã HS', 'Phụ huynh', 'SĐT phụ huynh', 'Sản phẩm', 'Gói phí', 'Cơ sở', 'Nhân viên Sale', 'Tạm tính', 'Thực thu', 'Còn nợ']
        all.forEach((c, idx) => {
          rows.push([idx + 1, c.code, this.formatDateVi(c.created_at), c.type_label, c.student_name, c.lms_code, c.parent_name, c.parent_mobile,
            c.product_name, c.tuition_fee_name, c.branch_name, c.staff_name, c.must_charge, c.actual_charged, c.debt_amount])
        })
      } else if (this.activeReport === 'overview' || this.activeReport === 'team') {
        headers = [
          'STT',
          'Họ tên nhân viên',
          'Đội nhóm',
          'Lượng data',
          'Hợp đồng (%)',
          'Doanh số tạm tính',
          'Doanh số thực thu',
          'Doanh số thực thu/data',
          'Tổng nợ cần thu',
          'Doanh số Thu nợ'
        ]
        if (this.activeReport === 'team') {
          headers.push('Chỉ tiêu', 'Thực đạt', 'Phần trăm hoàn thành (%)')
        }
        this.overviewData.rows.forEach((r, idx) => {
          const line = [
            idx + 1,
            r.full_name,
            r.team_name || '',
            r.data_count,
            r.contract_count > 0 ? `${r.contract_count} (${this.formatPercent(r.conversion_rate)}%)` : '0',
            r.provisional_revenue,
            r.actual_revenue,
            r.revenue_per_data,
            r.debt_amount,
            r.debt_collection || 0
          ]
          if (this.activeReport === 'team') {
            line.push(r.target_amount, r.actual_achieved, `${this.formatPercent(r.completion_percent)}%`)
          }
          rows.push(line)
        })
      } else if (this.activeReport === 'business_source') {
        const srcHeaders = this.businessData.sources.map(s => `Nguồn: ${s.name}`)
        headers = [
          'STT',
          this.businessGroupHeaderLabel,
          'Lượng data',
          'Hợp đồng & % Chuyển đổi',
          ...srcHeaders,
          'Doanh số tạm tính',
          'Doanh thu thực thu',
          'Công nợ',
          'KPI tháng',
          '% Đạt KPI'
        ]
        this.businessData.rows.forEach((r, idx) => {
          const srcVals = this.businessData.sources.map(s => r.source_revenues[s.id] || 0)
          rows.push([
            idx + 1,
            r.group_name,
            r.data_count,
            `${r.contract_count} (${this.formatPercent(r.conversion_rate)}%)`,
            ...srcVals,
            r.provisional_revenue,
            r.actual_revenue,
            r.debt_amount,
            r.target_amount,
            `${this.formatPercent(r.completion_percent)}%`
          ])
        })
      } else {
        const srcHeaders = this.businessData.sources.map(s => `Nguồn: ${s.name}`)
        headers = [
          'STT',
          'Tên Sản phẩm / Chương trình học',
          'Số hợp đồng',
          'Tỷ trọng HĐ (%)',
          ...srcHeaders,
          'Doanh số tạm tính',
          'Doanh thu thực thu',
          'Công nợ',
          'Tỷ trọng Doanh số (%)'
        ]
        this.businessData.product_breakdown.forEach((prd, idx) => {
          const srcVals = this.businessData.sources.map(
            s => (prd.source_revenues && prd.source_revenues[s.id]) || 0
          )
          rows.push([
            idx + 1,
            prd.product_name,
            prd.contract_count,
            `${this.formatPercent(prd.contract_share_percent)}%`,
            ...srcVals,
            prd.provisional_revenue,
            prd.actual_revenue,
            prd.debt_amount,
            `${this.formatPercent(prd.revenue_share_percent)}%`
          ])
        })
      }

      const csvContent =
        '\uFEFF' +
        [headers, ...rows]
          .map(e => e.map(cell => `"${String(cell ?? '').replace(/"/g, '""')}"`).join(','))
          .join('\n')

      const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' })
      const link = document.createElement('a')
      link.href = URL.createObjectURL(blob)
      link.setAttribute('download', filename)
      document.body.appendChild(link)
      link.click()
      document.body.removeChild(link)
    }
  }
}
</script>

<style scoped>
.report-page-wrapper {
  font-size: 14px;
  color: #1e293b;
}

/* ========================================================================= */
/* DANH SÁCH BÁO CÁO (DIRECTORY VIEW)                                        */
/* ========================================================================= */
.report-directory-card {
  border: 1px solid #e2e8f0;
  border-radius: 10px;
}

.directory-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 14px;
}

.directory-header-left {
  display: flex;
  align-items: center;
  gap: 14px;
}

.directory-header-icon {
  width: 44px;
  height: 44px;
  border-radius: 10px;
  background: #1e293b;
  color: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 20px;
}

.directory-title {
  font-size: 18px;
  font-weight: 700;
  color: #1e293b;
  margin: 0 0 3px 0;
  letter-spacing: 0.3px;
}

.directory-subtitle {
  font-size: 13px;
  color: #64748b;
  margin: 0;
}

.directory-divider {
  border: none;
  border-top: 1px solid #e2e8f0;
  margin: 16px 0;
}

.report-group {
  margin-bottom: 22px;
}

.report-group-header {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 10px;
  padding-bottom: 8px;
  border-bottom: 2px solid #e2e8f0;
}

.report-group-icon {
  width: 30px;
  height: 30px;
  border-radius: 8px;
  background: #1e293b;
  color: #ffffff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 14px;
}

.report-group-title {
  font-size: 16px;
  font-weight: 700;
  color: #0f172a;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.report-group-count {
  font-size: 13px;
  font-weight: 600;
  color: #64748b;
  background: #f1f5f9;
  border-radius: 10px;
  padding: 2px 10px;
  white-space: nowrap;
}

.report-item-roles {
  margin-top: 5px;
  font-size: 13px;
  color: #64748b;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 4px;
}

.report-role-chip {
  display: inline-flex;
  align-items: center;
  white-space: nowrap;
  font-size: 13px;
  font-weight: 600;
  padding: 0 8px;
  border-radius: 10px;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  color: #334155;
}

.report-directory-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.report-list-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 14px 18px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.18s ease;
}

.report-list-item:hover {
  border-color: #2563eb;
  background: #f8fafc;
  transform: translateX(3px);
  box-shadow: 0 4px 12px rgba(37, 99, 235, 0.08);
}

.report-item-left {
  display: flex;
  align-items: center;
  gap: 14px;
}

.report-item-number {
  width: 38px;
  height: 38px;
  border-radius: 8px;
  background: #eff6ff;
  color: #1d4ed8;
  font-size: 15px;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border: 1px solid #bfdbfe;
}

.report-list-item:hover .report-item-number {
  background: #2563eb;
  color: #ffffff;
  border-color: #2563eb;
}

.report-item-title {
  font-size: 15px;
  font-weight: 700;
  color: #0f172a;
  margin-bottom: 3px;
}

.report-list-item:hover .report-item-title {
  color: #1d4ed8;
  text-decoration: underline;
}

.report-item-desc {
  font-size: 13px;
  color: #64748b;
}

.report-item-right {
  display: flex;
  align-items: center;
  gap: 14px;
  flex-shrink: 0;
}

.report-item-tag {
  padding: 4px 10px;
  border-radius: 6px;
  font-size: 13px;
  font-weight: 600;
  white-space: nowrap;
}

.tag-blue {
  background: #eff6ff;
  color: #1d4ed8;
}
.tag-emerald {
  background: #ecfdf5;
  color: #047857;
}
.tag-purple {
  background: #f5f3ff;
  color: #6d28d9;
}
.tag-amber {
  background: #fffbeb;
  color: #b45309;
}
.tag-pink {
  background: #fdf2f8;
  color: #be185d;
}
.tag-rose {
  background: #fff1f2;
  color: #be123c;
}
.tag-teal {
  background: #f0fdfa;
  color: #0f766e;
}
.tag-indigo {
  background: #eef2ff;
  color: #4338ca;
}
.tag-green {
  background: #f0fdf4;
  color: #15803d;
}
.tag-red {
  background: #fef2f2;
  color: #b91c1c;
}

.report-item-arrow {
  font-size: 13px;
  font-weight: 600;
  color: #475569;
  white-space: nowrap;
}

.report-list-item:hover .report-item-arrow {
  color: #2563eb;
}

/* ========================================================================= */
/* HEADER BÁO CÁO CHI TIẾT                                                   */
/* ========================================================================= */
.report-header-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 16px 20px;
  margin-bottom: 16px;
  box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}

.report-header-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px;
}

.btn-back-list {
  height: 36px;
  padding: 0 14px;
  background: #f8fafc;
  color: #1e293b;
  font-size: 13px;
  font-weight: 600;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  cursor: pointer;
  white-space: nowrap;
  transition: all 0.15s ease;
}

.btn-back-list:hover {
  background: #e2e8f0;
  border-color: #94a3b8;
}

.report-main-title {
  font-size: 17px;
  font-weight: 700;
  color: #1e293b;
  margin: 0 0 3px 0;
}

.report-subtitle {
  font-size: 13px;
  color: #64748b;
  margin: 0;
}

.report-header-actions {
  display: flex;
  align-items: center;
  gap: 10px;
}

.btn-action {
  height: 36px;
  padding: 0 14px;
  font-size: 13px;
  font-weight: 600;
  border-radius: 6px;
  cursor: pointer;
  white-space: nowrap;
  display: inline-flex;
  align-items: center;
  border: 1px solid transparent;
  transition: all 0.15s ease;
}

.btn-kpi {
  background: #eff6ff;
  color: #1d4ed8;
  border-color: #bfdbfe;
}
.btn-kpi:hover {
  background: #dbeafe;
}

.btn-export {
  background: #f0fdf4;
  color: #15803d;
  border-color: #bbf7d0;
}
.btn-export:hover {
  background: #dcfce7;
}

/* Body Card */
.report-body-card {
  border: 1px solid #e2e8f0;
  border-radius: 8px;
}

/* Filter Grids */
.filter-grid-overview,
.filter-grid-business {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
  margin-bottom: 18px;
}

@media (max-width: 1200px) {
  .filter-grid-overview,
  .filter-grid-business {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

@media (max-width: 992px) {
  .filter-grid-overview,
  .filter-grid-business {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .report-list-item {
    flex-direction: column;
    align-items: flex-start;
  }
}

@media (max-width: 576px) {
  .filter-grid-overview,
  .filter-grid-business {
    grid-template-columns: 1fr;
  }
}

.filter-cell {
  min-width: 0;
  width: 100%;
}

.filter-cell >>> .mx-datepicker,
.filter-cell >>> .mx-datepicker-range,
.report-datepicker {
  width: 100% !important;
  max-width: 100% !important;
  min-width: 0 !important;
  display: block;
}

.filter-cell >>> .mx-input-wrapper {
  width: 100%;
}

.filter-cell >>> .mx-input {
  width: 100% !important;
  height: 38px !important;
  font-size: 13.5px !important;
  color: #1e293b !important;
  background-color: #ffffff !important;
  border: 1.5px solid #cbd5e1 !important;
  border-radius: 6px !important;
  padding: 6px 32px 6px 10px !important;
  box-shadow: none !important;
  text-overflow: ellipsis;
}

.filter-cell >>> .mx-input:hover,
.filter-cell >>> .mx-input:focus {
  border-color: #6366f1 !important;
}

.erp-control {
  width: 100%;
  height: 38px;
  padding: 6px 10px;
  font-size: 13.5px;
  color: #1e293b;
  background-color: #ffffff;
  border: 1.5px solid #cbd5e1;
  border-radius: 6px;
  outline: none;
  box-sizing: border-box;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.erp-control:focus {
  border-color: #3b82f6;
  box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.15);
}

.erp-control:disabled {
  background-color: #f1f5f9 !important;
  border-color: #e2e8f0 !important;
  color: #94a3b8 !important;
  cursor: not-allowed;
}

.erp-control-highlight {
  border-color: #2563eb;
  background-color: #f8fafc;
  font-weight: 600;
}

.filter-actions-cell {
  display: flex;
  align-items: center;
  gap: 8px;
}

.btn-filter-green {
  height: 36px;
  padding: 0 18px;
  background-color: #28a745;
  color: #ffffff;
  font-size: 13px;
  font-weight: 600;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  white-space: nowrap;
  transition: background-color 0.15s ease;
}

.btn-filter-green:hover {
  background-color: #218838;
}

.btn-filter-reset {
  height: 36px;
  padding: 0 14px;
  background-color: #f1f5f9;
  color: #475569;
  font-size: 13px;
  font-weight: 600;
  border: 1px solid #cbd5e1;
  border-radius: 4px;
  cursor: pointer;
  white-space: nowrap;
}

.btn-filter-reset:hover {
  background-color: #e2e8f0;
}

/* Group mode bar */
.group-mode-bar {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
  padding: 10px 14px;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  margin-bottom: 14px;
}

.group-mode-label {
  font-size: 13px;
  font-weight: 700;
  color: #334155;
  white-space: nowrap;
}

.group-mode-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.mode-pill {
  height: 34px;
  padding: 0 14px;
  font-size: 13px;
  font-weight: 600;
  color: #475569;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  cursor: pointer;
  white-space: nowrap;
}

.mode-pill.active {
  background: #1e293b;
  color: #ffffff;
  border-color: #1e293b;
}

/* Table */
.report-table-container {
  width: 100%;
  overflow-x: auto;
  border: 1px solid #e2e8f0;
  border-radius: 4px;
}

.report-dark-header-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}

.report-dark-header-table thead th {
  background-color: #2b3441;
  color: #ffffff;
  font-weight: 700;
  padding: 11px 12px;
  border: 1px solid #3b4656;
  white-space: nowrap;
  text-align: left;
}

.report-dark-header-table thead th.col-num {
  text-align: right;
}

.report-dark-header-table thead th.col-center-group {
  text-align: center;
  background-color: #1e293b;
}

.report-dark-header-table thead th.col-sub-source {
  background-color: #334155;
  font-size: 13px;
}

.report-dark-header-table thead th.col-kpi-header {
  background-color: #1e3a8a;
}

.report-dark-header-table tbody td {
  padding: 10px 12px;
  border: 1px solid #e2e8f0;
  color: #1e293b;
  vertical-align: middle;
}

.report-dark-header-table tbody tr:nth-child(even) {
  background-color: #f8fafc;
}

.report-dark-header-table tbody tr:hover {
  background-color: #f1f5f9;
}

.col-stt {
  width: 52px;
  text-align: center !important;
}

.col-staff {
  min-width: 190px;
}

.col-num {
  text-align: right;
  white-space: nowrap;
}

.staff-name-main {
  font-weight: 600;
  color: #0f172a;
}

.staff-team-sub {
  font-size: 13px;
  color: #2563eb;
  font-weight: 500;
  margin-top: 2px;
}

.summary-total-row td {
  background-color: #f1f5f9 !important;
  border: 1px solid #cbd5e1;
  padding: 11px 12px;
  font-weight: 700;
  color: #0f172a;
}

.td-empty {
  text-align: center;
  padding: 28px 16px !important;
  color: #64748b;
  font-size: 14px;
}

.kpi-badge {
  display: inline-block;
  padding: 3px 8px;
  border-radius: 4px;
  font-size: 13px;
  font-weight: 700;
  white-space: nowrap;
}

.kpi-badge-success {
  background-color: #dcfce7;
  color: #15803d;
}

.kpi-badge-warning {
  background-color: #fef3c7;
  color: #b45309;
}

.kpi-badge-neutral {
  background-color: #f1f5f9;
  color: #475569;
}

.kpi-badge-info {
  background-color: #e0f2fe;
  color: #0369a1;
}

.conv-highlight {
  color: #0f172a;
}

/* Modal KPI */
.kpi-modal-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.55);
  z-index: 9999;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 16px;
}

.kpi-modal-dialog {
  background: #ffffff;
  border-radius: 8px;
  width: 100%;
  max-width: 780px;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15);
  overflow: hidden;
}

.kpi-modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 14px 20px;
  border-bottom: 1px solid #e2e8f0;
  background: #f8fafc;
}

.kpi-modal-title {
  font-size: 16px;
  font-weight: 700;
  color: #1e293b;
  margin: 0;
}

.kpi-close-btn {
  background: none;
  border: none;
  font-size: 22px;
  color: #64748b;
  cursor: pointer;
}

.kpi-modal-body {
  padding: 18px 20px;
}

.kpi-period-selector {
  display: flex;
  align-items: center;
  gap: 20px;
}

.erp-label {
  font-size: 13px;
  font-weight: 600;
  color: #334155;
  margin-right: 8px;
}

.kpi-modal-footer {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 10px;
  padding: 12px 20px;
  border-top: 1px solid #e2e8f0;
  background: #f8fafc;
}
.drill-link {
  color: #7367f0;
  cursor: pointer;
  text-decoration: underline dotted;
  text-underline-offset: 3px;
}
.drill-link:hover { color: #5e50ee; text-decoration: underline; }
.cd-drill-bar { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; margin-bottom: 14px; font-size: 14px; }
.cd-branch { min-width: 240px; }
.cd-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 14px; }
.cd-card { border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 14px; background: #f8fafc; }
.cd-card-label { font-size: 13px; color: #64748b; }
.cd-card-value { font-size: 18px; font-weight: 700; color: #1e293b; }
.cd-mode-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 14px; }
.cd-mode-tab { font-size: 14px; padding: 7px 14px; border-radius: 8px; border: 1.5px solid #cbd5e1; background: #ffffff; color: #475569; cursor: pointer; white-space: nowrap; }
.cd-mode-tab:hover { border-color: #7367f0; color: #7367f0; }
.cd-mode-tab.active { border: 1.5px solid #7367f0; background: #7367f0; color: #ffffff; }
.cd-note { font-size: 13px; color: #64748b; margin: -6px 0 12px; }
.cd-sub { font-size: 13px; color: #64748b; }
.cd-nowrap { white-space: nowrap !important; }
.cd-badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 13px; font-weight: 600; white-space: nowrap !important; }
.cd-badge-new { background: #dcfce7; color: #15803d; }
.cd-badge-renew { background: #dbeafe; color: #1d4ed8; }
.cd-badge-trial { background: #fef3c7; color: #b45309; }
@media (max-width: 768px) { .cd-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>
