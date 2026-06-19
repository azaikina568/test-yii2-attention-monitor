<?php

declare(strict_types=1);

namespace app\modules\attentionMonitor\models;

use app\modules\attentionMonitor\enums\State;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $session_id
 * @property int $offset_ms
 * @property string $state
 * @property string $created_at
 *
 * @property Session $session
 */
class Observation extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%attention_observation}}';
    }

    public function rules(): array
    {
        return [
            [['session_id', 'offset_ms', 'state'], 'required'],
            [['session_id', 'offset_ms'], 'integer', 'min' => 0],
            [['state'], 'in', 'range' => State::all()],
        ];
    }
}
