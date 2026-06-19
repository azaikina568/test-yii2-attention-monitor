<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { onBeforeRouteLeave, useRouter } from 'vue-router'
import { api, ApiError } from '../api/client'
import { useFaceMonitor } from '../composables/useFaceMonitor'
import { useObservationSync } from '../composables/useObservationSync'
import { formatDuration } from '../lib/format'
import StateBadge from '../components/StateBadge.vue'

type Phase = 'idle' | 'starting' | 'running' | 'finishing'

const router = useRouter()
const monitor = useFaceMonitor()
const recorder = useObservationSync()
const { currentState, faceVisible } = monitor
const { online, pending } = recorder

const videoEl = ref<HTMLVideoElement | null>(null)
const studentId = ref('student-1')
const phase = ref<Phase>('idle')
const error = ref<string | null>(null)
const sessionId = ref<number | null>(null)
const elapsed = ref(0)

let elapsedTimer: number | null = null

const isRunning = computed(() => phase.value === 'running')
const canStart = computed(() => phase.value === 'idle' && studentId.value.trim() !== '')

function describeError(e: unknown): string {
  if (e instanceof ApiError) {
    return e.message
  }
  if (e instanceof DOMException || e instanceof Error) {
    if (e.name === 'NotAllowedError' || e.name === 'NotFoundError') {
      return 'Нет доступа к камере. Разрешите доступ в браузере и попробуйте снова.'
    }
    return e.message
  }
  return 'Неизвестная ошибка.'
}

async function start(): Promise<void> {
  error.value = null
  phase.value = 'starting'
  try {
    await monitor.prepare(videoEl.value as HTMLVideoElement)
  } catch (e) {
    monitor.stop()
    phase.value = 'idle'
    error.value = describeError(e)
    return
  }

  try {
    const session = await api.createSession(studentId.value.trim())
    sessionId.value = session.id
    recorder.begin(session.id)
    monitor.record({ onState: (offset, state) => recorder.push(offset, state) })
    startElapsed()
    phase.value = 'running'
  } catch (e) {
    monitor.stop()
    phase.value = 'idle'
    error.value = describeError(e)
  }
}

async function finish(): Promise<void> {
  if (sessionId.value === null) {
    return
  }
  phase.value = 'finishing'
  error.value = null
  monitor.stop()
  stopElapsed()
  try {
    await recorder.finalize()
    await api.finishSession(sessionId.value)
    await router.push({ name: 'report', params: { id: String(sessionId.value) } })
  } catch (e) {
    error.value = `${describeError(e)} Данные сохранены — можно открыть отчёт.`
    phase.value = 'running'
  }
}

function startElapsed(): void {
  elapsed.value = 0
  const begin = performance.now()
  elapsedTimer = window.setInterval(() => {
    elapsed.value = (performance.now() - begin) / 1000
  }, 500)
}

function stopElapsed(): void {
  if (elapsedTimer !== null) {
    clearInterval(elapsedTimer)
    elapsedTimer = null
  }
}

// открываем отчёт в новой вкладке, чтобы не прерывать запись урока
function openReport(): void {
  if (sessionId.value !== null) {
    const url = router.resolve({ name: 'report', params: { id: String(sessionId.value) } }).href
    window.open(url, '_blank', 'noopener')
  }
}

function warnBeforeUnload(e: BeforeUnloadEvent): void {
  if (phase.value === 'running') {
    e.preventDefault()
    e.returnValue = ''
  }
}

onBeforeRouteLeave(() => {
  if (phase.value === 'running') {
    return window.confirm('Урок ещё идёт. Если уйти, мониторинг остановится. Продолжить?')
  }
  return true
})

onMounted(() => window.addEventListener('beforeunload', warnBeforeUnload))

onBeforeUnmount(() => {
  window.removeEventListener('beforeunload', warnBeforeUnload)
  monitor.stop()
  stopElapsed()
  void recorder.finalize()
})
</script>

<template>
  <section class="space-y-6">
    <div class="grid gap-6 lg:grid-cols-[2fr_1fr]">
      <div class="relative overflow-hidden rounded-2xl border border-slate-800 bg-black">
        <video ref="videoEl" class="aspect-video w-full -scale-x-100 object-cover" muted playsinline />
        <div
          v-if="phase === 'idle'"
          class="absolute inset-0 flex items-center justify-center bg-slate-950/80 text-center text-slate-400"
        >
          <p class="max-w-xs px-6">
            Камера выключена. Введите ID ученика и нажмите «Начать урок» —
            видео не покидает браузер, на сервер уходят только метки состояний.
          </p>
        </div>
        <div
          v-if="isRunning && !faceVisible"
          class="absolute left-3 top-3 rounded-md bg-slate-900/80 px-2.5 py-1 text-xs text-amber-300"
        >
          Лицо не найдено
        </div>
      </div>

      <div class="flex flex-col gap-4 rounded-2xl border border-slate-800 bg-slate-900/40 p-5">
        <div>
          <label class="mb-1 block text-sm text-slate-400">ID ученика</label>
          <input
            v-model="studentId"
            :disabled="phase !== 'idle'"
            type="text"
            class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-100 outline-none focus:border-sky-500 disabled:opacity-60"
            placeholder="student-1"
          />
        </div>

        <div class="flex items-center justify-between">
          <span class="text-sm text-slate-400">Состояние</span>
          <StateBadge :state="isRunning ? currentState : null" />
        </div>

        <div class="flex items-center justify-between">
          <span class="text-sm text-slate-400">Время урока</span>
          <span class="font-mono text-slate-200">{{ formatDuration(elapsed) }}</span>
        </div>

        <div v-if="isRunning" class="flex items-center justify-between text-sm">
          <span class="text-slate-400">Синхронизация</span>
          <span :class="online ? 'text-emerald-400' : 'text-amber-400'">
            {{ online ? 'на сервере' : `повтор (${pending})` }}
          </span>
        </div>

        <div class="mt-auto space-y-2">
          <button
            v-if="phase === 'idle' || phase === 'starting'"
            :disabled="!canStart || phase === 'starting'"
            class="w-full rounded-lg bg-sky-600 px-4 py-2.5 font-medium text-white transition hover:bg-sky-500 disabled:cursor-not-allowed disabled:opacity-50"
            @click="start"
          >
            {{ phase === 'starting' ? 'Запуск…' : 'Начать урок' }}
          </button>
          <button
            v-else
            :disabled="phase === 'finishing'"
            class="w-full rounded-lg bg-rose-600 px-4 py-2.5 font-medium text-white transition hover:bg-rose-500 disabled:opacity-60"
            @click="finish"
          >
            {{ phase === 'finishing' ? 'Завершение…' : 'Завершить и открыть отчёт' }}
          </button>
          <button
            v-if="sessionId !== null && phase === 'running'"
            class="w-full rounded-lg border border-slate-700 px-4 py-2 text-sm text-slate-300 transition hover:border-slate-500"
            @click="openReport"
          >
            Отчёт в новой вкладке
          </button>
        </div>
      </div>
    </div>

    <p v-if="error" class="rounded-lg border border-rose-900 bg-rose-950/50 px-4 py-3 text-sm text-rose-300">
      {{ error }}
    </p>
  </section>
</template>
