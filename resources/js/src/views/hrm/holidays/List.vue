<template>
  <div id="page-hrm-holidays">
    <!-- Header -->
    <div class="hrm-page-header">
      <div>
        <h3><feather-icon icon="CalendarIcon" class="mr-2 text-primary" /> Ngày nghỉ lễ nhân sự</h3>
        <p>Chỉ áp dụng cho chấm công. Lịch nghỉ của lớp học khai báo ở Cài đặt → Ngày nghỉ lễ</p>
      </div>
      <div class="hrm-page-actions">
        <vs-button color="dark" type="border" @click="fetchData"><i class="fa-solid fa-rotate-right mr-1"></i> Tải lại</vs-button>
        <vs-button color="primary" @click="openPopup()"><i class="fa-solid fa-plus mr-1"></i> Thêm ngày nghỉ</vs-button>
      </div>
    </div>

    <vx-card no-shadow>
      <vs-table :data="holidays" pagination :max-items="20" noDataText="">
        <template slot="thead">
          <vs-th style="width: 60px;">STT</vs-th>
          <vs-th>Tên</vs-th>
          <vs-th>Thời gian</vs-th>
          <vs-th>Hình thức</vs-th>
          <vs-th>Áp dụng</vs-th>
          <vs-th>Trạng thái</vs-th>
          <vs-th style="width: 120px;">Thao tác</vs-th>
        </template>
        <template slot-scope="{data}">
          <vs-tr :key="tr.id" v-for="(tr, indextr) in data">
            <vs-td class="text-gray-500">{{ indextr + 1 }}</vs-td>
            <vs-td>
              <span class="font-semibold text-gray-800">{{ tr.name }}</span>
              <div v-if="tr.note" class="text-xs text-gray-500">{{ tr.note }}</div>
            </vs-td>
            <vs-td>{{ formatRange(tr) }}</vs-td>
            <vs-td>
              <span class="hrm-badge" :class="tr.type === 'off' ? 'bg-red-100 text-red-700' : 'bg-purple-100 text-purple-700'">
                {{ tr.type === 'off' ? 'Nghỉ lễ' : 'Làm online' }}
              </span>
            </vs-td>
            <vs-td>{{ formatEmployeeTypes(tr.employee_types) }}</vs-td>
            <vs-td>
              <span class="hrm-badge" :class="tr.status == 1 ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600'">
                {{ tr.status == 1 ? 'Đang áp dụng' : 'Tạm dừng' }}
              </span>
            </vs-td>
            <vs-td class="list-action">
              <div class="flex">
                <vs-button size="small" color="success" type="border" class="mr-2" title="Chỉnh sửa" @click="openPopup(tr)"><i class="fa-solid fa-pen-to-square"></i></vs-button>
                <vs-button size="small" color="danger" type="border" title="Xóa" @click="confirmDelete(tr)"><i class="fa-solid fa-trash"></i></vs-button>
              </div>
            </vs-td>
          </vs-tr>
        </template>
      </vs-table>

      <div v-if="!holidays.length" class="hrm-empty">
        <i class="fa-regular fa-folder-open"></i>
        <div class="hrm-empty-title">Chưa khai báo ngày nghỉ lễ nào</div>
      </div>
    </vx-card>

    <!-- Popup thêm / sửa -->
    <vs-popup class="hrm-popup" :title="form.id ? 'Cập nhật ngày nghỉ lễ' : 'Thêm ngày nghỉ lễ'" :active.sync="popupActive">
      <div class="mb-4">
        <label class="hrm-form-label">Tên <span class="text-danger">*</span></label>
        <input v-model.trim="form.name" type="text" maxlength="255" class="vs-inputx vs-input--input normal hrm-input" placeholder="VD: Tết Nguyên đán 2027">
      </div>
      <div class="vx-row mb-4">
        <div class="vx-col w-1/2">
          <label class="hrm-form-label">Từ ngày <span class="text-danger">*</span></label>
          <input v-model="form.start_date" type="date" class="vs-inputx vs-input--input normal hrm-input">
        </div>
        <div class="vx-col w-1/2">
          <label class="hrm-form-label">Đến hết ngày <span class="text-danger">*</span></label>
          <input v-model="form.end_date" type="date" :min="form.start_date" class="vs-inputx vs-input--input normal hrm-input">
        </div>
      </div>
      <div class="mb-4">
        <label class="hrm-form-label">Hình thức <span class="text-danger">*</span></label>
        <select v-model="form.type" class="vs-inputx vs-input--input normal hrm-input">
          <option value="off">Nghỉ lễ (trừ khỏi công chuẩn)</option>
          <option value="online">Làm online (vẫn điểm danh, vẫn tính công chuẩn)</option>
        </select>
      </div>
      <div class="mb-4">
        <label class="hrm-form-label">Áp dụng cho <span class="text-danger">*</span></label>
        <div class="flex">
          <vs-checkbox v-model="form.employee_types" vs-value="fulltime" class="mr-4">Full-time</vs-checkbox>
          <vs-checkbox v-model="form.employee_types" vs-value="ctv">CTV / Giáo viên</vs-checkbox>
        </div>
      </div>
      <div class="mb-4">
        <label class="hrm-form-label">Ghi chú</label>
        <input v-model.trim="form.note" type="text" maxlength="255" class="vs-inputx vs-input--input normal hrm-input">
      </div>
      <vs-checkbox v-model="form.status">Đang áp dụng</vs-checkbox>
      <div class="hrm-popup-footer">
        <vs-button color="dark" type="border" @click="popupActive = false"><i class="fa-solid fa-xmark mr-1"></i> Hủy</vs-button>
        <vs-button color="primary" :disabled="saving" @click="saveData"><i class="fa-solid fa-floppy-disk mr-1"></i> {{ form.id ? 'Lưu thay đổi' : 'Tạo mới' }}</vs-button>
      </div>
    </vs-popup>
  </div>
