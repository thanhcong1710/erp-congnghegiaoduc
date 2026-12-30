<template>
  <div class="guide-page">
    <header class="topbar">
      <div class="topbar-inner">
        <router-link to="/huong-dan" class="brand">
          <img :src="logo" alt="CHAM TOEIC" class="logo" />
          <span class="brand-title">Hướng dẫn sử dụng</span>
        </router-link>
        <a href="/" class="back-link">Vào hệ thống</a>
      </div>
    </header>

    <!-- TRANG CHỦ HƯỚNG DẪN -->
    <main v-if="!slug" class="home">
      <h1>Bạn cần hướng dẫn việc gì?</h1>
      <div class="search">
        <span class="search-icon"><feather-icon icon="SearchIcon" svgClasses="h-5 w-5" /></span>
        <input v-model="keyword" type="search" aria-label="Tìm hướng dẫn" placeholder="Tìm: đối soát, gửi link Zalo, chấm bài..." />
      </div>

      <div v-if="keyword.trim()" class="results" aria-live="polite">
        <router-link v-for="r in results" :key="r.topic.slug + r.section.key" :to="link(r.topic.slug, r.section.key)" class="result">
          <feather-icon :icon="r.section.icon" svgClasses="h-5 w-5" />
          <span><b>{{ r.section.title }}</b><small>{{ r.topic.title }} · {{ r.section.desc }}</small></span>
        </router-link>
        <p v-if="!results.length" class="empty">Không tìm thấy "{{ keyword }}". Thử từ ngắn hơn hoặc chọn theo vai trò bên dưới.</p>
      </div>

      <h2>Chọn theo vai trò</h2>
      <div class="roles">
        <div v-for="r in roles" :key="r.name" class="role">
          <b>{{ r.name }}</b>
          <router-link v-for="l in r.links" :key="l.topic + l.tab" :to="link(l.topic, l.tab)">{{ l.text }} <span aria-hidden="true">→</span></router-link>
        </div>
      </div>

      <h2>Tất cả chủ đề</h2>
      <div class="topic-cards">
        <article v-for="t in topics" :key="t.slug" class="topic-card">
          <router-link :to="`/huong-dan/${t.slug}`" class="card-head">
            <span class="card-icon"><feather-icon :icon="t.icon" svgClasses="h-6 w-6" /></span>
            <span><b>{{ t.title }}</b><small>{{ t.summary }}</small></span>
          </router-link>
          <div class="card-links">
            <router-link v-for="s in visible(t)" :key="s.key" :to="link(t.slug, s.key)">{{ s.title }}</router-link>
          </div>
        </article>
      </div>
    </main>

    <main v-else-if="!current" class="home not-found">
      <h1>Không tìm thấy hướng dẫn này</h1>
      <p><router-link to="/huong-dan">Xem tất cả chủ đề</router-link></p>
    </main>

    <!-- TRANG CHỦ ĐỀ -->
    <div v-else class="guide-body">
      <nav class="side" aria-label="Mục lục hướng dẫn">
        <div v-for="t in topics" :key="t.slug" class="side-group">
          <router-link :to="`/huong-dan/${t.slug}`" class="side-topic" :class="{ current: t === current }">
            <feather-icon :icon="t.icon" svgClasses="h-5 w-5" />{{ t.title }}
          </router-link>
          <template v-if="t === current">
            <router-link v-for="s in sections" :key="s.key" :to="link(t.slug, s.key)" class="side-section" :class="{ active: s.key === tab }"
              :aria-current="s.key === tab ? 'page' : null">{{ s.title }}</router-link>
          </template>
        </div>
      </nav>

      <main class="guide-content">
        <div class="crumb"><router-link to="/huong-dan">Tất cả hướng dẫn</router-link> / {{ current.title }}</div>
        <nav ref="chips" class="chips" aria-label="Các phần của chủ đề">
          <router-link v-for="s in sections" :key="s.key" :to="link(current.slug, s.key)" :class="{ active: s.key === tab }">{{ s.title }}</router-link>
        </nav>
        <h1>{{ section.title }}</h1>
        <component :is="current.component" :key="current.slug" :tab="tab" :price="price" :price-error="priceError" class="guide-article" />

        <div class="pager">
          <router-link v-if="prev" :to="link(current.slug, prev.key)"><small>Phần trước</small><b>← {{ prev.title }}</b></router-link>
          <span v-else></span>
          <router-link v-if="next" :to="link(current.slug, next.key)" class="next"><small>Phần tiếp theo</small><b>{{ next.title }} →</b></router-link>
        </div>
      </main>
    </div>
  </div>
