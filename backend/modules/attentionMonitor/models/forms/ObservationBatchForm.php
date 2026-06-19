<?php

declare(strict_types=1);

namespace app\modules\attentionMonitor\models\forms;

use app\modules\attentionMonitor\enums\State;
use Yii;
use yii\base\Model;

// битые записи отбрасываем по одной, чтобы одна кривая не валила всю пачку
class ObservationBatchForm extends Model
{
    public array $events = [];

    public array $accepted = [];
    public int $rejected = 0;

    public function rules(): array
    {
        return [
            [['events'], 'required'],
            [['events'], function (string $attribute): void {
                if (!is_array($this->events)) {
                    $this->addError($attribute, 'events must be an array.');
                    return;
                }
                $max = (int) (Yii::$app->params['ingest']['maxBatchSize'] ?? 1000);
                if (count($this->events) > $max) {
                    $this->addError($attribute, "Batch is too large (max {$max}).");
                }
            }],
        ];
    }

    public function extract(): void
    {
        $this->accepted = [];
        $this->rejected = 0;

        foreach ($this->events as $event) {
            $clean = $this->normalize($event);
            if ($clean === null) {
                $this->rejected++;
                continue;
            }
            $this->accepted[] = $clean;
        }
    }

    private function normalize(mixed $event): ?array
    {
        if (!is_array($event)) {
            return null;
        }

        $offset = $event['offset_ms'] ?? null;
        $state = $event['state'] ?? null;

        if (!is_numeric($offset) || (int) $offset < 0) {
            return null;
        }
        if (!State::isValid($state)) {
            return null;
        }

        return ['offset_ms' => (int) $offset, 'state' => $state];
    }
}
