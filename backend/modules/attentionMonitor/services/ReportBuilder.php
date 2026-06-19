<?php

declare(strict_types=1);

namespace app\modules\attentionMonitor\services;

use app\modules\attentionMonitor\enums\State;
use app\modules\attentionMonitor\models\Observation;
use app\modules\attentionMonitor\models\Session;
use Yii;

// наблюдения пишутся только в момент смены состояния, поэтому каждая запись —
// начало интервала до следующей; отсюда восстанавливаем длительности и динамику
class ReportBuilder
{
    private const MS_PER_MINUTE = 60000;

    public function build(Session $session): array
    {
        $events = Observation::find()
            ->select(['offset_ms', 'state'])
            ->where(['session_id' => $session->id])
            ->orderBy(['offset_ms' => SORT_ASC])
            ->asArray()
            ->all();

        $endMs = $session->ended_at !== null
            ? (int) round((strtotime($session->ended_at . ' UTC') - strtotime($session->started_at . ' UTC')) * 1000)
            : null;

        $weights = Yii::$app->params['scoring']['weights'] ?? [];

        $report = self::summarize($events, $endMs, $weights);

        $report['session'] = [
            'id' => $session->id,
            'student_id' => $session->student_id,
            'status' => $session->status,
            'started_at' => $session->started_at,
            'ended_at' => $session->ended_at,
            'duration_seconds' => $report['_duration_seconds'],
            'observed_seconds' => $report['_observed_seconds'],
        ];
        unset($report['_duration_seconds'], $report['_observed_seconds']);

        return $report;
    }

    public static function summarize(array $events, ?int $endMs, array $weights): array
    {
        $events = self::normalizeEvents($events);

        if ($events === []) {
            return self::emptyReport();
        }

        $startMs = $events[0]['offset_ms'];
        $lastMs = $events[count($events) - 1]['offset_ms'];
        $endMs = max($endMs ?? $lastMs, $lastMs);

        $segments = [];
        $count = count($events);
        foreach ($events as $i => $event) {
            $from = $event['offset_ms'];
            $to = $i + 1 < $count ? $events[$i + 1]['offset_ms'] : $endMs;
            $duration = $to - $from;
            if ($duration <= 0) {
                continue;
            }
            $segments[] = ['state' => $event['state'], 'start' => $from, 'duration' => $duration];
        }

        $observedMs = max(0, $endMs - $startMs);
        $totals = array_fill_keys(State::all(), 0);
        $episodes = ['distracted' => 0, 'absent' => 0];
        $longest = ['absent' => null, 'engaged' => null];

        foreach ($segments as $segment) {
            $state = $segment['state'];
            $totals[$state] += $segment['duration'];

            if ($state === State::DISTRACTED) {
                $episodes['distracted']++;
            }
            if ($state === State::ABSENT) {
                $episodes['absent']++;
                if ($longest['absent'] === null || $segment['duration'] > $longest['absent']['duration']) {
                    $longest['absent'] = $segment;
                }
            }
            if ($state === State::ENGAGED) {
                if ($longest['engaged'] === null || $segment['duration'] > $longest['engaged']['duration']) {
                    $longest['engaged'] = $segment;
                }
            }
        }

        return [
            'states' => self::statesBlock($totals, $observedMs),
            'counts' => $episodes,
            'longest' => [
                'absent' => self::episodeBlock($longest['absent']),
                'engaged' => self::episodeBlock($longest['engaged']),
            ],
            'score' => self::score($totals, $observedMs, $weights),
            'timeline' => [
                'total_seconds' => self::msToSeconds($endMs),
                'segments' => array_map(static fn (array $s): array => [
                    'state' => $s['state'],
                    'start_seconds' => self::msToSeconds($s['start']),
                    'duration_seconds' => self::msToSeconds($s['duration']),
                ], $segments),
            ],
            'per_minute' => self::perMinute($segments, $endMs),
            '_duration_seconds' => self::msToSeconds($endMs),
            '_observed_seconds' => self::msToSeconds($observedMs),
        ];
    }