</template>

<script>
import axios from 'axios'
import logo from '@assets/images/logo/logo.png'
import topics, { roles } from './topics/index.js'

// Bỏ dấu tiếng Việt để tìm "doi soat" vẫn ra "đối soát"
const plain = s => String(s).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd')

export default {
  data () {
    return { logo, topics, roles, keyword: '', price: null, priceError: false, loggedIn: !!localStorage.getItem('accessToken') }
  },
  computed: {
    slug () { return this.$route.params.topic || '' },
    current () { return this.topics.find(t => t.slug === this.slug) || null },
    sections () { return this.current ? this.visible(this.current) : [] },
    section () {
      // Hỗ trợ link cũ dạng #ke-toan bên cạnh ?tab=
      const key = this.$route.query.tab || (this.$route.hash || '').replace('#', '')
      return this.sections.find(s => s.key === key) || this.sections[0] || null
    },
    tab () { return this.section ? this.section.key : '' },
    index () { return this.sections.indexOf(this.section) },
    prev () { return this.sections[this.index - 1] },
    next () { return this.sections[this.index + 1] },
    results () {
      const words = plain(this.keyword).split(/\s+/).filter(Boolean)
      const out = []
      this.topics.forEach(topic => this.visible(topic).forEach(section => {
        const own = plain([section.title, section.desc, section.keywords].join(' '))
        const text = `${plain(topic.title)} ${own}`
        if (words.every(w => text.includes(w))) out.push({ topic, section, own: words.every(w => own.includes(w)) })
      }))
      // Có phần khớp trực tiếp thì bỏ các phần chỉ khớp nhờ tên chủ đề
      return out.some(r => r.own) ? out.filter(r => r.own) : out
    },
    pageKey () { return `${this.slug}/${this.tab}` }
  },
  watch: {
    pageKey: { immediate: true, handler () { this.onPageChange() } }
  },
  created () { this.loadPrice() },
  methods: {
    link (slug, tab) { return { path: `/huong-dan/${slug}`, query: { tab } } },
    visible (topic) {
      return topic.sections.filter(s => s.access !== 'login' || this.loggedIn)
    },
    // Đã đăng nhập: bảng giá kèm mức dùng thực tế; chưa đăng nhập / token hết hạn: chỉ thông tin gói.
    // Dùng axios gốc để lỗi 401 không đẩy người xem về trang đăng nhập.
    loadPrice () {
      const set = res => {
        if (res.data.status != 1) throw new Error(res.data.message)
        this.price = res.data.data
      }
      const loadPublic = () => axios.get('/api/hw-guide/pricing').then(set).catch(() => { this.priceError = true })
      if (!this.loggedIn) return loadPublic()
      return axios.get('/api/homework/classes/guide/pricing', { headers: { Authorization: `Bearer ${localStorage.getItem('accessToken')}` } })
        .then(set)
        .catch(e => {
          if (e.response && e.response.status === 401) this.loggedIn = false
          return loadPublic()
        })
    },
    onPageChange () {
      const name = this.current ? `${this.section.title} – ${this.current.title} – ` : ''
      document.title = `${name}Hướng dẫn sử dụng – CHAM TOEIC`
      window.scrollTo(0, 0)
      this.$nextTick(() => {
        const box = this.$refs.chips
        const active = box && box.querySelector('.active')
        if (active) box.scrollLeft = active.offsetLeft - box.offsetLeft - 16
      })
    }
  }
}
</script>

