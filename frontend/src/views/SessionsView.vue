<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { api, apiBase, ApiError, type SessionDto } from '../api/client'
import { formatClock, formatDuration } from '../lib/format'

const sessions = ref<SessionDto[]>([])
const loading = ref(true)
const error = ref<string | null>(null)

const studentId = ref('')
const status = ref('')

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    sessions.value = await api.listSessions({
      student_id: studentId.value.trim(),
      status: status.value,
    })
  } catch (e) {
    error.value = e instanceof ApiError ? e.message : 'Не удалось загрузить список.'
  } finally {
    loading.value = false
  }
}

function jsonUrl(id: number): string {
  return `${apiBase}/sessions/${id}/report`
}

onMounted(load)
</script>

<template>
  <section class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
      <h2 class="text-2xl font-semibold">Сессии</h2>
      <RouterLink to="/" class="text-sm text-sky-400 hover:text-sky-300">+ Новый урок</RouterLink>
    </div>

    <div class="flex flex-wrap items-end gap-3">
      <div>
        <label class="mb-1 block text-xs text-slate-400">ID ученика</label>
        <input
          v-model="studentId"
          type="text"
          placeholder="например, student-1"
          class="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100 outline-none focus:border-sky-500"
          @keyup.enter="load"
        />
      </div>
      <div>
        <label class="mb-1 block text-xs text-slate-400">Статус</label>
        <select
          v-model="status"
          class="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100 outline-none focus:border-sky-500"
          @change="load"
        >
          <option value="">Все</option>
          <option value="active">Идёт</option>
          <option value="finished">Завершена</option>
        </select>
      </div>
      <button
        class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-sky-500"
        @click="load"
      >
        Показать
      </button>
    </div>

    <p v-if="loading" class="text-slate-400">Загрузка…</p>
    <p v-else-if="error" class="rounded-lg border border-rose-900 bg-rose-950/50 px-4 py-3 text-rose-300">{{ error }}</p>
    <p v-else-if="sessions.length === 0" class="text-slate-400">Ничего не найдено.</p>

    <div v-else class="overflow-x-auto rounded-xl border border-slate-800">
      <table class="w-full text-left text-sm">
        <thead class="bg-slate-900/60 text-slate-400">
          <tr>
            <th class="px-4 py-2 font-medium">#</th>
            <th class="px-4 py-2 font-medium">Ученик</th>
            <th class="px-4 py-2 font-medium">Статус</th>
            <th class="px-4 py-2 font-medium">Начало</th>
            <th class="px-4 py-2 font-medium">Длительность</th>
            <th class="px-4 py-2 font-medium">Отчёт</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="s in sessions" :key="s.id" class="border-t border-slate-800">
            <td class="px-4 py-2 text-slate-400">{{ s.id }}</td>
            <td class="px-4 py-2">{{ s.student_id }}</td>
            <td class="px-4 py-2">
              <span :class="s.status === 'finished' ? 'text-slate-300' : 'text-emerald-400'">
                {{ s.status === 'finished' ? 'Завершена' : 'Идёт' }}
              </span>
            </td>
            <td class="px-4 py-2 text-slate-400">{{ formatClock(s.started_at) }}</td>
            <td class="px-4 py-2 text-slate-400">
              {{ s.duration_seconds != null ? formatDuration(s.duration_seconds) : '—' }}
            </td>
            <td class="px-4 py-2">
              <RouterLink
                :to="{ name: 'report', params: { id: String(s.id) } }"
                class="text-sky-400 hover:text-sky-300"
              >
                Открыть
              </RouterLink>
              <a :href="jsonUrl(s.id)" target="_blank" rel="noopener" class="ml-3 text-slate-500 hover:text-slate-300">
                JSON
              </a>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>
