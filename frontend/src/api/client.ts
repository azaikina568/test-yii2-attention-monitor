import type { AttentionState } from '../lib/states'

const BASE = (import.meta.env.VITE_API_BASE ?? '/api').replace(/\/+$/, '')

export const apiBase = BASE

export class ApiError extends Error {
  status: number

  constructor(message: string, status: number) {
    super(message)
    this.name = 'ApiError'
    this.status = status
  }
}

export interface SessionDto {
  id: number
  student_id: string
  status: string
  started_at: string
  ended_at: string | null
  duration_seconds?: number | null
}

export interface SessionFilters {
  student_id?: string
  status?: string
}

export interface ObservationEvent {
  offset_ms: number
  state: string
}

export interface IngestResult {
  accepted: number
  rejected: number
}

export interface StateBlock {
  seconds: number
  minutes: number
  percent: number
}

export interface Episode {
  seconds: number
  at_offset_seconds: number
}

export interface TimelineSegment {
  state: AttentionState
  start_seconds: number
  duration_seconds: number
}

export interface PerMinutePoint {
  minute: number
  observed_seconds: number
  engaged_percent: number
  distracted_percent: number
  absent_percent: number
}

export interface ReportDto {
  session: {
    id: number
    student_id: string
    status: string
    started_at: string
    ended_at: string | null
    duration_seconds: number
    observed_seconds: number
  }
  states: Record<AttentionState, StateBlock>
  counts: { distracted: number; absent: number }
  longest: { absent: Episode | null; engaged: Episode | null }
  score: number
  timeline: { total_seconds: number; segments: TimelineSegment[] }
  per_minute: PerMinutePoint[]
}

async function request<T>(path: string, init?: RequestInit): Promise<T> {
  let response: Response
  try {
    response = await fetch(`${BASE}${path}`, {
      headers: { 'Content-Type': 'application/json' },
      ...init,
    })
  } catch {
    throw new ApiError('Сервер недоступен — проверьте соединение.', 0)
  }

  let body: { success?: boolean; data?: T; error?: { message?: string } } | null = null
  try {
    body = await response.json()
  } catch {
    body = null
  }

  if (!response.ok || !body?.success) {
    const message = body?.error?.message ?? `Ошибка запроса (${response.status}).`
    throw new ApiError(message, response.status)
  }

  return body.data as T
}

export const api = {
  listSessions(filters: SessionFilters = {}): Promise<SessionDto[]> {
    const params = new URLSearchParams()
    if (filters.student_id) params.set('student_id', filters.student_id)
    if (filters.status) params.set('status', filters.status)
    const query = params.toString()
    return request<SessionDto[]>(`/sessions${query ? `?${query}` : ''}`)
  },

  createSession(studentId: string): Promise<SessionDto> {
    return request<SessionDto>('/sessions', {
      method: 'POST',
      body: JSON.stringify({ student_id: studentId }),
    })
  },

  sendObservations(id: number, events: ObservationEvent[]): Promise<IngestResult> {
    return request<IngestResult>(`/sessions/${id}/observations`, {
      method: 'POST',
      body: JSON.stringify({ events }),
    })
  },

  finishSession(id: number): Promise<SessionDto> {
    return request<SessionDto>(`/sessions/${id}/finish`, { method: 'POST' })
  },

  getReport(id: number): Promise<ReportDto> {
    return request<ReportDto>(`/sessions/${id}/report`)
  },
}
