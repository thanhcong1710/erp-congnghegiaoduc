<template>
  <div id="page-students-list">
    <!-- Header Banner -->
    <div class="student-page-header">
      <div>
        <h4 class="font-bold text-gray-800 flex items-center text-lg m-0">
          <i class="fa-solid fa-user-graduate text-primary mr-2" style="font-size: 20px;"></i>
          Danh Sách Học Sinh
        </h4>
        <span class="text-gray-500 text-sm">Quản lý hồ sơ học sinh, tiến độ buổi học và thông tin lớp học</span>
      </div>
      <div class="student-header-badge">
        <span class="badge-total-students">
          <i class="fa-solid fa-users mr-1"></i>
          Tổng cộng: <strong>{{ pagination.total }}</strong> học sinh
        </span>
      </div>
    </div>

    <!-- Filter Card -->
    <vx-card no-shadow class="mb-4 shadow-sm border border-solid border-grey-light rounded-lg">
      <div class="vx-row">
        <!-- Trung tâm -->
        <div class="vx-col lg:w-1/5 md:w-1/3 sm:w-1/2 w-full mb-3">
          <label class="filter-label"><i class="fa-solid fa-location-dot text-primary mr-1"></i> Trung tâm</label>
          <multiselect
            class="custom-multiselect"
            name="search_branch"
            placeholder="Tất cả trung tâm"
            v-model="searchData.arr_branch"
            :options="branch_list"
            label="name"
            :close-on-select="false"
            :hide-selected="true"
            :multiple="true"
            :searchable="true"
            track-by="id"
            selectedLabel="" selectLabel="" deselectLabel=""
          >
            <span slot="noResult">Không tìm thấy</span>
          </multiselect>
        </div>

        <!-- Tìm kiếm -->
        <div class="vx-col lg:w-1/5 md:w-1/3 sm:w-1/2 w-full mb-3">
          <label class="filter-label"><i class="fa-solid fa-magnifying-glass text-primary mr-1"></i> Tìm kiếm</label>
          <div class="filter-search-wrapper">
            <i class="fa-solid fa-search filter-search-icon"></i>
            <input
              type="text"
              class="filter-input-text"
              placeholder="Mã HS, Tên học sinh, số điện thoại..."
              v-model="searchData.keyword"
              @keyup.enter="getData"
            />
          </div>
        </div>

        <!-- Trạng thái -->
        <div class="vx-col lg:w-1/5 md:w-1/3 sm:w-1/2 w-full mb-3">
          <label class="filter-label"><i class="fa-solid fa-tags text-primary mr-1"></i> Trạng thái học sinh</label>
          <multiselect
            class="custom-multiselect"
            name="search_status"
            placeholder="Tất cả trạng thái"
            v-model="searchData.arr_status"
            :options="statusOptions"
            label="label"
            :close-on-select="false"
            :hide-selected="true"
            :multiple="true"
            :searchable="true"
            track-by="id"
            selectedLabel="" selectLabel="" deselectLabel=""
          >
            <span slot="noResult">Không tìm thấy</span>
          </multiselect>
        </div>

        <!-- Sản phẩm -->
        <div class="vx-col lg:w-1/5 md:w-1/3 sm:w-1/2 w-full mb-3">
          <label class="filter-label"><i class="fa-solid fa-box-open text-primary mr-1"></i> Sản phẩm</label>
          <multiselect
            class="custom-multiselect"
            name="search_product"
            placeholder="Tất cả sản phẩm"
            v-model="searchData.arr_product"
            :options="product_list"
            label="name"
            :close-on-select="false"
            :hide-selected="true"
            :multiple="true"
            :searchable="true"
            track-by="id"
            selectedLabel="" selectLabel="" deselectLabel=""
          >
            <span slot="noResult">Không tìm thấy</span>
          </multiselect>
        </div>

        <!-- Người quản lý (Sale phụ trách) -->
        <div class="vx-col lg:w-1/5 md:w-1/3 sm:w-1/2 w-full mb-3">
          <label class="filter-label"><i class="fa-solid fa-user-tie text-primary mr-1"></i> Người quản lý</label>
          <multiselect
            class="custom-multiselect"
            name="search_manager"
            placeholder="Tất cả người quản lý"
            v-model="searchData.arr_manager"
            :options="manager_list"
            label="label_name"
            :close-on-select="false"
            :hide-selected="true"
            :multiple="true"
            :searchable="true"
            track-by="id"
            selectedLabel="" selectLabel="" deselectLabel=""
          >
            <span slot="noResult">Không tìm thấy</span>
          </multiselect>
        </div>

        <!-- Lịch hẹn chăm sóc -->
        <div class="vx-col lg:w-1/5 md:w-1/3 sm:w-1/2 w-full mb-3">
          <label class="filter-label"><i class="fa-regular fa-calendar-check text-primary mr-1"></i> Lịch hẹn chăm sóc</label>
          <multiselect
            class="custom-multiselect"
            name="search_care"
            placeholder="Tất cả"
            v-model="searchData.care_filter"
            :options="careFilterOptions"
            label="label"
            track-by="id"
            :searchable="false"
            selectedLabel="" selectLabel="" deselectLabel=""
          >
            <span slot="noResult">Không tìm thấy</span>
          </multiselect>
        </div>
      </div>

      <div class="vx-row">
        <!-- Sinh nhật / ngày sinh -->
        <div class="vx-col lg:w-1/5 md:w-1/3 sm:w-1/2 w-full mb-3">
          <label class="filter-label"><i class="fa-solid fa-cake-candles text-primary mr-1"></i> Sinh nhật / Ngày sinh</label>
          <multiselect
            class="custom-multiselect"
            name="search_birthday"
            placeholder="Tất cả"
            v-model="searchData.birthday"
            :options="birthdayOptions"
            label="label"
            track-by="id"
            group-values="items"
            group-label="group"
            :searchable="false"
            selectedLabel="" selectLabel="" deselectLabel=""
          ></multiselect>
        </div>
        <!-- Năm sinh -->
        <div class="vx-col lg:w-1/5 md:w-1/3 sm:w-1/2 w-full mb-3">
          <label class="filter-label"><i class="fa-regular fa-calendar text-primary mr-1"></i> Năm sinh</label>
          <input class="filter-input-text" type="number" min="1990" :max="currentYear" v-model.trim="searchData.birth_year"
            placeholder="VD: 2019" @keyup.enter="getData" />
        </div>
      </div>

      <!-- Action Buttons Row (Below inputs like Checkin) -->
      <div class="filter-actions-bar">
        <button class="btn-filter-action btn-filter-submit" @click="getData" title="Tìm kiếm">
          <i class="fa fa-search mr-1.5"></i> Tìm kiếm
        </button>
        <button class="btn-filter-action btn-filter-reset" @click="reset" title="Đặt lại bộ lọc">
          <i class="fas fa-undo-alt mr-1.5"></i> Đặt lại
        </button>
      </div>

      <!-- Thống kê nhanh theo trạng thái (bấm để lọc) -->
      <div class="status-summary-bar" v-if="statusSummaryList.length">
        <span class="status-summary-title"><i class="fa-solid fa-chart-simple mr-1"></i>Theo trạng thái:</span>
        <button
          v-for="st in statusSummaryList"
          :key="'sum-' + st.id"
          type="button"
          class="status-chip"
          :class="[statusMeta(st.id).cls, { 'is-active': isStatusSelected(st.id) }]"
          @click="toggleStatusFilter(st.id)"
          :title="isStatusSelected(st.id) ? 'Bỏ lọc trạng thái này' : 'Lọc theo trạng thái này'"
        >
          <i :class="statusMeta(st.id).icon" class="mr-1"></i>{{ st.label }}
          <span class="status-chip-count">{{ st.total }}</span>
        </button>
      </div>

      <!-- Thống kê chăm sóc sau nhập học (bấm để lọc) -->
      <div class="status-summary-bar">
        <span class="status-summary-title"><i class="fa-solid fa-headset mr-1"></i>Chăm sóc:</span>
        <button v-for="c in careChips" :key="'care-' + c.id" type="button" class="status-chip"
          :class="[c.cls, { 'is-active': searchData.care_filter && searchData.care_filter.id === c.id }]"
          @click="toggleCareFilter(c.id)">
          <i :class="c.icon" class="mr-1"></i>{{ c.label }}
          <span class="status-chip-count">{{ c.total }}</span>
        </button>
      </div>
    </vx-card>

    <!-- Popup chăm sóc học sinh -->
    <vs-popup class="care-popup" :title="carePopup.student ? 'Chăm sóc: ' + carePopup.student.name + (carePopup.student.lms_code ? ' (' + carePopup.student.lms_code + ')' : '') : 'Chăm sóc học sinh'"
      :active.sync="carePopup.show">
      <student-cares v-if="carePopup.show && carePopup.student" :student-id="carePopup.student.id" compact @saved="getData(true)" />
    </vs-popup>

    <!-- Popup sửa nhanh ngày sinh -->
    <vs-popup class="bd-popup" :title="bdPopup.student ? 'Ngày sinh: ' + bdPopup.student.name : 'Ngày sinh'" :active.sync="bdPopup.show">
      <div v-if="bdPopup.student">
        <label class="filter-label">Ngày sinh học sinh</label>
        <birthday-input v-model="bdPopup.value" />
        <div class="flex justify-end mt-4" style="gap: 8px">
          <vs-button color="dark" type="border" @click="bdPopup.show = false">Hủy</vs-button>
          <vs-button color="primary" :disabled="bdPopup.saving" @click="saveBirthday"><i class="fa fa-save mr-1"></i>Lưu</vs-button>
        </div>
      </div>
    </vs-popup>

    <!-- Table / Content Card -->
    <vx-card no-shadow class="shadow-sm border border-solid border-grey-light rounded-lg compact-table-card">
      <!-- Mobile View Mode Toggle -->
      <div class="mobile-view-toggle-bar">
        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Chế độ hiển thị</span>
        <div class="inline-flex rounded shadow-sm">
          <button
            type="button"
            class="mobile-view-toggle-btn"
            :class="{ 'active': viewMode === 'card' }"
            @click="viewMode = 'card'"
          >
            <i class="fa-solid fa-id-card mr-1"></i> Dạng thẻ
          </button>
          <button
            type="button"
            class="mobile-view-toggle-btn"
            :class="{ 'active': viewMode === 'table' }"
            @click="viewMode = 'table'"
          >
            <i class="fa-solid fa-table mr-1"></i> Dạng bảng
          </button>
        </div>
      </div>

      <!-- Mobile Card View -->
      <div v-if="!isDesktop && viewMode === 'card'" class="mobile-student-cards">
        <div v-if="!students || students.length === 0" class="text-center py-8 text-gray-500 bg-white rounded-lg border border-dashed border-gray-300">
          <i class="fa-solid fa-folder-open text-gray-300 mb-2" style="font-size: 36px; display: block;"></i>
          Không tìm thấy dữ liệu học sinh nào phù hợp
        </div>

        <div
          v-for="(item, index) in students"
          :key="'mobile-' + index"
          class="mobile-student-card mb-3 p-3 bg-white rounded-lg border border-solid border-grey-light shadow-sm"
        >
          <!-- Header: Avatar + Tên + STT + Status -->
          <div class="flex items-start justify-between gap-2 pb-2.5 border-b border-gray-100">
            <div class="flex items-center gap-2.5 min-w-0">
              <router-link :to="`/lms/students/${item.id}/detail`" class="flex-shrink-0">
                <img
                  class="mobile-student-avatar"
                  :src="item.avatar_url || (item.gender == 'F' ? '/images/common/avatar-girl.svg' : '/images/common/avatar-boy.svg')"
                  :alt="item.name"
                />
              </router-link>
              <div class="min-w-0">
                <router-link :to="`/lms/students/${item.id}/detail`" class="font-bold text-gray-900 hover:text-primary text-base block truncate">
                  {{ item.name }}
                </router-link>
                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                  <span
                    class="stk-code-badge"
                    @click="copyCode(item.lms_code)"
                    title="Bấm để sao chép mã học sinh"
                  >
                    <i class="fa-solid fa-id-badge mr-1"></i>
                    <strong>{{ item.lms_code || '---' }}</strong>
                    <i class="fa-regular fa-copy ml-1 opacity-70"></i>
                  </span>
                  <span v-if="item.gender" class="gender-pill">
                    <i :class="[item.gender == 'F' ? 'fa-solid fa-venus text-pink-500' : 'fa-solid fa-mars text-blue-500', 'mr-1']"></i>
                    {{ item.gender == 'F' ? 'Nữ' : 'Nam' }}
                  </span>
                </div>
              </div>
            </div>
            <div class="flex flex-col items-end gap-1 flex-shrink-0">
              <span class="text-xs text-gray-400 font-semibold">
                #{{ index + 1 + (pagination.cpage - 1) * pagination.limit }}
              </span>
              <span v-if="item.label_status" :class="getStatusBadgeClass(item)">
                <i :class="statusMeta(item.student_status).icon" class="mr-1"></i>{{ item.label_status }}
              </span>
              <span v-if="getStatusDetail(item)" class="status-detail text-right">{{ getStatusDetail(item) }}</span>
            </div>
          </div>

          <!-- Info Body -->
          <div class="mobile-info-body py-2.5 text-sm space-y-1.5">
            <div class="flex items-center justify-between text-gray-600">
              <span class="text-gray-500"><i class="fa-regular fa-calendar text-gray-400 mr-1.5"></i>Ngày sinh:</span>
              <span class="font-medium text-gray-800">
                {{ item.date_of_birth ? formatBirthday(item.date_of_birth, item.birthday_year_only) : '—' }}
                <button type="button" class="bd-edit-btn" title="Sửa ngày sinh" @click="openBirthday(item)"><i class="fa-solid fa-pen"></i></button>
              </span>
            </div>

            <div class="flex items-center justify-between text-gray-600">
              <span class="text-gray-500"><i class="fa-solid fa-building text-primary mr-1.5"></i>Trung tâm:</span>
              <span class="font-medium text-gray-800">{{ item.branch_name || '—' }}</span>
            </div>

            <div class="flex items-center justify-between text-gray-600" v-if="item.class_name">
              <span class="text-gray-500"><i class="fa-solid fa-chalkboard-user text-indigo-500 mr-1.5"></i>Lớp học:</span>
              <span class="class-pill">{{ item.class_name }}</span>
            </div>

            <div class="flex items-center justify-between text-gray-600" v-if="item.gud_name1 || item.gud_mobile1">
              <span class="text-gray-500"><i class="fa-solid fa-user-tie text-gray-400 mr-1.5"></i>Phụ huynh:</span>
              <div class="text-right">
                <span class="font-medium text-gray-800">{{ item.gud_name1 || 'Chưa cập nhật' }}</span>
                <a v-if="item.gud_mobile1" :href="'tel:' + item.gud_mobile1" class="text-primary hover:underline font-semibold ml-1 inline-flex items-center">
                  <i class="fa-solid fa-phone text-emerald-500 mr-1"></i>{{ item.gud_mobile1 }}
                </a>
              </div>
            </div>

            <div class="flex items-center justify-between text-gray-500 text-xs" v-if="item.ec_name || item.cm_name">
              <span><i class="fa-solid fa-users-gear text-gray-400 mr-1.5"></i>Phụ trách:</span>
              <div class="flex items-center gap-2">
                <span v-if="item.ec_name">EC: <strong>{{ item.ec_name }}</strong></span>
                <span v-if="item.cm_name">CM: <strong>{{ item.cm_name }}</strong></span>
              </div>
            </div>

            <div class="flex items-center justify-between text-gray-600" v-if="item.product_name">
              <span class="text-gray-500"><i class="fa-solid fa-box-open text-indigo-500 mr-1.5"></i>Sản phẩm:</span>
              <span class="product-pill">{{ item.product_name }}</span>
            </div>

            <div class="flex items-start justify-between text-gray-600" v-if="item.registered_schedule">
              <span class="text-gray-500"><i class="fa-regular fa-calendar-check text-indigo-500 mr-1.5"></i>Lịch học ĐK:</span>
              <registered-schedule-tags :value="item.registered_schedule" />
            </div>

            <div class="flex items-center justify-between text-gray-600" v-if="item.next_care_date">
              <span class="text-gray-500"><i class="fa-regular fa-bell text-amber-500 mr-1.5"></i>Lịch hẹn CS:</span>
              <span :class="['care-appt', careApptClass(item.next_care_date)]">{{ fmtDateTime(item.next_care_date) }}</span>
            </div>

            <div class="text-gray-600" v-if="Number(item.care_count) > 0">
              <span class="text-gray-500"><i class="fa-solid fa-headset text-gray-400 mr-1.5"></i>Chăm sóc gần nhất ({{ item.care_count }} lần):</span>
              <div class="care-note mt-0.5">{{ fmtDateTime(item.last_care_date) }} – {{ item.last_care_note || 'Không có ghi chú' }}</div>
            </div>
            <div v-if="Number(item.care_stale) === 1" class="care-stale">
              <i class="fa-solid fa-triangle-exclamation mr-1"></i>{{ staleText(item) }}
            </div>

            <!-- Tiến độ buổi học -->
            <div class="pt-1.5" v-if="item.summary_sessions && item.summary_sessions > 0">
              <div class="flex items-center justify-between text-xs font-semibold mb-1">
                <span class="text-gray-600">Tiến độ buổi học:</span>
                <span>
                  <strong class="text-success text-sm">{{ item.done_sessions || 0 }}</strong> / {{ item.summary_sessions }} buổi
                  <span class="text-gray-500 font-normal">({{ Math.round(((item.done_sessions || 0) * 100) / item.summary_sessions) }}%)</span>
                </span>
              </div>
              <div class="progress-bar-container">
                <div
                  class="progress-bar-fill"
                  :style="{ width: Math.min(100, Math.round(((item.done_sessions || 0) * 100) / item.summary_sessions)) + '%' }"
                ></div>
              </div>
            </div>
          </div>

          <!-- Footer Action -->
          <div class="pt-2 border-t border-gray-100">
            <button type="button" class="care-add-btn w-full mb-2" @click="openCare(item)">
              <i class="fa-solid fa-plus mr-1"></i> Chăm sóc
            </button>
            <router-link :to="`/lms/students/${item.id}/detail`" class="w-full block">
              <vs-button size="small" color="primary" type="relief" class="w-full flex items-center justify-center font-semibold py-2">
                <i class="fa-solid fa-eye mr-1.5"></i> Xem chi tiết hồ sơ
              </vs-button>
            </router-link>
          </div>
        </div>
      </div>

      <!-- Table View (Desktop & Khi chọn 'Dạng bảng' trên mobile) -->
      <div v-show="isDesktop || viewMode === 'table'" class="desktop-table-wrapper">
        <div class="table-responsive">
          <table class="modern-student-table">
            <thead>
              <tr>
                <th class="text-center" style="width: 50px">STT</th>
                <th style="width: 60px" class="text-center">Avatar</th>
                <th style="width: 250px">Học sinh</th>
                <th style="width: 220px">Phụ huynh</th>
                <th style="width: 240px">Lớp học & Trung tâm</th>
                <th style="width: 150px">Sản phẩm</th>
                <th style="width: 200px">Lịch học đăng ký</th>
                <th style="width: 240px">Lịch sử chăm sóc</th>
                <th style="width: 140px" class="text-center">Tiến độ buổi</th>
                <th style="width: 100px" class="text-center">Thao tác</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="!students || students.length === 0">
                <td colspan="10" class="text-center py-8 text-gray-500">
                  <i class="fa-solid fa-folder-open text-gray-300 mb-2" style="font-size: 36px; display: block;"></i>
                  Không tìm thấy dữ liệu học sinh nào phù hợp
                </td>
              </tr>

              <tr v-for="(item, index) in students" :key="index" class="student-row hover:bg-slate-50 transition-colors">
                <!-- STT -->
                <td class="text-center text-gray-500 font-semibold">
                  {{ index + 1 + (pagination.cpage - 1) * pagination.limit }}
                </td>

                <!-- Avatar -->
                <td class="text-center">
                  <div class="avatar-cell">
                    <router-link :to="`/lms/students/${item.id}/detail`">
                      <img
                        class="student-avatar-img"
                        :src="item.avatar_url || (item.gender == 'F' ? '/images/common/avatar-girl.svg' : '/images/common/avatar-boy.svg')"
                        :alt="item.name"
                      />
                    </router-link>
                  </div>
                </td>

                <!-- Học sinh -->
                <td>
                  <div class="student-name-text font-bold text-gray-900 mb-1 flex items-center">
                    <router-link :to="`/lms/students/${item.id}/detail`" class="hover:text-primary transition-colors">
                      {{ item.name }}
                    </router-link>
                  </div>
                  <div class="flex items-center gap-2 mb-1">
                    <!-- Clickable STK Code Badge -->
                    <span
                      class="stk-code-badge"
                      @click="copyCode(item.lms_code)"
                      title="Bấm để sao chép mã học sinh"
                    >
                      <i class="fa-solid fa-id-badge mr-1"></i>
                      <strong>{{ item.lms_code || '---' }}</strong>
                      <i class="fa-regular fa-copy ml-1 opacity-70"></i>
                    </span>

                    <!-- Gender & Dob -->
                    <span v-if="item.gender" class="gender-pill">
                      <i :class="[item.gender == 'F' ? 'fa-solid fa-venus text-pink-500' : 'fa-solid fa-mars text-blue-500', 'mr-1']"></i>
                      {{ item.gender == 'F' ? 'Nữ' : 'Nam' }}
                    </span>
                  </div>
                  <div class="text-gray-500 bd-line">
                    <i class="fa-regular fa-calendar mr-1 text-gray-400"></i>
                    <template v-if="item.date_of_birth">{{ formatBirthday(item.date_of_birth, item.birthday_year_only) }}</template>
                    <span v-else class="text-gray-400">Chưa có ngày sinh</span>
                    <span v-if="isBirthdaySoon(item)" class="bd-soon" :title="'Sinh nhật ' + birthdayDayMonth(item)"><i class="fa-solid fa-cake-candles mr-1"></i>{{ birthdayDayMonth(item) }}</span>
                    <button type="button" class="bd-edit-btn" title="Sửa ngày sinh" @click="openBirthday(item)"><i class="fa-solid fa-pen"></i></button>
                  </div>
                  <div v-if="item.aspiration" class="goal-line" :title="'Mong muốn / mục tiêu của gia đình: ' + item.aspiration">
                    <i class="fa-solid fa-bullseye mr-1"></i>{{ item.aspiration }}
                  </div>
                </td>

                <!-- Phụ huynh -->
                <td>
                  <div class="font-semibold text-gray-800 flex items-center mb-1">
                    <i class="fa-solid fa-user-tie text-gray-400 mr-1.5"></i>
                    {{ item.gud_name1 || 'Chưa cập nhật' }}
                  </div>
                  <div class="text-gray-600 mb-1" v-if="item.gud_mobile1">
                    <i class="fa-solid fa-phone text-emerald-500 mr-1.5"></i>
                    <a :href="'tel:' + item.gud_mobile1" class="text-primary hover:underline font-semibold">{{ item.gud_mobile1 }}</a>
                  </div>
                  <div class="text-gray-500 truncate" v-if="item.address" :title="item.address">
                    <i class="fa-solid fa-location-dot text-rose-400 mr-1.5"></i>
                    {{ item.address }}
                  </div>
                </td>

                <!-- Lớp học & Trung tâm -->
                <td>
                  <div class="font-semibold text-gray-700 flex items-center mb-1">
                    <i class="fa-solid fa-building text-primary mr-1.5"></i>
                    {{ item.branch_name || '—' }}
                  </div>
                  <div class="text-gray-600 mb-1" v-if="item.class_name">
                    <span class="class-pill"><i class="fa-solid fa-chalkboard-user mr-1"></i>{{ item.class_name }}</span>
                  </div>
                  <div class="mt-1">
                    <span v-if="item.label_status" :class="getStatusBadgeClass(item)">
                      <i :class="statusMeta(item.student_status).icon" class="mr-1"></i>{{ item.label_status }}
                    </span>
                    <div v-if="getStatusDetail(item)" class="status-detail">
                      <i class="fa-regular fa-clock mr-1"></i>{{ getStatusDetail(item) }}
                    </div>
                    <div class="status-detail">
                      <i class="fa-regular fa-bell mr-1"></i>Lịch hẹn CS:
                      <span v-if="item.next_care_date" :class="['care-appt', careApptClass(item.next_care_date)]">{{ fmtDateTime(item.next_care_date) }}</span>
                      <span v-else class="text-gray-400">Chưa có</span>
                    </div>
                  </div>
                  <div class="text-gray-500 mt-1 flex items-center gap-2" v-if="item.ec_name || item.cm_name">
                    <span v-if="item.ec_name" title="EC phụ trách"><i class="fa-solid fa-user-tag mr-0.5"></i>EC: {{ item.ec_name }}</span>
                    <span v-if="item.cm_name" title="CM phụ trách"><i class="fa-solid fa-headset mr-0.5"></i>CM: {{ item.cm_name }}</span>
                  </div>
                </td>

                <!-- Sản phẩm -->
                <td>
                  <span v-if="item.product_name" class="product-pill">{{ item.product_name }}</span>
                  <span v-else class="text-gray-400">—</span>
                </td>

                <!-- Lịch học đăng ký -->
                <td>
                  <registered-schedule-tags v-if="item.registered_schedule || !item.class_day" :value="item.registered_schedule" />
                  <div v-else class="cls-sched" :title="'Theo lịch lớp ' + (item.class_name || '')">
                    <span class="cls-sched__days"><i class="fa-regular fa-calendar mr-1"></i>{{ classDayText(item.class_day) }}</span>
                    <span v-if="item.class_shift" class="cls-sched__shift">{{ item.class_shift }}</span>
                    <span class="cls-sched__note">theo lịch lớp</span>
                  </div>
                </td>

                <!-- Lịch sử chăm sóc -->
                <td>
                  <template v-if="Number(item.care_count) > 0">
                    <div class="font-semibold text-gray-800 mb-0.5">
                      <i class="fa-solid fa-headset text-primary mr-1"></i>{{ item.care_count }} lần chăm sóc
                    </div>
                    <div class="text-gray-500">{{ fmtDateTime(item.last_care_date) }}<span v-if="item.last_care_by"> · {{ item.last_care_by }}</span></div>
                    <div class="care-note" :title="item.last_care_note">{{ item.last_care_note || 'Không có ghi chú' }}</div>
                  </template>
                  <span v-else class="text-gray-400 italic">Chưa chăm sóc</span>
                  <div v-if="Number(item.care_stale) === 1" class="care-stale">
                    <i class="fa-solid fa-triangle-exclamation mr-1"></i>{{ staleText(item) }}
                  </div>
                  <button type="button" class="care-add-btn mt-1" @click="openCare(item)">
                    <i class="fa-solid fa-plus mr-1"></i> Chăm sóc
                  </button>
                </td>

                <!-- Tiến độ buổi học -->
                <td class="text-center">
                  <div v-if="item.summary_sessions && item.summary_sessions > 0">
                    <div class="flex items-center justify-between font-semibold mb-1">
                      <span class="text-success font-bold text-base">{{ item.done_sessions || 0 }}</span>
                      <span class="text-gray-400">/ {{ item.summary_sessions }} buổi</span>
                    </div>
                    <div class="progress-bar-container">
                      <div
                        class="progress-bar-fill"
                        :style="{ width: Math.min(100, Math.round(((item.done_sessions || 0) * 100) / item.summary_sessions)) + '%' }"
                      ></div>
                    </div>
                    <div class="text-gray-500 mt-1 text-right">
                      {{ Math.round(((item.done_sessions || 0) * 100) / item.summary_sessions) }}%
                    </div>
                  </div>
                  <div v-else class="text-gray-400 italic">
                    Chưa có số buổi
                  </div>
                  <div v-if="item.contract_end_date" class="end-date" title="Ngày kết thúc dự kiến (theo ngày bắt đầu, số buổi và lịch học)">
                    <i class="fa-regular fa-flag mr-1"></i>Dự kiến KT: <b>{{ fmtDate(item.contract_end_date) }}</b>
                  </div>
                </td>

                <!-- Thao tác -->
                <td class="text-center">
                  <router-link :to="`/lms/students/${item.id}/detail`">
                    <vs-button size="small" color="primary" type="relief" class="action-view-btn shadow-sm" title="Xem chi tiết hồ sơ">
                      <i class="fa-solid fa-eye mr-1"></i>
                    </vs-button>
                  </router-link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Pagination -->
      <div class="student-pagination-container">
        <vs-dropdown vs-trigger-click class="cursor-pointer items-per-page-handler">
          <div class="pagination-dropdown-pill">
            <span class="mr-2">{{ pagination.total > 0 ? (pagination.cpage * pagination.limit - (pagination.limit - 1)) : 0 }} - {{ pagination.total - pagination.cpage * pagination.limit > 0 ? pagination.cpage * pagination.limit : pagination.total }} of {{ pagination.total }}</span>
            <feather-icon icon="ChevronDownIcon" svgClasses="h-4 w-4" />
          </div>
          <vs-dropdown-menu>
            <vs-dropdown-item v-for="(item, index) in limitSource" :key="index" @click="changePageLimit(item)">
              <span>{{ item }}</span>
            </vs-dropdown-item>
          </vs-dropdown-menu>
        </vs-dropdown>
        <div class="pagination-control-wrapper" v-if="pagination.total && Math.ceil(pagination.total / pagination.limit) > 1">
          <vs-pagination
            :total="Math.ceil(pagination.total / pagination.limit)"
            :max="paginationMaxButtons"
            v-model="pagination.cpage"
            @change="changePage()"
          />
        </div>
      </div>
    </vx-card>
  </div>
