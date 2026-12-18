<template>
  <div class="guide-page">
    <header class="topbar">
      <div class="topbar-inner">
        <router-link to="/huong-dan" class="brand">
          <img :src="logo" alt="CHAM TOEIC" class="logo" />
          <span class="brand-title">Hướng dẫn sử dụng</span>
        </router-link>
        <a href="/" class="back-link">← Vào hệ thống</a>
      </div>
    </header>

    <div class="guide-body">
      <!-- Danh sách chủ đề -->
      <aside class="topic-nav" :class="{ open: navOpen }">
        <div class="topic-nav-title">Chủ đề</div>
        <router-link v-for="t in topics" :key="t.slug" :to="`/huong-dan/${t.slug}`" class="topic-link"
          :class="{ active: current && current.slug === t.slug }" @click.native="navOpen = false">
          <span class="topic-icon">{{ t.icon }}</span>{{ t.title }}
        </router-link>
      </aside>

      <main class="guide-content">
        <button class="nav-toggle" @click="navOpen = !navOpen">☰ Chủ đề</button>

        <!-- Trang chủ hướng dẫn -->
        <template v-if="!current">
          <h1>Hướng dẫn sử dụng hệ thống</h1>
          <p class="lead">Chọn một chủ đề để xem hướng dẫn chi tiết.</p>
          <div class="topic-cards">
            <router-link v-for="t in topics" :key="t.slug" :to="`/huong-dan/${t.slug}`" class="topic-card">
              <div class="card-icon">{{ t.icon }}</div>
              <div class="card-title">{{ t.title }}</div>
              <div class="card-summary">{{ t.summary }}</div>
            </router-link>
          </div>
        </template>

        <div v-else-if="notFound" class="not-found">Không tìm thấy chủ đề hướng dẫn này.</div>
        <component v-else :is="current.component" />
      </main>
    </div>
  </div>
</template>

<script>
import logo from '@assets/images/logo/logo.png'
import topics from './topics/index.js'

export default {
  data () {
    return { logo, topics, navOpen: false }
  },
  computed: {
    slug () { return this.$route.params.topic || '' },
    current () {
      if (!this.slug) return null
      return this.topics.find(t => t.slug === this.slug) || { slug: this.slug, missing: true }
    },
    notFound () { return this.current && this.current.missing }
  },
  watch: {
    current: { immediate: true, handler (t) { this.setTitle(t) } }
  },
  methods: {
    setTitle (t) {
      document.title = (t && !t.missing ? t.title + ' – ' : '') + 'Hướng dẫn sử dụng – CHAM TOEIC'
      window.scrollTo(0, 0)
    }
  }
}
</script>

<style scoped>
.guide-page { min-height: 100vh; background: #f4f6fb; color: #2c2c3a; }
.topbar { background: #fff; box-shadow: 0 1px 4px rgba(0, 0, 0, .06); position: sticky; top: 0; z-index: 10; }
.topbar-inner { max-width: 1200px; margin: 0 auto; padding: 10px 16px; display: flex; align-items: center; justify-content: space-between; }
.brand { display: flex; align-items: center; gap: 10px; color: inherit; }
.logo { height: 34px; }
.brand-title { font-weight: 700; font-size: 1.05rem; }
.back-link { color: #7367f0; font-weight: 600; }
.guide-body { max-width: 1200px; margin: 0 auto; padding: 20px 16px; display: flex; gap: 24px; align-items: flex-start; }
.topic-nav { width: 260px; flex-shrink: 0; background: #fff; border-radius: 12px; padding: 12px; position: sticky; top: 76px; }
.topic-nav-title { font-size: .8rem; text-transform: uppercase; color: #999; padding: 4px 8px 8px; }
.topic-link { display: flex; align-items: center; gap: 8px; padding: 9px 10px; border-radius: 8px; color: inherit; line-height: 1.3; }
.topic-link:hover, .topic-link.active { background: rgba(115, 103, 240, .1); color: #7367f0; }
.topic-icon { font-size: 1.1rem; }
.guide-content { flex: 1; min-width: 0; background: #fff; border-radius: 12px; padding: 28px 32px; }
.guide-content h1 { font-size: 1.6rem; font-weight: 700; margin-bottom: 8px; }
.lead { color: #777; margin-bottom: 20px; }
.topic-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 16px; }
.topic-card { border: 1px solid #eee; border-radius: 12px; padding: 18px; color: inherit; transition: box-shadow .2s; }
.topic-card:hover { box-shadow: 0 4px 16px rgba(0, 0, 0, .08); }
.card-icon { font-size: 1.8rem; }
.card-title { font-weight: 700; margin: 6px 0; }
.card-summary { color: #777; font-size: .9rem; }
.nav-toggle { display: none; }
.not-found { color: #999; padding: 40px 0; text-align: center; }
@media (max-width: 768px) {
  .guide-body { display: block; padding: 12px; }
  .topic-nav { display: none; position: static; width: auto; margin-bottom: 12px; }
  .topic-nav.open { display: block; }
  .nav-toggle { display: inline-block; margin-bottom: 12px; padding: 6px 12px; border: 1px solid #ddd; border-radius: 8px; background: #fff; }
  .guide-content { padding: 18px 16px; }
}
</style>
