<template>
  <div id="page-homework-classes" class="hw-module mt-5">
    <!-- Thanh lọc -->
    <div class="toolbar">
      <div class="search-box">
        <feather-icon icon="SearchIcon" svgClasses="h-5 w-5" />
        <input v-model="search.keyword" placeholder="Tìm lớp, VD: S104, W110..." @input="onKeyword" />
      </div>
      <div class="seg">
        <button v-for="opt in productOptions" :key="opt.value" :class="['seg-btn', { active: search.product_id === opt.value }]" @click="setFilter('product_id', opt.value)">
          <span>{{ opt.icon }}</span> {{ opt.text }}
        </button>
      </div>
      <div class="seg">
        <button :class="['seg-btn', { active: search.status === 1 }]" @click="setFilter('status', 1)">Đang học</button>
        <button :class="['seg-btn', { active: search.status === 2 }]" @click="setFilter('status', 2)">Đã kết thúc</button>
      </div>
      <div class="summary" v-if="list.length">
        <b>{{ list.length }}</b> lớp · <b class="text-danger">{{ totalPending }}</b> bài chờ chấm
      </div>
    </div>

    <!-- Thẻ lớp -->
    <div class="class-grid" v-if="list.length">
      <div v-for="item in list" :key="item.id" :class="['class-card', skillOf(item)]" @click="$router.push(`/lms/homework/classes/${item.id}`)">
        <div class="card-head">
          <div class="skill-icon">{{ item.product_id == 28 ? '🎤' : '✍️' }}</div>
          <div class="flex-1 min-w-0">
            <div class="cls-name">{{ item.cls_name }}</div>
            <div class="skill-pill">{{ item.product_name }}</div>
          </div>
          <div v-if="item.pending_review > 0" class="pending-badge" title="Bài chờ chấm">{{ item.pending_review }}</div>
        </div>

        <div class="card-meta">
          <div><feather-icon icon="UserIcon" svgClasses="h-4 w-4" /> {{ item.teacher_name || 'Chưa có GV' }}</div>
          <div><feather-icon icon="CalendarIcon" svgClasses="h-4 w-4" /> {{ fmtDate(item.cls_startdate) }} – {{ fmtDate(item.cls_enddate) }}</div>
        </div>

        <div class="progress-wrap">
          <div class="progress-label">
            <span>Tiến độ lớp</span>
            <span>Buổi {{ Math.min(item.lessons_done, item.total_lessons) }}/{{ item.total_lessons }}</span>
          </div>
          <div class="progress"><div class="progress-fill" :style="{ width: pct(item.lessons_done, item.total_lessons) + '%' }"></div></div>
        </div>

        <div class="card-stats">
          <div><b>{{ item.total_students }}</b><span>Học viên</span></div>
          <div><b>{{ item.total_submissions }}</b><span>Bài đã nộp</span></div>
          <div :class="{ danger: item.pending_review > 0 }"><b>{{ item.pending_review }}</b><span>Chờ chấm</span></div>
        </div>

        <div class="card-foot">Mở lớp <feather-icon icon="ArrowRightIcon" svgClasses="h-4 w-4" /></div>
      </div>
    </div>

    <div v-else-if="loaded" class="empty">
      <div class="empty-icon">📭</div>
      <p>Không có lớp Toeic Speaking / Writing nào phù hợp.</p>
    </div>
  </div>
</template>

<script>
import axios from '../../../../http/axios.js'

