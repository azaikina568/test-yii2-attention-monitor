<?php

declare(strict_types=1);

namespace app\modules\attentionMonitor\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\Expression;

/**
 * @property int $id
 * @property string $student_id
 * @property string $status
 * @property string $started_at
 * @property string|null $ended_at
 * @property string $created_at
 * @property string $updated_at
 *
 * @property Observation[] $observations
 */
class Session extends ActiveRecord
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_FINISHED = 'finished';

    public static function tableName(): string
    {
        return '{{%attention_session}}';
    }

    public function behaviors(): array
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'value' => new Expression('UTC_TIMESTAMP()'),
            ],
        ];
    }

    public function rules(): array
    {
        return [
            [['student_id'], 'required'],
            [['student_id'], 'string', 'max' => 64],
            [['status'], 'in', 'range' => [self::STATUS_ACTIVE, self::STATUS_FINISHED]],
        ];
    }

    public function getObservations(): ActiveQuery
    {
        return $this->hasMany(Observation::class, ['session_id' => 'id']);
    }

    public function isFinished(): bool
    {
        return $this->status === self::STATUS_FINISHED;
    }
}