    private static function normalizeEvents(array $events): array
    {
        $clean = [];
        foreach ($events as $event) {
            $offset = $event['offset_ms'] ?? null;
            $state = $event['state'] ?? null;
            if (!is_numeric($offset) || (int) $offset < 0 || !State::isValid($state)) {
                continue;
            }
            $clean[] = ['offset_ms' => (int) $offset, 'state' => $state];
        }

        usort($clean, static fn (array $a, array $b): int => $a['offset_ms'] <=> $b['offset_ms']);

        $merged = [];
        foreach ($clean as $event) {
            $last = end($merged) ?: null;
            if ($last !== null && $last['state'] === $event['state']) {
                continue;
            }
            $merged[] = $event;
        }

        return $merged;
    }

    private static function statesBlock(array $totals, int $observedMs): array
    {
        $block = [];
        foreach (State::all() as $state) {
            $ms = $totals[$state] ?? 0;
            $block[$state] = [
                'seconds' => self::msToSeconds($ms),
                'minutes' => round($ms / self::MS_PER_MINUTE, 1),
                'percent' => $observedMs > 0 ? round($ms / $observedMs * 100, 1) : 0.0,
            ];
        }

        return $block;
    }

    private static function episodeBlock(?array $segment): ?array
    {
        if ($segment === null) {
            return null;
        }

        return [
            'seconds' => self::msToSeconds($segment['duration']),
            'at_offset_seconds' => self::msToSeconds($segment['start']),
        ];
    }

    private static function score(array $totals, int $observedMs, array $weights): int
    {
        if ($observedMs <= 0) {
            return 0;
        }

        $weighted = 0.0;
        foreach ($totals as $state => $ms) {
            $weighted += ($weights[$state] ?? 0) * $ms;
        }

        return (int) round(max(0.0, min(100.0, $weighted / $observedMs * 100)));
    }

    private static function perMinute(array $segments, int $endMs): array
    {
        $minutes = (int) ceil($endMs / self::MS_PER_MINUTE);
        $buckets = [];

        for ($m = 0; $m < $minutes; $m++) {
            $buckets[$m] = ['observed' => 0, 'states' => array_fill_keys(State::all(), 0)];
        }

        foreach ($segments as $segment) {
            $from = $segment['start'];
            $to = $from + $segment['duration'];
            $first = intdiv($from, self::MS_PER_MINUTE);
            $last = intdiv(max($from, $to - 1), self::MS_PER_MINUTE);

            for ($m = $first; $m <= $last; $m++) {
                $bucketStart = $m * self::MS_PER_MINUTE;
                $overlap = min($to, $bucketStart + self::MS_PER_MINUTE) - max($from, $bucketStart);
                if ($overlap <= 0) {
                    continue;
                }
                $buckets[$m]['observed'] += $overlap;
                $buckets[$m]['states'][$segment['state']] += $overlap;
            }
        }

        $series = [];
        foreach ($buckets as $m => $bucket) {
            $observed = $bucket['observed'];
            $series[] = [
                'minute' => $m,
                'observed_seconds' => self::msToSeconds($observed),
                'engaged_percent' => $observed > 0 ? round($bucket['states'][State::ENGAGED] / $observed * 100, 1) : 0.0,
                'distracted_percent' => $observed > 0 ? round($bucket['states'][State::DISTRACTED] / $observed * 100, 1) : 0.0,
                'absent_percent' => $observed > 0 ? round($bucket['states'][State::ABSENT] / $observed * 100, 1) : 0.0,
            ];
        }

        return $series;
    }

    private static function msToSeconds(int $ms): int
    {
        return (int) round($ms / 1000);
    }

    private static function emptyReport(): array
    {
        $states = [];
        foreach (State::all() as $state) {
            $states[$state] = ['seconds' => 0, 'minutes' => 0.0, 'percent' => 0.0];
        }

        return [
            'states' => $states,
            'counts' => ['distracted' => 0, 'absent' => 0],
            'longest' => ['absent' => null, 'engaged' => null],
            'score' => 0,
            'timeline' => ['total_seconds' => 0, 'segments' => []],
            'per_minute' => [],
            '_duration_seconds' => 0,
            '_observed_seconds' => 0,
        ];
    }
}
