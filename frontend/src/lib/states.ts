export type AttentionState = 'engaged' | 'distracted' | 'absent'

export const STATES: AttentionState[] = ['engaged', 'distracted', 'absent']

interface StateMeta {
  label: string
  color: string
}

export const STATE_META: Record<AttentionState, StateMeta> = {
  engaged: { label: 'Вовлечён', color: '#22c55e' },
  distracted: { label: 'Отвлечён', color: '#eab308' },
  absent: { label: 'Отсутствует', color: '#94a3b8' },
}

export function stateLabel(state: string): string {
  return (STATE_META as Record<string, StateMeta>)[state]?.label ?? state
}

export function stateColor(state: string): string {
  return (STATE_META as Record<string, StateMeta>)[state]?.color ?? '#64748b'
}
