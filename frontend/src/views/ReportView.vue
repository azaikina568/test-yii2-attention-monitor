<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { api, apiBase, ApiError, type ReportDto } from '../api/client'
import { STATES } from '../lib/states'
import { formatClock, formatDuration } from '../lib/format'
import StatCard from '../components/StatCard.vue'
import StateBadge from '../components/StateBadge.vue'
import Timeline from '../components/Timeline.vue'
import EngagementChart from '../components/EngagementChart.vue'

const props = defineProps<{ id: string }>()

const report = ref<ReportDto | null>(null)
const loading = ref(true)
const error = ref<string | null>(null)

const jsonUrl = computed(() => `${apiBase}/sessions/${props.id}/report`)

const scoreColor = computed(() => {
  const score = report.value?.score ?? 0
  if (score >= 70) return '#22c55e'
  if (score >= 40) return '#eab308'
  return '#ef4444'
})

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    report.value = await api.getReport(Number(props.id))
  } catch (e) {
    error.value = e instanceof ApiError && e.status === 404
      ? 'Сессия не найдена.'
      : e instanceof Error
        ? e.message
        : 'Не удалось загрузить отчёт.'
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>

<template>
  <section class="space-y-6">
    <div class="flex items-center justify-between">
      <RouterLink :to="{ name: 'sessions' }" class="text-sm text-slate-400 transition hover:text-slate-200">
        ← К сессиям
      </RouterLink>
      <div class="flex items-center gap-4">
        <a
          v-if="report"
          :href="jsonUrl"
          target="_blank"
          rel="noopener"
          class="text-sm text-slate-500 hover:text-slate-300"
        >
          Технические данные (JSON)
        </a>
        <button v-if="error" class="text-sm text-sky-400 hover:text-sky-300" @click="load">Повторить</button>
      </div>
    </div>

    <p v-if="loading" class="text-slate-400">Загрузка отчёта…</p>
    <p v-else-if="error" class="rounded-lg border border-rose-900 bg-rose-950/50 px-4 py-3 text-rose-300">
      {{ error }}
    </p>

    <template v-else-if="report">
      <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h2 class="text-2xl font-semibold">Ученик {{ report.session.student_id }}</h2>
          <p class="text-sm text-slate-400">
            Сессия #{{ report.session.id }} ·
            {{ formatClock(report.session.started_at) }} – {{ formatClock(report.session.ended_at) }} ·
            длительность {{ formatDuration(report.session.duration_seconds) }}
          </p>
        </div>
        <div class="flex items-center gap-3">
          <div class="text-right">
            <div class="text-xs uppercase tracking-wide text-slate-500">Вовлечённость</div>
            <div class="text-4xl font-bold" :style="{ color: scoreColor }">{{ report.score }}</div>
          </div>
          <span class="text-slate-600">/ 100</span>
        </div>
      </header>

      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div
          v-for="state in STATES"
          :key="state"
          class="rounded-xl border border-slate-800 bg-slate-900/60 p-4"
        >
          <StateBadge :state="state" />
          <div class="mt-3 text-2xl font-semibold">{{ report.states[state].percent }}%</div>
          <div class="text-sm text-slate-400">{{ report.states[state].minutes }} мин</div>
        </div>
      </div>

      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatCard label="Отвлекался" :value="report.counts.distracted" hint="раз за урок" />
        <StatCard label="Выходил из кадра" :value="report.counts.absent" hint="раз за урок" />
        <StatCard
          label="Дольше всего отсутствовал"
          :value="report.longest.absent ? formatDuration(report.longest.absent.seconds) : '—'"
          :hint="report.longest.absent ? `на ${formatDuration(report.longest.absent.at_offset_seconds)}` : 'не выходил'"
        />
        <StatCard
          label="Дольше всего вовлечён"
          :value="report.longest.engaged ? formatDuration(report.longest.engaged.seconds) : '—'"
          :hint="report.longest.engaged ? `с ${formatDuration(report.longest.engaged.at_offset_seconds)}` : '—'"
        />
      </div>

      <div class="rounded-2xl border border-slate-800 bg-slate-900/40 p-5">
        <h3 class="mb-3 text-sm font-medium text-slate-300">Таймлайн урока</h3>
        <Timeline :segments="report.timeline.segments" :total-seconds="report.timeline.total_seconds" />
        <div class="mt-3 flex flex-wrap gap-3">
          <StateBadge v-for="state in STATES" :key="state" :state="state" />
        </div>
      </div>

      <div class="rounded-2xl border border-slate-800 bg-slate-900/40 p-5">
        <h3 class="mb-3 text-sm font-medium text-slate-300">Динамика вовлечённости по минутам</h3>
        <EngagementChart v-if="report.per_minute.length" :points="report.per_minute" />
        <p v-else class="text-sm text-slate-500">Недостаточно данных для графика.</p>
      </div>
    </template>
  </section>
</template>
