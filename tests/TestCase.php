<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Indicates whether the default seeder should run before each test.
     * RootFolderSeeder is required: the gallery's root folder must always exist.
     */
    protected bool $seed = true;
}
