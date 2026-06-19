import { ref, shallowRef } from 'vue'
import * as faceapi from '@vladmandic/face-api'
import { classifyFace, type Point } from '../lib/classify'
import type { AttentionState } from '../lib/states'

const MODELS_URL = `${import.meta.env.BASE_URL}models`
const DETECT_INTERVAL_MS = 1000
const ABSENT_AFTER_MS = 2000
// сколько одинаковых замеров подряд нужно, чтобы переключить вовлечён/отвлечён (антидребезг)
const STABLE_SAMPLES = 2

let modelsPromise: Promise<unknown> | null = null

function loadModels(): Promise<unknown> {
  if (!modelsPromise) {
    modelsPromise = Promise.all([
      faceapi.nets.tinyFaceDetector.loadFromUri(MODELS_URL),
      faceapi.nets.faceLandmark68TinyNet.loadFromUri(MODELS_URL),
    ])
  }
  return modelsPromise
}

export interface MonitorCallbacks {
  onState: (offsetMs: number, state: AttentionState) => void
}

export function useFaceMonitor() {
  const ready = ref(false)
  const recording = ref(false)
  const faceVisible = ref(false)
  const currentState = shallowRef<AttentionState | null>(null)

  // порог пониже, чтобы сильно повёрнутую голову ещё находило (отвлёкся), а не теряло (отсутствует)
  const detector = new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.3 })

  let video: HTMLVideoElement | null = null
  let stream: MediaStream | null = null
  let timer: number | null = null
  let busy = false

  let startedAt = 0
  let lastSeen = 0
  let committed: AttentionState | null = null
  let candidate: AttentionState | null = null
  let candidateHits = 0
  let onState: MonitorCallbacks['onState'] | null = null

  async function prepare(videoEl: HTMLVideoElement): Promise<void> {
    await loadModels()
    stream = await navigator.mediaDevices.getUserMedia({
      video: { facingMode: 'user', width: 640, height: 480 },
      audio: false,
    })
    video = videoEl
    video.srcObject = stream
    await video.play()
    ready.value = true
  }

  function record(callbacks: MonitorCallbacks): void {
    onState = callbacks.onState
    startedAt = performance.now()
    lastSeen = startedAt
    committed = null
    candidate = null
    candidateHits = 0
    currentState.value = null
    recording.value = true
    void tick()
    timer = window.setInterval(() => void tick(), DETECT_INTERVAL_MS)
  }

  async function tick(): Promise<void> {
    if (!video || busy) {
      return
    }
    busy = true

    let positions: Point[] | null = null
    try {
      const result = await faceapi.detectSingleFace(video, detector).withFaceLandmarks(true)
      if (result) {
        positions = result.landmarks.positions as unknown as Point[]
      }
    } catch {
      positions = null
    }

    const now = performance.now()
    let next: AttentionState | null = committed

    if (positions) {
      faceVisible.value = true
      lastSeen = now
      const raw = classifyFace(positions)
      if (committed === null || raw === committed) {
        candidate = null
        candidateHits = 0
        next = raw
      } else {
        candidateHits = candidate === raw ? candidateHits + 1 : 1
        candidate = raw
        next = candidateHits >= STABLE_SAMPLES ? raw : committed
      }
    } else {
      faceVisible.value = false
      if (now - lastSeen >= ABSENT_AFTER_MS) {
        candidate = null
        candidateHits = 0
        next = 'absent'
      }
    }

    if (next !== null && next !== committed) {
      committed = next
      currentState.value = next
      onState?.(Math.max(0, Math.round(now - startedAt)), next)
    }

    busy = false
  }

  function stop(): void {
    if (timer !== null) {
      clearInterval(timer)
      timer = null
    }
    recording.value = false
    ready.value = false
    faceVisible.value = false
    if (stream) {
      stream.getTracks().forEach((track) => track.stop())
      stream = null
    }
    if (video) {
      video.srcObject = null
      video = null
    }
  }

  return { ready, recording, faceVisible, currentState, prepare, record, stop }
}
