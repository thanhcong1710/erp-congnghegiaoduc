<template>
  <div id="crm-handovers" class="ho">
    <!-- KPI -->
    <div class="ho-kpis">
      <div class="ho-kpi">
        <div class="ho-kpi__icon" style="background:#ede9fe;color:#7367f0"><i class="fas fa-database"></i></div>
        <div><div class="ho-kpi__val">{{ fmt(summary.created) }}</div><div class="ho-kpi__lbl">Data tôi tạo trong kỳ</div></div>
      </div>
      <div class="ho-kpi">
        <div class="ho-kpi__icon" style="background:#dcfce7;color:#16a34a"><i class="fas fa-user-check"></i></div>
        <div><div class="ho-kpi__val">{{ fmt(summary.assigned) }}</div><div class="ho-kpi__lbl">Đã bàn giao cho Sale</div></div>
      </div>
      <div class="ho-kpi">
        <div class="ho-kpi__icon" style="background:#fef3c7;color:#d97706"><i class="fas fa-hourglass-half"></i></div>
        <div><div class="ho-kpi__val">{{ fmt(pending.length) }}</div><div class="ho-kpi__lbl">Chờ bàn giao (tất cả thời gian)</div></div>
      </div>
      <div class="ho-kpi">
        <div class="ho-kpi__icon" style="background:#dbeafe;color:#2563eb"><i class="fas fa-file-signature"></i></div>
        <div><div class="ho-kpi__val">{{ fmt(summary.bought) }}</div><div class="ho-kpi__lbl">Đã mua (trong kỳ)</div></div>
      </div>
    </div>

    <vx-card no-shadow class="mt-5">
      <div class="ho-filter">
        <div class="ho-field">
          <label>Tạo từ ngày</label>
          <input type="date" class="ho-input" v-model="filter.from_date" @change="load" />
        </div>
        <div class="ho-field">
          <label>Đến ngày</label>
          <input type="date" class="ho-input" v-model="filter.to_date" @change="load" />
        </div>
        <div class="ho-field ho-field--btn">
          <vs-button @click="load"><i class="fa fa-search"></i> Thống kê</vs-button>
          <vs-button color="dark" type="border" @click="quick('today')">Hôm nay</vs-button>
          <vs-button color="dark" type="border" @click="quick('week')">Tuần này</vs-button>
          <vs-button color="dark" type="border" @click="quick('month')">Tháng này</vs-button>
        </div>
      </div>
      <p class="ho-note"><i class="fas fa-lock"></i> Chỉ thống kê và bàn giao data do chính bạn tạo. Số "Đã nhận hôm nay" tính mọi data Sale được giao trong ngày (kể cả từ người khác) để chia cho đều.</p>

      <h5 class="ho-title"><i class="fas fa-users"></i> Bàn giao theo Sale</h5>
      <div class="ho-table-wrap">
        <table class="ho-table">
          <thead>
            <tr>
              <th class="tc" style="width:70px">Nhận data</th>
              <th>Sale</th>
              <th class="tc">Data tôi đã giao (kỳ)</th>
              <th class="tc">Đã mua</th>
              <th class="tc">Tỷ lệ chốt</th>
              <th class="tc">Đã nhận hôm nay</th>
              <th class="tc">Gợi ý giao thêm</th>
              <th class="tc">Hôm nay sau khi chia</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="s in stats" :key="s.id" :class="{ 'is-off': s.in_pool && !enabled[s.id] }">
              <td class="tc">
                <input v-if="s.in_pool" type="checkbox" class="ho-check" v-model="enabled[s.id]" @change="suggest" />
                <span v-else class="ho-sub" title="Không còn trong danh sách Sale cùng cơ sở">—</span>
              </td>
              <td class="nowrap">
                <b>{{ s.name }}</b> <span class="ho-sub">({{ s.hrm_id }})</span>
                <span v-if="s.is_leader" class="ho-badge ho-badge--lead">Trưởng nhóm</span>
              </td>
              <td class="tc"><b>{{ fmt(s.range_total) }}</b></td>
              <td class="tc">{{ fmt(s.range_bought) }}</td>
              <td class="tc">{{ s.range_total ? Math.round(s.range_bought * 100 / s.range_total) + '%' : '—' }}</td>
              <td class="tc">{{ fmt(s.today_total) }}</td>
              <td class="tc"><b v-if="suggestCount[s.id]" style="color:#7367f0">+{{ suggestCount[s.id] }}</b><span v-else class="ho-sub">0</span></td>
              <td class="tc"><b>{{ fmt(s.today_total + (suggestCount[s.id] || 0)) }}</b></td>
            </tr>
            <tr v-if="!loading && !stats.length">
              <td colspan="8" class="ho-empty">Không có Sale nào cùng cơ sở để bàn giao</td>
            </tr>
          </tbody>
          <tfoot v-if="stats.length">
            <tr>
              <td></td>
              <td><b>Tổng</b></td>
              <td class="tc"><b>{{ fmt(summary.assigned) }}</b></td>
              <td class="tc"><b>{{ fmt(sumBy('range_bought')) }}</b></td>
              <td></td>
              <td class="tc"><b>{{ fmt(sumBy('today_total')) }}</b></td>
              <td class="tc"><b>+{{ fmt(selectedRows.length) }}</b></td>
              <td class="tc ho-sub">Mục tiêu ≈ {{ dailyTarget }} data/Sale</td>
            </tr>
          </tfoot>
        </table>
      </div>
    </vx-card>

    <vx-card no-shadow class="mt-5">
      <div class="ho-head">
        <h5 class="ho-title m-0"><i class="fas fa-inbox"></i> Data mới chưa bàn giao <span class="ho-sub">({{ pending.length }})</span></h5>
        <div class="ho-actions">
          <vs-button color="primary" type="border" @click="suggest" :disabled="!pending.length"><i class="fas fa-magic"></i> Gợi ý chia đều</vs-button>
          <vs-button color="success" @click="assign" :disabled="!selectedRows.length || saving"><i class="fas fa-share"></i> Bàn giao {{ selectedRows.length }} data</vs-button>
        </div>
      </div>
      <p class="ho-note">Gợi ý: mỗi data được giao cho Sale đang có <b>ít data nhận trong ngày nhất</b> (bằng nhau thì ưu tiên Sale ít data từ bạn trong kỳ). Data có cơ sở chỉ giao cho Sale cùng cơ sở. Có thể đổi Sale từng dòng trước khi bàn giao.</p>
      <div class="ho-table-wrap">
        <table class="ho-table">
          <thead>
            <tr>
              <th class="tc" style="width:46px"><input type="checkbox" class="ho-check" :checked="allChecked" @change="toggleAll($event.target.checked)" /></th>
              <th>Phụ huynh</th>
              <th>SĐT</th>
              <th>Học sinh</th>
              <th>Nguồn</th>
              <th style="min-width:240px">Cơ sở</th>
              <th>Ngày tạo</th>
              <th style="min-width:220px">Giao cho Sale</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="r in pending" :key="r.id">
              <td class="tc"><input type="checkbox" class="ho-check" v-model="checked[r.id]" @change="recount" /></td>
              <td class="nowrap"><router-link :to="`/crm/parent/${r.id}/detail`">{{ r.name || '—' }}</router-link></td>
              <td class="nowrap">{{ r.mobile_1 }}</td>
              <td>{{ r.student_names || '—' }}</td>
              <td>{{ r.source_name || '—' }}<span v-if="r.source_detail_name" class="ho-sub"> · {{ r.source_detail_name }}</span></td>
              <td class="nowrap">{{ r.branch_name || 'Chưa chọn' }}</td>
              <td class="nowrap">{{ r.created_at | dt }}</td>
              <td>
                <select class="ho-input ho-select" v-model.number="target[r.id]" @change="onPick(r)">
                  <option :value="0">— Chọn Sale —</option>
                  <option v-for="s in eligible(r)" :key="s.id" :value="s.id">{{ s.name }} ({{ s.hrm_id }})</option>
                </select>
              </td>
            </tr>
            <tr v-if="!loading && !pending.length">
              <td colspan="8" class="ho-empty"><i class="fas fa-check-circle"></i><div>Không còn data nào chờ bàn giao</div></td>
            </tr>
          </tbody>
        </table>
      </div>
    </vx-card>
  </div>
