<?php

declare(strict_types=1);

namespace app\modules\attentionMonitor\services;

use app\modules\attentionMonitor\models\forms\ObservationBatchForm;
use app\modules\attentionMonitor\models\forms\StartSessionForm;
use app\modules\attentionMonitor\models\Observation;
use app\modules\attentionMonitor\models\Session;
use RuntimeException;
use Yii;

class SessionService
{
    /**
     * @return Session[]
     */
    public function search(?string $studentId, ?string $status, int $limit): array
    {
        $query = Session::find()->orderBy(['id' => SORT_DESC])->limit($limit);

        if ($studentId !== null && $studentId !== '') {
            $query->andWhere(['like', 'student_id', $studentId]);
        }
        if (in_array($status, [Session::STATUS_ACTIVE, Session::STATUS_FINISHED], true)) {
            $query->andWhere(['status' => $status]);
        }

        return $query->all();
    }

    public function start(StartSessionForm $form): Session
    {
        $session = new Session();
        $session->student_id = (string) $form->student_id;
        $session->status = Session::STATUS_ACTIVE;
        $session->started_at = gmdate('Y-m-d H:i:s');

        if (!$session->save()) {
            throw new RuntimeException('Unable to start session.');
        }

        return $session;
    }

    /**
     * @return array{accepted:int,rejected:int}
     */
    public function ingest(Session $session, ObservationBatchForm $batch): array
    {
        $batch->extract();

        if ($batch->accepted === []) {
            return ['accepted' => 0, 'rejected' => $batch->rejected];
        }

        // offset'ы, что уже есть в базе, пропускаем — повтор пачки после обрыва не плодит дубли
        $existing = Observation::find()
            ->select('offset_ms')
            ->where(['session_id' => $session->id])
            ->andWhere(['offset_ms' => array_column($batch->accepted, 'offset_ms')])
            ->column();
        $existing = array_flip(array_map('intval', $existing));

        $now = gmdate('Y-m-d H:i:s');
        $rows = [];
        $seen = [];
        foreach ($batch->accepted as $event) {
            $offset = $event['offset_ms'];
            if (isset($existing[$offset]) || isset($seen[$offset])) {
                continue;
            }
            $seen[$offset] = true;
            $rows[] = [$session->id, $offset, $event['state'], $now];
        }

        if ($rows !== []) {
            Yii::$app->db->createCommand()
                ->batchInsert(
                    Observation::tableName(),
                    ['session_id', 'offset_ms', 'state', 'created_at'],
                    $rows
                )
                ->execute();
        }

        return ['accepted' => count($rows), 'rejected' => $batch->rejected];
    }

    public function finish(Session $session): Session
    {
        if (!$session->isFinished()) {
            $session->status = Session::STATUS_FINISHED;
            $session->ended_at = gmdate('Y-m-d H:i:s');
            if (!$session->save()) {
                throw new RuntimeException('Unable to finish session.');
            }
        }

        return $session;
    }
}