</template>

<script>
import axios from '../../../http/axios.js';

const TYPE_LABELS = { fulltime: 'Full-time', ctv: 'CTV / Giáo viên' };
const emptyForm = () => ({
  id: null, name: '', start_date: '', end_date: '', type: 'off', employee_types: ['fulltime', 'ctv'], note: '', status: true
});

export default {
  data() {
    return {
      holidays: [],
      popupActive: false,
      saving: false,
      form: emptyForm()
    };
  },
  created() {
    this.fetchData();
  },
  methods: {
    fetchData() {
      this.$vs.loading();
      axios.p('/api/hrm/holidays/list')
        .then(res => { this.holidays = res.data || []; })
        .catch(() => this.notify('Lỗi', 'Không thể tải danh sách ngày nghỉ lễ', 'danger'))
        .finally(() => this.$vs.loading.close());
    },
    openPopup(item = null) {
      this.form = item
        ? { ...item, employee_types: (item.employee_types || '').split(',').filter(Boolean), status: item.status == 1 }
        : emptyForm();
      this.popupActive = true;
    },
    saveData() {
      const f = this.form;
      if (!f.name || !f.start_date || !f.end_date) return this.notify('Thiếu thông tin', 'Vui lòng nhập tên và thời gian', 'warning');
      if (f.end_date < f.start_date) return this.notify('Chưa hợp lệ', 'Ngày kết thúc phải sau hoặc bằng ngày bắt đầu', 'warning');
      if (!f.employee_types.length) return this.notify('Thiếu thông tin', 'Vui lòng chọn loại nhân sự áp dụng', 'warning');

      const url = f.id ? `/api/hrm/holidays/update/${f.id}` : '/api/hrm/holidays/add';
      this.saving = true;
      this.submit(url, { ...f, status: f.status ? 1 : 0 }, () => { this.popupActive = false; })
        .finally(() => { this.saving = false; });
    },
    confirmDelete(item) {
      this.$vs.dialog({
        type: 'confirm',
        color: 'danger',
        title: 'Xóa ngày nghỉ lễ',
        text: `Xóa "${item.name}"? Công chuẩn các tháng liên quan sẽ được tính lại.`,
        acceptText: 'Xóa',
        cancelText: 'Hủy',
        accept: () => this.submit(`/api/hrm/holidays/delete/${item.id}`, {})
      });
    },
    submit(url, payload, onSuccess = () => {}) {
      return axios.p(url, payload)
        .then(res => {
          if (res.data.status !== 1) return this.notify('Lỗi', res.data.message, 'danger');
          this.notify('Thành công', res.data.message, 'success');
          onSuccess();
          this.fetchData();
        })
        .catch(() => this.notify('Lỗi', 'Không thể lưu thay đổi', 'danger'));
    },
    formatRange(item) {
      const dmy = d => d.split('-').reverse().join('/');
      return item.start_date === item.end_date ? dmy(item.start_date) : `${dmy(item.start_date)} - ${dmy(item.end_date)}`;
    },
    formatEmployeeTypes(types) {
      return (types || '').split(',').map(t => TYPE_LABELS[t] || t).join(', ');
    },
    notify(title, text, color) {
      this.$vs.notify({ title, text, color });
    }
  }
};
</script>
