import type { AttentionState } from './states'

export interface Point {
  x: number
  y: number
}

// больше этого порога по модулю — голова повёрнута в сторону (отвлёкся);
// взгляд вниз нос по горизонтали не сдвигает, поэтому это остаётся вовлечённостью
export const YAW_THRESHOLD = 0.23

// поворот головы по горизонтали: 0 — нос по центру лица (анфас), ±1 — отвёрнут вбок
export function faceYaw(positions: Point[]): number {
  const jawLeft = positions[0]
  const jawRight = positions[16]
  const noseTip = positions[30]
  if (!jawLeft || !jawRight || !noseTip) {
    return 0
  }
  const span = jawRight.x - jawLeft.x
  if (span === 0) {
    return 0
  }
  return (2 * noseTip.x - jawLeft.x - jawRight.x) / span
}

export function classifyFace(positions: Point[]): AttentionState {
  return Math.abs(faceYaw(positions)) > YAW_THRESHOLD ? 'distracted' : 'engaged'
}
