<template>
  <div class="pr-header">
    <img class="pr-header__img" src="/images/print/stemkey-header.png" alt="STEMKey" @load="$emit('loaded')" @error="$emit('loaded')" />
    <div class="pr-header__info">
      <div class="pr-header__company">{{ info.company || 'CÔNG TY CỔ PHẦN GIÁO DỤC STEMKEY' }}</div>
      <div><b>Địa chỉ:</b> {{ info.address }}</div>
      <div><b>Điện thoại:</b> {{ info.hotline }}</div>
    </div>
  </div>
</template>

<script>
/** Đầu trang mẫu in STEMKey: banner logo + tên công ty, địa chỉ, điện thoại theo cơ sở (print_info từ API) */
export default {
  name: 'PrintHeader',
  props: { info: { type: Object, default: () => ({}) } },
}
</script>

<style scoped>
.pr-header { position: relative; width: 100%; }
.pr-header__img { display: block; width: 100%; height: auto; }
.pr-header__info { position: absolute; left: 40%; right: 2%; top: 12%; font-style: italic; font-size: 13px; line-height: 1.3; color: #111; }
.pr-header__company { font-weight: 700; font-size: 14px; }
</style>
