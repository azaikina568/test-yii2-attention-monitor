<?php

declare(strict_types=1);

namespace tests\unit;

use app\modules\attentionMonitor\enums\State;
use app\modules\attentionMonitor\services\ReportBuilder;
use PHPUnit\Framework\TestCase;

class ReportBuilderTest extends TestCase
{
    private const WEIGHTS = [
        State::ENGAGED => 1.0,
        State::DISTRACTED => 0.5,
        State::ABSENT => 0.0,
    ];

    public function testEmptyStreamProducesZeroedReport(): void
    {
        $report = ReportBuilder::summarize([], null, self::WEIGHTS);

        $this->assertSame(0, $report['score']);
        $this->assertSame(0, $report['_observed_seconds']);
        $this->assertSame([], $report['timeline']['segments']);
        $this->assertSame([], $report['per_minute']);
        $this->assertNull($report['longest']['absent']);
    }

    public function testDurationsCountsAndScore(): void
    {
        $events = [
            ['offset_ms' => 0, 'state' => State::ENGAGED],
            ['offset_ms' => 60000, 'state' => State::DISTRACTED],
            ['offset_ms' => 90000, 'state' => State::ABSENT],
            ['offset_ms' => 120000, 'state' => State::ENGAGED],
        ];

        $report = ReportBuilder::summarize($events, 180000, self::WEIGHTS);

        $this->assertSame(120, $report['states'][State::ENGAGED]['seconds']);
        $this->assertSame(30, $report['states'][State::DISTRACTED]['seconds']);
        $this->assertSame(30, $report['states'][State::ABSENT]['seconds']);
        $this->assertSame(66.7, $report['states'][State::ENGAGED]['percent']);

        $this->assertSame(1, $report['counts']['distracted']);
        $this->assertSame(1, $report['counts']['absent']);

        $this->assertSame(30, $report['longest']['absent']['seconds']);
        $this->assertSame(90, $report['longest']['absent']['at_offset_seconds']);
        $this->assertSame(60, $report['longest']['engaged']['seconds']);
        $this->assertSame(0, $report['longest']['engaged']['at_offset_seconds']);

        // взвешенно: (1.0*120 + 0.5*30 + 0*30) / 180 * 100 = 75
        $this->assertSame(75, $report['score']);

        $this->assertCount(3, $report['per_minute']);
        $this->assertSame(100.0, $report['per_minute'][0]['engaged_percent']);
        $this->assertSame(0.0, $report['per_minute'][1]['engaged_percent']);
        $this->assertSame(100.0, $report['per_minute'][2]['engaged_percent']);
    }

    public function testMalformedEventsAreIgnored(): void
    {
        $events = [
            ['offset_ms' => 0, 'state' => State::ENGAGED],
            ['offset_ms' => 'oops', 'state' => State::ABSENT],
            ['state' => State::DISTRACTED],
            ['offset_ms' => 10000, 'state' => 'sleeping'],
            ['offset_ms' => 20000, 'state' => State::ABSENT],
        ];

        $report = ReportBuilder::summarize($events, 30000, self::WEIGHTS);

        $this->assertSame(20, $report['states'][State::ENGAGED]['seconds']);
        $this->assertSame(10, $report['states'][State::ABSENT]['seconds']);
        $this->assertSame(0, $report['states'][State::DISTRACTED]['seconds']);
    }

    public function testConsecutiveDuplicateStatesAreMerged(): void
    {
        $events = [
            ['offset_ms' => 0, 'state' => State::ENGAGED],
            ['offset_ms' => 5000, 'state' => State::ENGAGED],
            ['offset_ms' => 10000, 'state' => State::ABSENT],
        ];

        $report = ReportBuilder::summarize($events, 15000, self::WEIGHTS);

        $this->assertCount(2, $report['timeline']['segments']);
        $this->assertSame(10, $report['longest']['engaged']['seconds']);
    }
}
