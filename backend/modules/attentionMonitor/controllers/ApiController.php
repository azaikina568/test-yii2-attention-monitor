<?php

declare(strict_types=1);

namespace app\modules\attentionMonitor\controllers;

use Yii;
use yii\filters\Cors;
use yii\web\Controller;
use yii\web\Response;

abstract class ApiController extends Controller
{
    public $enableCsrfValidation = false;

    public function behaviors(): array
    {
        $behaviors = parent::behaviors();

        $origins = array_values(array_filter((array) (Yii::$app->params['cors']['origins'] ?? [])));
        if ($origins !== []) {
            $behaviors['cors'] = [
                'class' => Cors::class,
                'cors' => [
                    'Origin' => $origins,
                    'Access-Control-Request-Method' => ['GET', 'POST', 'OPTIONS'],
                    'Access-Control-Request-Headers' => ['Content-Type'],
                    'Access-Control-Max-Age' => 86400,
                ],
            ];
        }

        return $behaviors;
    }

    protected function respond(mixed $data, int $status = 200): Response
    {
        $response = Yii::$app->response;
        $response->statusCode = $status;
        $response->format = Response::FORMAT_JSON;
        $response->data = ['success' => true, 'data' => $data];

        return $response;
    }

    protected function fail(string $message, int $status = 400, array $extra = []): Response
    {
        $response = Yii::$app->response;
        $response->statusCode = $status;
        $response->format = Response::FORMAT_JSON;
        $response->data = ['success' => false, 'error' => array_merge(['message' => $message], $extra)];

        return $response;
    }
}
