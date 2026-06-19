<?php

declare(strict_types=1);

use app\modules\attentionMonitor\assets\ModuleAsset;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\modules\attentionMonitor\models\Session[] $sessions */

ModuleAsset::register($this);
$this->title = 'Attention Monitor';
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Html::encode($this->title) ?></title>
    <?php $this->head() ?>
</head>
<body>
<?php $this->beginBody() ?>
<div class="wrap">
    <h1>Attention Monitor</h1>
    <p class="muted">Yii2-модуль <code>attention-monitor</code>. Интерактивный интерфейс — в Vue SPA, эта страница отдаёт состояние модуля и список сессий.</p>

    <div class="card">
        <h3>REST API</h3>
        <ul class="endpoints">
            <li><code>POST /api/sessions</code> — старт сессии</li>
            <li><code>POST /api/sessions/{id}/observations</code> — приём наблюдений</li>
            <li><code>POST /api/sessions/{id}/finish</code> — завершение сессии</li>
            <li><code>GET /api/sessions/{id}/report</code> — отчёт</li>
            <li><code>GET /api/health</code> — health-check</li>
        </ul>
    </div>

    <div class="card">
        <h3>Последние сессии</h3>
        <?php if ($sessions === []): ?>
            <p class="muted">Пока нет ни одной сессии.</p>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Ученик</th>
                    <th>Статус</th>
                    <th>Начало</th>
                    <th>Отчёт</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($sessions as $session): ?>
                    <tr>
                        <td><?= Html::encode((string) $session->id) ?></td>
                        <td><?= Html::encode($session->student_id) ?></td>
                        <td><?= Html::encode($session->status) ?></td>
                        <td><?= Html::encode((string) $session->started_at) ?></td>
                        <td><?= Html::a('JSON', Url::to(['/api/sessions/' . $session->id . '/report']), ['target' => '_blank']) ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        <?php endif ?>
    </div>
</div>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