</template>

<script>
  import axios from '../../../http/axios.js'

  const ymd = d => {
    const p = n => String(n).padStart(2, '0')
    return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`
  }

  export default {
    data() {
      const now = new Date()
      return {
        filter: { from_date: ymd(new Date(now.getFullYear(), now.getMonth(), 1)), to_date: ymd(now) },
        summary: {},
        stats: [],
        pending: [],
        enabled: {},
        checked: {},
        target: {},
        suggestCount: {},
        loading: false,
        saving: false,
      }
    },
    filters: {
      dt(v) {
        if (!v) return '—'
        const d = new Date(String(v).replace(' ', 'T'))
        if (isNaN(d)) return v
        const p = n => String(n).padStart(2, '0')
        return `${p(d.getDate())}/${p(d.getMonth() + 1)}/${d.getFullYear()} ${p(d.getHours())}:${p(d.getMinutes())}`
      }
    },
    computed: {
      pool() { return this.stats.filter(s => s.in_pool && this.enabled[s.id]) },
      selectedRows() { return this.pending.filter(r => this.checked[r.id] && this.target[r.id]) },
      allChecked() { return this.pending.length > 0 && this.pending.every(r => this.checked[r.id]) },
      dailyTarget() {
        const n = this.pool.length
        if (!n) return 0
        const today = this.pool.reduce((a, s) => a + s.today_total, 0)
        return Math.ceil((today + this.selectedRows.length) / n)
      },
    },
    created() { this.load() },
    methods: {
      fmt(n) { return Number(n || 0).toLocaleString('vi-VN') },
      sumBy(k) { return this.stats.reduce((a, s) => a + (s[k] || 0), 0) },
      quick(type) {
        const now = new Date()
        let from = now
        if (type === 'week') { from = new Date(now); from.setDate(now.getDate() - ((now.getDay() + 6) % 7)) }
        if (type === 'month') from = new Date(now.getFullYear(), now.getMonth(), 1)
        this.filter.from_date = ymd(from)
        this.filter.to_date = ymd(now)
        this.load()
      },
      load() {
        this.loading = true
        this.$vs.loading()
        axios.p('/api/crm/handovers/data', this.filter).then(res => {
          this.$vs.loading.close()
          this.loading = false
          const r = res.data || {}
          if (!r.status) {
            this.$vs.notify({ title: 'Thông báo', text: r.message, color: 'warning', iconPack: 'feather', icon: 'icon-alert-triangle' })
            return
          }
          const d = r.data
          this.summary = d.summary
          this.stats = d.stats
          this.pending = d.pending
          const enabled = {}
          d.stats.forEach(s => { if (s.in_pool) enabled[s.id] = this.enabled[s.id] !== undefined ? this.enabled[s.id] : true })
          this.enabled = enabled
          const checked = {}
          d.pending.forEach(p => { checked[p.id] = true })
          this.checked = checked
          this.suggest()
        }).catch(() => { this.$vs.loading.close(); this.loading = false })
      },
      eligible(row) {
        const list = this.stats.filter(s => s.in_pool)
        if (!row.branch_id) return list
        return list.filter(s => s.branch_ids.indexOf(Number(row.branch_id)) !== -1)
      },
      // Tham lam: giao lần lượt data (cũ trước) cho Sale có tổng data nhận trong ngày thấp nhất
      suggest() {
        const load = {}
        const range = {}
        this.pool.forEach(s => { load[s.id] = s.today_total; range[s.id] = s.range_total })
        const target = {}
        this.pending.forEach(r => {
          if (!this.checked[r.id]) { target[r.id] = this.target[r.id] || 0; return }
          const cands = this.eligible(r).filter(s => load[s.id] !== undefined)
          if (!cands.length) { target[r.id] = 0; return }
          cands.sort((a, b) => (load[a.id] - load[b.id]) || (range[a.id] - range[b.id]) || (a.id - b.id))
          const pick = cands[0].id
          target[r.id] = pick
          load[pick]++
          range[pick]++
        })
        this.target = target
        this.recount()
      },
      recount() {
        const c = {}
        this.pending.forEach(r => {
          const t = this.target[r.id]
          if (this.checked[r.id] && t) c[t] = (c[t] || 0) + 1
        })
        this.suggestCount = c
      },
      onPick(row) {
        if (this.target[row.id]) this.$set(this.checked, row.id, true)
        this.recount()
      },
      toggleAll(v) {
        const checked = {}
        this.pending.forEach(r => { checked[r.id] = v })
        this.checked = checked
        if (v) this.suggest(); else this.recount()
      },
      assign() {
        const items = this.selectedRows.map(r => ({ parent_id: r.id, owner_id: this.target[r.id] }))
        if (!items.length) return
        this.$vs.dialog({
          type: 'confirm',
          color: 'success',
          title: 'Xác nhận bàn giao',
          text: `Bàn giao ${items.length} data cho ${Object.keys(this.suggestCount).length} Sale?`,
          acceptText: 'Bàn giao',
          cancelText: 'Huỷ',
          accept: () => {
            this.saving = true
            this.$vs.loading()
            axios.p('/api/crm/handovers/assign', { items }).then(res => {
              this.$vs.loading.close()
              this.saving = false
              const r = res.data || {}
              this.$vs.notify({ title: r.status ? 'Thành công' : 'Thông báo', text: r.message, color: r.status ? 'success' : 'warning', iconPack: 'feather', icon: r.status ? 'icon-check' : 'icon-alert-triangle' })
              this.load()
            }).catch(() => { this.$vs.loading.close(); this.saving = false })
          }
        })
      },
    },
  }
</script>

<style scoped>
.ho { font-size: 14px; }
.ho-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; }
.ho-kpi { display: flex; align-items: center; gap: 14px; background: #fff; border-radius: 10px; padding: 16px 18px; box-shadow: 0 1px 4px rgba(15, 23, 42, .06); }
.ho-kpi__icon { width: 46px; height: 46px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0; }
.ho-kpi__val { font-size: 20px; font-weight: 700; color: #0f172a; }
.ho-kpi__lbl { font-size: 13px; color: #64748b; white-space: nowrap; }
.ho-filter { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; }
.ho-field { display: flex; flex-direction: column; gap: 4px; }
.ho-field label { font-size: 13px; font-weight: 600; color: #475569; }
.ho-field--btn { flex-direction: row; gap: 8px; flex-wrap: wrap; }
.ho-input { height: 38px; padding: 0 10px; font-size: 14px; background: #fff; border: 1.5px solid #cbd5e1; border-radius: 6px; cursor: pointer; color: #0f172a; }
.ho-input:focus { outline: none; border-color: #7367f0; box-shadow: 0 0 0 3px rgba(115, 103, 240, .15); }
.ho-select { width: 100%; min-width: 200px; }
.ho-note { font-size: 13px; color: #64748b; margin: 10px 0 14px; }
.ho-title { font-size: 16px; font-weight: 700; color: #0f172a; margin: 6px 0 10px; }
.ho-title i { color: #7367f0; margin-right: 6px; }
.ho-head { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
.ho-actions { display: flex; gap: 8px; flex-wrap: wrap; }
.ho-table-wrap { overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 8px; max-height: 65vh; overflow-y: auto; }
.ho-table { width: 100%; border-collapse: collapse; font-size: 14px; }
.ho-table th { position: sticky; top: 0; background: #f8fafc; font-size: 13px; font-weight: 700; color: #475569; padding: 10px 12px; border-bottom: 1px solid #e2e8f0; white-space: nowrap; text-align: left; z-index: 1; }
.ho-table td { padding: 9px 12px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
.ho-table tfoot td { background: #f8fafc; border-top: 1px solid #e2e8f0; }
.ho-table tr.is-off td { opacity: .5; }
.ho-table .tc { text-align: center; }
.nowrap { white-space: nowrap; }
.ho-sub { font-size: 13px; color: #94a3b8; }
.ho-check { width: 16px; height: 16px; cursor: pointer; accent-color: #7367f0; }
.ho-badge { display: inline-block; font-size: 13px; padding: 1px 8px; border-radius: 999px; margin-left: 6px; white-space: nowrap !important; }
.ho-badge--lead { background: #ede9fe; color: #7367f0; }
.ho-empty { text-align: center; padding: 30px 10px !important; color: #94a3b8; }
.ho-empty i { font-size: 26px; color: #16a34a; display: block; margin-bottom: 6px; }
</style>
