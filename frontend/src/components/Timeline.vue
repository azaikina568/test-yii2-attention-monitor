<script setup lang="ts">
import { computed } from 'vue'
import type { TimelineSegment } from '../api/client'
import { stateColor, stateLabel } from '../lib/states'
import { formatDuration } from '../lib/format'

const props = defineProps<{ segments: TimelineSegment[]; totalSeconds: number }>()

const total = computed(() => Math.max(props.totalSeconds, 1))

const blocks = computed(() =>
  props.segments.map((segment) => ({
    color: stateColor(segment.state),
    width: (segment.duration_seconds / total.value) * 100,
    title: `${stateLabel(segment.state)} · ${formatDuration(segment.start_seconds)}–${formatDuration(
      segment.start_seconds + segment.duration_seconds,
    )}`,
  })),
)

const ticks = computed(() => {
  const count = 6
  return Array.from({ length: count + 1 }, (_, i) => formatDuration((total.value / count) * i))
})
</script>

<template>
  <div>
    <div class="flex h-8 w-full overflow-hidden rounded-lg bg-slate-800">
      <div
        v-for="(block, i) in blocks"
        :key="i"
        class="h-full"
        :style="{ width: block.width + '%', backgroundColor: block.color }"
        :title="block.title"
      />
    </div>
    <div class="mt-1 flex justify-between text-xs text-slate-500">
      <span v-for="(tick, i) in ticks" :key="i">{{ tick }}</span>
    </div>
  </div>
</template>
