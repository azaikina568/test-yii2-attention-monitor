<?php

declare(strict_types=1);

namespace app\modules\attentionMonitor\controllers;

use app\modules\attentionMonitor\models\forms\ObservationBatchForm;
use app\modules\attentionMonitor\models\forms\StartSessionForm;
use app\modules\attentionMonitor\models\Session;
use app\modules\attentionMonitor\services\ReportBuilder;
use app\modules\attentionMonitor\services\SessionService;
use Throwable;
use Yii;
use yii\filters\VerbFilter;
use yii\web\Response;

class SessionController extends ApiController
{
    public function __construct(
        $id,
        $module,
        private readonly SessionService $sessions,
        private readonly ReportBuilder $reports,
        array $config = []
    ) {
        parent::__construct($id, $module, $config);
    }

    public function behaviors(): array
    {
        return array_merge(parent::behaviors(), [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'index' => ['GET'],
                    'create' => ['POST'],
                    'observations' => ['POST'],
                    'finish' => ['POST'],
                    'view' => ['GET'],
                    'report' => ['GET'],
                    'health' => ['GET'],
                ],
            ],
        ]);
    }

    public function actionHealth(): Response
    {
        return $this->respond(['status' => 'ok', 'time' => gmdate('c')]);
    }

    public function actionIndex(): Response
    {
        $request = Yii::$app->request;
        $studentId = trim((string) $request->get('student_id', ''));
        $status = (string) $request->get('status', '');
        $limit = min(200, max(1, (int) $request->get('limit', 100)));

        $sessions = $this->sessions->search($studentId !== '' ? $studentId : null, $status, $limit);

        return $this->respond(array_map(fn (Session $s): array => $this->sessionPayload($s), $sessions));
    }

    public function actionCreate(): Response
    {
        $form = new StartSessionForm();
        $form->load(Yii::$app->request->getBodyParams(), '');

        if (!$form->validate()) {
            return $this->fail('Validation failed.', 422, ['fields' => $form->getErrors()]);
        }

        try {
            $session = $this->sessions->start($form);
        } catch (Throwable $e) {
            return $this->serverError($e);
        }

        return $this->respond($this->sessionPayload($session), 201);
    }

    public function actionObservations(int $id): Response
    {
        $session = Session::findOne($id);
        if ($session === null) {
            return $this->fail('Session not found.', 404);
        }
        if ($session->isFinished()) {
            return $this->fail('Session is already finished.', 409);
        }

        $batch = new ObservationBatchForm();
        $batch->events = (array) (Yii::$app->request->getBodyParams()['events'] ?? []);

        if (!$batch->validate()) {
            return $this->fail('Validation failed.', 422, ['fields' => $batch->getErrors()]);
        }

        try {
            $result = $this->sessions->ingest($session, $batch);
        } catch (Throwable $e) {
            return $this->serverError($e);
        }

        return $this->respond($result);
    }

    public function actionFinish(int $id): Response
    {
        $session = Session::findOne($id);
        if ($session === null) {
            return $this->fail('Session not found.', 404);
        }

        try {
            $session = $this->sessions->finish($session);
        } catch (Throwable $e) {
            return $this->serverError($e);
        }

        return $this->respond($this->sessionPayload($session));
    }

    public function actionView(int $id): Response
    {
        $session = Session::findOne($id);
        if ($session === null) {
            return $this->fail('Session not found.', 404);
        }

        return $this->respond($this->sessionPayload($session));
    }

    public function actionReport(int $id): Response
    {
        $session = Session::findOne($id);
        if ($session === null) {
            return $this->fail('Session not found.', 404);
        }

        try {
            $report = $this->reports->build($session);
        } catch (Throwable $e) {
            return $this->serverError($e);
        }

        return $this->respond($report);
    }

    private function sessionPayload(Session $session): array
    {
        $duration = null;
        if ($session->ended_at !== null) {
            $duration = max(0, strtotime($session->ended_at . ' UTC') - strtotime($session->started_at . ' UTC'));
        }

        return [
            'id' => $session->id,
            'student_id' => $session->student_id,
            'status' => $session->status,
            'started_at' => $session->started_at,
            'ended_at' => $session->ended_at,
            'duration_seconds' => $duration,
        ];
    }

    private function serverError(Throwable $e): Response
    {
        Yii::error($e->getMessage(), __METHOD__);

        return $this->fail('Internal error.', 500);
    }
}