</template>

<script>
import vSelect from 'vue-select'
import axios from '../../../http/axios.js'
import Multiselect from "vue-multiselect";
import DatePicker from "vue2-datepicker";
import u from '../../../until/helper.js'
import RegisteredScheduleTags from '../../../components/RegisteredScheduleTags.vue'
import StudentCares from './components/studentCares.vue'
import BirthdayInput from '../../../components/BirthdayInput.vue'

export default {
  components: {
    BirthdayInput,
    Multiselect,
    DatePicker,
    vSelect,
    RegisteredScheduleTags,
    StudentCares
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
            "Tháng 1", "Tháng 2", "Tháng 3", "Tháng 4", "Tháng 5", "Tháng 6",
            "Tháng 7", "Tháng 8", "Tháng 9", "Tháng 10", "Tháng 11", "Tháng 12"
          ]
        }
      },
      statusOptions: [
        { id: 1, label: "Chờ xếp lớp học thử" },
        { id: 2, label: "Đang học thử" },
        { id: 3, label: "Kết thúc học thử" },
        { id: 4, label: "Chưa đóng phí" },
        { id: 5, label: "Đặt cọc" },
        { id: 6, label: "Chờ xếp lớp chính thức" },
        { id: 7, label: "Đang học chính thức" },
        { id: 8, label: "Bảo lưu" },
        { id: 9, label: "Hết phí" },
        { id: 10, label: "Đã nghỉ học" },
      ],
      careFilterOptions: [
        { id: 'today', label: 'Hẹn hôm nay' },
        { id: 'overdue', label: 'Quá hạn chăm sóc' },
        { id: 'week', label: 'Trong 7 ngày tới' },
        { id: 'upcoming', label: 'Có lịch hẹn (từ hôm nay)' },
        { id: 'none', label: 'Chưa có lịch hẹn' },
        { id: 'stale', label: 'Quá 15 ngày chưa chăm sóc' },
      ],
      careSummary: { overdue: 0, today: 0, stale: 0 },
      birthdayOptions: [
        { group: 'Sinh nhật', items: [
          { id: 'today', label: 'Sinh nhật hôm nay' },
          { id: 'next7', label: 'Sinh nhật 7 ngày tới' },
          { id: 'this_month', label: 'Sinh nhật trong tháng này' },
        ] },
        { group: 'Tháng sinh', items: Array.from({ length: 12 }, (_, i) => ({ id: 'm' + (i + 1), label: 'Sinh tháng ' + (i + 1) })) },
        { group: 'Dữ liệu', items: [{ id: 'missing', label: 'Chưa có ngày sinh đầy đủ' }] },
      ],
      currentYear: new Date().getFullYear(),
      bdPopup: { show: false, student: null, value: '', saving: false },
      careWarnDays: 15,
      carePopup: { show: false, student: null },
      product_list: [],
      statusSummary: {},
      viewMode: 'card',
      windowWidth: typeof window !== 'undefined' ? window.innerWidth : 1024,
      searchData: {
        keyword: "",
        arr_branch: [],
        arr_status: [],
        arr_product: [],
        arr_manager: [],
        care_filter: null,
        birthday: null,
        birth_year: '',
      },
      branch_list: [],
      manager_list: [],
      students: [],
      limitSource: [20, 50, 100, 500],
      pagination: {
        url: "/api/lms/students/list",
        id: "",
        style: "line",
        class: "",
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
    }
  },
  computed: {
    isDesktop() {
      return this.windowWidth >= 768;
    },
    statusSummaryList() {
      return this.statusOptions
        .map(o => ({ ...o, total: Number(this.statusSummary[o.id] || 0) }))
        .filter(o => o.total > 0);
    },
    careChips() {
      const s = this.careSummary || {}
      return [
        { id: 'overdue', label: 'Quá hạn lịch hẹn', total: Number(s.overdue || 0), cls: 'status-unpaid', icon: 'fa-regular fa-bell' },
        { id: 'today', label: 'Hẹn hôm nay', total: Number(s.today || 0), cls: 'status-deposit', icon: 'fa-regular fa-calendar-check' },
        { id: 'stale', label: `Quá ${this.careWarnDays} ngày chưa chăm sóc`, total: Number(s.stale || 0), cls: 'status-inactive', icon: 'fa-solid fa-triangle-exclamation' },
      ]
    },
    paginationMaxButtons() {
      return this.windowWidth < 640 ? 4 : 7;
    }
  },
  async created() {
    axios.g(`/api/system/branches-has-user`).then(response => {
      this.branch_list = response.data
    })
    axios.g(`/api/system/products`).then(response => {
      this.product_list = response.data || []
    })
    // Người quản lý = Sale phụ trách (Sale chỉ thấy mình + cấp dưới)
    axios.g(`/api/users/get-data/users-manager`).then(response => {
      this.manager_list = response.data || []
    })
    this.getData();
  },
  mounted() {
    window.addEventListener('resize', this.handleResize);
  },
  beforeDestroy() {
    window.removeEventListener('resize', this.handleResize);
  },
  methods: {
    formatBirthday(date, yearOnly) {
      return u.formatBirthday(date, yearOnly)
    },
    birthdayParam() {
      const id = this.searchData.birthday ? this.searchData.birthday.id : ''
      if (/^m\d+$/.test(id)) return { filter: '', month: Number(id.slice(1)) }
      return { filter: id, month: '' }
    },
    // Sinh nhật trong 7 ngày tới (chỉ khi có ngày sinh đầy đủ)
    isBirthdaySoon(item) {
      if (!item.date_of_birth || +item.birthday_year_only === 1) return false
      const r = String(item.date_of_birth).match(/^(\d{4})-(\d{2})-(\d{2})/)
      if (!r) return false
      const now = new Date(); now.setHours(0, 0, 0, 0)
      let next = new Date(now.getFullYear(), +r[2] - 1, +r[3])
      if (next < now) next = new Date(now.getFullYear() + 1, +r[2] - 1, +r[3])
      return (next - now) / 86400000 <= 6
    },
    birthdayDayMonth(item) {
      const r = String(item.date_of_birth || '').match(/^\d{4}-(\d{2})-(\d{2})/)
      return r ? `${r[2]}/${r[1]}` : ''
    },
    openBirthday(item) {
      this.bdPopup = { show: true, student: item, value: item.date_of_birth ? u.formatBirthday(item.date_of_birth, item.birthday_year_only) : '', saving: false }
    },
    saveBirthday() {
      const st = this.bdPopup.student
      const v = (this.bdPopup.value || '').trim()
      const bd = u.parseManualBirthday(v) || { date: '', yearOnly: 0 }
      if (v !== '' && !bd.date) {
        this.$vs.notify({ title: 'Lỗi', text: 'Ngày sinh không hợp lệ – nhập yyyy hoặc dd/mm/yyyy', color: 'danger' })
        return
      }
      this.bdPopup.saving = true
      axios.p('/api/lms/students/update-birthday', { student_id: st.id, date_of_birth: bd.date || '', birthday_year_only: bd.yearOnly })
        .then(res => {
          this.bdPopup.saving = false
          const d = res.data || {}
          if (d.status !== 1) {
            this.$vs.notify({ title: 'Lỗi', text: d.message || 'Không lưu được ngày sinh', color: 'danger' })
            return
          }
          st.date_of_birth = d.data.date_of_birth
          st.birthday_year_only = d.data.birthday_year_only
          this.bdPopup.show = false
          this.$vs.notify({ title: 'Thành công', text: d.message, color: 'success', iconPack: 'feather', icon: 'icon-check' })
        })
        .catch(() => { this.bdPopup.saving = false })
    },
    handleResize() {
      this.windowWidth = window.innerWidth;
    },
    copyCode(code) {
      if (!code) return;
      navigator.clipboard.writeText(code).then(() => {
        this.$vs.notify({
          title: 'Đã sao chép',
          text: `Mã học sinh "${code}" đã được lưu vào clipboard`,
          color: 'success',
          iconPack: 'feather',
          icon: 'icon-check',
          time: 2500
        });
      });
    },
    statusMeta(code) {
      const map = {
        0: { cls: 'status-default', icon: 'fa-regular fa-file' },
        1: { cls: 'status-waiting', icon: 'fa-solid fa-hourglass-half' },
        2: { cls: 'status-trial', icon: 'fa-solid fa-flask' },
        3: { cls: 'status-default', icon: 'fa-solid fa-flag-checkered' },
        4: { cls: 'status-unpaid', icon: 'fa-solid fa-file-invoice-dollar' },
        5: { cls: 'status-deposit', icon: 'fa-solid fa-hand-holding-dollar' },
        6: { cls: 'status-waiting', icon: 'fa-solid fa-hourglass-half' },
        7: { cls: 'status-official', icon: 'fa-solid fa-circle-check' },
        8: { cls: 'status-paused', icon: 'fa-solid fa-pause' },
        9: { cls: 'status-inactive', icon: 'fa-solid fa-battery-empty' },
        10: { cls: 'status-inactive', icon: 'fa-solid fa-user-slash' },
      };
      return map[Number(code)] || map[0];
    },
    getStatusBadgeClass(item) {
      return 'status-badge ' + this.statusMeta(item ? item.student_status : 0).cls;
    },
    classDayText(v) {
      const map = { 2: 'T2', 3: 'T3', 4: 'T4', 5: 'T5', 6: 'T6', 7: 'T7', 8: 'CN' };
      return String(v || '').split(',').map(x => map[Number(String(x).trim())]).filter(Boolean).join(' · ');
    },
    fmtDate(d) {
      if (!d || String(d).startsWith('0000')) return '';
      const [y, m, day] = String(d).substring(0, 10).split('-');
      return `${day}/${m}/${y}`;
    },
    fmtDateTime(d) {
      if (!d || String(d).startsWith('0000')) return '';
      const date = this.fmtDate(d);
      const time = String(d).substring(11, 16);
      return time && time !== '00:00' ? `${date} ${time}` : date;
    },
    careApptClass(d) {
      const day = String(d || '').substring(0, 10);
      const today = new Date();
      const pad = n => String(n).padStart(2, '0');
      const t = `${today.getFullYear()}-${pad(today.getMonth() + 1)}-${pad(today.getDate())}`;
      return day < t ? 'is-overdue' : (day === t ? 'is-today' : 'is-upcoming');
    },
    fmtMoney(n) {
      return Number(n || 0).toLocaleString('vi-VN') + 'đ';
    },
    getStatusDetail(item) {
      const code = Number(item.student_status);
      const left = Math.max(0, Number(item.summary_sessions || 0) - Number(item.done_sessions || 0));
      switch (code) {
        case 0:
          return '';
        case 2:
        case 7:
          if (item.reserve_start_date) return `Sắp bảo lưu từ ${this.fmtDate(item.reserve_start_date)}`;
          return item.summary_sessions > 0 ? `Còn ${left} buổi` : '';
        case 3:
        case 9:
        case 10:
          return item.enrolment_last_date ? `Buổi cuối: ${this.fmtDate(item.enrolment_last_date)}` : '';
        case 4:
        case 5:
          if (Number(item.must_charge) > 0) {
            return `Đã đóng ${this.fmtMoney(item.total_charged)} / ${this.fmtMoney(item.must_charge)}`;
          }
          return '';
        case 6:
          return item.summary_sessions > 0 ? `${item.summary_sessions} buổi – chưa có lớp` : 'Chưa có lớp';
        case 8:
          if (item.reserve_end_date) return `Bảo lưu ${this.fmtDate(item.reserve_start_date)} – ${this.fmtDate(item.reserve_end_date)}`;
          return 'Đang bảo lưu, chưa xếp lớp';
        default:
          return '';
      }
    },
    openCare(item) {
      this.carePopup = { show: true, student: item }
    },
    staleText(item) {
      const n = Number(item.care_days_since || 0)
      return Number(item.care_count) > 0 ? `${n} ngày chưa chăm sóc` : `Chưa chăm sóc từ khi nhập học (${n} ngày)`
    },
    toggleCareFilter(id) {
      const cur = this.searchData.care_filter
      this.searchData.care_filter = cur && cur.id === id ? null : (this.careFilterOptions.find(o => o.id === id) || null)
      this.pagination.cpage = 1
      this.getData()
    },
    isStatusSelected(id) {
      return this.searchData.arr_status.some(s => s.id === id);
    },
    toggleStatusFilter(id) {
      if (this.isStatusSelected(id)) {
        this.searchData.arr_status = this.searchData.arr_status.filter(s => s.id !== id);
      } else {
        const opt = this.statusOptions.find(o => o.id === id);
        if (opt) this.searchData.arr_status = [...this.searchData.arr_status, opt];
      }
      this.pagination.cpage = 1;
      this.getData();
    },
    reset() {
      this.searchData.keyword = "";
      this.searchData.arr_branch = [];
      this.searchData.arr_status = [];
      this.searchData.arr_product = [];
      this.searchData.arr_manager = [];
      this.searchData.care_filter = null;
      this.searchData.birthday = null;
      this.searchData.birth_year = '';
      this.pagination.cpage = 1;
      this.getData();
    },
    changePageLimit(limit) {
      this.pagination.cpage = 1;
      this.pagination.limit = limit;
      this.getData();
    },
    changePage() {
      if (this.pagination.init) {
        this.getData();
      }
    },
    getData(silent = false) {
      const data = {
        keyword: this.searchData.keyword,
        branch_id: this.searchData.arr_branch.map(item => item.id),
        status: this.searchData.arr_status.map(item => item.id),
        product_id: this.searchData.arr_product.map(item => item.id),
        manager_id: (this.searchData.arr_manager || []).map(item => item.id),
        care_filter: this.searchData.care_filter ? this.searchData.care_filter.id : '',
        birthday_filter: this.birthdayParam().filter,
        birth_month: this.birthdayParam().month,
        birth_year: this.searchData.birth_year || '',
        pagination: this.pagination,
      };
      if (silent !== true) this.$vs.loading();
      axios.p(this.pagination.url || '/api/lms/students/list', data)
        .then((response) => {
          this.$vs.loading.close();
          this.students = response.data.list || [];
          this.statusSummary = response.data.status_summary || {};
          this.careSummary = response.data.care_summary || { overdue: 0, today: 0, stale: 0 };
          if (response.data.care_warn_days) {
            this.careWarnDays = response.data.care_warn_days;
            const opt = this.careFilterOptions.find(o => o.id === 'stale');
            if (opt) opt.label = `Quá ${this.careWarnDays} ngày chưa chăm sóc`;
          }
          if (response.data.paging) {
            this.pagination = response.data.paging;
            this.pagination.url = '/api/lms/students/list';
          }
          setTimeout(() => {
            this.pagination.init = 1;
          }, 500);
        })
        .catch((error) => {
          console.log(error);
          this.$vs.loading.close();
        });
    },
  }
}
</script>

