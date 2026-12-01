<?php

namespace Tests;

use Faker\Factory;
use Faker\Generator;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Routing\Middleware\ThrottleRequests;

abstract class TestCase extends BaseTestCase
{
    /**
     * Process-wide Faker generators keyed by locale to avoid destructing
     * cyclic Generator instances and reseeding mt_rand() during GC.
     *
     * @var array<string, Generator>
     */
    protected static array $sharedFakers = [];

    /**
     * Ran before every test.
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Set these super globals since some packages rely on them
        $_SERVER['HTTP_USER_AGENT'] = '';
        $_SERVER['HTTP_HOST'] = '';
        $_SERVER['REQUEST_URI'] = '';

        // Force the top menu to be enabled for now since the tests are written specifically for this condition
        config(['base.top_menu_enabled' => true]);

        // Reset the WSU API key so we never make real connections to the API
        config(['base.wsu_api_key' => '']);

        // Reset the group_id config
        config(['base.profile.group_id' => null]);

        // Don't run through the exception handler so we have cleaner errors in CLI
        $this->withoutExceptionHandling();

        $this->withoutMiddleware(
            ThrottleRequests::class,
        );

        // Shared faker instance reused across tests with fresh unique() state
        $locale = config('app.faker_locale') ?? 'en_US';
        $generator = self::$sharedFakers[$locale] ??= Factory::create($locale);
        $generator->unique(true);

        $this->app->instance(Generator::class.':'.$locale, $generator);
        $this->faker = fake();
    }
}
