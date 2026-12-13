<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        // Laravel uses APP_BASE_PATH as the project directory. Zento also
        // uses it as an optional URL prefix, which is not a directory.
        $path = $_ENV['APP_BASE_PATH'] ?? $_SERVER['APP_BASE_PATH'] ?? null;

        if (is_string($path) && ! is_dir($path)) {
            unset($_ENV['APP_BASE_PATH'], $_SERVER['APP_BASE_PATH']);
            putenv('APP_BASE_PATH');
        }

        return parent::createApplication();
    }
}
