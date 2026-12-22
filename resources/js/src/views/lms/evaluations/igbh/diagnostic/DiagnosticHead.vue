<template>
  <header class="dgh">
    <img src="@assets/images/logo/stemkey-logo.png" alt="STEMKEY" class="dgh__logo" />
    <div class="dgh__titles">
      <p class="dgh__super">{{ superTitle }}</p>
      <h1 class="dgh__title">{{ title }}</h1>
    </div>
    <div class="dgh__info">
      <div class="dgh__row is-name">
        <span>Học sinh</span><b>{{ general.stu_nm || '—' }}</b>
      </div>
      <div class="dgh__row">
        <span>Mã HS</span><b>{{ general.erp_student_code || general.stu_seq || '—' }}</b>
      </div>
      <div class="dgh__row">
        <span>Ngày sinh</span><b>{{ fmtDate(general.date_of_birth || general.stu_birth_dt) }}</b>
      </div>
      <div class="dgh__row is-wide">
        <span>Trình độ</span><b>{{ general.test_nm || '—' }}</b>
      </div>
      <div class="dgh__row">
        <span>Ngày thi</span><b>{{ fmtDate(general.eval_dt) }}</b>
      </div>
      <div v-if="badgeLabel" class="dgh__row is-badge">
        <span>{{ badgeLabel }}</span><b>{{ badgeValue || '—' }}</b>
      </div>
    </div>
  </header>
</template>

<script>
import { fmtDate } from '../../_shared/helpers'

export default {
  name: 'DiagnosticHead',
  props: {
    general: { type: Object, required: true },
    title: { type: String, default: '' },
    superTitle: { type: String, default: 'ĐÁNH GIÁ ĐẦU KỲ' },
    badgeLabel: { type: String, default: '' },
    badgeValue: { type: [String, Number], default: '' }
  },
  methods: { fmtDate }
}
</script>

<style scoped>
.dgh { display: flex; align-items: center; gap: 5mm; background: #1e3a8a; color: #ffffff; padding: 5mm 11mm; }
.dgh__logo { height: 13mm; flex: 0 0 auto; background: rgba(255, 255, 255, 0.95); padding: 1.5mm 2.5mm; border-radius: 2mm; }
.dgh__titles { flex: 1; border-left: 1px solid rgba(255, 255, 255, 0.3); padding-left: 5mm; min-width: 0; }
.dgh__super { font-size: 13px; font-weight: 600; letter-spacing: 1.2px; color: rgba(255, 255, 255, 0.75); margin: 0; }
.dgh__title { font-size: 19px; font-weight: 800; color: #fde047; margin: 1mm 0 0; text-transform: uppercase; line-height: 1.2; }

.dgh__info {
  flex: 0 0 82mm;
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1mm 4mm;
  background: rgba(255, 255, 255, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.18);
  border-radius: 2mm;
  padding: 2mm 3.5mm;
}
.dgh__row { display: flex; align-items: baseline; gap: 1.5mm; min-width: 0; font-size: 13px; line-height: 1.35; }
.dgh__row span { color: rgba(255, 255, 255, 0.7); white-space: nowrap; }
.dgh__row b { color: #ffffff; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.dgh__row.is-name, .dgh__row.is-wide { grid-column: span 2; }
.dgh__row.is-name b { color: #fde047; font-size: 14px; }
.dgh__row.is-badge b { color: #fde047; }
</style>
