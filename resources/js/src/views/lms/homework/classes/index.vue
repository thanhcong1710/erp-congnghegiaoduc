<template>
  <div id="page-homework-classes" class="mt-5">
    <!-- Bộ lọc -->
    <vx-card no-shadow class="mb-5">
      <div class="flex flex-wrap items-end gap-filter">
        <div class="filter-item">
          <label class="vs-input--label">Tìm lớp</label>
          <vs-input icon-pack="feather" icon="icon-search" placeholder="VD: S104, W110" v-model="search.keyword" @keyup.enter="getData" />
        </div>
        <div class="filter-item">
          <label class="vs-input--label">Kỹ năng</label>
          <div class="seg">
            <button v-for="opt in productOptions" :key="opt.value" :class="['seg-btn', { active: search.product_id === opt.value }]" @click="search.product_id = opt.value; getData()">
              {{ opt.text }}
            </button>
          </div>
        </div>
        <div class="filter-item">
          <label class="vs-input--label">Trạng thái lớp</label>
          <div class="seg">
            <button :class="['seg-btn', { active: search.status === 1 }]" @click="search.status = 1; getData()">Đang học</button>
            <button :class="['seg-btn', { active: search.status === 2 }]" @click="search.status = 2; getData()">Đã kết thúc</button>
          </div>
        </div>
      </div>
    </vx-card>

    <!-- Danh sách lớp dạng thẻ -->
    <div class="class-grid" v-if="list.length">
      <div class="class-card" v-for="item in list" :key="item.id" @click="$router.push(`/lms/homework/classes/${item.id}`)">
        <div class="card-top" :class="item.product_id == 28 ? 'speaking' : 'writing'">
          <div>
            <div class="cls-name">{{ item.cls_name }}</div>
            <div class="cls-sub">{{ item.product_name }}</div>
          </div>
          <feather-icon :icon="item.product_id == 28 ? 'MicIcon' : 'EditIcon'" svgClasses="h-8 w-8 opacity-75" />
        </div>
        <div class="card-body">
          <div class="meta"><feather-icon icon="UserIcon" svgClasses="h-4 w-4" /> {{ item.teacher_name || '—' }}</div>
          <div class="meta"><feather-icon icon="CalendarIcon" svgClasses="h-4 w-4" /> {{ fmtDate(item.cls_startdate) }} → {{ fmtDate(item.cls_enddate) }}</div>
          <div class="progress-line">
            <span>Tiến độ: buổi {{ Math.min(item.lessons_done, item.total_lessons) }}/{{ item.total_lessons }}</span>
            <vs-progress :percent="pct(item.lessons_done, item.total_lessons)" :color="item.product_id == 28 ? 'primary' : 'warning'" />
          </div>
          <div class="stats">
            <div class="stat"><b>{{ item.total_students }}</b><span>học viên</span></div>
            <div class="stat"><b>{{ item.total_submissions }}</b><span>bài đã nộp</span></div>
            <div class="stat" :class="{ alert: item.pending_review > 0 }"><b>{{ item.pending_review }}</b><span>chờ chấm</span></div>
          </div>
        </div>
      </div>
    </div>
    <vx-card v-else no-shadow>
      <div class="text-center p-8 text-grey">
        <feather-icon icon="InboxIcon" svgClasses="h-12 w-12 mb-2" />
        <p>Không có lớp Toeic Speaking / Writing nào {{ isTeacherHint }}</p>
      </div>
    </vx-card>
  </div>
</template>

<script>
import axios from '../../../../http/axios.js'

export default {
  data() {
    return {
      search: { keyword: '', product_id: '', status: 1 },
      productOptions: [
        { value: '', text: 'Tất cả' },
        { value: 28, text: 'Speaking' },
        { value: 29, text: 'Writing' }
      ],
      list: [],
      isTeacherHint: ''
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
      }).catch(() => this.$vs.loading.close())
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
.gap-filter { gap: 1.5rem; }
.filter-item { min-width: 200px; }
.seg { display: inline-flex; border: 1px solid #dcdcdc; border-radius: 8px; overflow: hidden; }
.seg-btn { padding: 8px 16px; background: #fff; border: none; cursor: pointer; font-weight: 500; color: #626262; }
.seg-btn + .seg-btn { border-left: 1px solid #dcdcdc; }
.seg-btn.active { background: rgba(var(--vs-primary), 1); color: #fff; }
.class-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 1.25rem; }
.class-card { background: #fff; border-radius: 12px; box-shadow: 0 4px 18px rgba(0, 0, 0, .06); cursor: pointer; overflow: hidden; transition: transform .15s, box-shadow .15s; }
.class-card:hover { transform: translateY(-3px); box-shadow: 0 8px 26px rgba(0, 0, 0, .12); }
.card-top { display: flex; justify-content: space-between; align-items: center; padding: 16px 18px; color: #fff; }
.card-top.speaking { background: linear-gradient(118deg, #7367f0, #9e95f5); }
.card-top.writing { background: linear-gradient(118deg, #ff9f43, #ffc085); }
.cls-name { font-size: 1.4rem; font-weight: 700; }
.cls-sub { opacity: .9; font-size: .85rem; }
.card-body { padding: 14px 18px 16px; }
.meta { display: flex; align-items: center; gap: 6px; color: #626262; font-size: .9rem; margin-bottom: 6px; }
.progress-line { margin: 10px 0 12px; font-size: .8rem; color: #888; }
.stats { display: flex; justify-content: space-between; border-top: 1px dashed #e5e5e5; padding-top: 10px; }
.stat { text-align: center; flex: 1; }
.stat b { display: block; font-size: 1.2rem; color: #2c2c2c; }
.stat span { font-size: .75rem; color: #999; }
.stat.alert b { color: #ea5455; }
</style>
