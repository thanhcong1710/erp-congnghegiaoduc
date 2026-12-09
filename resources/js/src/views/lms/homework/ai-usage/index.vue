<template>
  <div id="page-hw-ai-usage" class="au mt-5">
    <!-- Bộ lọc -->
    <div class="toolbar">
      <div class="field">
        <label>Tháng</label>
        <input type="month" v-model="month" @change="getData" />
      </div>
      <div class="seg">
        <button v-for="o in typeOptions" :key="o.value" :class="['seg-btn', { active: type === o.value }]" @click="type = o.value; getData()">{{ o.text }}</button>
      </div>
      <button class="btn-light ml-auto" :disabled="!data" @click="exportCsv">⬇ Xuất Excel (CSV)</button>
    </div>

    <template v-if="data">
      <!-- Tổng quan -->
      <div class="tiles">
        <div class="tile">
          <div class="t-icon" style="background:#eaf3ff">📝</div>
          <div><b>{{ units('text') }}</b><span>Lượt TEXT (Writing)</span>
            <small v-if="data.quota.text">/ hạn mức {{ data.quota.text }}</small></div>
        </div>
        <div class="tile">
          <div class="t-icon" style="background:#f1f0ff">🎬</div>
          <div><b>{{ units('video') }}</b><span>Lượt VIDEO (Speaking)</span>
            <small v-if="data.quota.video">/ hạn mức {{ data.quota.video }}</small></div>
        </div>
        <template v-if="data.is_admin">
          <div class="tile">
            <div class="t-icon" style="background:#e6f7ee">💰</div>
            <div><b>{{ money(amount) }}</b><span>Thành tiền theo đơn giá</span>
              <small>TEXT {{ money(data.prices.text) }} · VIDEO {{ money(data.prices.video) }}/lượt</small></div>
          </div>
          <div class="tile">
            <div class="t-icon" style="background:#fff2e3">⚙️</div>
            <div><b>{{ money(costVnd) }}</b><span>Chi phí Gemini thực tế</span>
              <small>${{ costUsd.toFixed(3) }} · lãi gộp {{ margin }}%</small></div>
          </div>
        </template>
      </div>
      <p class="note">1 lượt = 1 bài nộp được AI chấm (VIDEO: tối đa 10 phút/lượt). Bấm lại câu đã có gợi ý, chấm lỗi → không tính lượt.
        <span v-if="errors">Có {{ errors }} lần gọi lỗi (không tính tiền).</span></p>

      <!-- Bảng chi tiết -->
      <div class="tabs">
        <button v-for="t in tabs" :key="t.key" :class="['tab', { active: tab === t.key }]" @click="tab = t.key">{{ t.text }}</button>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>{{ tabs.find(t => t.key === tab).col }}</th>
              <th class="r">Lượt TEXT</th>
              <th class="r">Lượt VIDEO</th>
              <th class="r">Lần gọi</th>
              <th v-if="data.is_admin" class="r">Thành tiền</th>
              <th v-if="data.is_admin" class="r">Chi phí (USD)</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in rows" :key="row.key">
              <td>{{ row.label }}</td>
              <td class="r">{{ row.text }}</td>
              <td class="r">{{ row.video }}</td>
              <td class="r">{{ row.calls }}</td>
              <td v-if="data.is_admin" class="r"><b>{{ money(row.amount) }}</b></td>
              <td v-if="data.is_admin" class="r">{{ row.cost.toFixed(4) }}</td>
            </tr>
            <tr v-if="!rows.length"><td :colspan="data.is_admin ? 6 : 4" class="empty">Chưa có lượt gọi AI trong tháng này</td></tr>
          </tbody>
        </table>
      </div>
    </template>
  </div>
</template>

<script>
import axios from '../../../../http/axios.js'

