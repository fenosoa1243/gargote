<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/vendor/autoload.php';
require BASE_PATH . '/config/bootstrap.php';
require BASE_PATH . '/routes/web.php';

Flight::start();