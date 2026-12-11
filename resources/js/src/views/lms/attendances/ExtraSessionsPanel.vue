<template>
  <div class="extra-panel">
    <div v-if="migrationReady === false" class="extra-alert-warn mb-4">
      <i class="fa-solid fa-triangle-exclamation mr-2"></i>
      Hệ thống chưa khởi tạo bảng <strong>lms_extra_sessions</strong> (chưa chạy migration).
    </div>

    <!-- KPI THỐNG KÊ -->
    <div class="extra-kpi-grid mb-4" :class="{ 'is-student': Boolean(fixedStudent) }">
      <div class="extra-kpi-card is-success">
        <div class="extra-kpi-card__label">Buổi bổ túc đã học</div>
        <div class="extra-kpi-card__value">{{ summary.attended | formatNumber }}</div>
        <div class="extra-kpi-card__sub">Miễn phí · không trừ buổi HĐ</div>
      </div>
      <div v-if="!fixedStudent" class="extra-kpi-card is-primary">
        <div class="extra-kpi-card__label">Số học sinh đã bổ túc</div>
        <div class="extra-kpi-card__value">{{ summary.unique_students | formatNumber }}</div>
        <div class="extra-kpi-card__sub">Tính theo lượt đi học</div>
      </div>
      <div class="extra-kpi-card is-warning">
        <div class="extra-kpi-card__label">Buổi nghỉ</div>
        <div class="extra-kpi-card__value">{{ summary.absent | formatNumber }}</div>
        <div class="extra-kpi-card__sub">Không tính vào số buổi đã học</div>
      </div>
      <div class="extra-kpi-card">
        <div class="extra-kpi-card__label">Tổng lượt ghi nhận</div>
        <div class="extra-kpi-card__value">{{ summary.total | formatNumber }}</div>
        <div class="extra-kpi-card__sub">Theo bộ lọc hiện tại</div>
      </div>
    </div>

    <!-- THANH CÔNG CỤ & BỘ LỌC -->
    <div class="extra-card mb-4">
      <div class="extra-toolbar">
        <div>
          <div class="extra-title">
            <i class="fa-solid fa-gift mr-1" style="color: #7367f0;"></i>
            {{ fixedStudent ? 'Lịch sử buổi bổ túc tặng (không tính phí)' : 'Điểm danh buổi bổ túc tặng (không tính phí)' }}
          </div>
          <div class="extra-sub">Ghi nhận trực tiếp theo học sinh — không cần xếp lớp, không trừ số buổi hợp đồng chính</div>
        </div>
        <button type="button" class="extra-btn extra-btn--primary" @click="openModal()">
          <i class="fa-solid fa-plus mr-1"></i> Điểm danh buổi bổ túc
        </button>
      </div>

      <div class="extra-filter-grid mt-4">
        <div v-if="!fixedStudent && branchOptions.length > 1" class="extra-field">
          <label>Cơ sở</label>
          <select v-model="filters.branch_id" class="extra-control" @change="onFilterChange">
            <option value="">Tất cả cơ sở</option>
            <option v-for="b in branchOptions" :key="b.id" :value="b.id">{{ b.name }}</option>
          </select>
        </div>
        <div class="extra-field">
          <label>Giáo viên</label>
          <select v-model="filters.teacher_id" class="extra-control" @change="onFilterChange">
            <option value="">Tất cả giáo viên</option>
            <option v-for="t in teacherOptions" :key="t.id" :value="t.id">
              {{ t.name }}<template v-if="t.hrm_id"> ({{ t.hrm_id }})</template>
            </option>
          </select>
        </div>
        <div class="extra-field">
          <label>Trạng thái</label>
          <select v-model="filters.attendance_status" class="extra-control" @change="onFilterChange">
            <option value="">Tất cả</option>
            <option value="1">Đi học</option>
            <option value="2">Nghỉ</option>
          </select>
        </div>
        <div class="extra-field">
          <label>Từ ngày</label>
          <datepicker
            v-model="filters.from_date"
            format="YYYY-MM-DD"
            value-type="format"
            placeholder="Từ ngày"
            class="extra-datepicker"
            @change="onFilterChange"
          />
        </div>
        <div class="extra-field">
          <label>Đến ngày</label>
          <datepicker
            v-model="filters.to_date"
            format="YYYY-MM-DD"
            value-type="format"
            placeholder="Đến ngày"
            class="extra-datepicker"
            @change="onFilterChange"
          />
        </div>
        <div v-if="!fixedStudent" class="extra-field">
          <label>Tìm kiếm</label>
          <div class="extra-kw-wrap">
            <input
              v-model.trim="filters.keyword"
              type="text"
              class="extra-control"
              placeholder="Tên / mã HS, SĐT, ghi chú..."
              @keyup.enter="onFilterChange"
            />
            <button type="button" class="extra-btn extra-btn--outline" @click="onFilterChange">
              <i class="fa-solid fa-magnifying-glass"></i>
            </button>
            <button type="button" class="extra-btn extra-btn--ghost" title="Xoá bộ lọc" @click="resetFilters">
              <i class="fa-solid fa-rotate-right"></i>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- BẢNG DỮ LIỆU -->
    <div class="extra-card">
      <div class="table-responsive">
        <table class="extra-table">
          <thead>
            <tr>
              <th style="width: 52px; text-align: center;">STT</th>
              <th style="min-width: 120px;">Ngày học</th>
              <th v-if="!fixedStudent" style="min-width: 210px;">Học sinh</th>
              <th v-if="!fixedStudent" style="min-width: 220px;">Cơ sở</th>
              <th style="min-width: 165px;">Giáo viên</th>
              <th style="min-width: 145px; text-align: center;">Điểm danh</th>
              <th v-if="!fixedStudent" style="min-width: 125px; text-align: center;">Tổng đã học</th>
              <th style="min-width: 220px;">Ghi chú</th>
              <th style="min-width: 160px;">Người ghi nhận</th>
              <th style="min-width: 110px; text-align: center;">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(item, idx) in list" :key="item.id">
              <td class="text-center">{{ (paging.cpage - 1) * paging.limit + idx + 1 }}</td>
              <td class="nowrap font-bold">{{ formatDate(item.session_date) }}</td>
              <td v-if="!fixedStudent">
                <router-link :to="`/lms/students/${item.student_id}/detail`" class="extra-link font-bold">
                  {{ item.student_name }}
                </router-link>
                <div class="extra-meta">
                  {{ item.lms_code }}<span v-if="item.parent_mobile"> · {{ item.parent_mobile }}</span>
                </div>
              </td>
              <td v-if="!fixedStudent" class="nowrap">{{ item.branch_name || '—' }}</td>
              <td class="nowrap">
                <span v-if="item.teacher_name">{{ item.teacher_name }}</span>
                <span v-else class="extra-meta">Chưa chọn GV</span>
              </td>
              <td class="text-center">
                <button
                  type="button"
                  class="badge-status-pill extra-toggle"
                  :class="Number(item.attendance_status) === 1 ? 'pill-ok' : 'pill-absent'"
                  title="Bấm để đổi nhanh trạng thái Đi học / Nghỉ"
                  @click="quickToggle(item)"
                >
                  <i :class="Number(item.attendance_status) === 1 ? 'fa-solid fa-check mr-1' : 'fa-solid fa-xmark mr-1'"></i>
                  {{ Number(item.attendance_status) === 1 ? 'Đi học' : 'Nghỉ' }}
                </button>
              </td>
              <td v-if="!fixedStudent" class="text-center">
                <span class="badge-status-pill pill-count">{{ item.student_total_attended || 0 }} buổi</span>
              </td>
              <td>
                <div class="extra-note">{{ item.note || '—' }}</div>
              </td>
              <td>
                <div class="extra-meta">{{ item.creator_name || '—' }}</div>
                <div class="extra-meta">{{ formatDateTime(item.created_at) }}</div>
              </td>
              <td class="text-center">
                <div class="extra-actions">
                  <button type="button" class="extra-btn extra-btn--sm extra-btn--outline" title="Sửa" @click="openModal(item)">
                    <i class="fa-regular fa-pen-to-square"></i>
                  </button>
                  <button type="button" class="extra-btn extra-btn--sm extra-btn--ghost" title="Xoá" @click="confirmDelete(item)">
                    <i class="fa-regular fa-trash-can"></i>
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="!loading && !list.length">
              <td :colspan="fixedStudent ? 7 : 10" class="extra-empty">
                <i class="fa-solid fa-gift"></i>
                <div>Chưa có buổi bổ túc nào được ghi nhận</div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- PHÂN TRANG -->
      <div v-if="paging.total > 0" class="extra-paging mt-4">
        <div class="extra-meta">Hiển thị {{ list.length }} / {{ paging.total }} buổi</div>
        <div class="extra-paging__btns">
          <button
            type="button"
            class="extra-btn extra-btn--sm extra-btn--outline"
            :disabled="paging.cpage <= 1"
            @click="changePage(paging.cpage - 1)"
          >
            Trước
          </button>
          <span class="extra-paging__info">Trang {{ paging.cpage }} / {{ paging.lpage || 1 }}</span>
          <button
            type="button"
            class="extra-btn extra-btn--sm extra-btn--outline"
            :disabled="paging.cpage >= (paging.lpage || 1)"
            @click="changePage(paging.cpage + 1)"
          >
            Sau
          </button>
        </div>
      </div>
    </div>

    <!-- MODAL GHI NHẬN / SỬA BUỔI BỔ TÚC -->
    <vs-popup :title="modal.form.id ? 'Cập nhật buổi bổ túc (tặng)' : 'Điểm danh buổi bổ túc (tặng)'" :active.sync="modal.active">
      <div class="extra-modal-body">
        <!-- Chọn học sinh -->
        <div class="extra-field mb-4">
          <label>Học sinh <span class="text-danger">(*)</span></label>
          <div v-if="fixedStudent || modal.form.id" class="extra-selected-chip">
            <span>
              <strong>{{ modal.studentLabel }}</strong>
              <span v-if="modal.studentAttendedCount !== null" class="extra-meta ml-1">
                · Đã học bổ túc: {{ modal.studentAttendedCount }} buổi
              </span>
            </span>
          </div>
          <template v-else>
            <div class="extra-search-box">
              <input
                v-model.trim="modal.studentQuery"
                type="text"
                class="extra-control"
                placeholder="Gõ tên, mã học sinh hoặc SĐT phụ huynh (tối thiểu 2 ký tự)..."
                @input="onStudentSearch"
              />
              <div v-if="modal.studentResults.length" class="extra-search-dropdown">
                <div
                  v-for="st in modal.studentResults"
                  :key="st.id"
                  class="extra-search-item"
                  @click="pickStudent(st)"
                >
                  <div class="font-bold">
                    {{ st.name }} <span class="extra-meta">({{ st.lms_code }})</span>
                    <span class="badge-status-pill pill-count ml-2">{{ st.total_extra_attended || 0 }} buổi</span>
                  </div>
                  <div class="extra-meta">{{ st.branch_name }}<span v-if="st.parent_mobile"> · {{ st.parent_mobile }}</span></div>
                </div>
              </div>
            </div>
            <div v-if="modal.form.student_id" class="extra-selected-chip mt-2">
              <span>
                <strong>{{ modal.studentLabel }}</strong>
                <span v-if="modal.studentAttendedCount !== null" class="extra-meta ml-1">
                  · Đã học bổ túc: {{ modal.studentAttendedCount }} buổi
                </span>
              </span>
              <button type="button" class="extra-chip-clear" @click="clearStudent">Đổi HS</button>
            </div>
          </template>
        </div>

        <!-- Ngày học & Giáo viên -->
        <div class="extra-modal-row mb-4">
          <div class="extra-field">
            <label>Ngày học <span class="text-danger">(*)</span></label>
            <datepicker
              v-model="modal.form.session_date"
              format="YYYY-MM-DD"
              value-type="format"
              :clearable="false"
              class="extra-datepicker"
            />
          </div>
          <div class="extra-field">
            <label>Giáo viên phụ trách</label>
            <select v-model="modal.form.teacher_id" class="extra-control">
              <option value="">-- Không chọn --</option>
              <option v-for="t in teacherOptions" :key="t.id" :value="t.id">
                {{ t.name }}<template v-if="t.hrm_id"> ({{ t.hrm_id }})</template>
              </option>
            </select>
          </div>
        </div>

        <!-- Trạng thái điểm danh -->
        <div class="extra-field mb-4">
          <label>Trạng thái điểm danh <span class="text-danger">(*)</span></label>
          <div class="extra-status-pick">
            <button
              type="button"
              class="extra-status-btn"
              :class="{ active: Number(modal.form.attendance_status) === 1, ok: true }"
              @click="modal.form.attendance_status = 1"
            >
              <i class="fa-solid fa-check mr-1"></i> Đi học
            </button>
            <button
              type="button"
              class="extra-status-btn"
              :class="{ active: Number(modal.form.attendance_status) === 2, absent: true }"
              @click="modal.form.attendance_status = 2"
            >
              <i class="fa-solid fa-xmark mr-1"></i> Nghỉ
            </button>
          </div>
        </div>

        <!-- Ghi chú -->
        <div class="extra-field mb-4">
          <label>Ghi chú buổi bổ túc</label>
          <textarea
            v-model.trim="modal.form.note"
            rows="3"
            maxlength="500"
            class="extra-control extra-textarea"
            placeholder="Nội dung kèm bài, nhận xét ngắn..."
          ></textarea>
        </div>

        <div class="extra-modal-footer">
          <button type="button" class="extra-btn extra-btn--outline mr-2" @click="modal.active = false">Huỷ</button>
          <button type="button" class="extra-btn extra-btn--primary" :disabled="modal.submitting" @click="submitSave">
            <i class="fa-solid fa-floppy-disk mr-1"></i> {{ modal.submitting ? 'Đang lưu...' : 'Lưu điểm danh' }}
          </button>
        </div>
      </div>
    </vs-popup>
  </div>
