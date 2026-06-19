<?php

declare(strict_types=1);

namespace app\modules\attentionMonitor\models\forms;

use yii\base\Model;

class StartSessionForm extends Model
{
    public ?string $student_id = null;

    public function rules(): array
    {
        return [
            [['student_id'], 'required'],
            [['student_id'], 'trim'],
            [['student_id'], 'string', 'max' => 64],
            [['student_id'], 'match', 'pattern' => '/^[\w.\-]+$/', 'message' => 'student_id contains invalid characters.'],
        ];
    }
}
