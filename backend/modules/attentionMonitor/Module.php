<?php

declare(strict_types=1);

namespace app\modules\attentionMonitor;

use yii\base\Module as BaseModule;

class Module extends BaseModule
{
    public $controllerNamespace = 'app\modules\attentionMonitor\controllers';

    public function init(): void
    {
        parent::init();
        $this->setViewPath('@app/modules/attentionMonitor/views');
    }
}
