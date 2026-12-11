<template>
  <div id="page-attendances" class="att-page mt-5">
    <!-- ============ BỘ LỌC (giống màn Nhận xét) ============ -->
    <div class="att-card att-filter" v-if="viewMode !== 'extra'">
      <div class="att-filter__row">
        <div class="lr-week">
          <button type="button" class="lr-nav" title="Tuần trước" @click="shiftWeek(-1)"><i class="fa-solid fa-chevron-left"></i></button>
          <div class="lr-week__label">
            <div class="lr-week__range">{{ weekLabel }}</div>
            <div class="lr-week__sub">{{ isCurrentWeek ? 'Tuần này' : 'Tuần ' + weekStart.isoWeek() }}</div>
          </div>
          <button type="button" class="lr-nav" title="Tuần sau" @click="shiftWeek(1)"><i class="fa-solid fa-chevron-right"></i></button>
          <button type="button" class="lr-today" v-if="!isCurrentWeek" @click="goToday">Hôm nay</button>
        </div>
        <div class="att-filter__fields">
          <div class="att-field grow">
            <vue-select
              label="name"
              placeholder="Tìm học sinh: tên, mã, SĐT phụ huynh..."
              :options="search.results"
              :filterable="false"
              v-model="search.item"
              @search="onSearch"
              @input="pickStudent"
            >
              <template #option="o">
                <div class="att-opt">
                  <div class="att-strong">{{ o.name }} <span class="att-sub">· {{ o.lms_code }}</span></div>
                  <div class="att-sub"><i class="fa-solid fa-people-group mr-1"></i>{{ o.cls_name }}<template v-if="o.gud_mobile1"> · {{ o.gud_mobile1 }}</template></div>
                </div>
              </template>
              <template #no-options>{{ search.keyword.length < 2 ? 'Nhập ít nhất 2 ký tự' : 'Không tìm thấy học sinh đang có lớp' }}</template>
            </vue-select>
          </div>
          <div class="att-field" v-if="branches.length > 1">
            <vue-select label="name" placeholder="Tất cả cơ sở" :options="branches" v-model="filter.branch" @input="onBranch"></vue-select>
          </div>
          <div class="att-field grow">
            <vue-select label="cls_name" placeholder="Tất cả lớp" :options="classOptions" v-model="filter.cls" @input="onClass"></vue-select>
          </div>
          <div class="att-field" v-if="!teacherOnly">
            <vue-select label="name" placeholder="Tất cả giáo viên" :options="teachers" v-model="filter.teacher" @input="persistAndLoad"></vue-select>
          </div>
        </div>
      </div>
      <div class="att-chips" v-if="groups.length">
        <button type="button" class="att-chip" :class="{ active: !filter.group_id }" @click="setGroup(null)">
          <i class="fa-solid fa-layer-group"></i>Tất cả nhóm<span class="att-chip__n">{{ groupCount(null) }}</span>
        </button>
        <button v-for="g in groups" :key="g.id" type="button" class="att-chip" :class="{ active: filter.group_id == g.id }" @click="setGroup(g.id)">
          {{ g.name }}<span class="att-chip__n">{{ groupCount(g.id) }}</span>
        </button>
      </div>
    </div>

    <!-- ============ Trạng thái + chế độ xem ============ -->
    <div class="att-bar">
      <div class="att-chips" v-if="viewMode !== 'grid' && viewMode !== 'extra'">
        <button v-for="s in statusTabs" :key="s.value" type="button" class="att-chip" :class="[s.value, { active: filter.status === s.value }]" @click="setStatus(s.value)">
          <i :class="s.icon"></i>{{ s.label }}<span class="att-chip__n">{{ counts[s.value] || 0 }}</span>
        </button>
      </div>
      <div v-else></div>
      <div class="ws-mode">
        <button type="button" :class="{ active: viewMode === 'calendar' }" @click="setMode('calendar')"><i class="fa-regular fa-calendar"></i>Lịch</button>
        <button type="button" :class="{ active: viewMode === 'list' }" @click="setMode('list')"><i class="fa-solid fa-list"></i>Danh sách</button>
        <button type="button" :class="{ active: viewMode === 'grid' }" :title="filter.cls ? 'Bảng điểm danh theo tháng của lớp' : 'Chọn 1 lớp để xem bảng tháng'" @click="setMode('grid')"><i class="fa-solid fa-table-cells"></i>Bảng tháng</button>
        <button type="button" :class="{ active: viewMode === 'extra' }" @click="setMode('extra')"><i class="fa-solid fa-gift"></i>Bổ túc (tặng)</button>
      </div>
    </div>

    <!-- Wrapper cố định để các khối v-if/v-else ổn định -->
    <div class="att-body">
    <!-- ============ BUỔI BỔ TÚC TẶNG (KHÔNG TÍNH PHÍ) ============ -->
    <extra-sessions-panel v-if="viewMode === 'extra'" />

    <!-- ============ LỊCH TUẦN ============ -->
    <week-schedule v-else-if="viewMode !== 'grid'" :items="filteredSessions" :week-start="weekStart" :mode="viewMode" :item-key="s => s.schedule_id"
      :empty-text="filter.status === 'all' ? 'Không có buổi học nào trong tuần' : 'Không có buổi nào ở trạng thái này'">
      <template #card="{ item: s }">
        <div class="ws-item" :class="'st-' + state(s).cls" :title="cardTitle(s)" @click="openSession(s)">
          <div class="ws-item__top">
            <span class="ws-badge"><i v-if="state(s).icon" :class="state(s).icon"></i>{{ state(s).label }}</span>
          </div>
          <div class="ws-item__name">{{ s.cls_name }}</div>
          <div class="ws-item__meta">Buổi {{ s.subject_stt || '?' }}<template v-if="showTeacher"> · {{ s.teacher_name || '—' }}</template></div>
          <div class="ws-item__foot">
            <span class="ws-stat" :class="attCls(s)" title="Đi học / sĩ số buổi"><i class="fa-solid fa-clipboard-user"></i>{{ attText(s) }}</span>
            <span v-if="s.absent && !isFuture(s)" class="ws-stat danger" title="Nghỉ học">Nghỉ {{ s.absent }}</span>
            <span v-if="s.reserve" class="ws-stat att-bl" title="Bảo lưu">BL {{ s.reserve }}</span>
            <i v-if="!isFuture(s)" class="fa-solid fa-arrow-right ws-go"></i>
          </div>
        </div>
      </template>
      <template #row="{ item: s }">
        <div class="ws-li" :class="'st-' + state(s).cls" @click="openSession(s)">
          <div class="ws-li__main">
            <div class="ws-li__name">{{ s.cls_name }}</div>
            <div class="ws-li__meta">
              <span><i class="fa-solid fa-book-open"></i>Buổi {{ s.subject_stt || '?' }}</span>
              <span v-if="showTeacher"><i class="fa-solid fa-chalkboard-user"></i>{{ s.teacher_name || '—' }}</span>
              <span v-if="branches.length > 1 && !filter.branch" class="nowrap"><i class="fa-solid fa-building"></i>{{ s.branch_name }}</span>
              <span v-if="s.is_report_session && !isFuture(s)" class="nowrap"><i class="fa-solid fa-pen"></i>NX: {{ reportLabel[s.ui_status] }}</span>
            </div>
          </div>
          <div class="ws-li__side">
            <span class="ws-stat" :class="attCls(s)"><i class="fa-solid fa-clipboard-user"></i>{{ attText(s) }}</span>
            <span v-if="s.absent && !isFuture(s)" class="ws-stat danger">Nghỉ {{ s.absent }}</span>
            <span v-if="s.reserve" class="ws-stat att-bl">BL {{ s.reserve }}</span>
            <span class="ws-badge"><i v-if="state(s).icon" :class="state(s).icon"></i>{{ state(s).label }}</span>
            <i class="fa-solid fa-arrow-right ws-go" :style="{ visibility: isFuture(s) ? 'hidden' : 'visible' }"></i>
          </div>
        </div>
      </template>
    </week-schedule>

    <!-- ============ BẢNG THÁNG (1 lớp) ============ -->
    <template v-else>
      <div v-if="!filter.cls" class="att-card att-empty">
        <div class="att-empty__icon"><i class="fa-solid fa-table-cells"></i></div>
        <div class="att-empty__title">Chưa chọn lớp</div>
        <div class="att-empty__desc">Chọn 1 lớp ở bộ lọc (hoặc tìm học sinh) để xem bảng điểm danh theo tháng.</div>
      </div>
      <template v-else-if="class_info.class_id">
      <div class="att-card att-monthbar">
        <div class="att-month">
          <button type="button" class="att-month__all" :class="{ active: att.all_months }" title="Xem tất cả các tháng của lớp" @click="toggleAllMonths">Tất cả tháng</button>
          <template v-if="!att.all_months">
          <button type="button" class="att-month__nav" title="Tháng trước" @click="shiftMonth(-1)"><i class="fa-solid fa-chevron-left"></i></button>
          <datepicker class="att-month__picker" v-model="att.date_select" value-type="format" format="MM/YYYY" type="month" :clearable="false" :lang="datepickerOptions.lang" @change="loadStudents" />
          <button type="button" class="att-month__nav" title="Tháng sau" @click="shiftMonth(1)"><i class="fa-solid fa-chevron-right"></i></button>
          </template>
          <button type="button" class="att-month__today" v-if="att.all_months || att.date_select !== currentMonth" @click="goCurrentMonth">Tháng này</button>
        </div>
      </div>
      <!-- ============ BANNER LỚP ============ -->
      <div class="att-card att-hero">
        <button type="button" class="att-back" title="Về lịch tuần" @click="setMode('calendar')"><i class="fa-solid fa-arrow-left"></i></button>
        <div class="att-hero__avatar"><i class="fa-solid fa-people-group"></i></div>
        <div class="att-hero__info">
          <div class="att-hero__name">{{ class_info.cls_name }}</div>
          <div class="att-hero__meta">
            <span><i class="fa-regular fa-calendar"></i>{{ fmtDate(class_info.cls_startdate) }} – {{ fmtDate(class_info.cls_enddate) }}</span>
            <span v-if="class_info.class_day_text"><i class="fa-regular fa-clock"></i>{{ class_info.class_day_text }}</span>
            <span v-if="class_info.shift_text || class_info.room_text"><i class="fa-solid fa-door-open"></i>{{ [class_info.shift_text, class_info.room_text].filter(Boolean).join(' · ') }}</span>
          </div>
          <div class="att-hero__meta">
            <span><i class="fa-solid fa-chalkboard-user"></i>GV: <strong>{{ class_info.teacher_name || '—' }}</strong></span>
            <span><i class="fa-solid fa-user-tie"></i>CM: <strong>{{ class_info.cm_name || '—' }}</strong></span>
          </div>
        </div>
        <div class="att-kpis">
          <div class="att-kpi">
            <div class="att-kpi__label">Sĩ số</div>
            <div class="att-kpi__value">{{ class_info.num_students }}<small>/{{ class_info.max_students }}</small></div>
          </div>
          <div class="att-kpi">
            <div class="att-kpi__label">{{ att.all_months ? 'Tổng số buổi' : 'Buổi trong tháng' }}</div>
            <div class="att-kpi__value">{{ shedules.length }}</div>
          </div>
          <div class="att-kpi" :class="{ warn: stats.pending > 0 }">
            <div class="att-kpi__label">Chưa điểm danh</div>
            <div class="att-kpi__value">{{ stats.pending }}</div>
          </div>
          <div class="att-kpi" :class="{ danger: stats.absent > 0 }">
            <div class="att-kpi__label">Lượt nghỉ học</div>
            <div class="att-kpi__value">{{ stats.absent }}</div>
          </div>
          <div class="att-kpi" :class="{ reserve: stats.reserve > 0 }">
            <div class="att-kpi__label">Lượt bảo lưu</div>
            <div class="att-kpi__value">{{ stats.reserve }}</div>
          </div>
          <div class="att-kpi ok">
            <div class="att-kpi__label">Tỉ lệ đi học</div>
            <div class="att-kpi__value">{{ stats.rate }}<small>%</small></div>
          </div>
        </div>
      </div>

      <!-- ============ BẢNG ĐIỂM DANH ============ -->
      <div class="att-card">
        <div class="att-toolbar">
          <div class="att-toolbar__title">
            <i class="fa-solid fa-list-check mr-2"></i>Điểm danh {{ periodLabel }}
            <span class="att-pill">{{ students.length }} học sinh</span>
          </div>
          <div class="att-toolbar__right">
            <div class="att-legend">
              <span v-for="s in statusList" :key="s.value" :class="'st-' + s.value"><i></i>{{ s.label }}</span>
            </div>
            <div class="att-search">
              <i class="fa-solid fa-magnifying-glass"></i>
              <input type="text" class="att-search__input" v-model="keyword" placeholder="Lọc theo tên, mã học sinh..." />
            </div>
          </div>
        </div>

        <div v-if="!shedules.length" class="att-table-empty">
          <i class="fa-regular fa-calendar-xmark"></i> Lớp không có buổi học nào {{ periodLabel }}
        </div>
        <div v-else class="att-grid-wrap">
          <table class="att-grid">
            <thead>
              <tr>
                <th class="sticky c-stt">STT</th>
                <th class="sticky c-name">Học sinh</th>
                <th class="c-parent">Phụ huynh</th>
                <th
                  v-for="(item, index) in shedules"
                  :key="index"
                  class="c-session"
                  :class="{ today: item.class_date === today, future: item.class_date > today }"
                >
                  <div class="att-sess__code">{{ item.code }} · B{{ item.subject_stt }}</div>
                  <div class="att-sess__date">{{ item.class_date | formatDateViewDay }}</div>
                  <div class="att-sess__count">
                    <span class="ok" title="Đi học / tổng">{{ columnStats[item.date_key].present }}/{{ columnStats[item.date_key].total }}</span>
                    <span class="absent" v-if="columnStats[item.date_key].absent" title="Nghỉ học">· nghỉ {{ columnStats[item.date_key].absent }}</span>
                    <span class="reserve" v-if="columnStats[item.date_key].reserve" title="Bảo lưu">· BL {{ columnStats[item.date_key].reserve }}</span>
                  </div>
                  <router-link
                    v-if="item.report_schedule_id === item.schedule_id && item.class_date <= today"
                    :to="'/lms/lesson-reports/' + item.report_schedule_id"
                    class="att-sess__report" :class="'rp-' + item.report_status"
                    :title="'Mở phiếu nhận xét tuần của giáo viên (' + reportLabel[item.report_status] + ')'"
                  ><i class="fa-solid fa-pen-to-square"></i> NX: {{ reportLabel[item.report_status] }}<template v-if="item.report_commented"> · {{ item.report_commented }} HS</template></router-link>
                  <button
                    v-if="columnStats[item.date_key].pending > 0 && item.class_date <= today"
                    type="button"
                    class="att-sess__bulk"
                    :title="'Đánh dấu ĐI HỌC cho ' + columnStats[item.date_key].pending + ' học sinh chưa điểm danh'"
                    @click="bulkPresent(item)"
                  ><i class="fa-solid fa-check-double"></i> Cả lớp đi học</button>
                </th>
                <th class="c-sum">Đi học</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item, index) in filteredStudents" :key="item.student_id">
                <td class="sticky c-stt">{{ index + 1 }}</td>
                <td class="sticky c-name">
                  <div class="att-student">
                    <div class="att-student__avatar">{{ initials(item.name) }}</div>
                    <div>
                      <div class="att-strong">{{ item.name }}</div>
                      <div class="att-sub">{{ item.lms_code }}</div>
                    </div>
                  </div>
                </td>
                <td class="c-parent">
                  <div class="att-strong">{{ item.parent_name || '—' }}</div>
                  <a v-if="item.parent_mobile" class="att-sub att-phone" :href="'tel:' + item.parent_mobile"><i class="fa-solid fa-phone"></i>{{ item.parent_mobile }}</a>
                </td>
                <td
                  v-for="sche in shedules"
                  :key="sche.date_key"
                  class="c-session"
                  :class="{ today: sche.class_date === today }"
                >
                  <template v-if="cell(item, sche) && cell(item, sche).id">
                    <div class="att-cell">
                      <select
                        class="att-status"
                        :class="'st-' + cell(item, sche).attendance_status"
                        :disabled="cell(item, sche).saving"
                        v-model="cell(item, sche).attendance_status"
                        @focus="cell(item, sche).prev_status = cell(item, sche).attendance_status"
                        @change="onChangeStatus(cell(item, sche), item.name, sche.class_date)"
                      >
                        <option v-for="st in statusList" :key="st.value" :value="String(st.value)">{{ st.label }}</option>
                      </select>
                      <span class="att-cell__flag" v-if="cell(item, sche).saving"><i class="fa-solid fa-spinner fa-spin"></i></span>
                      <span class="att-cell__flag ok" v-else-if="cell(item, sche).saved"><i class="fa-solid fa-check"></i></span>
                    </div>
                    <div v-if="cell(item, sche).attendance_status === MK && cell(item, sche).makeup_date" class="att-mk-date">
                      <i class="fa-solid fa-rotate"></i>bù {{ fmtDate(cell(item, sche).makeup_date) }}
                    </div>
                  </template>
                  <span v-else class="att-na" title="Học sinh không có lịch buổi này">—</span>
                </td>
                <td class="c-sum">
                  <strong>{{ rowStats(item).present }}</strong><span class="att-sub">/{{ rowStats(item).total }}</span>
                  <div v-if="rowStats(item).absent" class="att-absent-text">nghỉ {{ rowStats(item).absent }}</div>
                  <div v-if="rowStats(item).reserve" class="att-reserve-text">BL {{ rowStats(item).reserve }}</div>
                  <div v-if="rowStats(item).makeup" class="att-mk-text">HB {{ rowStats(item).makeup }}</div>
                </td>
              </tr>
              <tr v-if="!filteredStudents.length">
                <td :colspan="shedules.length + 4" class="att-table-empty">
                  <i class="fa-regular fa-face-meh-blank"></i>
                  {{ students.length ? 'Không có học sinh khớp từ khóa lọc' : 'Lớp chưa có học sinh nào ' + periodLabel }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      </template>
    </template>
    </div>

    <!-- ============ POPUP ĐIỂM DANH 1 BUỔI ============ -->
    <div v-if="modal.open" class="att-modal" @click.self="closeModal">
      <div class="att-modal__box">
        <div class="att-modal__head">
          <div>
            <div class="att-modal__title">{{ modal.session.cls_name }}</div>
            <div class="att-hero__meta">
              <span><i class="fa-regular fa-calendar"></i>{{ fmtDow(modal.session.class_date) }}</span>
              <span><i class="fa-solid fa-book-open"></i>Buổi {{ modal.session.subject_stt || '?' }}</span>
              <span v-if="modal.session.start_time"><i class="fa-regular fa-clock"></i>{{ modal.session.start_time }}<template v-if="modal.session.end_time"> – {{ modal.session.end_time }}</template></span>
              <span><i class="fa-solid fa-chalkboard-user"></i>{{ modal.session.teacher_name || '—' }}</span>
            </div>
          </div>
          <button type="button" class="att-modal__close" title="Đóng" @click="closeModal"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <div class="att-modal__tools">
          <div class="att-modal__stats">
            <span class="att-badge success">Đi học {{ modalStats.present }}</span>
            <span class="att-badge danger">Nghỉ {{ modalStats.absent }}</span>
            <span class="att-badge warning">BL {{ modalStats.reserve }}</span>
            <span v-if="modalStats.makeup" class="att-badge info">Học bù {{ modalStats.makeup }}</span>
            <span class="att-badge">Chưa ĐD {{ modalStats.pending }}</span>
          </div>
          <div class="att-modal__actions">
            <button v-if="!modalFuture && modalStats.pending" type="button" class="att-btn success" @click="bulkPresentModal"><i class="fa-solid fa-check-double"></i>Cả lớp đi học</button>
            <router-link v-if="!modalFuture" class="att-btn" :class="'rp-' + modal.session.ui_status" :to="'/lms/lesson-reports/' + (modal.session.report_schedule_id || modal.session.schedule_id)">
              <i class="fa-solid fa-pen-to-square"></i>Phiếu nhận xét GV<template v-if="modal.reportStatus"> · {{ reportLabel[modal.reportStatus] }}</template>
            </router-link>
            <button type="button" class="att-btn" @click="openGrid(modal.session)"><i class="fa-solid fa-table-cells"></i>Bảng tháng</button>
          </div>
        </div>

        <div v-if="modalFuture" class="att-modal__note"><i class="fa-solid fa-lock mr-1"></i>Buổi học chưa diễn ra – chỉ xem danh sách, chưa thể điểm danh.</div>

        <div class="att-modal__body">
          <div v-if="modal.loading" class="att-table-empty"><i class="fa-solid fa-spinner fa-spin"></i> Đang tải...</div>
          <template v-else>
            <div v-for="r in modal.students" :key="r.id" class="att-mrow" :class="{ hl: highlight && normalize(r.name).indexOf(normalize(highlight)) > -1 }">
              <div class="att-student">
                <div class="att-student__avatar">{{ initials(r.name) }}</div>
                <div>
                  <div class="att-strong">{{ r.name }}</div>
                  <div class="att-sub">{{ r.lms_code }}<template v-if="r.left_sessions !== null && r.left_sessions !== undefined"> · còn {{ r.left_sessions }} buổi</template></div>
                </div>
              </div>
              <div class="att-mrow__parent">
                <div class="att-strong">{{ r.parent_name || '—' }}</div>
                <a v-if="r.parent_mobile" class="att-sub att-phone" :href="'tel:' + r.parent_mobile"><i class="fa-solid fa-phone"></i>{{ r.parent_mobile }}</a>
              </div>
              <div class="att-seg">
                <button v-for="o in segOptions" :key="o.value" type="button" class="att-seg__btn" :class="['v' + o.value, { active: r.attendance_status === String(o.value) }]"
                  :disabled="modalFuture || r.saving" @click="setCell(r, o.value)">
                  <i :class="o.icon"></i>{{ o.label }}
                </button>
                <span class="att-cell__flag" v-if="r.saving"><i class="fa-solid fa-spinner fa-spin"></i></span>
                <span class="att-cell__flag ok" v-else-if="r.saved"><i class="fa-solid fa-check"></i></span>
              </div>
              <div v-if="r.attendance_status === MK && r.makeup_date" class="att-mk-date">
                <i class="fa-solid fa-rotate"></i>Đã học bù ngày {{ fmtDate(r.makeup_date) }}
              </div>
            </div>
            <div v-if="!modal.students.length" class="att-table-empty"><i class="fa-regular fa-face-meh-blank"></i> Buổi này chưa có học sinh</div>
            <div v-if="modal.makeups.length" class="att-modal__makeup">
              <div class="att-strong mb-2"><i class="fa-solid fa-rotate mr-1"></i>Học bù từ lớp khác</div>
              <div v-for="m in modal.makeups" :key="'m' + m.id" class="att-sub">{{ m.name }} ({{ m.lms_code }}) – từ {{ m.from_class || '—' }} · {{ m.status == 2 ? 'Đã học bù' : 'Đăng ký học bù' }}</div>
            </div>
          </template>
        </div>
      </div>
    </div>

    <!-- ============ POPUP NGÀY HỌC BÙ ============ -->
    <div v-if="mk.open" class="att-modal att-modal--top" @click.self="cancelMakeup">
      <div class="att-modal__box att-mk-box">
        <div class="att-modal__head">
          <div>
            <div class="att-modal__title"><i class="fa-solid fa-rotate mr-2"></i>Ghi nhận học bù</div>
            <div class="att-sub mt-1">{{ mk.studentName }} · nghỉ buổi {{ fmtDate(mk.classDate) }}</div>
          </div>
          <button type="button" class="att-modal__close" title="Đóng" @click="cancelMakeup"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="att-mk-body">
          <label class="att-mk-label">Đã học bù vào ngày <span class="text-danger">*</span></label>
          <datepicker v-model="mk.date" format="YYYY-MM-DD" value-type="format" :lang="datepickerOptions.lang"
            :not-after="today" :clearable="false" style="width: 100%" placeholder="Chọn ngày học bù" />
          <label class="att-mk-label mt-3">Ghi chú (lớp / giáo viên dạy bù...)</label>
          <input v-model="mk.note" type="text" class="att-mk-input" maxlength="250" placeholder="VD: Học bù cùng lớp CS2.UC.03" />
          <div class="att-sub mt-3">Buổi học bù được tính như buổi đi học (vẫn trừ 1 buổi trong khoá).</div>
        </div>
        <div class="att-mk-foot">
          <button type="button" class="att-btn" @click="cancelMakeup">Hủy</button>
          <button type="button" class="att-btn primary" :disabled="!mk.date" @click="confirmMakeup"><i class="fa-solid fa-check"></i>Lưu học bù</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
  import select from 'vue-select'
  import axios from '../../../http/axios.js'
  import datepicker from "vue2-datepicker";
  import moment from 'moment';
  import WeekSchedule from '../../../components/WeekSchedule.vue'
  import ExtraSessionsPanel from './ExtraSessionsPanel.vue'

  const LS_KEY = 'attendances_filter_v3'
  const BL = '4'
  const MK = '3' // Đã học bù vào ngày...
  const DOW = ['CN', 'Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7']

  export default {
    components: { datepicker, "vue-select": select, WeekSchedule, ExtraSessionsPanel },
    data() {
      return {
        datepickerOptions: {
          lang: {
            days: ["CN", "T2", "T3", "T4", "T5", "T6", "T7"],
            months: ["Tháng 1", "Tháng 2", "Tháng 3", "Tháng 4", "Tháng 5", "Tháng 6", "Tháng 7", "Tháng 8", "Tháng 9", "Tháng 10", "Tháng 11", "Tháng 12"]
          }
        },
        statusList: [
          { value: 0, label: 'Chưa điểm danh' },
          { value: 1, label: 'Đi học' },
          { value: 2, label: 'Nghỉ học' },
          { value: 3, label: 'Đã học bù (HB)' },
          { value: 4, label: 'Bảo lưu (BL)' },
        ],
        segOptions: [
          { value: 1, label: 'Đi học', icon: 'fa-solid fa-check' },
          { value: 2, label: 'Nghỉ', icon: 'fa-solid fa-xmark' },
          { value: 3, label: 'Học bù', icon: 'fa-solid fa-rotate' },
          { value: 4, label: 'BL', icon: 'fa-solid fa-pause' },
          { value: 0, label: 'Chưa', icon: 'fa-regular fa-circle' },
        ],
        statusTabs: [
          { value: 'all', label: 'Tất cả buổi', icon: 'fa-solid fa-layer-group' },
          { value: 'todo', label: 'Cần điểm danh', icon: 'fa-solid fa-clipboard-user' },
          { value: 'done', label: 'Đã điểm danh', icon: 'fa-solid fa-circle-check' },
          { value: 'reserve', label: 'Có bảo lưu', icon: 'fa-solid fa-pause' },
        ],
        reportLabel: { none: 'Chưa nhận xét', draft: 'Đang làm', done: 'Hoàn thành', sent: 'Đã gửi PH' },
        teacherOnly: false,
        branches: [],
        groups: [],
        teachers: [],
        classes: [],
        sessions: [],
        weekStart: moment().startOf('isoWeek'),
        viewMode: 'calendar',
        filter: { branch: null, teacher: null, group_id: null, cls: null, status: 'all' },
        search: { keyword: '', results: [], item: null, timer: null },
        highlight: '',
        modal: { open: false, loading: false, session: {}, students: [], makeups: [], reportStatus: null },
        mk: { open: false, row: null, date: null, note: '', studentName: '', classDate: '' },
        MK,
        // Bảng tháng
        att: { class_id: '', date_select: moment().format('MM/YYYY'), all_months: false },
        keyword: '',
        today: moment().format('YYYY-MM-DD'),
        currentMonth: moment().format('MM/YYYY'),
        students: [],
        class_info: {},
        shedules: [],
      }
    },
    computed: {
      weekEnd() { return this.weekStart.clone().add(6, 'days') },
      isCurrentWeek() { return this.weekStart.isSame(moment().startOf('isoWeek'), 'day') },
      weekLabel() { return `${this.weekStart.format('DD/MM')} – ${this.weekEnd.format('DD/MM/YYYY')}` },
      classGroup() {
        const m = {}
        this.classes.forEach(c => { m[c.id] = c.group_id })
        return m
      },
      classOptions() {
        const b = this.filter.branch, g = this.filter.group_id
        return this.classes.filter(c => (!b || c.branch_id == b.id) && (!g || c.group_id == g))
      },
      groupSessions() {
        const g = this.filter.group_id
        return g ? this.sessions.filter(s => this.classGroup[s.class_id] == g) : this.sessions
      },
      counts() {
        const c = { all: this.groupSessions.length, todo: 0, done: 0, reserve: 0 }
        this.groupSessions.forEach(s => {
          if (this.isFuture(s)) return
          if (s.pending_attendance > 0) c.todo++; else c.done++
          if (s.reserve > 0) c.reserve++
        })
        return c
      },
      filteredSessions() {
        const st = this.filter.status
        const list = this.groupSessions
        if (st === 'todo') return list.filter(s => !this.isFuture(s) && s.pending_attendance > 0)
        if (st === 'done') return list.filter(s => !this.isFuture(s) && s.pending_attendance == 0)
        if (st === 'reserve') return list.filter(s => s.reserve > 0)
        return list
      },
      showTeacher() { return !this.teacherOnly && !this.filter.teacher },
      modalFuture() { return this.modal.session.class_date > this.today },
      modalStats() {
        const r = { present: 0, absent: 0, reserve: 0, pending: 0, makeup: 0 }
        this.modal.students.forEach(s => {
          const v = s.attendance_status
          if (v === '1') r.present++; else if (v === MK) { r.present++; r.makeup++ } else if (v === '2') r.absent++; else if (v === BL) r.reserve++; else r.pending++
        })
        return r
      },
      // ----- Bảng tháng -----
      apiMonth() {
        if (this.att.all_months) return 'all'
        const m = moment(this.att.date_select, 'MM/YYYY')
        return m.isValid() ? m.format('YYYY-MM') : ''
      },
      periodLabel() { return this.att.all_months ? 'tất cả các tháng' : 'tháng ' + this.att.date_select },
      filteredStudents() {
        const kw = this.normalize(this.keyword)
        if (!kw) return this.students
        return this.students.filter(s => [s.name, s.lms_code, s.parent_mobile].some(v => this.normalize(v).indexOf(kw) > -1))
      },
      columnStats() {
        const res = {}
        this.shedules.forEach(sc => {
          let total = 0, present = 0, pending = 0, absent = 0, reserve = 0
          this.students.forEach(st => {
            const c = st.attendances && st.attendances[sc.date_key]
            if (!c || !c.id) return
            total++
            if (c.attendance_status == 1 || c.attendance_status == 3) present++
            else if (c.attendance_status == 2) absent++
            else if (c.attendance_status == 4) reserve++
            else if (c.attendance_status == 0) pending++
          })
          res[sc.date_key] = { total, present, pending, absent, reserve }
        })
        return res
      },
      stats() {
        let pending = 0, present = 0, absent = 0, reserve = 0
        this.shedules.forEach(sc => {
          const c = this.columnStats[sc.date_key]
          present += c.present; absent += c.absent; reserve += c.reserve
          if (sc.class_date <= this.today) pending += c.pending
        })
        const done = present + absent
        return { pending, absent, reserve, rate: done ? Math.round(present * 100 / done) : 0 }
      },
    },
    created() {
      const saved = this.readSaved()
      if (saved.week && moment(saved.week, 'YYYY-MM-DD', true).isValid()) this.weekStart = moment(saved.week).startOf('isoWeek')
      if (saved.status) this.filter.status = saved.status
      if (['list', 'grid', 'extra'].includes(saved.view)) this.viewMode = saved.view
      this.filter.group_id = saved.group_id || null
      axios.g('/api/lms/lesson-reports/filters').then(res => {
        const d = (res.data && res.data.data) || {}
        this.branches = d.branches || []
        this.classes = d.classes || []
        this.teachers = d.teachers || []
        this.groups = d.groups || []
        this.teacherOnly = !!d.teacher_only
        if (this.filter.group_id && !this.groups.find(g => g.id == this.filter.group_id)) this.filter.group_id = null
        this.filter.branch = this.branches.find(b => b.id == saved.branch_id) || null
        this.filter.teacher = this.teachers.find(t => t.id == saved.teacher_id) || null
        // Mở thẳng lớp qua ?class_id= (link từ nơi khác)
        this.filter.cls = this.classes.find(c => c.id == (this.$route.query.class_id || saved.class_id)) || null
        if (this.viewMode === 'grid' && !this.filter.cls) this.viewMode = 'calendar'
        this.load()
        if (this.viewMode === 'grid') this.openGridClass()
      })
    },
    methods: {
      normalize(v) {
        return (v || '').toString().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/đ/g, 'd')
      },
      fmtDate(v) {
        if (!v || v === '0000-00-00') return ''
        const m = moment(v)
        return m.isValid() ? m.format('DD/MM/YYYY') : v
      },
      fmtDow(v) { const m = moment(v); return m.isValid() ? `${DOW[m.day()]}, ${m.format('DD/MM/YYYY')}` : '' },
      initials(name) {
        const parts = (name || '').trim().split(/\s+/)
        return parts.length ? parts[parts.length - 1].charAt(0).toUpperCase() : '?'
      },
      readSaved() {
        try { return JSON.parse(localStorage.getItem(LS_KEY)) || {} } catch (e) { return {} }
      },
      persist() {
        try {
          localStorage.setItem(LS_KEY, JSON.stringify({
            branch_id: this.filter.branch && this.filter.branch.id,
            teacher_id: this.filter.teacher && this.filter.teacher.id,
            class_id: this.filter.cls && this.filter.cls.id,
            group_id: this.filter.group_id,
            status: this.filter.status,
            week: this.weekStart.format('YYYY-MM-DD'),
            view: this.viewMode
          }))
        } catch (e) { /* ignore */ }
      },
      persistAndLoad() { this.persist(); this.load() },

      /* ---------- Lịch tuần ---------- */
      load(quiet = false) {
        if (!quiet) this.$vs.loading()
        return axios.p('/api/lms/lesson-reports/sessions', {
          from_date: this.weekStart.format('YYYY-MM-DD'),
          to_date: this.weekEnd.format('YYYY-MM-DD'),
          branch_id: this.filter.branch ? this.filter.branch.id : '',
          class_id: this.filter.cls ? this.filter.cls.id : '',
          teacher_id: this.filter.teacher ? this.filter.teacher.id : ''
        }).then(res => {
          if (!quiet) this.$vs.loading.close()
          const d = res.data || {}
          if (d.status === 0) {
            this.$vs.notify({ title: 'Lỗi', text: d.message, color: 'danger' })
            this.sessions = []
            return
          }
          this.sessions = (d.data || []).map(s => Object.assign(s, {
            pending_attendance: Number(s.pending_attendance) || 0, absent: Number(s.absent) || 0, reserve: Number(s.reserve) || 0
          }))
        }).catch(() => { if (!quiet) this.$vs.loading.close() })
      },
      groupCount(gid) {
        return (gid ? this.sessions.filter(s => this.classGroup[s.class_id] == gid) : this.sessions).length
      },
      setGroup(gid) {
        this.filter.group_id = gid
        if (this.filter.cls && gid && this.filter.cls.group_id != gid) { this.filter.cls = null; this.persistAndLoad(); return }
        this.persist()
      },
      setStatus(v) { this.filter.status = v; this.persist() },
      setMode(m) {
        if (m === 'grid' && !this.filter.cls) {
          this.$vs.notify({ title: 'Chọn lớp', text: 'Chọn 1 lớp ở bộ lọc để xem bảng điểm danh theo tháng', color: 'warning' })
          return
        }
        this.viewMode = m
        this.persist()
        if (m === 'grid') this.openGridClass()
        else this.load(true)
      },
      onBranch() {
        if (this.filter.cls && this.filter.branch && this.filter.cls.branch_id != this.filter.branch.id) this.filter.cls = null
        this.persistAndLoad()
      },
      onClass() {
        this.highlight = ''
        if (!this.filter.cls && this.viewMode === 'grid') this.viewMode = 'calendar'
        this.persistAndLoad()
        if (this.viewMode === 'grid') this.openGridClass()
      },
      shiftWeek(step) { this.weekStart = this.weekStart.clone().add(step, 'weeks'); this.persistAndLoad() },
      goToday() { this.weekStart = moment().startOf('isoWeek'); this.persistAndLoad() },
      isFuture(s) { return s.class_date > this.today },
      state(s) {
        if (this.isFuture(s)) return { cls: 'future', label: 'Chưa học', icon: 'fa-solid fa-lock' }
        if (s.pending_attendance > 0) return { cls: 'warn', label: 'Cần điểm danh' }
        return { cls: 'ok', label: 'Đã điểm danh', icon: 'fa-solid fa-check' }
      },
      attText(s) {
        if (this.isFuture(s)) return `${s.total_students} HS`
        return s.pending_attendance > 0 ? `Còn ${s.pending_attendance} HS` : `${s.present}/${s.total_students}`
      },
      attCls(s) { return this.isFuture(s) ? '' : (s.pending_attendance > 0 ? 'warn' : 'ok') },
      cardTitle(s) {
        if (this.isFuture(s)) return 'Buổi học chưa diễn ra – bấm để xem danh sách'
        return 'Bấm để điểm danh' + (s.is_report_session ? ` · Phiếu nhận xét: ${this.reportLabel[s.ui_status]}` : '')
      },

      /* ---------- Tìm học sinh ---------- */
      onSearch(keyword) {
        this.search.keyword = keyword || ''
        clearTimeout(this.search.timer)
        if (this.search.keyword.trim().length < 2) { this.search.results = []; return }
        this.search.timer = setTimeout(() => {
          axios.p('/api/lms/attendances/search-students', { keyword: this.search.keyword.trim() }).then(res => {
            this.search.results = (res.data && res.data.data) || []
          })
        }, 300)
      },
      pickStudent(row) {
        if (!row) return
        const cls = this.classes.find(c => c.id == row.class_id)
        if (cls) {
          if (this.filter.branch && this.filter.branch.id != cls.branch_id) this.filter.branch = null
          if (this.filter.group_id && this.filter.group_id != cls.group_id) this.filter.group_id = null
          this.filter.teacher = null
          this.filter.cls = cls
          this.filter.status = 'all'
          this.highlight = row.name
          this.keyword = row.name
          this.persistAndLoad()
          if (this.viewMode === 'grid') this.openGridClass()
        } else {
          this.$vs.notify({ title: 'Không có quyền', text: 'Lớp của học sinh không nằm trong phạm vi bạn được xem', color: 'warning' })
        }
        this.$nextTick(() => { this.search.item = null })
      },

      /* ---------- Popup điểm danh 1 buổi ---------- */
      openSession(s) {
        this.modal = { open: true, loading: true, session: s, students: [], makeups: [], reportStatus: s.is_report_session ? s.ui_status : null }
        axios.p('/api/lms/attendances/session-students', { class_id: s.class_id, class_date: s.class_date }).then(res => {
          const d = (res.data && res.data.data) || {}
          if (!res.data || res.data.status !== 1) {
            this.modal.loading = false
            this.$vs.notify({ title: 'Lỗi', text: (res.data && res.data.message) || 'Không tải được danh sách', color: 'danger' })
            return
          }
          this.modal.students = (d.students || []).map(r => Object.assign(r, {
            attendance_status: String(r.attendance_status || 0), prev_status: String(r.attendance_status || 0), saving: false, saved: false
          }))
          this.modal.makeups = d.makeups || []
          this.modal.loading = false
          // Trạng thái phiếu tuần lấy từ buổi gắn phiếu trong cùng tuần
          const rp = this.sessions.find(x => x.schedule_id === s.report_schedule_id)
          if (rp) this.modal.reportStatus = rp.ui_status
        }).catch(() => { this.modal.loading = false })
      },
      closeModal() {
        if (this.modal.students.some(r => r.saving)) return
        this.modal.open = false
      },
      setCell(r, v) {
        if (r.saving || this.modalFuture) return
        if (r.attendance_status === String(v)) return
        r.prev_status = r.attendance_status
        r.attendance_status = String(v)
        this.onChangeStatus(r, r.name, this.modal.session.class_date)
      },
      bulkPresentModal() {
        const list = this.modal.students.filter(r => r.attendance_status === '0')
        if (!list.length) return
        this.$vs.loading()
        Promise.all(list.map(r => { r.prev_status = r.attendance_status; r.attendance_status = '1'; return this.save(r, true) })).then(res => {
          this.$vs.loading.close()
          const fail = res.filter(x => !x).length
          this.$vs.notify({ title: fail ? 'Hoàn tất (có lỗi)' : 'Thành Công', text: fail ? `Lỗi ${fail} học sinh` : `Đã điểm danh ${res.length} học sinh`, color: fail ? 'warning' : 'success' })
          this.load(true)
        })
      },
      openGrid(s) {
        this.filter.cls = this.classes.find(c => c.id == s.class_id) || this.filter.cls
        this.att.all_months = false
        this.att.date_select = moment(s.class_date).format('MM/YYYY')
        this.modal.open = false
        this.viewMode = 'grid'
        this.persistAndLoad()
        this.openGridClass()
      },

      /* ---------- Lưu điểm danh (dùng chung popup + bảng tháng) ---------- */
      // Bật/tắt BL tạo/xoá bản ghi bảo lưu (ảnh hưởng học phí) → hỏi xác nhận trước
      onChangeStatus(c, studentName, classDate) {
        const next = c.attendance_status, prev = c.prev_status
        if (next === MK) return this.openMakeup(c, studentName, classDate)
        if (next !== BL && prev !== BL) return this.save(c)
        const day = this.fmtDate(classDate)
        this.$vs.dialog({
          type: 'confirm',
          color: 'warning',
          title: next === BL ? 'Bảo lưu buổi học' : 'Huỷ bảo lưu',
          text: next === BL
            ? `Bảo lưu buổi ${day} cho ${studentName}? Hệ thống tạo 1 bản ghi bảo lưu, buổi này KHÔNG tính phí và ngày kết thúc khoá học lùi thêm 1 buổi.`
            : `Huỷ bảo lưu buổi ${day} của ${studentName}? Bản ghi bảo lưu đã tạo sẽ bị xoá và buổi học được tính phí lại.`,
          acceptText: 'Xác nhận',
          cancelText: 'Hủy',
          accept: () => this.save(c),
          cancel: () => { c.attendance_status = prev }
        })
      },
      /* ---------- Học bù: hỏi ngày học bù trước khi lưu ---------- */
      openMakeup(c, studentName, classDate) {
        this.mk = { open: true, row: c, date: c.makeup_date || this.today, note: c.note || '', studentName, classDate }
      },
      cancelMakeup() {
        const c = this.mk.row
        if (c) c.attendance_status = c.prev_status
        this.mk.open = false
      },
      confirmMakeup() {
        const c = this.mk.row
        if (!c || !this.mk.date) return
        const wasBL = c.prev_status === BL
        this.mk.open = false
        this.$set(c, 'note', this.mk.note)
        this.save(c, false, this.mk.date).then(ok => {
          if (ok) { this.$set(c, 'makeup_date', this.mk.date); if (wasBL) this.loadStudentsIfGrid() }
        })
      },
      loadStudentsIfGrid() { if (this.viewMode === 'grid') this.loadStudents() },
      save(data, silent = false, makeupDate = null) {
        data.saving = true
        data.saved = false
        const payload = { id: data.id, attendance_status: data.attendance_status, note: data.note }
        if (data.attendance_status === MK) payload.makeup_date = makeupDate || data.makeup_date
        return axios.p(`/api/lms/attendances/save`, payload)
          .then(res => {
            data.saving = false
            if (!res.data || res.data.status !== 1) {
              data.attendance_status = data.prev_status
              this.$vs.notify({ title: 'Lỗi', text: (res.data && res.data.message) || 'Không lưu được điểm danh', color: 'danger' })
              return false
            }
            const blChanged = data.attendance_status === BL || data.prev_status === BL || data.attendance_status === MK
            if (data.attendance_status !== MK) data.makeup_date = null
            data.saved = true
            data.prev_status = data.attendance_status
            setTimeout(() => { data.saved = false }, 1500)
            if (blChanged) this.$vs.notify({ title: 'Thành Công', text: res.data.message, color: 'success', iconPack: 'feather', icon: 'icon-check' })
            if (!silent) this.load(true)
            return true
          })
          .catch(() => {
            data.saving = false
            data.attendance_status = data.prev_status
            this.$vs.notify({ title: 'Lỗi', text: 'Không lưu được điểm danh, vui lòng thử lại', color: 'danger' })
            return false
          })
      },

      /* ---------- Bảng tháng ---------- */
      openGridClass() {
        if (!this.filter.cls) return
        this.att.class_id = this.filter.cls.id
        this.loadStudents()
      },
      cell(student, sche) { return student.attendances ? student.attendances[sche.date_key] : null },
      rowStats(student) {
        let total = 0, present = 0, absent = 0, reserve = 0, makeup = 0
        this.shedules.forEach(sc => {
          const c = this.cell(student, sc)
          if (!c || !c.id) return
          total++
          if (c.attendance_status == 1) present++
          else if (c.attendance_status == 3) { present++; makeup++ }
          else if (c.attendance_status == 2) absent++
          else if (c.attendance_status == 4) reserve++
        })
        return { total, present, absent, reserve, makeup }
      },
      toggleAllMonths() { this.att.all_months = !this.att.all_months; this.loadStudents() },
      shiftMonth(step) {
        const m = moment(this.att.date_select, 'MM/YYYY')
        this.att.date_select = (m.isValid() ? m : moment()).add(step, 'months').format('MM/YYYY')
        this.loadStudents()
      },
      goCurrentMonth() { this.att.all_months = false; this.att.date_select = this.currentMonth; this.loadStudents() },
      loadStudents() {
        if (!this.att.class_id || !this.apiMonth) { this.class_info = {}; this.students = []; this.shedules = []; return }
        this.$vs.loading()
        axios.p(`/api/lms/attendances/load-students`, { class_id: this.att.class_id, date_select: this.apiMonth })
          .then(response => {
            this.$vs.loading.close()
            const students = response.data.students || []
            students.forEach(st => {
              Object.keys(st.attendances || {}).forEach(k => {
                const c = st.attendances[k]
                if (c && c.id) {
                  const v = c.attendance_status == null ? 0 : c.attendance_status
                  c.attendance_status = String(v)
                  this.$set(c, 'makeup_date', c.to_class_status == 2 ? c.to_class_date : null)
                  this.$set(c, 'saving', false)
                  this.$set(c, 'saved', false)
                  this.$set(c, 'prev_status', c.attendance_status)
                }
              })
            })
            this.class_info = response.data.class_info || {}
            this.students = students
            this.shedules = response.data.shedules || []
          })
          .catch(() => this.$vs.loading.close())
      },
      bulkPresent(sche) {
        const cells = this.students.map(st => this.cell(st, sche)).filter(c => c && c.id && c.attendance_status == 0)
        if (!cells.length) return
        this.$vs.dialog({
          type: 'confirm',
          color: 'success',
          title: 'Điểm danh nhanh',
          text: `Đánh dấu ĐI HỌC cho ${cells.length} học sinh chưa điểm danh buổi ${sche.code || ''} - B${sche.subject_stt} (${this.fmtDate(sche.class_date)})?`,
          acceptText: 'Xác nhận',
          cancelText: 'Hủy',
          accept: () => {
            this.$vs.loading()
            Promise.all(cells.map(c => { c.attendance_status = '1'; return this.save(c, true) })).then(results => {
              this.$vs.loading.close()
              const fail = results.filter(r => !r).length
              this.$vs.notify({
                title: fail ? 'Hoàn tất (có lỗi)' : 'Thành Công',
                text: fail ? `Lưu thành công ${results.length - fail}, lỗi ${fail} học sinh` : `Đã điểm danh ${results.length} học sinh`,
                color: fail ? 'warning' : 'success', iconPack: 'feather', icon: fail ? 'icon-alert-triangle' : 'icon-check'
              })
            })
          }
        })
      },
    },
  }