</template>

<script>
import datepicker from 'vue2-datepicker'
import moment from 'moment'
import axios from '../../../http/axios.js'

export default {
  name: 'ExtraSessionsPanel',
  components: {
    datepicker,
  },
  props: {
    fixedStudent: {
      type: Object,
      default: null,
    },
  },
  data() {
    return {
      loading: false,
      migrationReady: true,
      branchOptions: [],
      teacherOptions: [],
      list: [],
      summary: {
        total: 0,
        attended: 0,
        absent: 0,
        unique_students: 0,
      },
      paging: {
        cpage: 1,
        limit: 20,
        total: 0,
        lpage: 1,
      },
      filters: {
        branch_id: '',
        teacher_id: '',
        attendance_status: '',
        from_date: '',
        to_date: '',
        keyword: '',
      },
      searchTimer: null,
      modal: {
        active: false,
        submitting: false,
        studentQuery: '',
        studentResults: [],
        studentLabel: '',
        studentAttendedCount: null,
        form: {
          id: 0,
          student_id: 0,
          teacher_id: '',
          session_date: moment().format('YYYY-MM-DD'),
          attendance_status: 1,
          note: '',
        },
      },
    }
  },
  created() {
    this.loadBranches()
    this.loadTeachers()
    this.loadList()
  },
  watch: {
    'fixedStudent.id'(val) {
      if (val) {
        this.paging.cpage = 1
        this.loadList()
      }
    },
  },
  methods: {
    loadBranches() {
      if (this.fixedStudent) return
      axios.g('/api/system/branches-has-user').then(res => {
        this.branchOptions = Array.isArray(res.data) ? res.data : (res.data && res.data.data ? res.data.data : [])
      }).catch(() => {})
    },
    loadTeachers() {
      axios.g('/api/lms/attendances/extra/teachers').then(res => {
        this.teacherOptions = (res.data && res.data.data) ? res.data.data : []
      }).catch(() => {})
    },
    loadList() {
      this.loading = true
      const payload = {
        branch_id: this.filters.branch_id || 0,
        student_id: this.fixedStudent ? Number(this.fixedStudent.id || 0) : 0,
        teacher_id: this.filters.teacher_id || 0,
        attendance_status: this.filters.attendance_status,
        from_date: this.filters.from_date,
        to_date: this.filters.to_date,
        keyword: this.filters.keyword,
        pagination: {
          cpage: this.paging.cpage,
          limit: this.paging.limit,
        },
      }
      axios.p('/api/lms/attendances/extra/list', payload).then(res => {
        this.loading = false
        const body = res.data || {}
        if (body.status === 1 && body.data) {
          this.list = body.data.list || []
          this.paging = Object.assign({ cpage: 1, limit: 20, total: 0, lpage: 1 }, body.data.paging || {})
          this.summary = Object.assign(this.summary, body.data.summary || {})
          this.migrationReady = body.data.migration_ready !== false
        }
      }).catch(() => {
        this.loading = false
      })
    },
    onFilterChange() {
      this.paging.cpage = 1
      this.loadList()
    },
    resetFilters() {
      this.filters = { branch_id: '', teacher_id: '', attendance_status: '', from_date: '', to_date: '', keyword: '' }
      this.paging.cpage = 1
      this.loadList()
    },
    changePage(page) {
      if (page < 1 || page > (this.paging.lpage || 1)) return
      this.paging.cpage = page
      this.loadList()
    },
    openModal(item = null) {
      if (item) {
        this.modal = {
          active: true,
          submitting: false,
          studentQuery: '',
          studentResults: [],
          studentLabel: `${item.student_name} (${item.lms_code || ''})`,
          studentAttendedCount: item.student_total_attended != null ? Number(item.student_total_attended) : null,
          form: {
            id: item.id,
            student_id: item.student_id,
            teacher_id: item.teacher_id || '',
            session_date: item.session_date,
            attendance_status: Number(item.attendance_status) || 1,
            note: item.note || '',
          },
        }
      } else {
        const fs = this.fixedStudent
        this.modal = {
          active: true,
          submitting: false,
          studentQuery: '',
          studentResults: [],
          studentLabel: fs ? `${fs.name} (${fs.lms_code || ''})` : '',
          studentAttendedCount: fs ? Number(this.summary.attended || 0) : null,
          form: {
            id: 0,
            student_id: fs ? Number(fs.id) : 0,
            teacher_id: '',
            session_date: moment().format('YYYY-MM-DD'),
            attendance_status: 1,
            note: '',
          },
        }
      }
    },
    onStudentSearch() {
      clearTimeout(this.searchTimer)
      const kw = this.modal.studentQuery
      if (!kw || kw.length < 2) {
        this.modal.studentResults = []
        return
      }
      this.searchTimer = setTimeout(() => {
        axios.p('/api/lms/attendances/extra/search-students', { keyword: kw }).then(res => {
          this.modal.studentResults = (res.data && res.data.data) ? res.data.data : []
        }).catch(() => {
          this.modal.studentResults = []
        })
      }, 260)
    },
    pickStudent(st) {
      this.modal.studentResults = []
      this.modal.studentQuery = `${st.name} (${st.lms_code})`
      this.modal.studentLabel = `${st.name} (${st.lms_code})`
      this.modal.studentAttendedCount = Number(st.total_extra_attended || 0)
      this.modal.form.student_id = st.id
    },
    clearStudent() {
      this.modal.form.student_id = 0
      this.modal.studentQuery = ''
      this.modal.studentLabel = ''
      this.modal.studentAttendedCount = null
    },
    submitSave() {
      const f = this.modal.form
      if (!f.id && !f.student_id) {
        return this.notify('Thiếu thông tin', 'Vui lòng chọn học sinh', 'warning')
      }
      if (!f.session_date) {
        return this.notify('Thiếu thông tin', 'Vui lòng chọn ngày học', 'warning')
      }
      this.modal.submitting = true
      axios.p('/api/lms/attendances/extra/save', {
        id: f.id || 0,
        student_id: f.student_id,
        teacher_id: f.teacher_id || 0,
        session_date: f.session_date,
        attendance_status: f.attendance_status,
        note: f.note,
      }).then(res => {
        this.modal.submitting = false
        const body = res.data || {}
        if (body.status === 1) {
          this.modal.active = false
          this.notify('Thành công', body.message || 'Đã lưu', 'success')
          this.loadList()
        } else {
          this.notify('Lỗi', body.message || 'Không thể lưu', 'danger')
        }
      }).catch(err => {
        this.modal.submitting = false
        const msg = err.response && err.response.data && err.response.data.message ? err.response.data.message : 'Có lỗi xảy ra'
        this.notify('Lỗi', msg, 'danger')
      })
    },
    quickToggle(item) {
      const nextStatus = Number(item.attendance_status) === 1 ? 2 : 1
      axios.p('/api/lms/attendances/extra/save', {
        id: item.id,
        student_id: item.student_id,
        teacher_id: item.teacher_id || 0,
        session_date: item.session_date,
        attendance_status: nextStatus,
        note: item.note || '',
      }).then(res => {
        const body = res.data || {}
        if (body.status === 1) {
          this.notify('Đã cập nhật', nextStatus === 1 ? 'Đổi sang Đi học' : 'Đổi sang Nghỉ', 'success')
          this.loadList()
        } else {
          this.notify('Lỗi', body.message || 'Không thể cập nhật', 'danger')
        }
      }).catch(() => {
        this.notify('Lỗi', 'Có lỗi xảy ra', 'danger')
      })
    },
    confirmDelete(item) {
      this.$vs.dialog({
        type: 'confirm',
        color: 'danger',
        title: 'Xoá buổi bổ túc',
        text: `Xoá buổi bổ túc ngày ${this.formatDate(item.session_date)} của học sinh ${item.student_name}?`,
        acceptText: 'Xoá',
        cancelText: 'Huỷ',
        accept: () => {
          axios.p('/api/lms/attendances/extra/delete', { id: item.id }).then(res => {
            const body = res.data || {}
            if (body.status === 1) {
              this.notify('Thành công', body.message || 'Đã xoá', 'success')
              this.loadList()
            } else {
              this.notify('Lỗi', body.message || 'Không thể xoá', 'danger')
            }
          }).catch(() => {
            this.notify('Lỗi', 'Có lỗi xảy ra', 'danger')
          })
        },
      })
    },
    formatDate(val) {
      if (!val) return '—'
      return moment(val).format('DD/MM/YYYY')
    },
    formatDateTime(val) {
      if (!val) return '—'
      return moment(val).format('DD/MM/YYYY HH:mm')
    },
    notify(title, text, color) {
      this.$vs.notify({ title, text, color })
    },
  },
}
</script>

