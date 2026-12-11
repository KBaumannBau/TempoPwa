<?php

declare(strict_types=1);

// Console application for PHPStan (phpstan-symfony: command arguments and options).
use App\Kernel;
use Symfony\Bundle\FrameworkBundle\Console\Application;

require __DIR__.'/../vendor/autoload.php';
(new Symfony\Component\Dotenv\Dotenv())->bootEnv(__DIR__.'/../.env');

return new Application(new Kernel('dev', true));