</script>

<style>
/* ---------- Layout ---------- */
.att-page { font-size: 14px; color: #334155; display: flex; flex-direction: column; gap: 16px; }
.att-body { display: flex; flex-direction: column; gap: 16px; }
.att-card { background: #fff; border-radius: 10px; box-shadow: 0 2px 10px rgba(15, 23, 42, 0.06); padding: 18px 20px; }
.att-filter { display: flex; flex-direction: column; gap: 14px; }
.att-filter__row { display: flex; gap: 16px; flex-wrap: wrap; align-items: flex-end; }
.att-filter__row--chips { justify-content: space-between; align-items: center; }
.att-filter .att-field { width: 240px; margin-bottom: 0; }
.att-filter .att-field.att-field--month { width: auto; }
.att-filter .att-field.grow { flex: 1; min-width: 260px; }
.att-field { margin-bottom: 14px; }
.att-field > label { display: block; font-size: 13px; font-weight: 600; color: #475569; margin-bottom: 6px; }
@media (max-width: 768px) { .att-filter .att-field { width: 100%; } }

/* ---------- Inputs ---------- */
.att-page .v-select .vs__dropdown-toggle {
  min-height: 40px; background: #fff; border: 1.5px solid #cbd5e1; border-radius: 8px; cursor: pointer;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05); transition: border-color .15s, box-shadow .15s;
}
.att-page .v-select .vs__dropdown-toggle:hover, .att-page .v-select.vs--open .vs__dropdown-toggle {
  border-color: #7367f0; box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.2);
}
.att-page .v-select.vs--disabled .vs__dropdown-toggle { background: #f1f5f9; border: 1px dashed #cbd5e1; box-shadow: none; cursor: not-allowed; }
.att-page .v-select.vs--disabled .vs__search { cursor: not-allowed; }
.att-page .v-select .vs__search,
.att-page .v-select .vs__search:focus { border: none !important; background: transparent !important; box-shadow: none !important; font-size: 14px; }
.att-page .v-select .vs__selected { font-size: 14px; }

/* Month navigator */
.att-month { display: flex; align-items: center; gap: 6px; }
.att-month__nav { width: 38px; height: 40px; border-radius: 8px; border: 1.5px solid #cbd5e1; background: #fff; color: #475569; cursor: pointer; flex-shrink: 0; font-size: 13px; transition: all .15s; }
.att-month__nav:hover { border-color: #7367f0; color: #7367f0; box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.2); }
.att-month__picker.mx-datepicker { width: 150px !important; min-width: 150px; }
.att-month__picker .mx-input { height: 40px; border-radius: 8px; padding: 0 30px 0 12px !important; font-weight: 600; cursor: pointer; }
.att-month__today { border: none; background: rgba(115, 103, 240, 0.1); color: #5e50ee; font-weight: 600; font-size: 13px; padding: 0 10px; height: 40px; border-radius: 8px; cursor: pointer; white-space: nowrap; }
.att-month__all { border: 1.5px solid #cbd5e1; background: #fff; color: #475569; font-weight: 600; font-size: 13px; padding: 0 12px; height: 40px; border-radius: 8px; cursor: pointer; white-space: nowrap; transition: all .15s; }
.att-month__all:hover { border-color: #7367f0; color: #7367f0; box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.2); }
.att-month__all.active { background: #7367f0; border-color: #7367f0; color: #fff; }
.att-month__today:hover { background: rgba(115, 103, 240, 0.18); }

/* Search */
.att-search { display: flex; align-items: center; gap: 8px; padding: 0 12px; height: 38px; width: 260px; background: #fff; border: 1.5px solid #cbd5e1; border-radius: 8px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05); cursor: text; transition: border-color .15s, box-shadow .15s; }
.att-search:hover, .att-search:focus-within { border-color: #7367f0; box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.2); }
.att-search i { color: #94a3b8; font-size: 14px; }
/* Specificity cao hơn rule global input[type="text"] trong _globalFontFix.scss */
.att-search.att-search input.att-search__input[type="text"],
.att-search.att-search input.att-search__input[type="text"]:not(:disabled):not([readonly]),
.att-search.att-search input.att-search__input[type="text"]:not(:disabled):not([readonly]):hover,
.att-search.att-search input.att-search__input[type="text"]:not(:disabled):not([readonly]):focus {
  flex: 1; min-width: 0; height: 100%; padding: 0 !important; margin: 0;
  border: none !important; outline: none !important; box-shadow: none !important;
  background: transparent !important; background-color: transparent !important; border-radius: 0 !important;
  font-size: 14px; color: #334155 !important;
}

/* ---------- Empty ---------- */
.att-empty { text-align: center; padding: 70px 20px; }
.att-empty__icon { width: 84px; height: 84px; margin: 0 auto 16px; border-radius: 50%; background: rgba(115, 103, 240, 0.1); color: #7367f0; display: flex; align-items: center; justify-content: center; font-size: 36px; }
.att-empty__title { font-size: 18px; font-weight: 700; color: #1e293b; margin-bottom: 6px; }
.att-empty__desc { font-size: 14px; color: #64748b; }

/* ---------- Hero ---------- */
.att-hero { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; }
.att-hero__avatar { width: 58px; height: 58px; border-radius: 14px; background: linear-gradient(135deg, #7367f0, #9e95f5); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 26px; flex-shrink: 0; }
.att-hero__info { flex: 1; min-width: 260px; }
.att-hero__name { font-size: 20px; font-weight: 700; color: #1e293b; margin-bottom: 6px; }
.att-hero__meta { display: flex; flex-wrap: wrap; gap: 6px 18px; font-size: 14px; color: #475569; margin-top: 4px; }
.att-hero__meta i { color: #7367f0; margin-right: 6px; }
.att-kpis { display: flex; gap: 10px; flex-wrap: wrap; }
.att-kpi { min-width: 118px; background: #f8fafc; border: 1px solid #eef2f7; border-radius: 10px; padding: 10px 14px; }
.att-kpi__label { font-size: 13px; color: #64748b; font-weight: 600; white-space: nowrap; }
.att-kpi__value { font-size: 24px; font-weight: 800; color: #1e293b; line-height: 1.25; }
.att-kpi__value small { font-size: 15px; color: #94a3b8; font-weight: 600; }
.att-kpi.warn { background: #fff7ed; border-color: #fed7aa; }
.att-kpi.warn .att-kpi__value { color: #ea580c; }
.att-kpi.ok .att-kpi__value { color: #1f9d57; }

/* ---------- Toolbar ---------- */
.att-toolbar { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 14px; }
.att-toolbar__title { font-size: 16px; font-weight: 700; color: #1e293b; display: flex; align-items: center; flex-wrap: wrap; gap: 4px; }
.att-toolbar__right { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
.att-legend { display: flex; gap: 12px; flex-wrap: wrap; font-size: 13px; color: #475569; }
.att-legend span { display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
.att-legend i { width: 12px; height: 12px; border-radius: 3px; display: inline-block; border: 1.5px solid; }
.att-legend .st-0 i { background: #fff; border-color: #cbd5e1; }
.att-legend .st-1 i { background: #dcfce7; border-color: #22c55e; }
.att-legend .st-2 i { background: #fee2e2; border-color: #ef4444; }
.att-legend .st-4 i { background: #fef3c7; border-color: #f59e0b; }
.att-legend .st-3 i { background: #e0f2fe; border-color: #0ea5e9; }

/* ---------- Pills / badges ---------- */
.att-pill, .att-badge { display: inline-flex !important; align-items: center; white-space: nowrap !important; font-size: 13px; font-weight: 600; border-radius: 99px; line-height: 1; }
.att-pill { padding: 4px 10px; background: #f1f5f9; color: #475569; margin-left: 6px; }
.att-pill.warning { background: rgba(255, 159, 67, 0.16); color: #d97706; }
.att-badge { padding: 5px 10px; }
.att-badge.success { background: rgba(40, 199, 111, 0.14); color: #1f9d57; }
.att-badge.danger { background: rgba(234, 84, 85, 0.12); color: #d63b3c; }
.att-badge.warning { background: rgba(255, 159, 67, 0.16); color: #d97706; }
.att-badge.primary { background: rgba(115, 103, 240, 0.12); color: #5e50ee; }

/* ---------- Attendance grid ---------- */
.att-grid-wrap { overflow: auto; max-height: calc(100vh - 220px); border: 1px solid #e2e8f0; border-radius: 10px; }
.att-grid { border-collapse: separate; border-spacing: 0; width: 100%; font-size: 14px; }
.att-grid th, .att-grid td { border-right: 1px solid #eef2f7; border-bottom: 1px solid #eef2f7; padding: 10px; background: #fff; white-space: nowrap; }
.att-grid thead th { position: sticky; top: 0; z-index: 2; background: #f8fafc; color: #475569; font-weight: 700; font-size: 13px; text-align: center; vertical-align: top; border-bottom: 1px solid #e2e8f0; }
.att-grid .sticky { position: sticky; z-index: 1; }
.att-grid thead .sticky { z-index: 3; vertical-align: middle; }
.att-grid .c-stt { left: 0; width: 56px; min-width: 56px; text-align: center; color: #64748b; }
.att-grid .c-name { left: 56px; min-width: 220px; text-align: left; box-shadow: 4px 0 6px -4px rgba(15, 23, 42, 0.12); }
.att-grid .c-parent { min-width: 190px; text-align: left; vertical-align: middle; }
.att-phone { display: inline-flex; align-items: center; gap: 5px; text-decoration: none; }
.att-phone i { font-size: 13px; color: #7367f0; }
.att-grid .c-session { min-width: 168px; text-align: center; vertical-align: top; }
.att-grid .c-sum { min-width: 84px; text-align: center; vertical-align: middle; }
.att-grid tbody tr:hover td { background: #fafaff; }
.att-grid thead th.today { background: rgba(115, 103, 240, 0.12); color: #5e50ee; box-shadow: inset 0 3px 0 #7367f0; }
.att-grid thead th.future { color: #94a3b8; }
.att-grid tbody td.today { background: rgba(115, 103, 240, 0.04); }
.att-sess__code { font-size: 13px; font-weight: 700; }
.att-sess__date { font-size: 13px; font-weight: 500; margin-top: 2px; }
.att-sess__count { font-size: 13px; font-weight: 600; margin-top: 4px; }
.att-sess__count .ok { color: #1f9d57; }
.att-sess__count .absent { color: #dc2626; margin-left: 2px; }
.att-absent-text { font-size: 13px; color: #dc2626; font-weight: 600; }
.att-kpi.danger { background: #fef2f2; border-color: #fecaca; }
.att-kpi.danger .att-kpi__value { color: #dc2626; }
.att-sess__bulk { margin-top: 6px; border: 1.5px solid #28c76f; background: #fff; color: #1f9d57; border-radius: 6px; font-size: 13px; font-weight: 600; padding: 4px 8px; cursor: pointer; white-space: nowrap; transition: all .15s; }
.att-sess__bulk:hover { background: #28c76f; color: #fff; }
.att-table-empty { text-align: center; color: #94a3b8; padding: 36px 12px !important; font-size: 14px; }
.att-table-empty i { margin-right: 6px; }

.att-student { display: flex; align-items: center; gap: 10px; }
.att-student__avatar { width: 34px; height: 34px; border-radius: 50%; background: rgba(115, 103, 240, 0.12); color: #7367f0; font-weight: 700; font-size: 14px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.att-strong { font-weight: 600; color: #1e293b; }
.att-sub { font-size: 13px; color: #64748b; }
.att-na { color: #cbd5e1; }

.att-cell { position: relative; display: flex; align-items: center; justify-content: center; }
.att-cell__flag { position: absolute; right: -6px; top: -8px; width: 18px; height: 18px; border-radius: 50%; background: #fff; color: #7367f0; font-size: 13px; display: flex; align-items: center; justify-content: center; }
.att-cell__flag.ok { background: #22c55e; color: #fff; font-size: 13px; }

/* Status select – màu theo trạng thái (override select global) */
.att-page select.att-status,
.att-page select.att-status:not(:disabled):not([readonly]) {
  width: 148px; height: 34px; padding: 0 8px !important; border-radius: 8px; font-size: 13.5px !important; font-weight: 600;
  cursor: pointer !important; transition: all .15s;
}
.att-page select.att-status.st-0:not(:disabled) { background-color: #fff !important; border: 1.5px solid #cbd5e1 !important; color: #475569 !important; }
.att-page select.att-status.st-1:not(:disabled) { background-color: #dcfce7 !important; border: 1.5px solid #22c55e !important; color: #15803d !important; }
.att-page select.att-status.st-2:not(:disabled) { background-color: #fee2e2 !important; border: 1.5px solid #ef4444 !important; color: #b91c1c !important; }
.att-page select.att-status.st-3:not(:disabled) { background-color: #e0f2fe !important; border: 1.5px solid #0ea5e9 !important; color: #0369a1 !important; }
.att-page select.att-status.st-4:not(:disabled) { background-color: #fef3c7 !important; border: 1.5px solid #f59e0b !important; color: #b45309 !important; }
.att-page select.att-status:not(:disabled):hover,
.att-page select.att-status:not(:disabled):focus { border-color: #7367f0 !important; box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.2) !important; }
.att-page select.att-status:disabled { cursor: not-allowed !important; opacity: 1; font-weight: 600; }
.att-page select.att-status:disabled { background-color: #f1f5f9 !important; border: 1px dashed #cbd5e1 !important; color: #94a3b8 !important; }




/* ---------- Chips nhóm sản phẩm (giống màn Nhận xét) ---------- */
.att-chips { display: flex; gap: 10px; flex-wrap: wrap; }
.att-chip { display: inline-flex; align-items: center; gap: 8px; white-space: nowrap; border: 1.5px solid #e2e8f0; background: #fff; color: #475569; font-size: 14px; font-weight: 600; padding: 8px 14px; border-radius: 99px; cursor: pointer; transition: all .15s; }
.att-chip:hover { border-color: #7367f0; box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.2); }
.att-chip__n { background: #f1f5f9; color: #334155; border-radius: 99px; padding: 0 8px; font-size: 13px; min-width: 24px; text-align: center; }
.att-chip.active { background: #7367f0; border-color: #7367f0; color: #fff; }
.att-chip.active .att-chip__n { background: rgba(255, 255, 255, 0.25); color: #fff; }
.att-check { display: inline-flex; align-items: center; gap: 8px; font-size: 14px; color: #475569; cursor: pointer; white-space: nowrap; }
.att-check input { width: 16px; height: 16px; cursor: pointer; }
.att-opt { padding: 2px 0; white-space: normal; }

/* ---------- Thẻ lớp ---------- */
.att-classes { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 14px; }
.att-class { border: 1.5px solid #e2e8f0; border-left: 4px solid #22c55e; border-radius: 10px; padding: 14px 16px; cursor: pointer; background: #fff; transition: all .15s; display: flex; flex-direction: column; gap: 8px; }
.att-class.warn { border-left-color: #f59e0b; }
.att-class:hover { border-color: #7367f0; box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.15); }
.att-class__top { display: flex; gap: 8px; flex-wrap: wrap; }
.att-class__name { font-size: 16px; font-weight: 700; color: #1e293b; }
.att-class__meta { display: flex; flex-wrap: wrap; gap: 4px 14px; font-size: 14px; color: #475569; }
.att-class__meta i { color: #7367f0; margin-right: 6px; }
.att-class__foot { display: flex; justify-content: space-between; align-items: center; color: #7367f0; }
.att-back { width: 40px; height: 40px; border-radius: 8px; border: 1.5px solid #cbd5e1; background: #fff; color: #475569; cursor: pointer; font-size: 14px; flex-shrink: 0; transition: all .15s; }
.att-back:hover { border-color: #7367f0; color: #7367f0; box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.2); }

/* ---------- Bảo lưu + link phiếu nhận xét ---------- */
.att-sess__count .reserve { color: #b45309; margin-left: 2px; }
.att-reserve-text { font-size: 13px; color: #b45309; font-weight: 600; }
.att-kpi.reserve { background: #fffbeb; border-color: #fde68a; }
.att-kpi.reserve .att-kpi__value { color: #b45309; }
.att-sess__report { display: inline-flex; align-items: center; gap: 5px; margin-top: 6px; font-size: 13px; font-weight: 600; padding: 3px 8px; border-radius: 6px; white-space: nowrap; text-decoration: none; border: 1.5px solid #cbd5e1; color: #475569; background: #fff; }
.att-sess__report:hover { border-color: #7367f0; color: #5e50ee; }
.att-sess__report.rp-none { border-color: #fecaca; color: #b91c1c; }
.att-sess__report.rp-draft { border-color: #fed7aa; color: #c2410c; }
.att-sess__report.rp-done { border-color: #bbf7d0; color: #15803d; }
.att-sess__report.rp-sent { border-color: #c7d2fe; color: #4338ca; }
.nowrap { white-space: nowrap !important; }

/* ---------- Lịch tuần (dùng chung style màn Nhận xét) ---------- */
.att-filter__fields { display: flex; gap: 12px; flex: 1; flex-wrap: wrap; justify-content: flex-end; }
.att-filter__fields .att-field { width: 220px; margin-bottom: 0; }
.att-filter__fields .att-field.grow { flex: 1; min-width: 240px; max-width: 360px; width: auto; }
.lr-week { display: flex; align-items: center; gap: 8px; }
.lr-week__label { min-width: 170px; text-align: center; }
.lr-week__range { font-size: 17px; font-weight: 700; color: #1e293b; white-space: nowrap; }
.lr-week__sub { font-size: 13px; color: #64748b; }
.lr-nav { width: 40px; height: 40px; border-radius: 8px; border: 1.5px solid #cbd5e1; background: #fff; color: #475569; cursor: pointer; font-size: 14px; transition: all .15s; }
.lr-nav:hover { border-color: #7367f0; color: #7367f0; box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.2); }
.lr-today { border: none; background: rgba(115, 103, 240, 0.1); color: #5e50ee; font-weight: 600; font-size: 13px; padding: 0 12px; height: 40px; border-radius: 8px; cursor: pointer; white-space: nowrap; }
.att-bar { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.att-chip.todo:not(.active) .att-chip__n { background: #ffedd5; color: #c2410c; }
.att-chip.reserve:not(.active) .att-chip__n { background: #fef3c7; color: #b45309; }
.ws-stat.att-bl { color: #b45309; }
.att-monthbar { padding: 12px 20px; }
@media (max-width: 600px) { .att-filter__fields { justify-content: stretch; } .att-filter__fields .att-field, .att-filter__fields .att-field.grow { width: 100%; max-width: none; } }

/* ---------- Popup điểm danh ---------- */
.att-modal { position: fixed; inset: 0; z-index: 52000; background: rgba(15, 23, 42, 0.45); display: flex; align-items: flex-start; justify-content: center; padding: 40px 16px; overflow: auto; }
.att-modal__box { background: #fff; border-radius: 12px; width: 100%; max-width: 920px; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25); display: flex; flex-direction: column; max-height: calc(100vh - 80px); }
.att-modal__head { display: flex; justify-content: space-between; gap: 12px; padding: 18px 20px 12px; border-bottom: 1px solid #eef2f7; }
.att-modal__title { font-size: 18px; font-weight: 700; color: #1e293b; }
.att-modal__close { width: 38px; height: 38px; border-radius: 8px; border: 1.5px solid #cbd5e1; background: #fff; color: #475569; cursor: pointer; font-size: 15px; flex-shrink: 0; }
.att-modal__close:hover { border-color: #ef4444; color: #ef4444; }
.att-modal__tools { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; padding: 12px 20px; }
.att-modal__stats { display: flex; gap: 8px; flex-wrap: wrap; }
.att-modal__stats .att-badge:not(.success):not(.danger):not(.warning) { background: #f1f5f9; color: #475569; }
.att-modal__actions { display: flex; gap: 8px; flex-wrap: wrap; }
.att-btn { display: inline-flex; align-items: center; gap: 6px; height: 36px; padding: 0 12px; border-radius: 8px; border: 1.5px solid #cbd5e1; background: #fff; color: #475569; font-size: 13px; font-weight: 600; cursor: pointer; white-space: nowrap; text-decoration: none; transition: all .15s; }
.att-btn:hover { border-color: #7367f0; color: #5e50ee; box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.15); }
.att-btn.success { border-color: #28c76f; color: #1f9d57; }
.att-btn.success:hover { background: #28c76f; color: #fff; }
.att-btn.rp-none { border-color: #fecaca; color: #b91c1c; }
.att-btn.rp-draft { border-color: #fed7aa; color: #c2410c; }
.att-btn.rp-done { border-color: #bbf7d0; color: #15803d; }
.att-btn.rp-sent { border-color: #c7d2fe; color: #4338ca; }
.att-modal__note { margin: 0 20px 10px; padding: 8px 12px; border-radius: 8px; background: #f1f5f9; color: #475569; font-size: 14px; }
.att-modal__body { overflow: auto; padding: 0 20px 18px; }
.att-mrow { display: flex; align-items: center; gap: 14px; padding: 10px 0; border-bottom: 1px solid #eef2f7; flex-wrap: wrap; }
.att-mrow.hl { background: #fffbeb; border-radius: 8px; padding-left: 8px; padding-right: 8px; }
.att-mrow .att-student { flex: 1; min-width: 200px; }
.att-mrow__parent { width: 190px; }
.att-seg { position: relative; display: inline-flex; border: 1.5px solid #cbd5e1; border-radius: 8px; overflow: visible; }
.att-seg__btn { border: none; border-right: 1px solid #e2e8f0; background: #fff; color: #475569; font-size: 13px; font-weight: 600; padding: 0 12px; height: 34px; cursor: pointer; white-space: nowrap; display: inline-flex; align-items: center; gap: 5px; }
.att-seg__btn:first-child { border-radius: 7px 0 0 7px; }
.att-seg__btn:last-of-type { border-right: none; border-radius: 0 7px 7px 0; }
.att-seg__btn:not(:disabled):hover { background: #f5f3ff; color: #5e50ee; }
.att-seg__btn:disabled { cursor: not-allowed; background: #f1f5f9; color: #94a3b8; }
.att-seg__btn.active.v1 { background: #dcfce7; color: #15803d; }
.att-seg__btn.active.v2 { background: #fee2e2; color: #b91c1c; }
.att-seg__btn.active.v4 { background: #fef3c7; color: #b45309; }
.att-seg__btn.active.v3 { background: #e0f2fe; color: #0369a1; }
.att-badge.info { background: #e0f2fe; color: #0369a1; }
.att-mk-date { margin-top: 4px; font-size: 13px; font-weight: 600; color: #0369a1; white-space: nowrap; }
.att-mk-date i { margin-right: 4px; }
.att-mrow .att-mk-date { width: 100%; text-align: right; margin-top: 0; }
.att-mk-text { font-size: 13px; color: #0369a1; font-weight: 600; }
.att-modal--top { z-index: 52100; align-items: center; }
.att-mk-box { max-width: 460px; }
.att-mk-body { padding: 16px 20px; }
.att-mk-label { display: block; font-size: 14px; font-weight: 600; color: #334155; margin-bottom: 6px; }
.att-mk-input { width: 100%; height: 38px; padding: 0 12px; background: #fff; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 14px; color: #1e293b; outline: none; }
.att-mk-input:focus { border: 2px solid #7367f0; box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.15); }
.att-mk-foot { display: flex; justify-content: flex-end; gap: 8px; padding: 12px 20px 18px; border-top: 1px solid #eef2f7; }
.att-btn.primary { background: #7367f0; border-color: #7367f0; color: #fff; }
.att-btn.primary:hover { background: #5e50ee; color: #fff; }
.att-btn:disabled { cursor: not-allowed; background: #f1f5f9; border: 1px dashed #cbd5e1; color: #94a3b8; box-shadow: none; }
.att-seg__btn.active.v0 { background: #f1f5f9; color: #334155; }
.att-modal__makeup { margin-top: 12px; padding: 10px 12px; background: #f8fafc; border-radius: 8px; }
</style>
