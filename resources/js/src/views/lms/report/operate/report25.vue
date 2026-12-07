<template>
  <div id="page-report-22">
    <vx-card no-shadow class="rpt-card">
      <div class="mb-6 flex items-center">
        <div class="mr-3 flex items-center justify-center p-3 rounded-lg" style="background:rgba(79, 70, 229, 0.1); color:#4f46e5;">
          <i class="fas fa-file-invoice-dollar text-xl"></i>
        </div>
        <div>
          <h3 class="text-lg font-bold uppercase" style="color:#4f46e5; margin:0;">BÁO CÁO DOANH SỐ CHI TIẾT THEO TEAM</h3>
        </div>
      </div>
      <!-- Filters -->
      <div class="rpt-filter-grid mb-5">
        <div v-show="false">
          <label class="rpt-label">Trung tâm</label>
          <multiselect v-model="searchData.arr_branch" :options="branch_list" label="name" track-by="id"
            placeholder="Chọn trung tâm" :multiple="true" :close-on-select="false" :hide-selected="true"
            :searchable="true" selectedLabel="" selectLabel="" deselectLabel="">
            <span slot="noResult">Không tìm thấy</span>
          </multiselect>
        </div>
        <div v-if="!user_role.is_sale">
          <label class="rpt-label">Team KD (quản lý)</label>
          <multiselect v-model="searchData.team_obj" :options="team_list" label="name" track-by="id"
            placeholder="Chọn team KD" :searchable="true" selectedLabel="" selectLabel="" deselectLabel="">
            <span slot="noResult">Không tìm thấy</span>
          </multiselect>
        </div>
        <div v-if="!user_role.is_sale || user_role.is_sale_leader">
          <label class="rpt-label">Nhân viên sale</label>
          <multiselect v-model="searchData.ec_obj" :options="ec_list" label="name" track-by="id"
            placeholder="Chọn sale" :searchable="true" selectedLabel="" selectLabel="" deselectLabel="">
            <span slot="noResult">Không tìm thấy</span>
          </multiselect>
        </div>
        <div>
          <label class="rpt-label">Trạng thái đăng ký</label>
          <multiselect v-model="searchData.register_status_obj" :options="[{id:1, name:'Mới'}, {id:2, name:'Up level'}]" label="name" track-by="id"
            placeholder="Tất cả" :searchable="false" selectedLabel="" selectLabel="" deselectLabel="">
          </multiselect>
        </div>
        <div>
          <label class="rpt-label">Trạng thái công nợ</label>
          <multiselect v-model="searchData.completion_status_obj" :options="[{id:1, name:'Đã hoàn thành'}, {id:2, name:'Đã chuyển khoản'}, {id:3, name:'Chưa chuyển khoản'}]" label="name" track-by="id"
            placeholder="Tất cả" :searchable="false" selectedLabel="" selectLabel="" deselectLabel="">
          </multiselect>
        </div>
        <div>
          <label class="rpt-label">Tìm kiếm học sinh</label>
          <vs-input v-model="searchData.keyword" placeholder="Mã HV / Họ tên / SĐT" class="w-full" />
        </div>
        <div>
          <label class="rpt-label">Ngày tạo (từ — đến)</label>
          <date-picker v-model="searchData.date_range" type="date" range :clearable="true"
            format="YYYY-MM-DD" style="width:100%" :lang="dpLang" placeholder="Từ ngày — Đến ngày" />
        </div>
        <div>
          <label class="rpt-label">Ngày CK gần nhất</label>
          <date-picker v-model="searchData.pay_date_range" type="date" range :clearable="true"
            format="YYYY-MM-DD" style="width:100%" :lang="dpLang" placeholder="Từ ngày — Đến ngày" />
        </div>
        <div>
          <label class="rpt-label">Tháng tính lương</label>
          <div class="flex items-center gap-2">
            <date-picker v-model="searchData.salary_month" type="month" format="YYYY-MM" value-type="format" :lang="dpLang" placeholder="Chọn tháng" style="flex:1" :disabled="searchData.no_salary_month" :append-to-body="true"></date-picker>
            <vs-checkbox v-model="searchData.no_salary_month" style="margin:0">Chưa có</vs-checkbox>
          </div>
        </div>
      </div>

      <div class="rpt-actions mb-5">
        <vs-button class="rpt-btn" @click="getData"><i class="fa fa-search"></i> Tìm kiếm</vs-button>
        <vs-button color="dark" type="border" class="rpt-btn" @click="reset"><i class="fas fa-undo-alt"></i> Hủy</vs-button>
        <vs-button color="success" class="rpt-btn" @click="exportExcel"><i class="fa fa-file-excel"></i> Xuất Excel</vs-button>
        <vs-button v-if="user_role.is_admin" color="primary" class="rpt-btn" @click="updateSalaryMonthAll"><i class="fas fa-calendar-check"></i> Update Tính Lương</vs-button>
        <vs-button v-if="user_role.is_admin" color="warning" class="rpt-btn" @click="showReSnapshotModal = true"><i class="fas fa-redo-alt"></i> Đẩy lại chốt lương</vs-button>
        <span class="rpt-badge-count">{{ pagination.total }} bản ghi</span>
      </div>

      <div class="mb-4 flex items-end gap-4 bg-gray-50 p-4 rounded-lg border border-gray-200" v-if="(user_role.is_admin || user_role.is_accountant) && selected_items.length > 0">
        <div>
          <label class="rpt-label">Tháng tính lương cho {{ selected_items.length }} bản ghi đã chọn</label>
          <date-picker style="width:250px" v-model="batch_salary_month" type="month" format="YYYY-MM" value-type="format" :lang="dpLang" placeholder="Chọn tháng tính lương" :append-to-body="true"></date-picker>
        </div>
        <vs-button color="primary" class="rpt-btn" @click="updateBatchDate"><i class="fas fa-save"></i> Cập nhật</vs-button>
      </div>

      <!-- Summary pills -->
      <div class="rpt-summary mb-5" v-if="summary">
        <div class="rpt-pill rpt-pill--blue">
          <span class="rpt-pill__label">Tổng học phí</span>
          <span class="rpt-pill__value">{{ fmtMoney(summary.total_must) }}</span>
        </div>
        <div class="rpt-pill rpt-pill--green">
          <span class="rpt-pill__label">Đã thu</span>
          <span class="rpt-pill__value">{{ fmtMoney(summary.total_charged) }}</span>
        </div>
        <div class="rpt-pill rpt-pill--red">
          <span class="rpt-pill__label">Còn phải thu</span>
          <span class="rpt-pill__value">{{ fmtMoney(summary.total_debt) }}</span>
        </div>
      </div>

      <!-- Table -->
      <div class="rpt-table-wrap">
        <table class="rpt-table">
          <thead>
            <tr>
              <th style="width:40px" class="text-center" v-if="user_role.is_admin || user_role.is_accountant">
                <vs-checkbox v-model="selectAll" @input="toggleSelectAll"></vs-checkbox>
              </th>
              <th style="min-width:50px" class="text-center">STT</th>
              <th style="min-width:120px">Ngày tạo</th>
              <th style="min-width:80px">Trạng thái đăng ký</th>

              <th style="min-width:220px">Khoá học đăng kí</th>
              <th style="min-width:200px">Họ và tên</th>
              <th style="min-width:220px">Link Facebook</th>
              <th style="min-width:130px">Sđt</th>
              <th style="min-width:180px">Team kinh doanh</th>
              <th style="min-width:180px">Nhân viên sale</th>
              <th style="min-width:200px">Lớp học</th>
              <th style="min-width:250px">ĐỊA CHỈ NHẬN SÁCH</th>
              <th style="min-width:140px" class="text-right">Giá khoá học</th>
              <th style="min-width:140px" class="text-right">Truy thu doanh số</th>
              <th style="min-width:110px">DK chung</th>
              <th style="min-width:140px" class="text-right">Học phí đợt 1</th>
              <th style="min-width:130px" class="text-center">Ngày CK 1</th>
              <th style="min-width:140px" class="text-right">Học phí đợt 2</th>
              <th style="min-width:130px" class="text-center">Ngày CK 2</th>
              <th style="min-width:120px" class="text-right">Giảm trừ</th>
              <th style="min-width:130px" class="text-center">Hạn thanh toán</th>
              <th style="min-width:140px" class="text-right">Công nợ</th>
              <th style="min-width:120px" class="text-center">XN Kế toán</th>
              <th style="min-width:150px" class="text-center">Tháng tính lương</th>
              <th style="min-width:140px" class="text-right">Lương sale</th>
              <th style="min-width:180px">Team đào tạo</th>
              <th style="min-width:140px" class="text-right">Lương Team ĐT</th>
            </tr>
          </thead>
          <tbody>
            <tr class="rpt-row" :class="{'no-salary-row': row.is_no_salary}" v-for="(row, idx) in datas" :key="idx">
              <td class="text-center" v-if="user_role.is_admin || user_role.is_accountant">
                <vs-checkbox v-model="selected_items" :vs-value="row.agreement_id" :disabled="row.is_no_salary"></vs-checkbox>
              </td>
              <td class="text-center">{{ idx + 1 + (pagination.cpage - 1) * pagination.limit }}</td>
              <td class="date-cell">{{ row.date_0 }}</td>
              <td>{{ row.status_register }}</td>

              <td class="text-wrap-cell">{{ row.course_name || '—' }}</td>
              <td class="student-name">{{ row.student_name }}</td>
              <td class="text-wrap-cell">
                <a v-if="row.link_facebook" :href="row.link_facebook" target="_blank" class="text-primary font-medium" style="word-break: break-all;">{{ row.link_facebook }}</a>
                <span v-else>—</span>
              </td>
              <td class="student-phone">{{ row.phone }}</td>
              <td>{{ row.team_name || '—' }}</td>
              <td>{{ row.ec_name || '—' }}</td>
              <td class="text-wrap-cell">{{ row.class_info || '—' }}</td>
              <td class="text-wrap-cell">{{ row.address || '—' }}</td>
              <td class="text-right money-cell">{{ fmtMoney(row.must_charge) }}</td>
              <td class="text-right money-cell">{{ fmtMoney(row.truy_thu_doanh_so) }}</td>
              <td>{{ row.dk_chung }}</td>
              <td class="text-right money-cell">{{ fmtMoney(row.p1_amount) }}</td>
              <td class="text-center date-cell">{{ row.p1_date }}</td>
              <td class="text-right money-cell">{{ fmtMoney(row.p2_amount) }}</td>
              <td class="text-center date-cell">{{ row.p2_date }}</td>
              <td class="text-right money-cell">{{ fmtMoney(row.discount) }}</td>
              <td class="text-center date-cell" :class="isDue(row.due_date) ? 'overdue' : ''">{{ row.due_date || '—' }}</td>
              <td class="text-right" :class="row.debt_amount <= 0 ? 'money-green' : (isDue(row.due_date) ? 'money-red' : 'money-cell')">
                {{ fmtMoney(row.debt_amount) }}
              </td>
              <td class="text-center font-bold" :class="row.xn_ketoan === 'R' ? 'text-success' : (isDue(row.due_date) ? 'text-danger' : '')">
                {{ row.xn_ketoan }}
              </td>
              <td>
                <div v-if="row.is_no_salary" class="no-salary-text">Không tính lương</div>
                <div v-else-if="user_role.is_admin || user_role.is_accountant" class="flex items-center gap-2">
                  <date-picker style="width:140px" v-model="row.salary_month" type="month" format="YYYY-MM" value-type="format" :lang="dpLang" placeholder="Chọn tháng" @change="updateSingleDate(row)" :append-to-body="true"></date-picker>
                </div>
                <span v-else>{{ row.salary_month || '—' }}</span>
              </td>
              <td class="text-right money-cell font-bold">{{ fmtMoney(row.luong_sale) }}</td>
              <td>{{ row.training_team_name || '—' }}</td>
              <td class="text-right money-cell font-bold">{{ fmtMoney(row.luong_team_dt) }}</td>
            </tr>
            <tr v-if="datas.length === 0">
              <td :colspan="(user_role.is_admin || user_role.is_accountant) ? 27 : 26" class="text-center py-8">Không có dữ liệu · Nhấn Tìm kiếm để tải</td>
            </tr>
          </tbody>
          <tfoot v-if="datas.length > 0">
            <tr class="rpt-row-total font-bold" style="background: #eef2ff; font-weight: bold; position: sticky; bottom: 0; z-index: 2;">
              <td :colspan="(user_role.is_admin || user_role.is_accountant) ? 12 : 11" class="text-center font-bold" style="background: #eef2ff; border-top: 2px solid #4f46e5; color: #4338ca;">TỔNG CỘNG</td>
              <td class="text-right money-cell font-bold" style="background: #eef2ff; border-top: 2px solid #4f46e5;">{{ fmtMoney(totalMustCharge) }}</td>
              <td class="text-right money-cell font-bold text-danger" style="background: #eef2ff; border-top: 2px solid #4f46e5;">{{ fmtMoney(totalTruyThuDoanhSo) }}</td>
              <td style="background: #eef2ff; border-top: 2px solid #4f46e5;"></td>
              <td class="text-right money-cell font-bold" style="background: #eef2ff; border-top: 2px solid #4f46e5;">{{ fmtMoney(totalP1Amount) }}</td>
              <td style="background: #eef2ff; border-top: 2px solid #4f46e5;"></td>
              <td class="text-right money-cell font-bold" style="background: #eef2ff; border-top: 2px solid #4f46e5;">{{ fmtMoney(totalP2Amount) }}</td>
              <td style="background: #eef2ff; border-top: 2px solid #4f46e5;"></td>
              <td class="text-right money-cell font-bold" style="background: #eef2ff; border-top: 2px solid #4f46e5;">{{ fmtMoney(totalDiscount) }}</td>
              <td style="background: #eef2ff; border-top: 2px solid #4f46e5;"></td>
              <td class="text-right money-red font-bold" style="background: #eef2ff; border-top: 2px solid #4f46e5;">{{ fmtMoney(totalDebtAmount) }}</td>
              <td style="background: #eef2ff; border-top: 2px solid #4f46e5;"></td>
              <td style="background: #eef2ff; border-top: 2px solid #4f46e5;"></td>
              <td class="text-right money-cell font-bold" style="background: #eef2ff; border-top: 2px solid #4f46e5;">{{ fmtMoney(totalLuongSale) }}</td>
              <td style="background: #eef2ff; border-top: 2px solid #4f46e5;"></td>
              <td class="text-right money-cell font-bold" style="background: #eef2ff; border-top: 2px solid #4f46e5;">{{ fmtMoney(totalLuongTeamDt) }}</td>
            </tr>
          </tfoot>
        </table>
      </div>

      <!-- Pagination (giống report07) -->
      <div class="rpt-paging">
        <vs-dropdown vs-trigger-click class="cursor-pointer mr-4">
          <div class="paging-limit-btn">
            <span>{{ pagination.cpage * pagination.limit - (pagination.limit - 1) }} – {{ Math.min(pagination.cpage * pagination.limit, pagination.total) }} / {{ pagination.total }}</span>
            <feather-icon icon="ChevronDownIcon" svgClasses="h-4 w-4" />
          </div>
          <vs-dropdown-menu>
            <vs-dropdown-item v-for="item in limitSource" :key="item" @click="changePageLimit(item)">{{ item }}</vs-dropdown-item>
          </vs-dropdown-menu>
        </vs-dropdown>
        <vs-pagination style="width:calc(100% - 180px);"
          v-if="Math.ceil(pagination.total / pagination.limit) > 1"
          :total="Math.ceil(pagination.total / pagination.limit)"
          :max="7"
          v-model="pagination.cpage"
          @change="changePage()" />
      </div>
    </vx-card>

    <!-- Modal đẩy lại chốt lương -->
    <vs-popup title="Đẩy lại danh sách chốt lương" :active.sync="showReSnapshotModal">
      <div class="p-4">
        <p class="mb-4" style="color:#6b7280;">Chọn tháng tính lương cần đẩy lại. Hệ thống sẽ xóa dữ liệu cũ của tháng đó và tạo lại từ dữ liệu hiện tại.</p>
        <label class="rpt-label">Tháng tính lương</label>
        <date-picker v-model="reSnapshotMonth" type="month" format="YYYY-MM" value-type="format" :lang="dpLang" placeholder="Chọn tháng" style="width:100%" :append-to-body="true"></date-picker>
        <div class="mt-4 flex justify-end gap-3">
          <vs-button color="dark" type="border" @click="showReSnapshotModal = false">Hủy</vs-button>
          <vs-button color="warning" @click="submitReSnapshot"><i class="fas fa-save"></i> Lưu</vs-button>
        </div>
      </div>
    </vs-popup>
  </div>
