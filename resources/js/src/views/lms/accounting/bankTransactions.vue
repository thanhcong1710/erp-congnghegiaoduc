<template>
  <div id="page-bank-transactions">
    <vx-card no-shadow class="mt-5">
      <!-- Tổng hợp theo trạng thái (bấm để lọc) -->
      <div class="flex flex-wrap mb-4">
        <div v-for="s in statusList" :key="s.value" class="status-chip mr-3 mb-2" :class="{ active: String(searchData.status) === String(s.value) }"
          @click="filterStatus(s.value)">
          <span :class="`text-${s.color}`">{{ s.label }}</span>
          <b class="ml-2">{{ countOf(s.value) }}</b>
        </div>
      </div>

      <div class="vx-row">
        <div class="vx-col sm:w-1/4 w-full mb-4">
          <label class="vs-input--label">Từ khóa</label>
          <vs-input class="w-full" placeholder="Nội dung CK, mã GD, mã HĐ, tên HS" v-model="searchData.keyword" @keyup.enter="search" />
        </div>
        <div class="vx-col sm:w-1/4 w-full mb-4">
          <label class="vs-input--label">Trạng thái</label>
          <select class="vs-inputx vs-input--input normal" v-model="searchData.status" @change="search">
            <option value="">Tất cả</option>
            <option v-for="s in statusList" :key="s.value" :value="s.value">{{ s.label }}</option>
          </select>
        </div>
        <div class="vx-col sm:w-1/4 w-full mb-4">
          <label class="vs-input--label">Thời gian giao dịch</label>
          <datepicker class="w-full" v-model="searchData.dateRange" range placeholder="Chọn khoảng thời gian" :lang="lang" />
        </div>
        <div class="vx-col sm:w-1/4 w-full mb-4 flex items-end">
          <vs-button class="mr-2" @click="search"><i class="fa fa-search"></i> Tìm kiếm</vs-button>
          <vs-button color="success" type="border" @click="openManual"><i class="fa fa-plus"></i> Thêm GD tay</vs-button>
        </div>
        <div class="vx-col w-full mb-2 text-right">
          <a href="/huong-dan/thanh-toan-qr?tab=ke-toan" target="_blank"><i class="fa fa-book"></i> Hướng dẫn xử lý đối soát</a>
        </div>
      </div>

      <div class="vs-component vs-con-table stripe vs-table-primary">
        <div class="con-tablex vs-table--content">
          <table class="vs-table vs-table--tbody-table">
            <thead class="vs-table--thead">
              <tr>
                <th>Thời gian</th>
                <th class="text-right">Số tiền</th>
                <th>Nội dung CK / Mã GD</th>
                <th>Hợp đồng</th>
                <th>Trạng thái</th>
                <th class="text-center">Thao tác</th>
              </tr>
            </thead>
            <tr class="tr-values vs-table--tr" v-for="item in list" :key="item.id">
              <td class="td vs-table--td">
                <p>{{ item.transacted_at }}</p>
                <p class="text-grey text-sm">{{ sourceLabel(item.source) }} #{{ item.id }}</p>
              </td>
              <td class="td vs-table--td text-right">
                <b :class="item.amount > 0 ? 'text-success' : 'text-danger'">{{ item.amount | formatMoney }}</b>
              </td>
              <td class="td vs-table--td content-cell">
                <p>{{ item.content || '—' }}</p>
                <p class="text-grey text-sm" v-if="item.bank_ref">Mã GD: {{ item.bank_ref }}</p>
              </td>
              <td class="td vs-table--td">
                <template v-if="item.agreement_id">
                  <router-link :to="`/lms/agreements/${item.agreement_id}/detail`" target="_blank">{{ item.agreement_code }}</router-link>
                  <p>{{ item.student_name }} <span class="text-grey">({{ item.lms_code }})</span></p>
                </template>
                <span v-else class="text-grey">Chưa xác định</span>
                <p v-if="item.tmp_payment_id">
                  <router-link :to="`/lms/waitcharge-approve/${item.tmp_payment_id}/detail`" target="_blank">
                    Phiếu thu #{{ item.tmp_payment_id }}
                  </router-link>
                  <span :class="item.tmp_status == 1 ? 'text-success' : 'text-warning'">
                    ({{ item.tmp_status == 1 ? 'đã duyệt' : (item.tmp_status == 2 ? 'từ chối' : 'chờ duyệt') }})
                  </span>
                </p>
              </td>
              <td class="td vs-table--td status-cell">
                <vs-chip :color="statusOf(item.status).color">{{ statusOf(item.status).label }}</vs-chip>
                <p class="text-sm">{{ item.match_note }}</p>
                <p class="text-sm text-grey" v-if="item.handler_name">Người xử lý: {{ item.handler_name }}</p>
              </td>
              <td class="td vs-table--td text-center list-action">
                <vs-button size="small" type="border" class="mb-1" title="Xem email gốc" @click="openRaw(item)"><i class="fa fa-envelope"></i></vs-button>
                <template v-if="item.status == 0 || item.status == 2">
                  <template v-if="item.amount > 0">
                    <vs-button size="small" color="success" class="mb-1" title="Gán vào hợp đồng" @click="openAssign(item)"><i class="fa fa-link"></i></vs-button>
                    <vs-button size="small" color="warning" class="mb-1" title="Chạy lại tự khớp" @click="retry(item)"><i class="fa fa-redo"></i></vs-button>
                  </template>
                  <vs-button size="small" color="dark" class="mb-1" title="Bỏ qua" @click="openIgnore(item)"><i class="fa fa-ban"></i></vs-button>
                </template>
              </td>
            </tr>
            <tr v-if="!list.length"><td colspan="6" class="text-center py-6 text-grey">Không có giao dịch</td></tr>
          </table>
        </div>
      </div>
      <vs-pagination class="mt-4" v-if="pagination.lpage > 1" :total="pagination.lpage" v-model="pagination.cpage" @change="getData" />
    </vx-card>

    <!-- Gán giao dịch vào hợp đồng -->
    <vs-popup title="Gán giao dịch vào hợp đồng" :active.sync="assign.active">
      <div v-if="assign.txn" class="mb-4">
        Giao dịch <b>{{ assign.txn.amount | formatMoney }}</b> – {{ assign.txn.content }}
      </div>
      <div class="flex mb-3">
        <vs-input class="w-full mr-2" placeholder="Tìm theo mã HĐ, tên HS, mã HS, SĐT" v-model="assign.keyword" @keyup.enter="searchAgreements" />
        <vs-button @click="searchAgreements"><i class="fa fa-search"></i></vs-button>
      </div>
      <div class="agreement-results mb-3" v-if="assign.results.length">
        <div v-for="a in assign.results" :key="a.id" class="agreement-row" :class="{ selected: assign.agreement && assign.agreement.id === a.id }" @click="selectAgreement(a)">
          <b>{{ a.code }}</b> – {{ a.student_name }} ({{ a.lms_code }}) · {{ a.branch_name }}
          <div class="text-sm">Còn nợ: <b class="text-danger">{{ a.debt_amount | formatMoney }}</b>
            <span v-if="a.transfer_code" class="ml-2 text-grey">Mã CK: {{ a.transfer_code }}</span></div>
        </div>
      </div>
      <div v-if="assign.agreement" class="mb-3">
        <label class="font-semibold">Phiếu thu sẽ ghi nhận</label>
        <div class="mt-2"><vs-radio v-model="assign.tmpId" vs-name="assign-tmp" vs-value="">Tạo phiếu thu mới</vs-radio></div>
        <div v-for="p in assign.pending" :key="p.id" class="mt-2">
          <vs-radio v-model="assign.tmpId" vs-name="assign-tmp" :vs-value="String(p.id)" :disabled="!canAttach(p)">
            Gắn vào phiếu chờ duyệt #{{ p.id }} – {{ p.charge_amount | formatMoney }} ({{ p.charge_date }}, {{ p.creator_name }})
            <span v-if="Number(p.charge_amount) !== Number(assign.txn.amount)" class="text-grey"> – khác số tiền</span>
            <span v-else-if="!canAttach(p)" class="text-grey"> – đã gắn giao dịch #{{ p.bank_transaction_id }}</span>
          </vs-radio>
        </div>
        <div v-if="assign.pending.length && !assign.tmpId" class="text-warning text-sm mt-2">
          ⚠️ Hợp đồng đang có phiếu thu chờ duyệt. Nếu phiếu đó chính là khoản tiền này, hãy chọn gắn vào phiếu để tránh thu trùng.
        </div>
      </div>
      <div class="text-right">
        <vs-button color="success" :disabled="!assign.agreement" @click="submitAssign">Gán và duyệt phiếu thu</vs-button>
      </div>
    </vs-popup>

    <!-- Bỏ qua -->
    <vs-popup title="Bỏ qua giao dịch" :active.sync="ignore.active">
      <label>Lý do (vd: tiền không phải học phí, đã xử lý ngoài hệ thống...)</label>
      <textarea class="vs-inputx vs-input--input normal mb-3" rows="3" v-model="ignore.note"></textarea>
      <div class="text-right"><vs-button color="dark" @click="submitIgnore">Bỏ qua</vs-button></div>
    </vs-popup>

    <!-- Thêm giao dịch tay -->
    <vs-popup title="Thêm giao dịch ngân hàng thủ công" :active.sync="manual.active">
      <p class="text-sm text-grey mb-3">Dùng khi email báo biến động bị sót. Giao dịch được tự khớp theo mã CK như email.</p>
      <div class="vx-row">
        <div class="vx-col md:w-1/2 w-full mb-3"><label>Số tiền</label>
          <input class="vs-inputx vs-input--input normal" inputmode="numeric" v-model="manual.amount" /></div>
        <div class="vx-col md:w-1/2 w-full mb-3"><label>Mã giao dịch ngân hàng</label>
          <input class="vs-inputx vs-input--input normal" v-model="manual.bank_ref" /></div>
        <div class="vx-col md:w-1/2 w-full mb-3"><label>Thời gian giao dịch</label>
          <datepicker class="w-full" type="datetime" v-model="manual.transacted_at" :lang="lang" format="DD/MM/YYYY HH:mm" /></div>
        <div class="vx-col w-full mb-3"><label>Nội dung chuyển khoản</label>
          <input class="vs-inputx vs-input--input normal" v-model="manual.content" /></div>
      </div>
      <div class="text-right"><vs-button color="success" @click="submitManual">Thêm giao dịch</vs-button></div>
    </vs-popup>

    <!-- Email gốc -->
    <vs-popup title="Dữ liệu gốc" :active.sync="raw.active">
      <pre class="raw-box">{{ raw.text }}</pre>
    </vs-popup>
  </div>
