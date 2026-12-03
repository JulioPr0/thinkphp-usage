<?php
declare(strict_types=1);

use think\App;

require __DIR__ . '/vendor/autoload.php';

$app = new App(__DIR__ . DIRECTORY_SEPARATOR);
return $app->setEnvName((string) $app->env->get('ENV_NAME', ''));