</template>

<script>
  import axios from '../../../../http/axios.js'
  import Multiselect from 'vue-multiselect'
  import DatePicker from 'vue2-datepicker'
  import u from '../../../../until/helper.js'

  export default {
    components: { Multiselect, DatePicker },
    data() {
      return {
        branch_list: [], team_list: [], ec_list: [],
        datas: [],
        summary: null,
        limitSource: [20, 50, 100, 500],
        pagination: { cpage: 1, total: 0, limit: 20, init: 0 },
        searchData: {
          arr_branch: [], branch_id: [],
          team_obj: null, ec_obj: null, register_status_obj: null, completion_status_obj: null,
          keyword: '',
          date_range: '',
          pay_date_range: [new Date(new Date().getFullYear(), new Date().getMonth(), 1), new Date(new Date().getFullYear(), new Date().getMonth() + 1, 0)],
          salary_month: '',
          no_salary_month: false,
        },
        dpLang: {
          days: ['CN','T2','T3','T4','T5','T6','T7'],
          months: ['Tháng 1','Tháng 2','Tháng 3','Tháng 4','Tháng 5','Tháng 6','Tháng 7','Tháng 8','Tháng 9','Tháng 10','Tháng 11','Tháng 12'],
        },
        user_role: { user_id: 0, is_sale: false, is_sale_leader: false, is_admin: false, is_accountant: false },
        selected_items: [],
        selectAll: false,
        batch_salary_month: '',
        showReSnapshotModal: false,
        reSnapshotMonth: '',
      }
    },
    created() {
      axios.g('/api/system/branches-has-user').then(r => { this.branch_list = r.data })
      axios.g(`/api/system/current-user-role`).then(response => {
        this.user_role = response.data
        axios.g('/api/system/users?role_id=69').then(r => {
          const pageLeaderIds = [38, 49, 58]
          const leaders = r.data || []
          const list = []
          if (this.user_role.is_sale_leader) {
            const me = leaders.find(l => l.id == this.user_role.user_id)
            const myName = me ? me.name : 'Team của tôi'
            list.push({ id: this.user_role.user_id, name: myName })
            if (pageLeaderIds.includes(Number(this.user_role.user_id))) {
              list.push({ id: `p_${this.user_role.user_id}`, name: `PAGE - ${myName}` })
            }
          } else {
            leaders.forEach(item => {
              list.push({ id: item.id, name: item.name })
              if (pageLeaderIds.includes(Number(item.id))) {
                list.push({ id: `p_${item.id}`, name: `PAGE - ${item.name}` })
              }
            })
            list.push({ id: -1, name: 'Khác (Không có team KD)' })
            list.push({ id: 'p_-1', name: 'PAGE - Khác (Không có team KD)' })
          }
          this.team_list = list
        })
      })
      axios.g('/api/system/users?role_id=68,69').then(r => { this.ec_list = r.data || [] })
      this.getData()
    },
    watch: {
      selected_items(val) {
        if (val.length > 0 && val.length === this.datas.length) {
          this.selectAll = true
        } else {
          this.selectAll = false
        }
      }
    },
    computed: {
      totalMustCharge() {
        return (this.datas || []).filter(i => !i.is_no_salary).reduce((sum, i) => sum + (parseFloat(i.must_charge) || 0), 0)
      },
      totalTruyThuDoanhSo() {
        return (this.datas || []).filter(i => !i.is_no_salary).reduce((sum, i) => sum + (parseFloat(i.truy_thu_doanh_so) || 0), 0)
      },
      totalP1Amount() {
        return (this.datas || []).filter(i => !i.is_no_salary).reduce((sum, i) => sum + (parseFloat(i.p1_amount) || 0), 0)
      },
      totalP2Amount() {
        return (this.datas || []).filter(i => !i.is_no_salary).reduce((sum, i) => sum + (parseFloat(i.p2_amount) || 0), 0)
      },
      totalDiscount() {
        return (this.datas || []).filter(i => !i.is_no_salary).reduce((sum, i) => sum + (parseFloat(i.discount) || 0), 0)
      },
      totalDebtAmount() {
        return (this.datas || []).filter(i => !i.is_no_salary).reduce((sum, i) => sum + (parseFloat(i.debt_amount) || 0), 0)
      },
      totalLuongTeamDt() {
        return (this.datas || []).filter(i => !i.is_no_salary).reduce((sum, i) => sum + (parseFloat(i.luong_team_dt) || 0), 0)
      },
      totalLuongSale() {
        return (this.datas || []).filter(i => !i.is_no_salary).reduce((sum, i) => sum + (parseFloat(i.luong_sale) || 0), 0)
      },
    },
    methods: {
      toggleSelectAll(val) {
        if (val) {
          this.selected_items = this.datas.filter(i => !i.is_no_salary).map(i => i.agreement_id)
        } else {
          this.selected_items = []
        }
      },
      updateSingleDate(item) {
        const val = item.salary_month || '';
        this.$vs.loading();
        axios.p('/api/lms/reports/update-salary-month', {
          agreement_ids: [item.agreement_id],
          salary_month: val
        }).then(res => {
          this.$vs.loading.close();
          this.$vs.notify({ title: 'Thành công', text: val ? 'Cập nhật tháng tính lương thành công' : 'Đã xóa tháng tính lương', color: 'success' });
        }).catch(err => {
          this.$vs.loading.close();
          this.$vs.notify({ title: 'Lỗi', text: 'Có lỗi xảy ra', color: 'danger' });
        });
      },
      updateBatchDate() {
        if (!this.batch_salary_month) {
          this.$vs.notify({ title: 'Lỗi', text: 'Vui lòng chọn tháng tính lương', color: 'warning' });
          return;
        }
        if (this.selected_items.length === 0) return;
        
        this.$vs.loading();
        axios.p('/api/lms/reports/update-salary-month', {
          agreement_ids: this.selected_items,
          salary_month: this.batch_salary_month
        }).then(res => {
          this.$vs.loading.close();
          this.$vs.notify({ title: 'Thành công', text: `Cập nhật tháng tính lương cho ${this.selected_items.length} học viên thành công`, color: 'success' });
          this.getData();
        }).catch(err => {
          this.$vs.loading.close();
          this.$vs.notify({ title: 'Lỗi', text: 'Có lỗi xảy ra', color: 'danger' });
        });
      },
      updateSalaryMonthAll() {
        this.$vs.dialog({
          type: 'confirm',
          color: 'primary',
          title: 'Xác nhận',
          text: 'Bạn có chắc chắn muốn cập nhật tháng tính lương = tháng hiện tại cho toàn bộ bản ghi thỏa mãn điều kiện (Công nợ = 0 và Có thanh toán trong tháng hiện tại)?',
          acceptText: 'Đồng ý',
          cancelText: 'Hủy',
          accept: () => {
            this.$vs.loading();
            axios.p('/api/lms/reports/update-salary-month-all', {}).then(res => {
              this.$vs.loading.close();
              this.$vs.notify({ title: 'Thành công', text: 'Cập nhật tháng tính lương thành công', color: 'success' });
              this.getData();
            }).catch(err => {
              this.$vs.loading.close();
              this.$vs.notify({ title: 'Lỗi', text: 'Có lỗi xảy ra', color: 'danger' });
            });
          }
        });
      },
      reset() {
        this.searchData = { arr_branch: [], branch_id: [], team_obj: null, ec_obj: null, register_status_obj: null, completion_status_obj: null, keyword: '', date_range: '', pay_date_range: [new Date(new Date().getFullYear(), new Date().getMonth(), 1), new Date(new Date().getFullYear(), new Date().getMonth() + 1, 0)], salary_month: '', no_salary_month: false }
        this.pagination.cpage = 1
        this.getData()
      },
      fmtDate(d) {
        if (!d) return ''
        if (d instanceof Date) {
          const y = d.getFullYear(), m = String(d.getMonth() + 1).padStart(2,'0'), day = String(d.getDate()).padStart(2,'0')
          return `${y}-${m}-${day}`
        }
        return d
      },
      fmtMoney(v) {
        if (v === null || v === undefined) return '0'
        const n = parseFloat(v)
        if (isNaN(n)) return v
        return n.toFixed(0).replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,')
      },
      isDue(date) {
        if (!date) return false
        return new Date(date) < new Date()
      },
      buildPayload() {
        const branch_id = (this.searchData.arr_branch || []).map(b => b.id)
        let start_date = '', end_date = ''
        if (Array.isArray(this.searchData.date_range) && this.searchData.date_range[0]) {
          start_date = this.fmtDate(this.searchData.date_range[0])
          end_date   = this.fmtDate(this.searchData.date_range[1])
        }
        let pay_start_date = '', pay_end_date = ''
        if (Array.isArray(this.searchData.pay_date_range) && this.searchData.pay_date_range[0]) {
          pay_start_date = this.fmtDate(this.searchData.pay_date_range[0])
          pay_end_date   = this.fmtDate(this.searchData.pay_date_range[1])
        }
        let salary_month = ''
        if (this.searchData.no_salary_month) {
          salary_month = 'none'
        } else if (this.searchData.salary_month) {
          salary_month = this.searchData.salary_month
        }
        return {
          branch_id,
          team_id:   this.searchData.team_obj ? this.searchData.team_obj.id : 0,
          ec_id:     this.searchData.ec_obj   ? this.searchData.ec_obj.id   : 0,
          register_status: this.searchData.register_status_obj ? this.searchData.register_status_obj.id : -1,
          completion_status: this.searchData.completion_status_obj ? this.searchData.completion_status_obj.id : -1,
          keyword:   this.searchData.keyword  || '',
          start_date, end_date,
          pay_start_date, pay_end_date,
          salary_month,
          pagination: this.pagination,
        }
      },
      getData() {
        this.selected_items = []
        this.selectAll = false
        const ids = []
        if (this.searchData.arr_branch && this.searchData.arr_branch.length) {
          this.searchData.arr_branch.forEach(i => ids.push(i.id))
        }
        this.searchData.branch_id = ids
        this.$vs.loading()
        axios.p('/api/lms/reports/25', this.buildPayload())
          .then(res => {
            this.$vs.loading.close()
            this.datas   = res.data.list    || []
            this.pagination = res.data.paging || this.pagination
            this.summary = res.data.summary || null
            setTimeout(() => { this.pagination.init = 1 }, 500)
          })
          .catch(e => { console.error(e); this.$vs.loading.close() })
      },
      changePage()           { if (this.pagination.init) this.getData() },
      changePageLimit(limit) { this.pagination.cpage = 1; this.pagination.limit = limit; this.getData() },
      exportExcel() {
        const p = this.buildPayload()
        const keys = [], values = []
        if (p.branch_id && p.branch_id.length)  { keys.push('branch_id');  values.push(p.branch_id.join('-')) }
        if (p.team_id && p.team_id !== 0 && p.team_id !== '0')  { keys.push('team_id');  values.push(p.team_id) }
        if (p.ec_id    > 0)  { keys.push('ec_id');    values.push(p.ec_id) }
        if (p.register_status !== -1) { keys.push('register_status'); values.push(p.register_status) }
        if (p.completion_status !== -1) { keys.push('completion_status'); values.push(p.completion_status) }
        if (p.keyword)       { keys.push('keyword');  values.push(encodeURIComponent(p.keyword)) }
        if (p.start_date)     { keys.push('start_date'); values.push(p.start_date) }
        if (p.end_date)       { keys.push('end_date');   values.push(p.end_date) }
        if (p.pay_start_date) { keys.push('pay_start_date'); values.push(p.pay_start_date) }
        if (p.pay_end_date)   { keys.push('pay_end_date');   values.push(p.pay_end_date) }
        if (p.salary_month)   { keys.push('salary_month');   values.push(p.salary_month) }
        if (keys.length === 0) { keys.push('k'); values.push('v') }
        window.open(`/api/lms/exports/report25/${keys.join(',')}/${values.join(',')}?token=${localStorage.getItem('accessToken')}`, '_blank')
      },
      submitReSnapshot() {
        this.showReSnapshotModal = false
        if (!this.reSnapshotMonth) {
          this.$vs.notify({ title: 'Lỗi', text: 'Vui lòng chọn tháng tính lương', color: 'warning' })
          return
        }
        this.$vs.dialog({
          type: 'confirm',
          color: 'warning',
          title: 'Xác nhận đẩy lại chốt lương',
          text: `Bạn có chắc chắn muốn đẩy lại danh sách chốt lương cho tháng ${this.reSnapshotMonth}? Dữ liệu cũ của tháng này sẽ bị xóa và tạo lại.`,
          acceptText: 'Đồng ý',
          cancelText: 'Hủy',
          accept: () => {
            this.$vs.loading()
            axios.p('/api/lms/reports/re-snapshot-agreement-revenue', {
              salary_month: this.reSnapshotMonth
            }).then(res => {
              this.$vs.loading.close()
              this.$vs.notify({ title: 'Thành công', text: res.data.message || 'Đẩy lại chốt lương thành công', color: 'success' })
              this.getData()
            }).catch(err => {
              this.$vs.loading.close()
              this.$vs.notify({ title: 'Lỗi', text: err.response && err.response.data ? err.response.data.message : 'Có lỗi xảy ra', color: 'danger' })
            })
          }
        })
      },
    },
  }
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
#page-report-22 { font-family: 'Inter', sans-serif; }

