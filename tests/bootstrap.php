<?php

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

if (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
}

$_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'test';
$_SERVER['APP_DEBUG'] = $_ENV['APP_DEBUG'] = '0';
$_SERVER['DATABASE_URL'] = $_ENV['DATABASE_URL'] =
    'postgresql://task_manager:task_manager_password@db:5432/task_manager_test?serverVersion=17&charset=utf8';

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}
