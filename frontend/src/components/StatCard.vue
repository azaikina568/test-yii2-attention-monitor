<script setup lang="ts">
defineProps<{ label: string; value: string | number; hint?: string }>()
</script>

<template>
  <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-4">
    <div class="text-sm text-slate-400">{{ label }}</div>
    <div class="mt-1 text-2xl font-semibold text-slate-100">{{ value }}</div>
    <div v-if="hint" class="mt-1 text-xs text-slate-500">{{ hint }}</div>
  </div>
</template>
