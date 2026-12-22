<template>
  <header class="dgh">
    <img src="@assets/images/logo/stemkey-logo.png" alt="STEMKEY" class="dgh__logo" />
    <div class="dgh__titles">
      <p class="dgh__super">{{ superTitle }}</p>
      <h1 class="dgh__title">{{ title }}</h1>
    </div>
    <!-- Lưới 4 cột: nhãn | giá trị | nhãn | giá trị (cột nhãn tự co theo chữ, giá trị không bị cắt) -->
    <div class="dgh__info">
      <span class="dgh__k">Học sinh</span>
      <b class="dgh__v is-name is-span">{{ general.stu_nm || '—' }}</b>

      <span class="dgh__k">Mã HS</span>
      <b class="dgh__v">{{ general.erp_student_code || general.stu_seq || '—' }}</b>
      <span class="dgh__k">Ngày sinh</span>
      <b class="dgh__v">{{ fmtDate(general.date_of_birth || general.stu_birth_dt) }}</b>

      <span class="dgh__k">Trình độ</span>
      <b class="dgh__v is-span">{{ general.test_nm || '—' }}</b>

      <span class="dgh__k">Ngày thi</span>
      <b class="dgh__v" :class="{ 'is-span': !badgeLabel }">{{ fmtDate(general.eval_dt) }}</b>
      <template v-if="badgeLabel">
        <span class="dgh__k">{{ badgeLabel }}</span>
        <b class="dgh__v is-badge">{{ badgeValue || '—' }}</b>
      </template>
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
.dgh__titles { flex: 1 1 0; border-left: 1px solid rgba(255, 255, 255, 0.3); padding-left: 5mm; min-width: 0; }
.dgh__super { font-size: 13px; font-weight: 600; letter-spacing: 1.2px; color: rgba(255, 255, 255, 0.75); margin: 0; }
.dgh__title { font-size: 19px; font-weight: 800; color: #fde047; margin: 1mm 0 0; text-transform: uppercase; line-height: 1.2; }

.dgh__info {
  flex: 0 1 auto;
  min-width: 78mm;
  max-width: 98mm;
  display: grid;
  grid-template-columns: auto auto auto auto;
  align-items: baseline;
  gap: 1mm 2.5mm;
  background: rgba(255, 255, 255, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.18);
  border-radius: 2mm;
  padding: 2.2mm 3.5mm;
  font-size: 13px;
  line-height: 1.35;
}
.dgh__k { color: rgba(255, 255, 255, 0.72); white-space: nowrap; }
.dgh__v { color: #ffffff; font-weight: 700; white-space: nowrap; }
.dgh__v.is-span { grid-column: span 3; white-space: normal; }
.dgh__v.is-name { color: #fde047; font-size: 14px; }
.dgh__v.is-badge { color: #fde047; }

@media print {
  .dgh { padding: 4.5mm 9mm; gap: 4mm; }
  .dgh__logo { height: 11mm; }
  .dgh__titles { padding-left: 4mm; }
  .dgh__title { font-size: 17px; }
}
</style>
