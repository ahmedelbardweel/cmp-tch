<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** The only place with an easy password for the starter accounts: a real site never gets one. */
    public function createApplication()
    {
        $app = parent::createApplication();
        $app['config']->set('services.seed.admin_password', 'password');

        return $app;
    }
}
