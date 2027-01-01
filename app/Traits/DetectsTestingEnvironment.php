<?php

namespace App\Traits;

use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase as PhpUnitTestCase;

trait DetectsTestingEnvironment
{
    /**
     * Determine whether execution is running inside automated tests or the testing environment.
     */
    protected static function isTestingEnvironment(): bool
    {
        if (defined('PHPUNIT_COMPOSER_INSTALL')
            || defined('__PHPUNIT_PHAR__')
            || class_exists(PhpUnitTestCase::class, false)) {
            return true;
        }

        if (getenv('APP_ENV') === 'testing'
            || ($_ENV['APP_ENV'] ?? null) === 'testing'
            || ($_SERVER['APP_ENV'] ?? null) === 'testing') {
            return true;
        }

        $container = class_exists(Container::class) ? Container::getInstance() : null;
        if ($container !== null && method_exists($container, 'environment') && method_exists($container, 'runningUnitTests')) {
            return $container->runningUnitTests() || $container->environment('testing');
        }

        return false;
    }
}
