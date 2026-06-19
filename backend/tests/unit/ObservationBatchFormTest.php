<?php

declare(strict_types=1);

namespace tests\unit;

use app\modules\attentionMonitor\enums\State;
use app\modules\attentionMonitor\models\forms\ObservationBatchForm;
use PHPUnit\Framework\TestCase;

class ObservationBatchFormTest extends TestCase
{
    public function testKeepsWellFormedEvents(): void
    {
        $form = new ObservationBatchForm();
        $form->events = [
            ['offset_ms' => 0, 'state' => State::ENGAGED],
            ['offset_ms' => '1500', 'state' => State::DISTRACTED],
        ];
        $form->extract();

        $this->assertSame(0, $form->rejected);
        $this->assertSame(
            [
                ['offset_ms' => 0, 'state' => State::ENGAGED],
                ['offset_ms' => 1500, 'state' => State::DISTRACTED],
            ],
            $form->accepted,
        );
    }

    public function testDropsMalformedEventsWithoutFailingTheBatch(): void
    {
        $form = new ObservationBatchForm();
        $form->events = [
            ['offset_ms' => 1000, 'state' => State::ABSENT],
            ['offset_ms' => -5, 'state' => State::ENGAGED],
            ['offset_ms' => 'oops', 'state' => State::ENGAGED],
            ['offset_ms' => 2000, 'state' => 'sleeping'],
            ['state' => State::ENGAGED],
            'not-an-array',
        ];
        $form->extract();

        $this->assertSame([['offset_ms' => 1000, 'state' => State::ABSENT]], $form->accepted);
        $this->assertSame(5, $form->rejected);
    }

    public function testEmptyBatchYieldsNothing(): void
    {
        $form = new ObservationBatchForm();
        $form->events = [];
        $form->extract();

        $this->assertSame([], $form->accepted);
        $this->assertSame(0, $form->rejected);
    }
}
