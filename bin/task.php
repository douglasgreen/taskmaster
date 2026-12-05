#!/usr/bin/env php
<?php

declare(strict_types=1);

use DouglasGreen\TaskMaster\Command\AddCommand;
use DouglasGreen\TaskMaster\Command\ProcessCommand;
use DouglasGreen\TaskMaster\Command\SearchCommand;
use Symfony\Component\Console\Application;

require __DIR__ . '/../vendor/autoload.php';

$pdoFactory = static function (): PDO {
    ['pdo' => $pdo] = require __DIR__ . '/../bootstrap.php';

    return $pdo;
};

$application = new Application('Task Manager');
$application->addCommand(new ProcessCommand($pdoFactory));
$application->addCommand(new AddCommand($pdoFactory));
$application->addCommand(new SearchCommand($pdoFactory));
$application->run();
