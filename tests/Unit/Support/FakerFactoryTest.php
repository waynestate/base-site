<?php

namespace Tests\Unit\Support;

use App\Support\FakerFactory;
use Faker\Factory;
use Faker\Generator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use WeakReference;

final class FakerFactoryTest extends TestCase
{
    #[Test]
    public function container_resolves_faker_factory_to_custom_factory(): void
    {
        $factory = app(Factory::class);

        $this->assertInstanceOf(FakerFactory::class, $factory);
    }

    #[Test]
    public function factory_create_returns_container_singleton_generator(): void
    {
        $factory = app(Factory::class);
        $generator = $factory->create();

        $this->assertInstanceOf(Generator::class, $generator);
        $this->assertSame(fake(), $generator);
    }

    #[Test]
    public function subsequent_calls_return_the_same_generator_instance(): void
    {
        $factory = app(Factory::class);

        $generator1 = $factory->create();
        $generator2 = $factory->create();

        $this->assertSame($generator1, $generator2);
    }

    #[Test]
    public function reuses_faker_generator_across_test_lifecycles_without_gc_reseeding_rng(): void
    {
        $previousGenerator = WeakReference::create(fake());

        $this->tearDown();
        $this->setUp();

        fake()->seed(1234);
        gc_collect_cycles();
        $afterGc = fake()->sentence();

        fake()->seed(1234);
        $expected = fake()->sentence();

        $this->assertSame($expected, $afterGc);
        $this->assertSame($previousGenerator->get(), fake());
    }

    #[Test]
    public function resets_unique_generator_state_across_test_lifecycles(): void
    {
        $this->assertSame(1, $this->faker->unique()->numberBetween(1, 1));

        $this->tearDown();
        $this->setUp();

        $this->assertSame(1, $this->faker->unique()->numberBetween(1, 1));
    }
}
