<template>
  <div id="hrm-catalogs" class="ev-page">
    <div v-if="hrmBlocked || (hrm.loaded && !hrm.can.manage)" class="ev-card ev-state"><i class="feather icon-lock"></i>{{ hrmBlocked || 'Bạn không có quyền quản lý danh mục nhân sự' }}</div>
    <div v-else class="hrm-cat-grid">
      <div v-for="t in types" :key="t.id" class="ev-card">
        <div class="ev-hero">
          <div class="ev-hero__main">
            <span class="ev-hero__icon"><i class="feather" :class="t.icon"></i></span>
            <div>
              <h4 class="ev-hero__title">{{ t.name }}</h4>
              <p class="ev-hero__sub">{{ (data[t.id] || []).length }} mục</p>
            </div>
          </div>
          <div class="ev-hero__actions">
            <button class="ev-btn ev-btn--primary ev-btn--sm" @click="open(t)"><i class="feather icon-plus"></i> Thêm</button>
          </div>
        </div>
        <div class="ev-table-wrap">
          <table class="ev-table">
            <thead><tr><th>Tên</th><th class="is-center">Nhân sự</th><th class="is-center">Trạng thái</th><th class="is-center">Thao tác</th></tr></thead>
            <tbody>
              <tr v-if="!(data[t.id] || []).length"><td colspan="4" class="ev-state">{{ loading ? 'Đang tải...' : 'Chưa có dữ liệu' }}</td></tr>
              <tr v-for="x in data[t.id]" :key="x.id">
                <td><div class="ev-strong">{{ x.name }}</div><template v-if="t.id === 'title'"><div class="ev-person__meta hrm-cat-meta">{{ x.department_id ? labelOf('departments', x.department_id) : 'Chưa gắn phòng ban' }}</div><div class="ev-person__meta hrm-cat-meta">{{ x.contract_template ? 'Phụ lục: ' + labelOf('contract_templates', x.contract_template) : 'Không có phụ lục' }}</div></template><div v-if="x.description" class="ev-person__meta">{{ x.description }}</div></td>
                <td class="is-center">{{ x.employee_total }}</td>
                <td class="is-center"><span class="ev-badge" :class="x.status == 1 ? 'ev-badge--success' : 'ev-badge--gray'">{{ x.status == 1 ? 'Đang dùng' : 'Ngừng' }}</span></td>
                <td class="is-center">
                  <div class="ev-actions">
                    <button class="ev-act ev-act--primary" title="Sửa" @click="open(t, x)"><i class="feather icon-edit-2"></i></button>
                    <button class="ev-act ev-act--danger" title="Xoá" @click="remove(t, x)"><i class="feather icon-trash-2"></i></button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <div class="ev-card hrm-cat-full">
        <div class="ev-hero">
          <div class="ev-hero__main">
            <span class="ev-hero__icon is-blue"><i class="feather icon-user-check"></i></span>
            <div>
              <h4 class="ev-hero__title">Đại diện công ty ký hợp đồng lao động</h4>
              <p class="ev-hero__sub">Tự điền khi tạo hợp đồng mới. Trung tâm để trống sẽ lấy theo Mặc định chung.</p>
            </div>
          </div>
        </div>
        <div class="ev-table-wrap">
          <table class="ev-table">
            <thead><tr><th style="min-width: 240px;">Áp dụng cho</th><th>Người đại diện</th><th>Chức vụ</th><th>Địa điểm làm việc</th><th class="is-center">Thao tác</th></tr></thead>
            <tbody>
              <tr v-for="s in signers" :key="s.branch_id">
                <td class="ev-strong hrm-cat-nowrap">{{ s.name }}</td>
                <td v-for="k in ['signer_name', 'signer_position', 'work_location']" :key="k">
                  <span v-if="s[k]">{{ s[k] }}</span>
                  <span v-else class="ev-person__meta">{{ s.effective[k] || 'Chưa cấu hình (bản in để chỗ trống)' }}</span>
                </td>
                <td class="is-center">
                  <div class="ev-actions"><button v-if="s.can_edit" class="ev-act ev-act--primary" title="Sửa" @click="openSigner(s)"><i class="feather icon-edit-2"></i></button></div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <vs-popup class="ev-modal ev-page" :title="`Đại diện ký – ${signer.name}`" :active.sync="showSigner">
      <div class="ev-form-grid">
        <div>
          <label class="ev-field__label">Người đại diện</label>
          <input v-model.trim="signer.signer_name" class="ev-input" :placeholder="signer.effective.signer_name || 'Họ và tên'" />
        </div>
        <div>
          <label class="ev-field__label">Chức vụ</label>
          <input v-model.trim="signer.signer_position" class="ev-input" :placeholder="signer.effective.signer_position || 'VD: Giám đốc'" />
        </div>
        <div class="is-full">
          <label class="ev-field__label">Địa điểm làm việc</label>
          <input v-model.trim="signer.work_location" class="ev-input" :placeholder="signer.effective.work_location" />
          <div class="ev-hint">Chỉ áp dụng cho hợp đồng tạo mới, không đổi hợp đồng đã tạo.</div>
        </div>
      </div>
      <div class="ev-modal__foot">
        <button class="ev-btn ev-btn--ghost" @click="showSigner = false">Hủy</button>
        <button class="ev-btn ev-btn--primary" :disabled="saving" @click="saveSigner"><i class="feather icon-check"></i> Lưu</button>
      </div>
    </vs-popup>

    <vs-popup class="ev-modal ev-page" :title="(form.id ? 'Cập nhật ' : 'Thêm ') + form.label" :active.sync="showModal">
      <div class="ev-form-grid">
        <div class="is-full">
          <label class="ev-field__label">Tên <span class="ev-req">*</span></label>
          <input v-model.trim="form.name" class="ev-input" @keyup.enter="save" />
        </div>
        <template v-if="form.type === 'title'">
          <div>
            <label class="ev-field__label">Phòng ban</label>
            <select v-model="form.department_id" class="ev-input">
              <option value="">Chưa chọn</option>
              <option v-for="d in activeOptions(hrm.departments, form.department_id)" :key="d.id" :value="d.id">{{ d.name }}</option>
            </select>
          </div>
          <div>
            <label class="ev-field__label">Mẫu phụ lục hợp đồng</label>
            <select v-model="form.contract_template" class="ev-input">
              <option value="">Không có phụ lục (chỉ in HĐLĐ)</option>
              <option v-for="c in hrm.contract_templates" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
          </div>
        </template>
        <div class="is-full">
          <label class="ev-field__label">Mô tả</label>
          <input v-model.trim="form.description" class="ev-input" />
        </div>
        <div class="is-full">
          <label class="ev-field__label">Trạng thái</label>
          <select v-model="form.status" class="ev-input"><option :value="1">Đang dùng</option><option :value="0">Ngừng sử dụng</option></select>
        </div>
      </div>
      <div class="ev-modal__foot">
        <button class="ev-btn ev-btn--ghost" @click="showModal = false">Hủy</button>
        <button class="ev-btn ev-btn--primary" :disabled="saving" @click="save"><i class="feather icon-check"></i> Lưu</button>
      </div>
    </vs-popup>
  </div>
