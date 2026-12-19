<script setup>
defineProps({ t: { type: Object, required: true } })
</script>

<template>
  <span v-if="t.status === 'menunggu'" class="tag w">Menunggu persetujuan</span>
  <span v-else-if="t.status === 'tolak'" class="tag x">Ditolak</span>
  <span v-else-if="t.status === 'setuju'" class="tag o">Disetujui</span>
</template>
