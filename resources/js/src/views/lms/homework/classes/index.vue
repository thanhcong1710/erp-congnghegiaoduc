<template>
  <div id="page-homework-classes" class="hw-module mt-5">
    <!-- Tổng quan -->
    <div class="overview">
      <div class="ov-card">
        <div class="ov-icon" style="background:#eeedff">🏫</div>
        <div><b>{{ list.length }}</b><span>Lớp {{ search.status === 1 ? 'đang học' : 'đã kết thúc' }}</span></div>
      </div>
      <div class="ov-card">
        <div class="ov-icon" style="background:#e6f7ee">👥</div>
        <div><b>{{ sum('total_students') }}</b><span>Học viên</span></div>
      </div>
      <div class="ov-card">
        <div class="ov-icon" style="background:#eaf3ff">📥</div>
        <div><b>{{ sum('total_submissions') }}</b><span>Bài đã nộp</span></div>
      </div>
      <div :class="['ov-card', { alert: sum('pending_review') > 0 }]">
        <div class="ov-icon" style="background:#fdeaea">⏳</div>
        <div><b>{{ sum('pending_review') }}</b><span>Bài chờ chấm</span></div>
      </div>
    </div>

    <!-- Thanh lọc -->
    <div class="toolbar">
      <div class="search-box">
        <feather-icon icon="SearchIcon" svgClasses="h-5 w-5" />
        <input v-model="search.keyword" placeholder="Tìm lớp, VD: S104, W110..." @input="onKeyword" />
      </div>
      <div class="seg">
        <button v-for="opt in productOptions" :key="opt.value" :class="['seg-btn', { active: search.product_id === opt.value }]" @click="setFilter('product_id', opt.value)">
          {{ opt.icon }} {{ opt.text }}
        </button>
      </div>
      <div class="seg">
        <button :class="['seg-btn', { active: search.status === 1 }]" @click="setFilter('status', 1)">Đang học</button>
        <button :class="['seg-btn', { active: search.status === 2 }]" @click="setFilter('status', 2)">Đã kết thúc</button>
      </div>
      <div class="seg ml-auto">
        <button :class="['seg-btn icon', { active: view === 'grid' }]" title="Dạng thẻ" @click="setView('grid')"><feather-icon icon="GridIcon" svgClasses="h-4 w-4" /></button>
        <button :class="['seg-btn icon', { active: view === 'table' }]" title="Dạng bảng" @click="setView('table')"><feather-icon icon="ListIcon" svgClasses="h-4 w-4" /></button>
      </div>
    </div>

    <template v-if="sorted.length">
      <!-- Dạng thẻ -->
      <div v-if="view === 'grid'" class="class-grid">
        <div v-for="item in sorted" :key="item.id" :class="['class-card', skillOf(item), { 'has-pending': item.pending_review > 0 }]" @click="open(item)">
          <div class="card-head">
            <div class="skill-icon">{{ item.product_id == 28 ? '🎤' : '✍️' }}</div>
            <div class="flex-1 min-w-0">
              <div class="cls-name">{{ item.cls_name }}</div>
              <div class="skill-text">{{ item.product_name }}</div>
            </div>
            <span :class="['status', phase(item).cls]">{{ phase(item).text }}</span>
          </div>

          <div class="card-meta">
            <span class="truncate"><feather-icon icon="UserIcon" svgClasses="h-4 w-4" /> {{ item.teacher_name || 'Chưa có GV' }}</span>
            <span><feather-icon icon="CalendarIcon" svgClasses="h-4 w-4" /> {{ fmtShort(item.cls_startdate) }} – {{ fmtShort(item.cls_enddate) }}</span>
          </div>

          <div class="progress" :title="`Đã học ${done(item)}/${item.total_lessons} buổi`">
            <div class="progress-fill" :style="{ width: pct(item) + '%' }"></div>
          </div>

          <div class="card-foot">
            <span class="kpi" title="Học viên"><feather-icon icon="UsersIcon" svgClasses="h-4 w-4" /> <b>{{ item.total_students }}</b> HV</span>
            <span class="kpi" title="Bài đã nộp"><feather-icon icon="InboxIcon" svgClasses="h-4 w-4" /> <b>{{ item.total_submissions }}</b> bài nộp</span>
            <span v-if="item.pending_review > 0" class="kpi pending" title="Bài chờ chấm">⏳ <b>{{ item.pending_review }}</b> chờ chấm</span>
            <feather-icon icon="ChevronRightIcon" svgClasses="h-5 w-5" class="go" />
          </div>
        </div>
      </div>

      <!-- Dạng bảng -->
      <div v-else class="table-wrap">
        <table class="cls-table">
          <thead>
            <tr>
              <th>Lớp</th>
              <th>Giáo viên</th>
              <th>Thời gian</th>
              <th style="width:180px">Tiến độ</th>
              <th class="text-center">Học viên</th>
              <th class="text-center">Đã nộp</th>
              <th class="text-center">Chờ chấm</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in sorted" :key="item.id" :class="skillOf(item)" @click="open(item)">
              <td>
                <div class="t-class">
                  <span class="t-icon">{{ item.product_id == 28 ? '🎤' : '✍️' }}</span>
                  <div>
                    <b>{{ item.cls_name }}</b>
                    <div class="t-sub">{{ item.product_name }}</div>
                  </div>
                </div>
              </td>
              <td>{{ item.teacher_name || '—' }}</td>
              <td>{{ fmtShort(item.cls_startdate) }} – {{ fmtShort(item.cls_enddate) }}</td>
              <td>
                <div class="t-progress">
                  <div class="progress"><div class="progress-fill" :style="{ width: pct(item) + '%' }"></div></div>
                  <span :class="['status', phase(item).cls]">{{ phase(item).text }}</span>
                </div>
              </td>
              <td class="text-center"><b>{{ item.total_students }}</b></td>
              <td class="text-center">{{ item.total_submissions }}</td>
              <td class="text-center">
                <span v-if="item.pending_review > 0" class="pill-danger">{{ item.pending_review }}</span>
                <span v-else class="text-muted">0</span>
              </td>
              <td class="text-right"><feather-icon icon="ChevronRightIcon" svgClasses="h-5 w-5" class="go" /></td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <div v-else-if="loaded" class="empty">
      <div class="empty-icon">📭</div>
      <p>Không có lớp Toeic Speaking / Writing nào phù hợp.</p>
    </div>
  </div>
