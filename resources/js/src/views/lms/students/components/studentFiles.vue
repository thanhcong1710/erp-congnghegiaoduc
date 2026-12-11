<template>
  <div class="student-detail-files" :class="{ 'mt-3': !contractId }">
    <!-- Compact Upload Form -->
    <div class="upload-bar-card mb-4">
      <div v-if="contractId" class="upload-hint mb-3">
        <i class="fa-solid fa-circle-info mr-1"></i>Văn bản ngoài ký kèm hợp đồng (phụ lục ký riêng, cam kết...). Tệp được lưu cả vào <strong>Hồ sơ lưu trữ</strong> của học sinh.
      </div>
      <div class="vx-row items-end">
        <div class="vx-col w-full mb-2 md:mb-0" :class="contractId ? 'md:w-1/3' : 'md:w-1/4'">
          <label class="upload-label">
            <i class="fa-solid fa-paperclip mr-1 text-primary"></i> Chọn tệp đính kèm <span class="text-danger">*</span>
          </label>
          <input ref="fileInput" class="upload-input-file" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.heic,.doc,.docx,.xls,.xlsx" @change="handleFileUpload" />
        </div>
        <div v-if="!contractId" class="vx-col md:w-1/4 w-full mb-2 md:mb-0">
          <label class="upload-label">
            <i class="fa-solid fa-file-contract mr-1 text-gray-400"></i> Gắn với hợp đồng
          </label>
          <select class="upload-input-text" v-model="upload.contract_id">
            <option value="">— Hồ sơ chung (không gắn HĐ) —</option>
            <option v-for="c in contracts" :key="c.contract_id" :value="c.contract_id">{{ c.code }}{{ c.product_name ? ' – ' + c.product_name : '' }}</option>
          </select>
        </div>
        <div class="vx-col w-full mb-2 md:mb-0" :class="contractId ? 'md:w-1/2' : 'md:w-1/3'">
          <label class="upload-label">
            <i class="fa-solid fa-note-sticky mr-1 text-gray-400"></i> {{ contractId ? 'Tên văn bản' : 'Ghi chú tệp' }} <span class="text-danger">*</span>
          </label>
          <input
            class="upload-input-text"
            type="text"
            :placeholder="contractId ? 'VD: Phụ lục ưu đãi ký riêng ngày 10/12' : 'Nhập ghi chú hoặc mô tả tệp...'"
            v-model="upload.note"
          />
        </div>
        <div class="vx-col md:w-1/6 w-full">
          <button class="btn-upload-submit" @click="uploadFile">
            <i class="fa-solid fa-cloud-arrow-up mr-1.5"></i> Tải lên
          </button>
        </div>
      </div>
    </div>

    <vs-alert :active.sync="alert.active" class="mb-3" :color="alert.color" closable icon-pack="feather" close-icon="icon-x">
      <div v-html="alert.body"></div>
    </vs-alert>

    <!-- Files Table with Grid Borders -->
    <div class="bordered-table-container">
      <table class="grid-border-table">
        <thead>
          <tr>
            <th class="text-center" style="width: 60px">STT</th>
            <th style="width: 340px">Tên tệp hồ sơ</th>
            <th>Ghi chú</th>
            <th v-if="!contractId" style="width: 150px">Hợp đồng</th>
            <th style="width: 170px">Người tải / Ngày</th>
            <th class="text-center" style="width: 120px">Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="!files || files.length === 0">
            <td :colspan="contractId ? 5 : 6" class="text-center py-6 text-gray-400 italic">
              <i class="fa-regular fa-folder-open text-2xl text-gray-300 block mb-2"></i>
              {{ contractId ? 'Hợp đồng chưa có văn bản đính kèm' : 'Chưa có tài liệu hồ sơ nào được lưu trữ' }}
            </td>
          </tr>
          <tr v-for="(item, index) in files" :key="item.id" class="grid-row-hover">
            <td class="text-center font-bold text-gray-500">{{ index + 1 }}</td>
            <td>
              <a :href="item.file_path" target="_blank" class="file-name-link">
                <i :class="fileIcon(item.file_name)" class="mr-2 text-base"></i>
                <span class="font-bold">{{ item.file_name }}</span>
              </a>
            </td>
            <td>
              <span class="text-gray-800">{{ item.note || '---' }}</span>
            </td>
            <td v-if="!contractId">
              <span v-if="item.contract_code" class="contract-tag"><i class="fa-solid fa-file-contract mr-1"></i>{{ item.contract_code }}</span>
              <span v-else class="text-gray-400">Hồ sơ chung</span>
            </td>
            <td>
              <div class="text-gray-800">{{ item.creator_name || '---' }}</div>
              <div class="text-gray-500 file-date">{{ fmtDate(item.created_at) }}</div>
            </td>
            <td class="text-center">
              <div class="flex items-center justify-center gap-2">
                <a :href="item.file_path" target="_blank" class="action-btn-file btn-view" title="Xem tệp">
                  <i class="fa-solid fa-eye"></i>
                </a>
                <button class="action-btn-file btn-delete" @click="confirmDelete(item)" title="Xóa tệp">
                  <i class="fa-solid fa-trash"></i>
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script>
  import axios from '../../../../http/axios.js'
  import moment from 'moment';

  export default {
    props: {
      student_info: {
        type: Object,
        default: () => {}
      },
      // Dùng ở trang hợp đồng: chỉ hiện / tải lên văn bản đính kèm của HĐ này
      contractId: {
        type: [Number, String],
        default: null
      },
    },
    data() {
      return {
        upload:{
          file:"",
          note:"",
          fileName:"",
          contract_id: ""
        },
        alert: {
          active: false,
          body: '',
          color:'',
        },
        files:[],
        contracts: []
      }
    },
    created() {
      this.getStudentFiles();
      if (!this.contractId) this.getContracts();
    },
    watch: {
      'student_info.id'() { this.getStudentFiles() },
    },
    methods: {
      fmtDate(v) {
        const m = moment(v)
        return v && m.isValid() ? m.format('DD/MM/YYYY HH:mm') : ''
      },
      fileIcon(name) {
        const ext = String(name || '').split('.').pop().toLowerCase()
        if (ext === 'pdf') return 'fa-solid fa-file-pdf text-rose-500'
        if (['doc', 'docx'].includes(ext)) return 'fa-solid fa-file-word text-blue-500'
        if (['xls', 'xlsx'].includes(ext)) return 'fa-solid fa-file-excel text-green-600'
        if (['jpg', 'jpeg', 'png', 'webp', 'heic'].includes(ext)) return 'fa-solid fa-file-image text-amber-500'
        return 'fa-solid fa-file text-gray-500'
      },
      getContracts() {
        if (!this.student_info || !this.student_info.id) return
        axios.p('/api/lms/students/contracts', { student_id: this.student_info.id })
          .then(res => { this.contracts = Array.isArray(res.data) ? res.data : [] })
          .catch(() => {})
      },
      handleFileUpload(e){
        const f = e.target.files[0]
        this.upload.file = f || "";
        this.upload.fileName = f ? f.name : "";
      },
      confirmDelete (item) {
        this.$vs.dialog({
          type: 'confirm',
          color: 'danger',
          title: 'Thông báo',
          text: `Bạn chắc chắn xóa file ${item.file_name}?`,
          accept: () => {
            this.deleteFile(item)
          }
        })
      },
      deleteFile(item){
        const data = {
          file_id: item.id
        }
        this.$vs.loading()
        axios.p('/api/lms/students/delete-file', data)
          .then((response) => {
            this.$vs.loading.close()
            this.getStudentFiles();
            this.$vs.notify({
              title: 'Thành Công',
              text: response.data.message,
              color: 'success',
              iconPack: 'feather',
              icon: 'icon-check'
            })
          })
          .catch((error) => {
            console.log(error);
            this.$vs.loading.close();
          })
      },
      getStudentFiles(){
        if (!this.student_info || !this.student_info.id) return
        const data = {
          student_id: this.student_info.id,
          contract_id: this.contractId || ''
        }
        axios.p('/api/lms/students/get-files', data)
          .then((response) => {
            this.files = Array.isArray(response.data) ? response.data : []
          })
          .catch((error) => {
            console.log(error);
          })
      },
      uploadFile(){
        let mess = "";
        let resp = true;
        if (this.upload.file == "") {
          mess += " - File không được để trống<br/>";
          resp = false;
        } else if (this.upload.file.size > 20 * 1024 * 1024) {
          mess += " - Tệp vượt quá 20MB<br/>";
          resp = false;
        }
        if (this.upload.note == "") {
          mess += " - " + (this.contractId ? "Tên văn bản" : "Ghi chú") + " không được để trống<br/>";
          resp = false;
        }
        if (!resp) {
          this.alert.color = 'danger'
          this.alert.body = mess;
          this.alert.active = true;
          return false;
        }
        this.alert.active = false
        let formData = new FormData();
        formData.append("file", this.upload.file);
        formData.append("note", this.upload.note);
        formData.append("student_id", this.student_info.id);
        const contractId = this.contractId || this.upload.contract_id
        if (contractId) formData.append("contract_id", contractId);
        this.$vs.loading()
        axios.p("/api/lms/students/upload-file", formData, {
          headers: {
            "Content-Type": "multipart/form-data"
          }
        })
        .then((response) => {
          this.$vs.loading.close()
          if (!response.data || response.data.status !== 1) {
            this.$vs.notify({ title: 'Lỗi', text: (response.data && response.data.message) || 'Tải lên thất bại', color: 'danger' })
            return
          }
          this.getStudentFiles();
          this.$vs.notify({
            title: 'Thành Công',
            text: response.data.message,
            color: 'success',
            iconPack: 'feather',
            icon: 'icon-check'
          })
          this.upload.file = ""
          this.upload.note = ""
          this.upload.fileName = ""
          this.upload.contract_id = ""
          if (this.$refs.fileInput) this.$refs.fileInput.value = ""
        })
        .catch((error) => {
          console.log(error);
          this.$vs.loading.close();
        })
      }
    }
  }
