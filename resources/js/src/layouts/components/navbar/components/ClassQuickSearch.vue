<template>
  <!-- Tra cứu nhanh lớp học: ngày khai giảng + ngày học buổi cuối -->
  <div class="class-quick-search mr-4" v-click-outside="close">
    <vs-input
      v-model="keyword"
      icon="icon-search"
      icon-pack="feather"
      placeholder="Tra cứu lớp (tên / mã lớp)..."
      class="class-quick-search__input"
      @input="onInput"
      @focus="open = !!keyword"
      @keyup.esc="close"
    />
    <div v-if="open" class="class-quick-search__dropdown shadow-lg">
      <div v-if="loading" class="p-3 text-center text-grey">Đang tìm...</div>
      <div v-else-if="keyword.trim().length < 2" class="p-3 text-grey">Nhập ít nhất 2 ký tự</div>
      <div v-else-if="!results.length" class="p-3 text-grey">Không tìm thấy lớp nào</div>
      <div v-for="item in results" :key="item.id" class="class-quick-search__item">
        <div class="flex items-center justify-between">
          <b style="font-size: 15px">{{ item.cls_name }}</b>
          <span class="status-badge" :class="statusClass(item.status_label)">{{ item.status_label }}</span>
        </div>
        <div class="text-grey text-sm">
          {{ item.branch_name }} · {{ item.product_name }} · Sĩ số {{ item.total_students }}/{{ item.max_students }}
        </div>
        <div class="text-sm mt-1">
          <i class="fa-regular fa-calendar text-primary mr-1"></i>Khai giảng: <b>{{ formatDate(item.cls_startdate) }}</b>
          <span class="mx-2">→</span>
          Buổi cuối: <b class="text-danger">{{ formatDate(item.last_date) }}</b>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from '../../../../http/axios.js'
import moment from 'moment'

export default {
  name: 'class-quick-search',
  directives: {
    'click-outside': {
      bind (el, binding) {
        el.__clickOutside__ = e => { if (!el.contains(e.target)) binding.value() }
        document.addEventListener('click', el.__clickOutside__)
      },
      unbind (el) {
        document.removeEventListener('click', el.__clickOutside__)
      }
    }
  },
  data () {
    return { keyword: '', results: [], loading: false, open: false, timer: null, requestNo: 0 }
  },
  methods: {
    onInput () {
      clearTimeout(this.timer)
      this.open = !!this.keyword
      if (this.keyword.trim().length < 2) {
        this.results = []
        return
      }
      this.timer = setTimeout(this.search, 350)
    },
    search () {
      // Chỉ nhận kết quả của lần gõ mới nhất
      const no = ++this.requestNo
      this.loading = true
      axios.g('/api/system/search-classes', { keyword: this.keyword.trim() }).then(res => {
        if (no !== this.requestNo) return
        this.results = res.data.data || []
        this.loading = false
      })
    },
    close () {
      this.open = false
    },
    formatDate (date) {
      return date ? moment(date).format('DD/MM/YYYY') : '—'
    },
    statusClass (label) {
      return {
        'Đã kết thúc': 'bg-danger',
        'Đang học': 'bg-success',
        'Sắp khai giảng': 'bg-primary'
      }[label] || 'bg-grey'
    }
  },
  beforeDestroy () {
    clearTimeout(this.timer)
  }
}
</script>

<style scoped>
.class-quick-search { position: relative; width: 320px; max-width: 50vw; }
.class-quick-search__dropdown {
  position: absolute; top: calc(100% + 6px); right: 0; width: 420px; max-width: 90vw;
  max-height: 70vh; overflow-y: auto; background: #fff; border-radius: 8px; z-index: 99999; color: #626262;
}
.class-quick-search__item { padding: 10px 14px; border-bottom: 1px solid #eee; }
.class-quick-search__item:hover { background: #f8f8f8; }
.status-badge { color: #fff; font-size: 11px; padding: 2px 8px; border-radius: 10px; white-space: nowrap; }
</style>
