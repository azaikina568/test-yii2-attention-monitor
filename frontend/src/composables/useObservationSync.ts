import { ref } from 'vue'
import { api, type ObservationEvent } from '../api/client'

// копит наблюдения и шлёт пачками; при ошибке очередь сохраняется и уходит в следующий раз
export function useObservationSync(flushIntervalMs = 5000) {
  const pending = ref(0)
  const online = ref(true)

  let queue: ObservationEvent[] = []
  let sessionId: number | null = null
  let timer: number | null = null
  let flushing = false

  function begin(id: number): void {
    sessionId = id
    queue = []
    pending.value = 0
    online.value = true
    timer = window.setInterval(() => void flush(), flushIntervalMs)
  }

  function push(offsetMs: number, state: string): void {
    queue.push({ offset_ms: offsetMs, state })
    pending.value = queue.length
  }

  async function flush(): Promise<void> {
    if (flushing || sessionId === null || queue.length === 0) {
      return
    }
    flushing = true
    const batch = queue.slice()
    try {
      await api.sendObservations(sessionId, batch)
      queue = queue.slice(batch.length)
      pending.value = queue.length
      online.value = true
    } catch {
      online.value = false
    } finally {
      flushing = false
    }
  }

  async function finalize(): Promise<void> {
    if (timer !== null) {
      clearInterval(timer)
      timer = null
    }
    await flush()
  }

  return { pending, online, begin, push, flush, finalize }
}