</template>

<script>
import axios from '../../../../http/axios.js'

const VIEW_KEY = 'hw_classes_view'

export default {
  data() {
    let view = 'grid'
    try { view = localStorage.getItem(VIEW_KEY) || 'grid' } catch (e) { /* bỏ qua */ }
    return {
      search: { keyword: '', product_id: '', status: 1 },
      productOptions: [
        { value: '', text: 'Tất cả', icon: '📚' },
        { value: 28, text: 'Speaking', icon: '🎤' },
        { value: 29, text: 'Writing', icon: '✍️' }
      ],
      list: [],
      loaded: false,
      view
    }
  },
  computed: {
    // Lớp có bài chờ chấm lên đầu, sau đó lớp đang học, cuối cùng lớp sắp khai giảng
    sorted() {
      const rank = item => (item.pending_review > 0 ? 0 : (this.done(item) > 0 ? 1 : 2))
      return [...this.list].sort((a, b) => rank(a) - rank(b) || Number(b.pending_review) - Number(a.pending_review))
    }
  },
  created() {
    this.getData()
  },
  methods: {
    getData() {
      this.$vs.loading()
      axios.p('/api/homework/classes/list', this.search).then(res => {
        this.$vs.loading.close()
        this.list = res.data.data || []
        this.loaded = true
      }).catch(() => this.$vs.loading.close())
    },
    setFilter(key, value) {
      this.search[key] = value
      this.getData()
    },
    setView(view) {
      this.view = view
      try { localStorage.setItem(VIEW_KEY, view) } catch (e) { /* bỏ qua */ }
    },
    // Tìm kiếm khi gõ (chờ 400ms)
    onKeyword() {
      clearTimeout(this._kw)
      this._kw = setTimeout(this.getData, 400)
    },
    open(item) {
      this.$router.push(`/lms/homework/classes/${item.id}`)
    },
    sum(field) {
      return this.list.reduce((s, c) => s + Number(c[field] || 0), 0)
    },
    done(item) {
      return Math.min(Number(item.lessons_done), Number(item.total_lessons))
    },
    pct(item) {
      return item.total_lessons ? Math.round(this.done(item) * 100 / item.total_lessons) : 0
    },
    // Giai đoạn của lớp
    phase(item) {
      const today = new Date().toISOString().substring(0, 10)
      if (item.cls_startdate && item.cls_startdate > today) return { text: 'KG ' + this.fmtShort(item.cls_startdate), cls: 'st-soon' }
      if (item.cls_enddate && item.cls_enddate < today) return { text: 'Đã kết thúc', cls: 'st-end' }
      return { text: `Buổi ${this.done(item)}/${item.total_lessons}`, cls: 'st-run' }
    },
    skillOf(item) {
      return item.product_id == 28 ? 'speaking' : 'writing'
    },
    fmtShort(d) {
      if (!d) return '—'
      const [y, m, day] = d.split('-')
      return `${day}/${m}/${y.substring(2)}`
    }
  }
}
</script>

