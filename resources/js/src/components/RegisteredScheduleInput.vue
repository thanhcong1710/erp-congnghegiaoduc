<template>
  <div class="rsi" :class="{ 'rsi--disabled': disabled }">
    <div v-for="d in days" :key="d.key" class="rsi-row">
      <div class="rsi-day">{{ d.label }}</div>
      <div class="rsi-shifts">
        <button
          v-for="s in d.shifts"
          :key="d.key + '-' + s.no"
          type="button"
          class="rsi-chip"
          :class="{ active: isOn(d.key + '-' + s.no) }"
          :disabled="disabled"
          @click="toggle(d.key + '-' + s.no)"
        >
          <i :class="isOn(d.key + '-' + s.no) ? 'fa-solid fa-square-check' : 'fa-regular fa-square'"></i>
          Ca {{ s.no }} <span class="rsi-time">{{ s.time }}</span>
        </button>
      </div>
    </div>
    <div class="rsi-summary" v-if="selected.length">
      Đã chọn {{ selected.length }} ca
      <button type="button" class="rsi-clear" v-if="!disabled" @click="$emit('input', [])">Bỏ chọn tất cả</button>
    </div>
  </div>
</template>

<script>
import { SCHEDULE_DAYS, parseSchedule } from '../until/registeredSchedule.js'

/** Chọn lịch học đăng ký (nhiều ca). v-model = array mã ca, vd ["T2-1", "T7-2"] */
export default {
  name: 'RegisteredScheduleInput',
  props: {
    value: { type: [Array, String], default: () => [] },
    disabled: { type: Boolean, default: false },
  },
  computed: {
    days() { return SCHEDULE_DAYS },
    selected() { return parseSchedule(this.value) },
  },
  methods: {
    isOn(code) { return this.selected.indexOf(code) > -1 },
    toggle(code) {
      if (this.disabled) return
      const next = this.isOn(code) ? this.selected.filter(c => c !== code) : this.selected.concat([code])
      this.$emit('input', parseSchedule(next))
    },
  },
}
</script>

<style scoped>
.rsi { border: 1.5px solid #cbd5e1; border-radius: 8px; background: #fff; padding: 8px 12px; }
.rsi--disabled { background: #f1f5f9; border: 1px dashed #cbd5e1; }
.rsi-row { display: flex; align-items: center; gap: 10px; padding: 5px 0; border-bottom: 1px dashed #eef2f7; flex-wrap: wrap; }
.rsi-row:last-of-type { border-bottom: none; }
.rsi-day { width: 76px; flex-shrink: 0; font-size: 14px; font-weight: 600; color: #334155; white-space: nowrap; }
.rsi-shifts { display: flex; gap: 8px; flex-wrap: wrap; }
.rsi-chip {
  display: inline-flex; align-items: center; gap: 6px; white-space: nowrap;
  border: 1.5px solid #cbd5e1; background: #fff; color: #475569; border-radius: 8px;
  padding: 5px 10px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all .15s;
}
.rsi-chip:hover:not(:disabled) { border-color: #7367f0; color: #7367f0; box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.2); }
.rsi-chip.active { border: 2px solid #7367f0; background: rgba(115, 103, 240, 0.1); color: #5e50ee; }
.rsi-chip:disabled { cursor: not-allowed; background: #f1f5f9; border: 1px dashed #cbd5e1; color: #94a3b8; }
.rsi-chip.active:disabled { color: #5e50ee; }
.rsi-time { font-weight: 500; }
.rsi-summary { margin-top: 6px; font-size: 13px; color: #5e50ee; font-weight: 600; display: flex; align-items: center; gap: 10px; }
.rsi-clear { border: none; background: none; color: #dc2626; font-size: 13px; font-weight: 600; cursor: pointer; padding: 0; }
.rsi-clear:hover { text-decoration: underline; }
</style>