</script>

<style scoped>
.upload-bar-card {
  background: #f8fafc;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  padding: 14px 18px;
}

.upload-label {
  display: block;
  font-size: 13.5px;
  font-weight: 600;
  color: #475569;
  margin-bottom: 6px;
}

.upload-input-file {
  width: 100%;
  padding: 6px;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  font-size: 13.5px;
}

.upload-input-text {
  width: 100%;
  padding: 7px 12px;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  font-size: 14px;
  color: #1e293b;
  outline: none;
  transition: border-color 0.15s;
}

.upload-input-text:focus {
  border-color: #7367f0;
}

.btn-upload-submit {
  width: 100%;
  height: 38px;
  background: linear-gradient(135deg, #7367f0, #5e50ee);
  color: #ffffff;
  font-size: 14px;
  font-weight: 600;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s;
}

.btn-upload-submit:hover {
  background: linear-gradient(135deg, #5e50ee, #4839eb);
  box-shadow: 0 2px 6px rgba(115, 103, 240, 0.4);
}

.bordered-table-container {
  width: 100%;
  overflow-x: auto;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  background: #ffffff;
}

.grid-border-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 14px;
}

.grid-border-table thead th {
  background: #f1f5f9;
  color: #1e293b;
  font-weight: 700;
  font-size: 13.5px;
  text-transform: uppercase;
  letter-spacing: 0.3px;
  padding: 11px 14px;
  border: 1px solid #cbd5e1;
  white-space: nowrap;
}

.grid-border-table tbody td {
  padding: 12px 14px;
  border: 1px solid #cbd5e1;
  vertical-align: middle;
  font-size: 14px;
  color: #334155;
}

.grid-row-hover:hover td {
  background-color: #f8fafc;
}

.file-name-link {
  display: inline-flex;
  align-items: center;
  color: #7367f0;
  font-size: 14px;
  text-decoration: none;
}

.file-name-link:hover {
  text-decoration: underline;
}

.action-btn-file {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  border-radius: 6px;
  font-size: 14px;
  border: none;
  cursor: pointer;
  transition: all 0.15s;
}

.btn-view {
  background: #eff6ff;
  color: #2563eb;
  border: 1px solid #bfdbfe;
}

.btn-view:hover {
  background: #dbeafe;
}

.btn-delete {
  background: #fef2f2;
  color: #dc2626;
  border: 1px solid #fecaca;
}

.btn-delete:hover {
  background: #fee2e2;
}

.upload-hint {
  font-size: 14px;
  color: #475569;
}

.contract-tag {
  display: inline-flex;
  align-items: center;
  white-space: nowrap !important;
  font-size: 13px;
  font-weight: 600;
  color: #5e50ee;
  background: rgba(115, 103, 240, 0.1);
  border-radius: 99px;
  padding: 3px 10px;
}

.file-date {
  font-size: 13px;
}

select.upload-input-text {
  height: 38px;
  cursor: pointer;
}
</style>
