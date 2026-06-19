<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import {
  BarController,
  BarElement,
  CategoryScale,
  Chart,
  LinearScale,
  Tooltip,
} from 'chart.js'
import type { PerMinutePoint } from '../api/client'
import { stateColor } from '../lib/states'

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip)

const props = defineProps<{ points: PerMinutePoint[] }>()

const canvas = ref<HTMLCanvasElement | null>(null)
let chart: Chart | null = null

function render(): void {
  if (!canvas.value) {
    return
  }
  const labels = props.points.map((p) => `${p.minute + 1}`)
  const data = props.points.map((p) => p.engaged_percent)

  if (chart) {
    chart.data.labels = labels
    chart.data.datasets[0].data = data
    chart.update()
    return
  }

  chart = new Chart(canvas.value, {
    type: 'bar',
    data: {
      labels,
      datasets: [
        {
          label: 'Вовлечённость, %',
          data,
          backgroundColor: stateColor('engaged'),
          borderRadius: 4,
          maxBarThickness: 36,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        y: {
          beginAtZero: true,
          max: 100,
          ticks: { color: '#94a3b8', callback: (value) => `${value}%` },
          grid: { color: 'rgba(148,163,184,0.12)' },
        },
        x: {
          title: { display: true, text: 'Минута урока', color: '#94a3b8' },
          ticks: { color: '#94a3b8' },
          grid: { display: false },
        },
      },
      plugins: {
        legend: { display: false },
        tooltip: { callbacks: { label: (item) => `${item.parsed.y}% вовлечённости` } },
      },
    },
  })
}

onMounted(render)
watch(() => props.points, render, { deep: true })
onBeforeUnmount(() => {
  chart?.destroy()
  chart = null
})
</script>

<template>
  <div class="relative h-64 w-full">
    <canvas ref="canvas" />
  </div>
</template>