<style scoped>
.cls-sched { display: flex; flex-direction: column; align-items: flex-start; gap: 3px; font-size: 13px; }
.cls-sched__days { white-space: nowrap !important; font-weight: 600; color: #0f766e; background: #ccfbf1; border-radius: 6px; padding: 2px 8px; }
.cls-sched__shift { color: #334155; }
.cls-sched__note { color: #94a3b8; font-style: italic; }
.goal-line { margin-top: 4px; max-width: 240px; font-size: 13px; color: #9a3412; background: #fff7ed; border-radius: 6px; padding: 2px 6px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; cursor: help; }
.end-date { margin-top: 4px; font-size: 13px; color: #475569; white-space: nowrap; }
.product-pill { display: inline-flex; align-items: center; white-space: nowrap !important; font-size: 13px; font-weight: 600; color: #4338ca; background: #eef2ff; border-radius: 6px; padding: 3px 8px; }
.care-appt { font-weight: 700; white-space: nowrap; }
.care-appt.is-overdue { color: #dc2626; }
.care-appt.is-today { color: #d97706; }
.care-appt.is-upcoming { color: #15803d; }
.care-note { font-size: 13px; color: #475569; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; max-width: 240px; }
.care-stale { font-size: 13px; font-weight: 600; color: #dc2626; margin-top: 2px; }
.care-add-btn { display: inline-flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 600; color: #7367f0; background: #ffffff; border: 1.5px solid #c7c2fa; border-radius: 6px; padding: 3px 10px; cursor: pointer; white-space: nowrap; }
.care-add-btn:hover { background: #7367f0; color: #ffffff; border-color: #7367f0; }
.care-popup >>> .vs-popup { width: 720px; max-width: 96vw; }
.bd-popup >>> .vs-popup { width: 420px; max-width: 96vw; }
.bd-line { display: flex; align-items: center; flex-wrap: wrap; gap: 4px; }
.bd-edit-btn { border: 1.5px solid #cbd5e1; background: #fff; color: #64748b; width: 26px; height: 26px; border-radius: 6px; font-size: 13px; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; margin-left: 4px; }
.bd-edit-btn:hover { border-color: #7367f0; color: #7367f0; box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.15); }
.bd-soon { display: inline-flex; align-items: center; white-space: nowrap !important; font-size: 13px; font-weight: 600; color: #be185d; background: #fce7f3; border-radius: 99px; padding: 2px 8px; }
.badge-total-students {
  display: inline-flex;
  align-items: center;
  background-color: #eff6ff;
  color: #1d4ed8;
  font-size: 13.5px;
  padding: 6px 14px;
  border-radius: 9999px;
  border: 1px solid #bfdbfe;
}

.filter-label {
  font-size: 14px;
  font-weight: 600;
  color: #334155;
  margin-bottom: 6px;
  display: block;
}

/* Custom Multiselect - Exactly 38px height, 14px font */
.custom-multiselect >>> .multiselect {
  min-height: 38px !important;
}

.custom-multiselect >>> .multiselect__tags {
  box-sizing: border-box !important;
  min-height: 38px !important;
  padding: 6px 32px 6px 12px !important;
  border: 1px solid #cbd5e1 !important;
  border-radius: 6px !important;
  font-size: 14px !important;
  background: #ffffff !important;
  display: flex !important;
  flex-wrap: wrap !important;
  align-items: center !important;
}

.custom-multiselect >>> .multiselect__select {
  height: 36px !important;
  width: 30px !important;
  padding: 4px 8px !important;
}

.custom-multiselect >>> .multiselect__placeholder {
  margin-bottom: 0 !important;
  padding-top: 0 !important;
  line-height: 24px !important;
  font-size: 14px !important;
  color: #94a3b8 !important;
}

.custom-multiselect >>> .multiselect__single {
  line-height: 24px !important;
  font-size: 14px !important;
  margin-bottom: 0 !important;
}

.custom-multiselect >>> .multiselect__input {
  line-height: 24px !important;
  font-size: 14px !important;
  margin-bottom: 0 !important;
  height: 24px !important;
}

.custom-multiselect >>> .multiselect__tag {
  height: 24px !important;
  line-height: 24px !important;
  padding: 0 20px 0 8px !important;
  font-size: 13px !important;
  margin-bottom: 2px !important;
  margin-top: 2px !important;
}

.custom-multiselect >>> .multiselect__tag-icon {
  line-height: 24px !important;
}

/* Custom Search Text Input - Exactly 38px height, 14px font */
.filter-search-wrapper {
  position: relative;
  display: flex;
  align-items: center;
  width: 100%;
}

.filter-search-icon {
  position: absolute;
  left: 12px;
  color: #94a3b8;
  font-size: 14px;
  pointer-events: none;
}

.filter-input-text {
  box-sizing: border-box !important;
  width: 100% !important;
  height: 38px !important;
  border: 1px solid #cbd5e1 !important;
  border-radius: 6px !important;
  padding: 6px 12px 6px 34px !important;
  font-size: 14px !important;
  color: #1e293b !important;
  outline: none !important;
  background: #ffffff !important;
  transition: all 0.2s ease !important;
}

.filter-input-text:focus {
  border-color: #7367f0 !important;
  box-shadow: 0 0 0 2px rgba(115, 103, 240, 0.15) !important;
}

/* Action Buttons Bar - Positioned below inputs, aligned right */
.filter-actions-bar {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 10px;
  padding-top: 10px;
  border-top: 1px solid #f1f5f9;
}

.btn-filter-action {
  height: 38px;
  padding: 0 18px;
  font-size: 14px;
  font-weight: 600;
  border-radius: 6px;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s ease;
  white-space: nowrap;
}

.btn-filter-submit {
  background: #7367f0;
  color: #ffffff;
  border: 1px solid #7367f0;
}

.btn-filter-submit:hover {
  background: #5e50ee;
  box-shadow: 0 2px 6px rgba(115, 103, 240, 0.3);
}

.btn-filter-reset {
  background: #ffffff;
  color: #64748b;
  border: 1px solid #cbd5e1;
}

.btn-filter-reset:hover {
  background: #f8fafc;
  color: #334155;
  border-color: #94a3b8;
}

/* Container reset */
#page-students-list {
  width: 100% !important;
  max-width: 100% !important;
  overflow-x: hidden !important;
}

.student-page-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 16px;
  margin-top: 4px;
}

@media (max-width: 640px) {
  .student-page-header {
    flex-direction: column !important;
    align-items: flex-start !important;
    gap: 10px !important;
  }
  .student-header-badge {
    width: 100%;
  }
  .badge-total-students {
    display: inline-flex;
    width: auto;
  }
}

/* Card & Table Responsive Container - Crucial for mobile */
.compact-table-card {
  width: 100% !important;
  max-width: 100% !important;
  overflow: hidden !important;
}

.compact-table-card >>> .vx-card__collapsible-content {
  width: 100% !important;
  max-width: 100% !important;
  overflow: hidden !important;
}

.compact-table-card >>> .vx-card__body {
  width: 100% !important;
  max-width: 100% !important;
  overflow: hidden !important;
  padding: 16px !important;
}

.desktop-table-wrapper {
  width: 100% !important;
  max-width: 100% !important;
  overflow: hidden !important;
}

.table-responsive {
  width: 100% !important;
  max-width: 100% !important;
  overflow-x: auto !important;
  -webkit-overflow-scrolling: touch !important;
  display: block !important;
}

/* Modern Student Table - Readable fonts */
.modern-student-table {
  width: 100%;
  min-width: 900px;
  border-collapse: separate;
  border-spacing: 0;
  font-size: 14px;
}

.modern-student-table thead th {
  background: #f8fafc;
  color: #475569;
  font-weight: 700;
  font-size: 13.5px;
  text-transform: uppercase;
  letter-spacing: 0.3px;
  padding: 12px 14px;
  border-bottom: 2px solid #e2e8f0;
  white-space: nowrap;
}

.modern-student-table tbody td {
  padding: 12px 14px;
  border-bottom: 1px solid #f1f5f9;
  vertical-align: middle;
  font-size: 14px;
}

.student-row:hover {
  background-color: #f8fafc;
}

.avatar-cell {
  display: flex;
  justify-content: center;
}

.student-avatar-img {
  width: 64px;
  height: 64px;
  border-radius: 50%;
  object-fit: cover;
  border: 2px solid #e2e8f0;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
}

.student-name-text {
  font-size: 15px;
  font-weight: 700;
}

.stk-code-badge {
  display: inline-flex;
  align-items: center;
  font-size: 13px;
  font-weight: 700;
  color: #7367f0;
  background-color: #f5f3ff;
  border: 1px solid #ddd6fe;
  padding: 2px 7px;
  border-radius: 5px;
  cursor: pointer;
}

.gender-pill {
  display: inline-flex;
  align-items: center;
  gap: 3px;
  font-size: 13px;
  color: #64748b;
  background: #f1f5f9;
  padding: 2px 7px;
  border-radius: 4px;
}

.class-pill {
  display: inline-flex;
  align-items: center;
  background: #eef2ff;
  color: #4f46e5;
  font-size: 13px;
  font-weight: 600;
  padding: 2px 8px;
  border-radius: 4px;
}

.status-badge {
  display: inline-flex;
  align-items: center;
  font-size: 13px;
  font-weight: 700;
  padding: 3px 10px;
  border-radius: 9999px;
  white-space: nowrap;
}

.status-official { background: #dcfce7; color: #15803d; }
.status-trial { background: #e0f2fe; color: #0369a1; }
.status-waiting { background: #fef9c3; color: #a16207; }
.status-paused { background: #ffedd5; color: #c2410c; }
.status-inactive { background: #fee2e2; color: #b91c1c; }
.status-default { background: #f1f5f9; color: #475569; }
.status-unpaid { background: #fce7f3; color: #be185d; }
.status-deposit { background: #ede9fe; color: #6d28d9; }

.status-detail {
  font-size: 13px;
  color: #64748b;
  margin-top: 4px;
  white-space: nowrap;
}

.status-summary-bar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin-top: 14px;
  padding-top: 14px;
  border-top: 1px dashed #e2e8f0;
}
.status-summary-title {
  font-size: 13.5px;
  font-weight: 600;
  color: #475569;
  margin-right: 4px;
  white-space: nowrap;
}
.status-chip {
  display: inline-flex;
  align-items: center;
  font-size: 13px;
  font-weight: 600;
  padding: 5px 6px 5px 12px;
  border-radius: 9999px;
  border: 1.5px solid transparent;
  cursor: pointer;
  white-space: nowrap !important;
  transition: box-shadow .15s, border-color .15s;
}
.status-chip:hover { box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.2); }
.status-chip.is-active { border-color: #7367f0; box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.2); }
.status-chip-count {
  margin-left: 8px;
  min-width: 24px;
  padding: 1px 8px;
  border-radius: 9999px;
  background: rgba(255, 255, 255, 0.85);
  color: #1e293b;
  font-weight: 700;
  text-align: center;
}

.progress-bar-container {
  width: 100%;
  height: 6px;
  background-color: #e2e8f0;
  border-radius: 9999px;
  overflow: hidden;
}

.progress-bar-fill {
  height: 100%;
  background: linear-gradient(90deg, #7367f0, #28c76f);
  border-radius: 9999px;
}

.action-view-btn {
  font-size: 13.5px !important;
  font-weight: 600 !important;
  padding: 5px 12px !important;
}

/* Mobile View Toggle Buttons */
.mobile-view-toggle-bar {
  display: none;
  border-bottom: 1px solid #f1f5f9;
  padding-bottom: 10px;
  margin-bottom: 14px;
}

.mobile-view-toggle-btn {
  padding: 5px 14px;
  font-size: 13px;
  font-weight: 600;
  border: 1px solid #cbd5e1;
  background-color: #ffffff;
  color: #64748b;
  cursor: pointer;
  transition: all 0.2s ease;
}

.mobile-view-toggle-btn:first-child {
  border-top-left-radius: 6px;
  border-bottom-left-radius: 6px;
  border-right: none;
}

.mobile-view-toggle-btn:last-child {
  border-top-right-radius: 6px;
  border-bottom-right-radius: 6px;
}

.mobile-view-toggle-btn.active {
  background-color: #7367f0;
  border-color: #7367f0;
  color: #ffffff;
}

/* Mobile Student Cards */
.mobile-student-cards {
  display: block;
}

.mobile-student-card {
  transition: all 0.2s ease;
}

.mobile-student-card:hover {
  border-color: #cbd5e1;
}

.mobile-student-avatar {
  width: 52px;
  height: 52px;
  border-radius: 50%;
  object-fit: cover;
  border: 2px solid #e2e8f0;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
}

/* Pagination Container */
.student-pagination-container {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px;
  margin-top: 20px;
  padding-top: 14px;
  border-top: 1px solid #f1f5f9;
}

.pagination-dropdown-pill {
  padding: 7px 14px;
  border: 1px solid #cbd5e1;
  border-radius: 9999px;
  background-color: #ffffff;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 13px;
  font-weight: 500;
  color: #475569;
  transition: all 0.2s ease;
}

.pagination-dropdown-pill:hover {
  border-color: #7367f0;
  color: #7367f0;
}

.pagination-control-wrapper {
  display: flex;
  justify-content: flex-end;
}

@media (max-width: 767px) {
  .mobile-view-toggle-bar {
    display: flex !important;
    align-items: center;
    justify-content: space-between;
  }
}

@media (max-width: 640px) {
  .compact-table-card >>> .vx-card__body {
    padding: 12px !important;
  }
  .student-pagination-container {
    flex-direction: column;
    align-items: center;
    gap: 12px;
  }
  .pagination-control-wrapper {
    width: 100%;
    justify-content: center;
  }
  .pagination-control-wrapper >>> .vs-pagination--ul {
    padding: 0;
  }
  .filter-actions-bar {
    display: flex !important;
    gap: 8px !important;
  }
  .btn-filter-action {
    flex: 1 !important;
    justify-content: center !important;
  }
}
</style>