</template>

<script>
import axios from '../../../http/axios.js'
import datepicker from 'vue2-datepicker'
import moment from 'moment'

export default {
  components: { datepicker },
  data () {
    return {
      lang: { days: ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'], months: ['Th1', 'Th2', 'Th3', 'Th4', 'Th5', 'Th6', 'Th7', 'Th8', 'Th9', 'Th10', 'Th11', 'Th12'] },
      statusList: [
        { value: 2, label: 'Cần đối soát', color: 'danger' },
        { value: 0, label: 'Mới', color: 'primary' },
        { value: 1, label: 'Đã khớp', color: 'success' },
        { value: 3, label: 'Bỏ qua', color: 'dark' }
      ],
      searchData: { keyword: '', status: 2, dateRange: [] },
      list: [],
      summary: [],
      pagination: { cpage: 1, limit: 20, lpage: 1, total: 0 },
      assign: { active: false, txn: null, keyword: '', results: [], agreement: null, pending: [], tmpId: '' },
      ignore: { active: false, txn: null, note: '' },
      manual: { active: false, amount: '', bank_ref: '', content: '', transacted_at: null },
      raw: { active: false, text: '' }
    }
  },
  created () { this.getData() },
  methods: {
    // Chỉ gắn vào phiếu cùng số tiền và chưa gắn giao dịch ngân hàng khác
    canAttach (p) {
      const linked = p.bank_transaction_id && Number(p.bank_transaction_id) !== Number(this.assign.txn.id)
      return Number(p.charge_amount) === Number(this.assign.txn.amount) && !linked
    },
    statusOf (v) { return this.statusList.find(s => s.value == v) || { label: v, color: 'dark' } },
    countOf (v) { const r = this.summary.find(s => s.status == v); return r ? r.total : 0 },
    sourceLabel (s) { return s === 'manual' ? 'Nhập tay' : 'Email MBBank' },
    notify (res) {
      this.$vs.notify({ text: res.data.message, color: res.data.status == 1 ? 'success' : 'danger', position: 'top-right' })
    },
    filterStatus (v) { this.searchData.status = v; this.search() },
    search () { this.pagination.cpage = 1; this.getData() },
    getData () {
      const [start, end] = this.searchData.dateRange || []
      this.$vs.loading()
      axios.p('/api/lms/accounting/bank-transactions/list', {
        keyword: this.searchData.keyword,
        status: this.searchData.status,
        start_date: start ? moment(start).format('YYYY-MM-DD') : '',
        end_date: end ? moment(end).format('YYYY-MM-DD') : '',
        pagination: this.pagination
      }).then(res => {
        this.$vs.loading.close()
        if (res.data.status != 1) return this.notify(res)
        this.list = res.data.data.list
        this.pagination = res.data.data.paging
        this.summary = res.data.summary
      })
    },
    openRaw (item) {
      axios.g(`/api/lms/accounting/bank-transactions/${item.id}`).then(res => {
        this.raw.text = res.data.data ? (res.data.data.raw || 'Không có dữ liệu gốc (giao dịch nhập tay).') : res.data.message
        this.raw.active = true
      })
    },
    openAssign (item) {
      this.assign = { active: true, txn: item, keyword: item.agreement_code || '', results: [], agreement: null, pending: [], tmpId: '' }
      if (this.assign.keyword) this.searchAgreements()
    },
    searchAgreements () {
      axios.p('/api/lms/accounting/bank-transactions/search-agreements', { keyword: this.assign.keyword }).then(res => {
        this.assign.results = res.data.data || []
      })
    },
    selectAgreement (a) {
      this.assign.agreement = a
      this.assign.tmpId = ''
      axios.g(`/api/lms/accounting/bank-transactions/pending-charges/${a.id}`).then(res => {
        this.assign.pending = res.data.data || []
        // Gợi ý sẵn phiếu chờ duyệt cùng số tiền
        const same = this.assign.pending.filter(p => this.canAttach(p))
        if (same.length === 1) this.assign.tmpId = String(same[0].id)
      })
    },
    submitAssign () {
      this.$vs.loading()
      axios.p(`/api/lms/accounting/bank-transactions/${this.assign.txn.id}/assign`, {
        agreement_id: this.assign.agreement.id,
        tmp_payment_id: this.assign.tmpId
      }).then(res => {
        this.$vs.loading.close()
        this.notify(res)
        if (res.data.status == 1) this.assign.active = false
        this.getData()
      })
    },
    retry (item) {
      axios.p(`/api/lms/accounting/bank-transactions/${item.id}/retry`).then(res => { this.notify(res); this.getData() })
    },
    openIgnore (item) { this.ignore = { active: true, txn: item, note: '' } },
    submitIgnore () {
      axios.p(`/api/lms/accounting/bank-transactions/${this.ignore.txn.id}/ignore`, { note: this.ignore.note }).then(res => {
        this.notify(res)
        if (res.data.status == 1) { this.ignore.active = false; this.getData() }
      })
    },
    openManual () { this.manual = { active: true, amount: '', bank_ref: '', content: '', transacted_at: new Date() } },
    submitManual () {
      axios.p('/api/lms/accounting/bank-transactions/add-manual', {
        amount: this.manual.amount,
        bank_ref: this.manual.bank_ref,
        content: this.manual.content,
        transacted_at: this.manual.transacted_at ? moment(this.manual.transacted_at).format('YYYY-MM-DD HH:mm:ss') : ''
      }).then(res => {
        this.notify(res)
        if (res.data.status == 1) { this.manual.active = false; this.searchData.status = ''; this.search() }
      })
    }
  }
}
</script>

<style scoped>
.status-chip { padding: 6px 14px; border-radius: 20px; border: 1px solid #ddd; cursor: pointer; }
.status-chip.active { border-color: #7367f0; background: rgba(115, 103, 240, .08); }
.content-cell { max-width: 320px; word-break: break-word; }
.status-cell { max-width: 280px; }
.agreement-results { max-height: 260px; overflow-y: auto; border: 1px solid #eee; border-radius: 6px; }
.agreement-row { padding: 8px 12px; cursor: pointer; border-bottom: 1px solid #f2f2f2; }
.agreement-row:hover, .agreement-row.selected { background: rgba(115, 103, 240, .08); }
.raw-box { white-space: pre-wrap; max-height: 60vh; overflow: auto; font-size: 12px; }
</style>