</template>

<script>
import axios from '@/http/axios.js'
import hrmMixin from '../_shared/hrmMixin'

export default {
  mixins: [hrmMixin],
  data() {
    return {
      types: [
        { id: 'department', name: 'Phòng ban', label: 'phòng ban', icon: 'icon-layers' },
        { id: 'title', name: 'Chức danh', label: 'chức danh', icon: 'icon-award' }
      ],
      data: {},
      loading: true,
      saving: false,
      showModal: false,
      form: { id: 0, type: '', label: '', name: '', description: '', status: 1, department_id: '', contract_template: '' },
      signers: [],
      showSigner: false,
      signer: { name: '', effective: {} }
    }
  },
  created() {
    this.loadHrm().then(ok => { if (ok && this.hrm.can.manage) this.load() })
  },
  methods: {
    load() {
      axios.p('/api/hrm/catalogs/list').then(res => {
        this.loading = false
        this.data = res.data.data || {}
      })
      axios.g('/api/hrm/catalogs/signers').then(res => { this.signers = res.data.data || [] })
    },
    openSigner(s) {
      this.signer = { ...s }
      this.showSigner = true
    },
    saveSigner() {
      this.saving = true
      axios.p('/api/hrm/catalogs/signers/save', this.signer).then(res => {
        this.saving = false
        if (this.notify(res)) {
          this.showSigner = false
          this.load()
        }
      })
    },
    open(t, x) {
      this.form = {
        id: x ? x.id : 0, type: t.id, label: t.label, name: x ? x.name : '', description: (x && x.description) || '', status: x ? Number(x.status) : 1,
        department_id: (x && x.department_id) || '', contract_template: (x && x.contract_template) || ''
      }
      this.showModal = true
    },
    save() {
      if (this.saving) return
      if (!this.form.name) return this.warn(`Vui lòng nhập tên ${this.form.label}`)
      this.saving = true
      axios.p('/api/hrm/catalogs/save', this.form).then(res => {
        this.saving = false
        if (this.notify(res)) {
          this.showModal = false
          this.loadHrm() // cập nhật danh sách phòng ban trong form chức danh
          this.load()
        }
      })
    },
    remove(t, x) {
      this.confirm(`Xoá ${t.label}`, `Xoá "${x.name}"?`, () => {
        axios.p('/api/hrm/catalogs/delete', { type: t.id, id: x.id }).then(res => { if (this.notify(res)) this.load() })
      })
    }
  }
}
</script>

<style>
.hrm-cat-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; align-items: start; }
.hrm-cat-grid > .ev-card { min-width: 0; }
.hrm-cat-full { grid-column: 1 / -1; }
.hrm-cat-grid .hrm-cat-meta { white-space: normal; }
.hrm-cat-grid .ev-table td:first-child { white-space: normal; }
.hrm-cat-full .ev-table td:nth-child(4) { white-space: normal; min-width: 260px; }
.hrm-cat-nowrap { white-space: nowrap !important; }
@media (max-width: 1100px) { .hrm-cat-grid { grid-template-columns: 1fr; } }
</style>