export default {
  data() {
    return {
      search: { keyword: '', product_id: '', status: 1 },
      productOptions: [
        { value: '', text: 'Tất cả', icon: '📚' },
        { value: 28, text: 'Speaking', icon: '🎤' },
        { value: 29, text: 'Writing', icon: '✍️' }
      ],
      list: [],
      loaded: false
    }
  },
  computed: {
    totalPending() {
      return this.list.reduce((sum, c) => sum + Number(c.pending_review || 0), 0)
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
    // Tìm kiếm khi gõ (chờ 400ms)
    onKeyword() {
      clearTimeout(this._kw)
      this._kw = setTimeout(this.getData, 400)
    },
    skillOf(item) {
      return item.product_id == 28 ? 'speaking' : 'writing'
    },
    pct(done, total) {
      return total ? Math.min(100, Math.round(done * 100 / total)) : 0
    },
    fmtDate(d) {
      return d ? d.split('-').reverse().join('/') : '—'
    }
  }
}
</script>

<style scoped>
.hw-module { font-size: 14px; color: #3a3a4a; }
.toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; background: #fff; border-radius: 12px; padding: 14px 16px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(30, 30, 60, .05); }
.search-box { display: flex; align-items: center; gap: 8px; border: 1px solid #e3e3ec; border-radius: 10px; padding: 0 12px; min-width: 260px; flex: 1; max-width: 360px; color: #9a9ab0; }
.search-box input { border: none; outline: none; padding: 10px 0; font-size: 14px; width: 100%; color: #3a3a4a; }
.seg { display: inline-flex; background: #f3f3f8; border-radius: 10px; padding: 3px; }
.seg-btn { padding: 8px 14px; background: transparent; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 500; color: #6b6b80; }
.seg-btn.active { background: #fff; color: #5a4fd8; box-shadow: 0 1px 4px rgba(30, 30, 60, .12); font-weight: 600; }
.summary { margin-left: auto; font-size: 14px; color: #6b6b80; }

.class-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 18px; }
.class-card { background: #fff; border-radius: 14px; border: 1px solid #ececf3; border-top: 4px solid var(--accent); padding: 16px 18px 12px; cursor: pointer; transition: box-shadow .15s, transform .15s; }
.class-card:hover { box-shadow: 0 8px 24px rgba(30, 30, 60, .10); transform: translateY(-2px); }
.class-card.speaking { --accent: #7367f0; --soft: #f1f0ff; --text: #5a4fd8; }
.class-card.writing { --accent: #f59f4c; --soft: #fff4e8; --text: #c56a12; }
.card-head { display: flex; align-items: center; gap: 12px; }
.skill-icon { width: 46px; height: 46px; border-radius: 12px; background: var(--soft); display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink: 0; }
.cls-name { font-size: 20px; font-weight: 700; color: #2b2b3c; line-height: 1.2; }
.skill-pill { display: inline-block; margin-top: 3px; font-size: 13px; font-weight: 600; color: var(--text); background: var(--soft); padding: 1px 10px; border-radius: 20px; }
.pending-badge { min-width: 30px; height: 30px; padding: 0 8px; border-radius: 15px; background: #fdeaea; color: #d64545; font-weight: 700; font-size: 14px; display: flex; align-items: center; justify-content: center; }
.card-meta { margin: 14px 0 10px; display: flex; flex-direction: column; gap: 6px; font-size: 14px; color: #6b6b80; }
.card-meta > div { display: flex; align-items: center; gap: 8px; }
.progress-wrap { margin-bottom: 12px; }
.progress-label { display: flex; justify-content: space-between; font-size: 13px; color: #8a8aa0; margin-bottom: 5px; }
.progress { height: 8px; background: #f0f0f5; border-radius: 8px; overflow: hidden; }
.progress-fill { height: 100%; background: var(--accent); border-radius: 8px; opacity: .85; }
.card-stats { display: flex; background: #fafafc; border-radius: 10px; padding: 10px 0; }
.card-stats > div { flex: 1; text-align: center; }
.card-stats > div + div { border-left: 1px solid #ececf3; }
.card-stats b { display: block; font-size: 18px; color: #2b2b3c; }
.card-stats span { font-size: 13px; color: #8a8aa0; }
.card-stats .danger b { color: #d64545; }
.card-foot { display: flex; align-items: center; justify-content: flex-end; gap: 4px; margin-top: 10px; font-size: 13px; font-weight: 600; color: var(--text); }
.empty { text-align: center; padding: 60px 20px; background: #fff; border-radius: 14px; color: #8a8aa0; font-size: 15px; }
.empty-icon { font-size: 44px; margin-bottom: 8px; }
.flex-1 { flex: 1; }
.min-w-0 { min-width: 0; }
</style>
