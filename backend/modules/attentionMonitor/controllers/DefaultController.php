<?php

declare(strict_types=1);

namespace app\modules\attentionMonitor\controllers;

use app\modules\attentionMonitor\models\Session;
use yii\web\Controller;
use yii\web\Response;

class DefaultController extends Controller
{
    public $layout = false;

    public function actionIndex(): string
    {
        \Yii::$app->response->format = Response::FORMAT_HTML;

        $sessions = Session::find()
            ->orderBy(['id' => SORT_DESC])
            ->limit(20)
            ->all();

        return $this->render('index', ['sessions' => $sessions]);
    }
}
