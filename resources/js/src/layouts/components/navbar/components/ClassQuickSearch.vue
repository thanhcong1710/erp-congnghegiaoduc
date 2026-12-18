<template>
  <!-- Tra cứu nhanh lớp học: ngày khai giảng + ngày học buổi cuối, click → màn Xếp lớp -->
  <div class="cqs" v-click-outside="close">
    <div class="cqs-box" :class="{ 'cqs-box--focus': focused }">
      <i class="fa-solid fa-magnifying-glass cqs-box__icon"></i>
      <input
        ref="input"
        v-model="keyword"
        class="cqs-box__input"
        placeholder="Tra cứu lớp học..."
        @input="onInput"
        @focus="onFocus"
        @blur="focused = false"
        @keydown.down.prevent="move(1)"
        @keydown.up.prevent="move(-1)"
        @keydown.enter.prevent="pick(results[activeIndex])"
        @keydown.esc="close"
      />
      <i v-if="loading" class="fa-solid fa-spinner fa-spin cqs-box__action"></i>
      <i v-else-if="keyword" class="fa-solid fa-xmark cqs-box__action cursor-pointer" @mousedown.prevent="clear"></i>
    </div>

    <div v-if="open" class="cqs-dropdown">
      <div v-if="keyword.trim().length < 2" class="cqs-empty">Nhập ít nhất 2 ký tự tên hoặc mã lớp</div>
      <div v-else-if="!loading && searched && !results.length" class="cqs-empty">Không tìm thấy lớp nào</div>
      <div
        v-for="(item, index) in results"
        :key="item.id"
        class="cqs-item"
        :class="{ 'cqs-item--active': index === activeIndex }"
        @mouseenter="activeIndex = index"
        @mousedown.prevent="pick(item)"
      >
        <div class="cqs-item__head">
          <span class="cqs-item__name">{{ item.cls_name }}</span>
          <span class="cqs-badge" :class="'cqs-badge--' + statusKey(item.status_label)">{{ item.status_label }}</span>
        </div>
        <div class="cqs-item__meta">
          {{ item.branch_name }} · {{ item.product_name }} · Sĩ số {{ item.total_students }}/{{ item.max_students }}
        </div>
        <div class="cqs-item__dates">
          <span><span class="cqs-label">Khai giảng</span> {{ formatDate(item.cls_startdate) }}</span>
          <i class="fa-solid fa-arrow-right-long cqs-arrow"></i>
          <span><span class="cqs-label">Buổi cuối</span> <b class="cqs-last">{{ formatDate(item.last_date) }}</b></span>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from '../../../../http/axios.js'
import moment from 'moment'

const STATUS_KEYS = {
  'Đã kết thúc': 'ended',
  'Đang học': 'active',
  'Sắp khai giảng': 'upcoming'
}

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
    return {
      keyword: '',
      results: [],
      loading: false,
      searched: false,
      open: false,
      focused: false,
      activeIndex: 0,
      timer: null,
      requestNo: 0
    }
  },
  methods: {
    onFocus () {
      this.focused = true
      this.open = !!this.keyword
    },
    onInput () {
      clearTimeout(this.timer)
      this.open = !!this.keyword
      this.searched = false
      if (this.keyword.trim().length < 2) {
        this.results = []
        this.loading = false
        return
      }
      this.timer = setTimeout(this.search, 300)
    },
    search () {
      // Chỉ nhận kết quả của lần gõ mới nhất
      const no = ++this.requestNo
      this.loading = true
      axios.g('/api/system/search-classes', { keyword: this.keyword.trim() }).then(res => {
        if (no !== this.requestNo) return
        this.results = res.data.data || []
        this.activeIndex = 0
        this.loading = false
        this.searched = true
      })
    },
    move (step) {
      if (!this.results.length) return
      this.activeIndex = (this.activeIndex + step + this.results.length) % this.results.length
    },
    pick (item) {
      if (!item) return
      this.close()
      this.$refs.input.blur()
      // Mở màn Xếp lớp và tự chọn đúng lớp
      this.$router.push({
        path: '/lms/enrolments',
        query: { class_id: item.id, branch_id: item.branch_id, product_id: item.product_id }
      }).catch(() => {})
    },
    clear () {
      this.keyword = ''
      this.results = []
      this.open = false
    },
    close () {
      this.open = false
    },
    formatDate (date) {
      return date ? moment(date).format('DD/MM/YYYY') : '—'
    },
    statusKey (label) {
      return STATUS_KEYS[label] || 'other'
    }
  },
  beforeDestroy () {
    clearTimeout(this.timer)
  }
}
</script>

<style scoped>
.cqs { position: relative; width: 360px; max-width: 45vw; margin-left: 8px; }

.cqs-box {
  display: flex; align-items: center; height: 40px; padding: 0 14px;
  background: #f1f2f6; border: 1px solid transparent; border-radius: 20px;
  transition: all .2s ease;
}
.cqs-box:hover { background: #eceef3; }
.cqs-box--focus { background: #fff; border-color: rgba(var(--vs-primary), .6); box-shadow: 0 2px 10px rgba(var(--vs-primary), .15); }
.cqs-box__icon { color: #9aa0ac; font-size: 14px; }
.cqs-box--focus .cqs-box__icon { color: rgba(var(--vs-primary), 1); }
.cqs-box__input {
  flex: 1; min-width: 0; border: 0; outline: 0; background: transparent;
  margin-left: 10px; font-size: 14px; color: #2c2c2c; font-family: inherit;
}
.cqs-box__input::placeholder { color: #9aa0ac; }
.cqs-box__action { color: #9aa0ac; font-size: 14px; margin-left: 8px; }
.cqs-box__action:hover { color: #626262; }

.cqs-dropdown {
  position: absolute; top: calc(100% + 8px); left: 0; width: 460px; max-width: 90vw;
  max-height: 70vh; overflow-y: auto; background: #fff; border-radius: 10px;
  box-shadow: 0 8px 28px rgba(0, 0, 0, .14); z-index: 99999; padding: 6px 0;
}
.cqs-empty { padding: 14px 16px; color: #9aa0ac; font-size: 13px; }

.cqs-item { padding: 10px 16px; cursor: pointer; border-left: 3px solid transparent; }
.cqs-item + .cqs-item { border-top: 1px solid #f1f1f4; }
.cqs-item--active { background: #f6f7fb; border-left-color: rgba(var(--vs-primary), 1); }
.cqs-item__head { display: flex; align-items: center; justify-content: space-between; }
.cqs-item__name { font-weight: 600; font-size: 15px; color: #2c2c2c; }
.cqs-item__meta { font-size: 12px; color: #8a8f99; margin-top: 2px; }
.cqs-item__dates { display: flex; align-items: center; font-size: 13px; color: #2c2c2c; margin-top: 6px; }
.cqs-label { font-size: 11px; color: #8a8f99; margin-right: 4px; }
.cqs-arrow { color: #c0c4cc; margin: 0 10px; font-size: 12px; }
.cqs-last { color: #ea5455; }

.cqs-badge { font-size: 11px; font-weight: 500; padding: 2px 10px; border-radius: 10px; white-space: nowrap; }
.cqs-badge--ended { background: rgba(234, 84, 85, .12); color: #ea5455; }
.cqs-badge--active { background: rgba(40, 199, 111, .12); color: #28c76f; }
.cqs-badge--upcoming { background: rgba(115, 103, 240, .12); color: #7367f0; }
.cqs-badge--other { background: #f1f2f6; color: #8a8f99; }
</style>
