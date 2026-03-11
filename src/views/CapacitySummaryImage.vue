<template>
  <div class="summary-image-page" data-summary-image-ready="true">
    <CapacitySummaryImagePanel :generated-at="generatedAt" :cards="cards" />
  </div>
</template>

<script setup>
import { computed } from 'vue'
import CapacitySummaryImagePanel from '../components/CapacitySummaryImagePanel.vue'

const payload = computed(() => {
  const raw = new URLSearchParams(window.location.search).get('payload')
  if (!raw) {
    return {}
  }

  try {
    const json = decodeURIComponent(escape(window.atob(raw)))
    return JSON.parse(json)
  } catch (error) {
    console.error('Failed to parse summary image payload', error)
    return {}
  }
})

const generatedAt = computed(() => payload.value.generatedAt || '')
const cards = computed(() => (Array.isArray(payload.value.cards) ? payload.value.cards : []))
</script>

<style scoped>
.summary-image-page {
  min-height: 100vh;
  background: #ffffff;
}
</style>
