<script setup lang="ts">
import { computed } from 'vue'
import { stateColor, stateLabel } from '../lib/states'

const props = withDefaults(defineProps<{ state: string | null; large?: boolean }>(), {
  large: false,
})

const color = computed(() => (props.state ? stateColor(props.state) : '#475569'))
const label = computed(() => (props.state ? stateLabel(props.state) : 'Ожидание'))
</script>

<template>
  <span
    class="inline-flex items-center gap-2 rounded-full font-medium"
    :class="large ? 'px-4 py-1.5 text-lg' : 'px-3 py-1 text-sm'"
    :style="{ backgroundColor: color + '22', color }"
  >
    <span class="inline-block rounded-full" :class="large ? 'h-3 w-3' : 'h-2 w-2'" :style="{ backgroundColor: color }" />
    {{ label }}
  </span>
</template>
