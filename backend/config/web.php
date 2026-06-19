<?php

use app\modules\attentionMonitor\Module as AttentionMonitorModule;
use yii\web\JsonParser;
use yii\web\Response;

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

$config = [
    'id' => 'attention-monitor',
    'name' => 'Attention Monitor',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'language' => 'ru-RU',
    'timeZone' => 'UTC',
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm' => '@vendor/npm-asset',
    ],
    'modules' => [
        'attention-monitor' => [
            'class' => AttentionMonitorModule::class,
        ],
    ],
    'components' => [
        'request' => [
            'cookieValidationKey' => $params['cookieValidationKey'],
            'parsers' => [
                'application/json' => JsonParser::class,
            ],
        ],
        'response' => [
            'format' => Response::FORMAT_JSON,
            'on beforeSend' => function ($event) {
                /** @var Response $response */
                $response = $event->sender;
                $response->headers->set('X-Content-Type-Options', 'nosniff');
                $response->headers->set('X-Frame-Options', 'DENY');
                $response->headers->set('Referrer-Policy', 'no-referrer');

                if ($response->format === Response::FORMAT_JSON
                    && $response->statusCode >= 400
                    && is_array($response->data)
                    && isset($response->data['message'])
                    && !isset($response->data['success'])
                ) {
                    $response->data = [
                        'success' => false,
                        'error' => [
                            'message' => $response->data['message'],
                            'code' => $response->data['code'] ?? $response->statusCode,
                        ],
                    ];
                }
            },
        ],
        'cache' => [
            'class' => \yii\caching\FileCache::class,
        ],
        'errorHandler' => [
            'errorAction' => null,
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => \yii\log\FileTarget::class,
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'db' => $db,
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'enableStrictParsing' => false,
            'rules' => [
                'GET api/sessions' => 'attention-monitor/session/index',
                'POST api/sessions' => 'attention-monitor/session/create',
                'GET api/sessions/<id:\d+>' => 'attention-monitor/session/view',
                'POST api/sessions/<id:\d+>/observations' => 'attention-monitor/session/observations',
                'POST api/sessions/<id:\d+>/finish' => 'attention-monitor/session/finish',
                'GET api/sessions/<id:\d+>/report' => 'attention-monitor/session/report',
                'GET api/health' => 'attention-monitor/session/health',
            ],
        ],
    ],
    'params' => $params,
];

if (YII_ENV_DEV) {
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => \yii\debug\Module::class,
        'allowedIPs' => ['127.0.0.1', '::1', '172.16.0.0/12', '192.168.0.0/16'],
    ];
}

return $config;