<style scoped>
.extra-panel {
  font-size: 14px;
  color: #1e293b;
}

.extra-alert-warn {
  background: #fef3c7;
  border: 1px solid #f59e0b;
  color: #92400e;
  padding: 12px 16px;
  border-radius: 8px;
  font-size: 14px;
}

.extra-kpi-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
}
.extra-kpi-grid.is-student {
  grid-template-columns: repeat(3, minmax(0, 1fr));
}
@media (max-width: 1024px) {
  .extra-kpi-grid,
  .extra-kpi-grid.is-student {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

.extra-kpi-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-left: 4px solid #64748b;
  border-radius: 10px;
  padding: 12px 15px;
  box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}
.extra-kpi-card.is-success { border-left-color: #10b981; }
.extra-kpi-card.is-primary { border-left-color: #7367f0; }
.extra-kpi-card.is-warning { border-left-color: #f59e0b; }

.extra-kpi-card__label {
  font-size: 13px;
  font-weight: 600;
  color: #64748b;
}
.extra-kpi-card__value {
  font-size: 20px;
  font-weight: 700;
  color: #0f172a;
  margin: 2px 0;
}
.extra-kpi-card__sub {
  font-size: 13px;
  color: #64748b;
}

.extra-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 16px;
  box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}

.extra-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}
.extra-title {
  font-size: 16px;
  font-weight: 700;
  color: #0f172a;
}
.extra-sub {
  font-size: 13px;
  color: #64748b;
  margin-top: 2px;
}

.extra-filter-grid {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 10px;
  align-items: end;
}
@media (max-width: 1200px) {
  .extra-filter-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}
@media (max-width: 768px) {
  .extra-filter-grid {
    grid-template-columns: 1fr;
  }
}

.extra-field > label {
  display: block;
  font-size: 13px;
  font-weight: 600;
  color: #475569;
  margin-bottom: 5px;
}

.extra-control {
  width: 100%;
  min-height: 38px;
  padding: 7px 11px;
  font-size: 14px;
  color: #0f172a;
  background: #ffffff;
  border: 1.5px solid #cbd5e1;
  border-radius: 6px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}
.extra-control:hover,
.extra-control:focus {
  outline: none;
  border-color: #7367f0;
  box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.18);
}
.extra-textarea {
  min-height: 76px;
  resize: vertical;
}

.extra-datepicker {
  width: 100%;
}
.extra-datepicker >>> .mx-input {
  height: 38px;
  font-size: 14px;
  background: #ffffff;
  border: 1.5px solid #cbd5e1;
  border-radius: 6px;
  color: #0f172a;
  cursor: pointer;
}

.extra-kw-wrap {
  display: flex;
  gap: 6px;
}

.extra-btn {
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
.extra-btn:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}
.extra-btn--sm {
  padding: 5px 10px;
  font-size: 13px;
}
.extra-btn--primary {
  background: #7367f0;
  color: #ffffff;
}
.extra-btn--primary:hover:not(:disabled) { background: #5e50ee; }
.extra-btn--outline {
  background: #ffffff;
  color: #334155;
  border-color: #cbd5e1;
}
.extra-btn--outline:hover:not(:disabled) {
  border-color: #7367f0;
  color: #7367f0;
}
.extra-btn--ghost {
  background: #f8fafc;
  color: #64748b;
  border-color: #e2e8f0;
}
.extra-btn--ghost:hover:not(:disabled) {
  background: #fee2e2;
  color: #dc2626;
  border-color: #fca5a5;
}

.table-responsive {
  overflow-x: auto;
}
.extra-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13.5px;
}
.extra-table th {
  background: #f8fafc;
  color: #334155;
  font-size: 13px;
  font-weight: 700;
  padding: 10px 12px;
  border-bottom: 1.5px solid #e2e8f0;
  white-space: nowrap;
  text-align: left;
}
.extra-table td {
  padding: 11px 12px;
  border-bottom: 1px solid #f1f5f9;
  vertical-align: middle;
}
.extra-table tr:hover td {
  background: #fafbff;
}

.nowrap {
  white-space: nowrap !important;
}
.extra-link {
  color: #4f46e5;
  text-decoration: none;
}
.extra-link:hover { text-decoration: underline; }
.extra-meta {
  font-size: 13px;
  color: #64748b;
}
.extra-note {
  font-size: 13.5px;
  color: #334155;
  white-space: pre-line;
  max-width: 280px;
}

.badge-status-pill {
  display: inline-flex !important;
  align-items: center;
  white-space: nowrap !important;
  padding: 4px 10px;
  border-radius: 999px;
  font-size: 13px;
  font-weight: 600;
  border: none;
}
.extra-toggle {
  cursor: pointer;
}
.pill-ok { background: #dcfce7; color: #15803d; }
.pill-absent { background: #fee2e2; color: #b91c1c; }
.pill-count { background: #ede9fe; color: #6d28d9; }

.extra-actions {
  display: inline-flex;
  gap: 6px;
}

.extra-empty {
  text-align: center;
  padding: 36px 16px !important;
  color: #94a3b8;
  font-size: 14px;
}
.extra-empty i {
  font-size: 28px;
  margin-bottom: 8px;
  display: block;
}

.extra-paging {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 10px;
}
.extra-paging__btns {
  display: flex;
  align-items: center;
  gap: 10px;
}
.extra-paging__info {
  font-size: 13.5px;
  font-weight: 600;
  color: #334155;
}

.extra-modal-body {
  font-size: 14px;
}
.extra-modal-row {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}
.extra-modal-footer {
  display: flex;
  justify-content: flex-end;
  padding-top: 8px;
  border-top: 1px solid #f1f5f9;
}

.extra-search-box {
  position: relative;
}
.extra-search-dropdown {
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
.extra-search-item {
  padding: 9px 12px;
  cursor: pointer;
  border-bottom: 1px solid #f1f5f9;
}
.extra-search-item:hover {
  background: #f5f3ff;
}
.extra-selected-chip {
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: #f5f3ff;
  border: 1px solid #ddd6fe;
  border-radius: 6px;
  padding: 8px 12px;
  font-size: 13.5px;
}
.extra-chip-clear {
  background: transparent;
  border: none;
  color: #dc2626;
  font-weight: 600;
  font-size: 13px;
  cursor: pointer;
}

.extra-status-pick {
  display: flex;
  gap: 10px;
}
.extra-status-btn {
  flex: 1;
  padding: 9px 14px;
  border-radius: 8px;
  border: 1.5px solid #cbd5e1;
  background: #ffffff;
  color: #334155;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s;
}
.extra-status-btn.ok.active {
  background: #dcfce7;
  border-color: #10b981;
  color: #15803d;
}
.extra-status-btn.absent.active {
  background: #fee2e2;
  border-color: #ef4444;
  color: #b91c1c;
}
</style>