<style scoped>
.guide-page { min-height: 100vh; background: #f4f7fb; color: #1f2937; font-size: 16px; line-height: 1.6; }
.guide-page a { color: #1e4a7b; }
.guide-page a:focus-visible { outline: 3px solid #7fa8d6; outline-offset: 2px; border-radius: 8px; }
.topbar { background: #fff; border-bottom: 1px solid #e3e9f1; position: sticky; top: 0; z-index: 10; }
.topbar-inner { max-width: 1240px; margin: 0 auto; padding: 10px 20px; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.brand { display: flex; align-items: center; gap: 14px; }
.logo { height: 34px; }
.brand-title { font-weight: 700; font-size: 16px; color: #1f2937; border-left: 1px solid #d5deea; padding-left: 14px; }
.back-link { font-weight: 600; white-space: nowrap; padding: 8px 14px; border: 1px solid #c7d3e3; border-radius: 10px; font-size: 15px; }
h1 { font-size: 30px; line-height: 1.25; font-weight: 700; color: #14263d; margin: 0; }

/* Trang chủ */
.home { max-width: 1000px; margin: 0 auto; padding: 48px 20px 64px; }
.home h2 { font-size: 20px; font-weight: 700; color: #14263d; margin: 40px 0 14px; }
.search { position: relative; margin-top: 18px; }
.search .search-icon { position: absolute; left: 18px; top: 0; bottom: 0; display: flex; align-items: center; color: #5b6675; }
.search input { width: 100%; height: 58px; border: 2px solid #c7d3e3; border-radius: 14px; padding: 0 18px 0 50px; font-size: 17px; background: #fff; color: #1f2937; font-family: inherit; }
.search input:focus { border-color: #1e4a7b; outline: none; }
.search input::placeholder { color: #6b7787; }
.results { margin-top: 10px; background: #fff; border: 1px solid #dfe6ef; border-radius: 14px; overflow: hidden; }
.result { display: flex; gap: 14px; align-items: center; padding: 12px 18px; }
.result + .result { border-top: 1px solid #edf1f6; }
.result:hover { background: #f0f5fb; }
.result b, .result small { display: block; }
.result small { color: #5b6675; font-size: 14px; }
.empty { padding: 16px 18px; color: #5b6675; }
.roles { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px; }
.role { background: #fff; border: 1px solid #dfe6ef; border-radius: 14px; padding: 16px 18px; }
.role b { display: block; font-size: 17px; color: #14263d; margin-bottom: 6px; }
.role a { display: flex; justify-content: space-between; gap: 8px; padding: 7px 0; font-size: 15px; font-weight: 600; }
.role a:hover, .card-links a:hover { text-decoration: underline; }
.topic-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 14px; }
.topic-card { background: #fff; border: 1px solid #dfe6ef; border-radius: 14px; padding: 20px; }
.card-head { display: flex; gap: 14px; }
.card-icon { width: 48px; height: 48px; border-radius: 12px; background: #1e4a7b; color: #fff; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.card-head b { display: block; font-size: 18px; color: #14263d; }
.card-head small { display: block; font-size: 15px; line-height: 1.5; color: #4b5767; margin-top: 2px; }
.card-links { display: flex; flex-wrap: wrap; gap: 4px 16px; margin-top: 14px; padding-top: 12px; border-top: 1px solid #edf1f6; font-size: 15px; font-weight: 600; }
.card-links a { padding: 4px 0; }
.not-found { text-align: center; }

/* Trang chủ đề */
.guide-body { max-width: 1240px; margin: 0 auto; padding: 24px 20px 64px; display: flex; gap: 32px; align-items: flex-start; }
.side { width: 250px; flex-shrink: 0; position: sticky; top: 86px; }
.side-group { margin-bottom: 10px; }
.side-topic { display: flex; align-items: center; gap: 10px; padding: 9px 12px; font-weight: 600; border-radius: 10px; color: #4b5767 !important; }
.side-topic.current { color: #14263d !important; font-weight: 700; }
.side-section { display: block; margin-left: 22px; padding: 8px 14px; border-left: 2px solid #d5deea; font-size: 15px; color: #4b5767 !important; }
.side-topic:hover, .side-section:hover { background: #e9f0f8; }
.side-section.active { border-left-color: #1e4a7b; background: #e1ebf6; color: #1e4a7b !important; font-weight: 700; border-radius: 0 10px 10px 0; }
.guide-content { flex: 1; min-width: 0; background: #fff; border: 1px solid #dfe6ef; border-radius: 16px; padding: 28px 36px 32px; }
.crumb { font-size: 14px; color: #5b6675; margin-bottom: 8px; }
.chips { display: none; }
.pager { display: flex; justify-content: space-between; gap: 12px; margin-top: 36px; padding-top: 20px; border-top: 1px solid #e3e9f1; }
.pager a { padding: 10px 16px; border: 1px solid #c7d3e3; border-radius: 12px; }
.pager a:hover { background: #f0f5fb; }
.pager small, .pager b { display: block; }
.pager small { color: #5b6675; font-size: 13px; }
.pager .next { text-align: right; }

@media (max-width: 900px) {
  .side { display: none; }
  .guide-body { padding: 0 0 32px; }
  .guide-content { border: 0; border-radius: 0; padding: 16px 16px 28px; }
  .chips { display: flex; gap: 8px; overflow-x: auto; margin: 0 -16px 16px; padding: 4px 16px 8px; }
  .chips a { flex-shrink: 0; padding: 9px 14px; border-radius: 20px; border: 1px solid #c7d3e3; font-size: 15px; font-weight: 600; }
  .chips a.active { background: #1e4a7b; border-color: #1e4a7b; color: #fff; }
  .home { padding-top: 28px; }
  h1 { font-size: 25px; }
}
@media (max-width: 480px) {
  .topbar-inner { padding: 10px 14px; }
  .logo { height: 28px; }
  .brand { gap: 10px; }
  .brand-title { font-size: 14px; padding-left: 10px; }
  .back-link { padding: 7px 10px; font-size: 14px; }
}
</style>

<!-- Kiểu chữ dùng chung cho nội dung mọi chủ đề -->
<style>
.guide-article .lead { font-size: 17px; color: #4b5767; margin: 8px 0 24px; max-width: 70ch; }
.guide-article h2 { font-size: 21px; font-weight: 700; color: #14263d; margin: 36px 0 12px; }
.guide-article h3 { font-size: 18px; font-weight: 700; color: #14263d; margin: 24px 0 8px; }
.guide-article p { margin: 0 0 10px; }
.guide-article ul, .guide-article ol { padding-left: 22px; margin: 0 0 12px; }
.guide-article ul { list-style: disc; }
.guide-article ol { list-style: decimal; }
.guide-article li { margin-bottom: 6px; }
.guide-article .menu-path { display: inline-block; background: #eef3f9; border-radius: 6px; padding: 1px 8px; font-weight: 600; color: #1e4a7b; }
.guide-article .grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; align-items: start; }
.guide-article .grid3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }
.guide-article .flow { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; }
.guide-article .flow-step { background: #f5f8fc; border: 1px solid #dfe6ef; border-radius: 14px; padding: 16px; font-size: 15px; }
.guide-article .flow-no { width: 30px; height: 30px; border-radius: 50%; background: #1e4a7b; color: #fff; font-weight: 700; display: flex; align-items: center; justify-content: center; }
.guide-article .flow-step.is-auto .flow-no { background: #1b7f4b; }
.guide-article .flow-step.is-student .flow-no { background: #b3261e; }
.guide-article .flow-who { display: block; margin: 10px 0 2px; font-size: 16px; color: #14263d; }
.guide-article .box { border: 1px solid #dfe6ef; border-radius: 14px; padding: 16px 18px; font-size: 15px; }
.guide-article .box b.t { display: block; font-size: 16px; color: #14263d; margin-bottom: 4px; }
.guide-article .note { background: #eef5fd; border: 1px solid #c9dcf2; border-radius: 12px; padding: 12px 16px; margin: 16px 0; }
.guide-article .note.warn { background: #fff7e6; border-color: #f5d89a; color: #6b4700; }
.guide-article .keys { list-style: none; padding: 0; margin: 12px 0; }
.guide-article .keys li { display: flex; gap: 12px; margin-bottom: 10px; }
.guide-article .keys li > i { width: 26px; height: 26px; border-radius: 50%; background: #d92020; color: #fff; font-style: normal; font-weight: 700; font-size: 14px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.guide-article .phones { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 24px 20px; margin: 20px 0; background: #eef3f9; border-radius: 16px; padding: 24px 20px; }
@media (max-width: 768px) {
  .guide-article .grid2, .guide-article .grid3 { grid-template-columns: 1fr; }
  .guide-article .lead { font-size: 16px; }
}
</style>