<style scoped>
.hw-module { font-size: 14px; color: #3a3a4a; }
.flex-1 { flex: 1; }
.min-w-0 { min-width: 0; }
.ml-auto { margin-left: auto; }
.text-muted { color: #a0a0b4; }
.truncate { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

/* Tổng quan */
.overview { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 16px; }
@media (max-width: 900px) { .overview { grid-template-columns: repeat(2, 1fr); } }
.ov-card { display: flex; align-items: center; gap: 12px; background: #fff; border-radius: 12px; padding: 14px 16px; box-shadow: 0 2px 10px rgba(30, 30, 60, .05); }
.ov-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; }
.ov-card b { display: block; font-size: 22px; line-height: 1.1; color: #2b2b3c; }
.ov-card span { font-size: 13px; color: #8a8aa0; }
.ov-card.alert b { color: #d64545; }

/* Thanh lọc */
.toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; background: #fff; border-radius: 12px; padding: 10px 12px; margin-bottom: 16px; box-shadow: 0 2px 10px rgba(30, 30, 60, .05); }
.search-box { display: flex; align-items: center; gap: 8px; border: 1px solid #e3e3ec; border-radius: 10px; padding: 0 12px; width: 300px; color: #9a9ab0; }
.search-box input { border: none; outline: none; padding: 9px 0; font-size: 14px; width: 100%; color: #3a3a4a; }
.seg { display: inline-flex; background: #f3f3f8; border-radius: 10px; padding: 3px; }
.seg-btn { padding: 7px 14px; background: transparent; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 500; color: #6b6b80; display: inline-flex; align-items: center; gap: 4px; }
.seg-btn.icon { padding: 7px 10px; }
.seg-btn.active { background: #fff; color: #5a4fd8; box-shadow: 0 1px 4px rgba(30, 30, 60, .12); font-weight: 600; }

/* Thẻ lớp */
.class-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 14px; }
.class-card { --accent: #7367f0; --soft: #f1f0ff; --text: #5a4fd8; background: #fff; border: 1px solid #ececf3; border-radius: 14px; padding: 14px 16px; cursor: pointer; transition: box-shadow .15s, border-color .15s, transform .15s; }
.class-card.writing { --accent: #f08a24; --soft: #fff2e3; --text: #c56a12; }
.class-card:hover { border-color: var(--accent); box-shadow: 0 8px 22px rgba(30, 30, 60, .09); transform: translateY(-2px); }
.class-card.has-pending { border-color: #f5b5b5; background: linear-gradient(180deg, #fff8f8 0%, #fff 40%); }
.card-head { display: flex; align-items: center; gap: 12px; }
.skill-icon { width: 42px; height: 42px; border-radius: 12px; background: var(--soft); display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
.cls-name { font-size: 18px; font-weight: 700; color: #2b2b3c; line-height: 1.2; }
.skill-text { font-size: 13px; font-weight: 600; color: var(--text); }
.status { font-size: 13px; font-weight: 600; padding: 3px 10px; border-radius: 20px; white-space: nowrap; }
.st-run { background: #e6f7ee; color: #1f9d57; }
.st-soon { background: #eaf3ff; color: #2f6fd6; }
.st-end { background: #f0f0f5; color: #8a8aa0; }
.card-meta { display: flex; flex-direction: column; gap: 4px; margin: 12px 0 10px; font-size: 13px; color: #6b6b80; }
.card-meta span { display: flex; align-items: center; gap: 6px; min-width: 0; }
.progress { height: 6px; background: #f0f0f5; border-radius: 6px; overflow: hidden; }
.progress-fill { height: 100%; background: var(--accent, #7367f0); border-radius: 6px; }
.card-foot { display: flex; align-items: center; gap: 12px; white-space: nowrap; margin-top: 12px; padding-top: 10px; border-top: 1px solid #f2f2f6; font-size: 13px; color: #6b6b80; }
.kpi { display: inline-flex; align-items: center; gap: 4px; }
.kpi b { color: #2b2b3c; font-size: 14px; }
.kpi.pending { background: #fdeaea; color: #d64545; padding: 2px 8px; border-radius: 8px; font-weight: 600; }
.kpi.pending b { color: #d64545; }
.go { margin-left: auto; color: #b0b0c4; }
.class-card:hover .go { color: var(--accent); }

/* Dạng bảng */
.table-wrap { background: #fff; border-radius: 12px; box-shadow: 0 2px 10px rgba(30, 30, 60, .05); overflow-x: auto; }
.cls-table { width: 100%; border-collapse: collapse; font-size: 14px; }
.cls-table th { text-align: left; padding: 12px 14px; font-size: 13px; font-weight: 600; color: #8a8aa0; background: #fafafc; border-bottom: 1px solid #ececf3; white-space: nowrap; }
.cls-table td { padding: 10px 14px; border-bottom: 1px solid #f2f2f6; white-space: nowrap; }
.cls-table tbody tr { cursor: pointer; }
.cls-table tbody tr:hover { background: #fafaff; }
.cls-table tr.speaking { --accent: #7367f0; }
.cls-table tr.writing { --accent: #f08a24; }
.cls-table .text-center { text-align: center; }
.cls-table .text-right { text-align: right; }
.t-class { display: flex; align-items: center; gap: 10px; }
.t-icon { font-size: 18px; }
.t-sub { font-size: 13px; color: #8a8aa0; }
.t-progress { display: flex; flex-direction: column; gap: 4px; }
.t-progress .status { align-self: flex-start; }
.pill-danger { background: #fdeaea; color: #d64545; font-weight: 700; padding: 2px 10px; border-radius: 10px; }

.empty { text-align: center; padding: 60px 20px; background: #fff; border-radius: 14px; color: #8a8aa0; font-size: 15px; }
.empty-icon { font-size: 44px; margin-bottom: 8px; }
</style>