export default {
  data() {
    return {
      month: new Date().toISOString().substring(0, 7),
      type: '',
      typeOptions: [{ value: '', text: 'Tất cả' }, { value: 'text', text: '📝 TEXT' }, { value: 'video', text: '🎬 VIDEO' }],
      tabs: [
        { key: 'by_class', text: 'Theo lớp', col: 'Lớp' },
        { key: 'by_teacher', text: 'Theo giáo viên', col: 'Giáo viên' },
        { key: 'by_day', text: 'Theo ngày', col: 'Ngày' }
      ],
      tab: 'by_class',
      data: null
    }
  },
  computed: {
    amount() {
      return this.units('text') * this.data.prices.text + this.units('video') * this.data.prices.video
    },
    costUsd() {
      return this.data.summary.reduce((s, r) => s + Number(r.cost_usd || 0), 0)
    },
    costVnd() {
      return Math.round(this.costUsd * this.data.prices.usd_vnd)
    },
    margin() {
      return this.amount ? Math.round((1 - this.costVnd / this.amount) * 100) : 0
    },
    errors() {
      return this.data.summary.reduce((s, r) => s + Number(r.errors || 0), 0)
    },
    // Gộp dòng text/video theo lớp / giáo viên / ngày
    rows() {
      const keyOf = { by_class: r => [r.class_id, r.cls_name || '—'], by_teacher: r => [r.triggered_by, r.teacher_name || '—'], by_day: r => [r.day, r.day] }[this.tab]
      const map = {}
      this.data[this.tab].forEach(r => {
        const [key, label] = keyOf(r)
        const row = map[key] || (map[key] = { key, label, text: 0, video: 0, calls: 0, cost: 0, amount: 0 })
        row[r.billing_type] += Number(r.units || 0)
        row.calls += Number(r.calls || 0)
        row.cost += Number(r.cost_usd || 0)
      })
      return Object.values(map).map(r => {
        if (this.data.is_admin) r.amount = r.text * this.data.prices.text + r.video * this.data.prices.video
        return r
      })
    }
  },
  created() {
    this.getData()
  },
  methods: {
    getData() {
      this.$vs.loading()
      axios.g(`/api/homework/classes/ai-usages/report?month=${this.month}&billing_type=${this.type}`).then(res => {
        this.$vs.loading.close()
        if (res.data.status == 1) this.data = res.data.data
      }).catch(() => this.$vs.loading.close())
    },
    units(type) {
      const r = this.data.summary.find(x => x.billing_type === type)
      return r ? Number(r.units || 0) : 0
    },
    money(v) {
      return Number(v || 0).toLocaleString('vi-VN') + ' đ'
    },
    exportCsv() {
      const col = this.tabs.find(t => t.key === this.tab).col
      const head = [col, 'Lượt TEXT', 'Lượt VIDEO', 'Lần gọi'].concat(this.data.is_admin ? ['Thành tiền (đ)', 'Chi phí (USD)'] : [])
      const lines = [head].concat(this.rows.map(r => [r.label, r.text, r.video, r.calls].concat(this.data.is_admin ? [r.amount, r.cost.toFixed(4)] : [])))
      const csv = '﻿' + lines.map(l => l.map(v => `"${String(v).replace(/"/g, '""')}"`).join(',')).join('\n')
      const a = document.createElement('a')
      a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }))
      a.download = `thong-ke-ai-${this.month}-${this.tab}.csv`
      a.click()
    }
  }
}
</script>

<style scoped>
.au { font-size: 14px; color: #3a3a4a; }
.ml-auto { margin-left: auto; }
.toolbar { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px; background: #fff; border-radius: 12px; padding: 12px 14px; margin-bottom: 14px; box-shadow: 0 2px 10px rgba(30, 30, 60, .05); }
.field { display: flex; flex-direction: column; gap: 4px; }
.field label { font-size: 13px; color: #8a8aa0; }
.field input { height: 38px; border: 1px solid #e3e3ec; border-radius: 9px; padding: 0 10px; font-size: 14px; }
.seg { display: inline-flex; background: #f3f3f8; border-radius: 10px; padding: 3px; }
.seg-btn { padding: 7px 14px; background: transparent; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; color: #6b6b80; }
.seg-btn.active { background: #fff; color: #5a4fd8; font-weight: 600; box-shadow: 0 1px 4px rgba(30, 30, 60, .12); }
.btn-light { height: 38px; padding: 0 14px; border: none; border-radius: 9px; background: #f0f0f6; color: #4a4a5e; font-weight: 600; font-size: 14px; cursor: pointer; }
.tiles { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 12px; }
.tile { display: flex; align-items: center; gap: 12px; background: #fff; border-radius: 12px; padding: 14px 16px; box-shadow: 0 2px 10px rgba(30, 30, 60, .05); }
.t-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
.tile b { display: block; font-size: 22px; color: #2b2b3c; line-height: 1.2; }
.tile span { display: block; font-size: 13px; color: #6b6b80; }
.tile small { font-size: 13px; color: #9a9ab0; }
.note { font-size: 13px; color: #8a8aa0; margin: 10px 2px 16px; }
.tabs { display: flex; gap: 4px; border-bottom: 2px solid #ececf3; }
.tab { padding: 9px 16px; background: none; border: none; font-size: 14px; font-weight: 600; color: #8a8aa0; cursor: pointer; border-bottom: 3px solid transparent; margin-bottom: -2px; }
.tab.active { color: #5a4fd8; border-bottom-color: #7367f0; }
.table-wrap { background: #fff; border-radius: 0 0 12px 12px; overflow-x: auto; box-shadow: 0 2px 10px rgba(30, 30, 60, .05); }
table { width: 100%; border-collapse: collapse; }
th { text-align: left; font-size: 13px; font-weight: 600; color: #8a8aa0; background: #fafafc; padding: 10px 14px; border-bottom: 1px solid #ececf3; white-space: nowrap; }
td { padding: 10px 14px; border-bottom: 1px solid #f2f2f6; font-size: 14px; white-space: nowrap; }
.r { text-align: right; }
.empty { text-align: center; color: #9a9ab0; padding: 30px; }
</style>
