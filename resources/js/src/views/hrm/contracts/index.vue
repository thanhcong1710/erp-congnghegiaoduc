<template>
  <div id="hrm-contracts" class="ev-page">
    <div v-if="hrmBlocked" class="ev-card ev-state"><i class="feather icon-lock"></i>{{ hrmBlocked }}</div>
    <div v-else class="ev-card">
      <div class="ev-hero">
        <div class="ev-hero__main">
          <span class="ev-hero__icon is-blue"><i class="feather icon-file-text"></i></span>
          <div>
            <h4 class="ev-hero__title">Hợp đồng lao động</h4>
            <p class="ev-hero__sub">In hợp đồng, theo dõi việc ký và thời hạn. Thêm hợp đồng mới trong hồ sơ từng nhân sự.</p>
          </div>
        </div>
        <div class="ev-hero__actions">
          <div class="ev-tabs">
            <button v-for="t in states" :key="t.id" class="ev-tab" :class="{ 'is-active': filters.state === t.id }" @click="filters.state = t.id; reload()">{{ t.name }}</button>
          </div>
        </div>
      </div>
      <div class="ev-filter">
        <div>
          <label class="ev-field__label">Tìm kiếm</label>
          <div class="ev-search">
            <i class="feather icon-search"></i>
            <input v-model.trim="filters.keyword" class="ev-input" placeholder="Số HĐ, tên, mã nhân sự..." @keyup.enter="reload" />
          </div>
        </div>
        <div>
          <label class="ev-field__label">Trung tâm</label>
          <select v-model="filters.branch_id" class="ev-input" @change="reload">
            <option value="">Tất cả</option>
            <option v-for="b in hrm.branches" :key="b.id" :value="b.id">{{ b.name }}</option>
          </select>
        </div>
        <div>
          <label class="ev-field__label">Loại hợp đồng</label>
          <select v-model="filters.contract_type" class="ev-input" @change="reload">
            <option value="">Tất cả</option>
            <option v-for="t in hrm.contract_types" :key="t.id" :value="t.id">{{ t.name }}</option>
          </select>
        </div>
        <div class="ev-filter__actions">
          <button class="ev-btn ev-btn--dark" @click="reload"><i class="feather icon-search"></i> Tìm</button>
        </div>
      </div>
      <div class="ev-table-wrap">
        <table class="ev-table">
          <thead>
            <tr>
              <th class="col-stt">#</th>
              <th>Số hợp đồng</th>
              <th>Nhân sự</th>
              <th style="min-width: 240px;">Trung tâm</th>
              <th>Loại hợp đồng</th>
              <th>Thời hạn</th>
              <th v-if="hrm.can.salary" class="is-right">Lương</th>
              <th class="is-center">Trạng thái</th>
              <th v-if="hrm.can.manage || hrm.can.salary" class="is-center">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="9" class="ev-state"><div class="ev-spinner"></div>Đang tải dữ liệu...</td></tr>
            <tr v-else-if="!rows.length"><td colspan="9" class="ev-state"><i class="feather icon-inbox"></i><div class="ev-state__title">Không có hợp đồng phù hợp</div></td></tr>
            <tr v-for="(c, i) in rows" v-else :key="c.id">
              <td class="col-stt">{{ (paging.cpage - 1) * paging.limit + i + 1 }}</td>
              <td class="ev-strong hrm-nowrap">{{ c.contract_number }}</td>
              <td>
                <router-link :to="`/hrm/employees/${c.employee_id}?tab=contracts`" class="ev-person__name">{{ c.full_name }}</router-link>
                <div class="ev-person__meta">{{ c.employee_code }}</div>
              </td>
              <td class="hrm-nowrap">{{ c.branch_name || 'Khối văn phòng' }}</td>
              <td>{{ labelOf('contract_types', c.contract_type) }}</td>
              <td class="hrm-nowrap">{{ fmtDate(c.start_date) }} → {{ c.end_date ? fmtDate(c.end_date) : 'Không thời hạn' }}</td>
              <td v-if="hrm.can.salary" class="is-right hrm-nowrap">{{ money(c.basic_salary) }}</td>
              <td class="is-center"><span class="ev-badge" :class="contractState(c).cls">{{ contractState(c).text }}</span></td>
              <td v-if="hrm.can.manage || hrm.can.salary" class="is-center">
                <div class="ev-actions">
                  <button v-if="canPrint(c)" class="ev-act ev-act--info" title="Xem / in hợp đồng" @click="openPrint(c.id)"><i class="feather icon-printer"></i></button>
                  <button v-if="hrm.can.manage && hrm.can.salary && c.sign_status !== 'signed' && c.status == 1" class="ev-act ev-act--success" title="Tải bản đã ký" @click="$refs.signed.open(c)"><i class="feather icon-upload"></i></button>
                  <button v-if="hrm.can.manage" class="ev-act ev-act--primary" title="Sửa" @click="$refs.modal.open(c.employee_id, c.id)"><i class="feather icon-edit-2"></i></button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <eval-table-foot :page="paging.cpage" :per-page="paging.limit" :total="paging.total" unit="hợp đồng"
        @page="p => { paging.cpage = p; load() }" @per-page="n => { paging.limit = n; reload() }" />
    </div>
    <contract-modal ref="modal" :hrm="hrm" @saved="load" />
    <signed-upload-modal ref="signed" @saved="load" />
  </div>
</template>

<script>
import axios from '@/http/axios.js'
import EvalTableFoot from '@/views/lms/evaluations/_shared/EvalTableFoot.vue'
import ContractModal from '../_shared/ContractModal.vue'
import SignedUploadModal from '../_shared/SignedUploadModal.vue'
import hrmMixin from '../_shared/hrmMixin'

export default {
  components: { EvalTableFoot, ContractModal, SignedUploadModal },
  mixins: [hrmMixin],
  data() {
    return {
      states: [
        { id: '', name: 'Tất cả' }, { id: 'draft', name: 'Nháp' }, { id: 'waiting', name: 'Chờ ký' }, { id: 'active', name: 'Hiệu lực' }, { id: 'expiring', name: 'Sắp hết hạn' },
        { id: 'expired', name: 'Hết hạn' }, { id: 'terminated', name: 'Đã chấm dứt / huỷ' }
      ],
      filters: { state: '', keyword: '', branch_id: '', contract_type: '' },
      rows: [],
      paging: { cpage: 1, limit: 20, total: 0 },
      loading: true
    }
  },
  created() {
    this.loadHrm().then(ok => { if (ok) this.load() })
  },
  methods: {
    reload() {
      this.paging.cpage = 1
      this.load()
    },
    load() {
      this.loading = true
      axios.p('/api/hrm/contracts/list', { ...this.filters, page: this.paging.cpage, limit: this.paging.limit }).then(res => {
        this.loading = false
        const d = res.data.data
        if (!d) return this.notify(res)
        this.rows = d.list
        this.paging.total = d.paging.total
      })
    }
  }
}
</script>

<style>
.hrm-nowrap { white-space: nowrap !important; }
</style>