.rpt-header { display:flex; align-items:center; gap:16px; background:linear-gradient(135deg,#4f46e5 0%,#7c3aed 100%); color:white; padding:20px 24px; border-radius:12px; box-shadow:0 4px 20px rgba(79,70,229,.3); margin-bottom:20px; }
.rpt-header__icon { font-size:26px; width:50px; height:50px; background:rgba(255,255,255,.2); border-radius:12px; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.rpt-header__title { font-size:1.05rem; font-weight:700; margin:0; }
.rpt-header__sub { font-size:.82rem; opacity:.8; margin:3px 0 0; }

.rpt-card { border-radius:12px !important; box-shadow:0 2px 16px rgba(0,0,0,.06) !important; }
.rpt-filter-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(230px,1fr)); gap:16px; }
.rpt-label { display:block; font-size:.75rem; font-weight:600; color:#6b7280; text-transform:uppercase; letter-spacing:.05em; margin-bottom:6px; }
.rpt-actions { display:flex; gap:10px; flex-wrap:wrap; align-items:center; }
.rpt-btn { border-radius:8px !important; }
.rpt-badge-count { margin-left:auto; background:#eef2ff; color:#4338ca; padding:6px 14px; border-radius:20px; font-weight:600; font-size:.85rem; }

/* Summary pills */
.rpt-summary { display:flex; gap:12px; flex-wrap:wrap; }
.rpt-pill { padding:10px 18px; border-radius:10px; min-width:150px; }
.rpt-pill__label { display:block; font-size:.7rem; font-weight:600; text-transform:uppercase; opacity:.7; }
.rpt-pill__value { display:block; font-size:1rem; font-weight:700; }
.rpt-pill--blue  { background:#eff6ff; color:#1d4ed8; }
.rpt-pill--green { background:#d1fae5; color:#065f46; }
.rpt-pill--red   { background:#fee2e2; color:#b91c1c; }

/* Table */
.rpt-table-wrap { overflow-x:auto; max-height:75vh; overflow-y:auto; border-radius:10px; border:1px solid #e5e7eb; }
.rpt-table { width:100%; border-collapse:collapse; font-size:15px; }
.rpt-table thead tr { background:linear-gradient(135deg,#4f46e5 0%,#7c3aed 100%); }
.rpt-table thead th { color:white; font-weight:600; padding:11px 10px; white-space:nowrap; border:1px solid rgba(255,255,255,0.2); text-align:left;  font-size:15px; position:sticky; top:0; z-index:2;  background:linear-gradient(135deg,#4f46e5 0%,#7c3aed 100%); }
.rpt-table thead th.text-right  { text-align:right; }
.rpt-table thead th.text-center { text-align:center; }

.rpt-row { border-bottom:1px solid #f3f4f6; transition:background .15s; }
.rpt-row:hover { background:#f8f7ff; }
.rpt-row td { padding:9px 10px; vertical-align:middle; border:1px solid #e5e7eb; white-space:nowrap; }

.lms-code { font-weight:600; color:#4338ca; font-size:15px; }
.student-name { font-weight:600; }
.student-phone { font-size:15px; }
.text-center { text-align:center; }
.text-right  { text-align:right; }
.py-8 { padding:32px 0; }
.text-wrap-cell { white-space: normal !important; max-width: 300px; word-wrap: break-word; line-height: 1.4; }

.money-cell  { font-weight:600; color:#374151; }
.money-green { font-weight:600; color:#059669; }
.money-red   { font-weight:700; color:#dc2626; }
.date-cell   { font-size:15px; }
.overdue     { color:#dc2626; font-weight:700; }

/* No salary row */
.no-salary-row { background: #f0f0f0 !important; }
.no-salary-row:hover { background: #e8e8e8 !important; }
.no-salary-text { color: #999; font-style: italic; font-weight: 600; text-align: center; white-space: nowrap; }

/* Pagination */
.rpt-paging { display:flex; align-items:center; flex-wrap:wrap; margin-top:16px; }
.paging-limit-btn { display:flex; align-items:center; gap:8px; padding:8px 14px; border:1px solid #e5e7eb; border-radius:8px; cursor:pointer; background:white; font-size:.85rem; font-weight:500; }
.mr-4 { margin-right:16px; }
.multiselect { z-index:999; }
</style>

<style>
.mx-datepicker-popup { z-index: 99999 !important; }
</style>
