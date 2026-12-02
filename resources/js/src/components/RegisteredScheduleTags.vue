<template>
  <div v-if="labels.length" class="rst">
    <span v-for="l in labels" :key="l" class="rst-tag"><i class="fa-regular fa-clock"></i>{{ l }}</span>
  </div>
  <span v-else class="rst-empty">{{ emptyText }}</span>
</template>

<script>
import { scheduleLabels } from '../until/registeredSchedule.js'

/** Hiển thị lịch học đăng ký (contracts.registered_schedule) dạng tag */
export default {
  name: 'RegisteredScheduleTags',
  props: {
    value: { type: [String, Array], default: '' },
    emptyText: { type: String, default: 'Chưa đăng ký' },
  },
  computed: {
    labels() { return scheduleLabels(this.value) },
  },
}
</script>

<style scoped>
.rst { display: flex; flex-direction: column; align-items: flex-start; gap: 4px; }
.rst-tag { display: inline-flex; align-items: center; gap: 5px; white-space: nowrap !important; font-size: 13px; font-weight: 600; color: #5e50ee; background: rgba(115, 103, 240, 0.1); border-radius: 6px; padding: 2px 8px; }
.rst-empty { font-size: 13px; color: #94a3b8; font-style: italic; }
</style>
