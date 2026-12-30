<template>
  <section class="gs">
    <div class="gs-no">{{ no }}</div>
    <div class="gs-body">
      <h3>{{ title }}</h3>
      <slot />
    </div>
  </section>
</template>

<script>
export default {
  props: { no: { type: [Number, String], required: true }, title: { type: String, required: true } }
}
</script>

<style scoped>
.gs { display: flex; gap: 16px; padding-bottom: 28px; position: relative; }
.gs:not(:last-of-type)::before { content: ''; position: absolute; left: 17px; top: 42px; bottom: 6px; width: 2px; background: #dfe6ef; }
.gs-no { width: 36px; height: 36px; border-radius: 50%; background: #1e4a7b; color: #fff; font-weight: 700; font-size: 16px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.gs-body { flex: 1; min-width: 0; }
.gs-body h3 { margin: 5px 0 8px !important; }
@media (max-width: 640px) {
  .gs { display: block; }
  .gs::before { display: none; }
  .gs-no { float: left; margin-right: 12px; }
  .gs-body h3 { min-height: 36px; }
}
</style>
