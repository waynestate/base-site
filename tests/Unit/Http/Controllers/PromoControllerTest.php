<?php

namespace Tests\Unit\Http\Controllers;

use App\Http\Controllers\PromoController;
use Contracts\Repositories\PromoRepositoryContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Str;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

final class PromoControllerTest extends TestCase
{
    #[Test]
    public function promo_controller_index_should_redirect_to_app_url(): void
    {
        $response = app(PromoController::class)->index();

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertEquals(config('app.url'), $response->getTargetUrl());
        $this->assertEquals(302, $response->getStatusCode());
    }

    #[Test]
    public function query_string_id_should_not_override_route_id(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $request = Request::create("/view/test-promo-42?id=42' AND 1=1", 'GET');
        $request->setRouteResolver(function () use ($request) {
            return (new Route('GET', '{any?}view/{title}-{id}', []))
                ->where(['any' => '.*', 'title' => '.+', 'id' => '\d+'])
                ->bind($request);
        });

        $promoRepository = Mockery::mock(PromoRepositoryContract::class);
        $promoRepository->shouldReceive('getPromoView')
            ->once()
            ->with('42')
            ->andReturn(['promotion' => [], 'promo' => []]);

        app(PromoController::class, ['promo' => $promoRepository])->show($request);
    }

    #[Test]
    public function non_numeric_promo_id_should_404(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $request = Request::create('/view/test-promo-42', 'GET');
        $request->setRouteResolver(function () use ($request) {
            $route = (new Route('GET', '{any?}view/{title}-{id}', []))
                ->where(['any' => '.*', 'title' => '.+', 'id' => '\d+'])
                ->bind($request);
            $route->setParameter('id', "42' AND 1=1");

            return $route;
        });

        $promoRepository = Mockery::mock(PromoRepositoryContract::class);
        $promoRepository->shouldNotReceive('getPromoView');

        app(PromoController::class, ['promo' => $promoRepository])->show($request);
    }

    #[Test]
    public function promo_show_appends_slug_and_id_to_canonical_url(): void
    {
        $promo_item_id = 42;
        $title = 'Test Slug Promo';

        $promoRepository = Mockery::mock(PromoRepositoryContract::class);
        $promoRepository->shouldReceive('getPromoView')->once()->andReturn([
            'promo' => [
                'title' => $title,
                'promo_item_id' => $promo_item_id,
            ],
        ]);
        $promoRepository->shouldReceive('getBackToPromoPage')->once()->andReturn('');

        $controller = app(PromoController::class, ['promo' => $promoRepository]);

        $request = Request::create('/view/test-slug-promo-'.$promo_item_id, 'GET');
        $request->setRouteResolver(function () use ($request) {
            return (new Route('GET', '{any?}view/{title}-{id}', []))
                ->where(['any' => '.*', 'title' => '.+', 'id' => '\d+'])
                ->bind($request);
        });
        $request->data = [
            'base' => [
                'page' => [
                    'canonical' => config('app.url') . '/promos',
                ],
            ],
        ];

        $view = $controller->show($request);

        $expected = config('app.url') . '/promos/' . Str::slug($title) . '-' . $promo_item_id;
        $this->assertEquals($expected, $view->getData()['base']['page']['canonical']);
    }

    #[Test]
    public function promo_show_should_503_with_retry_after_instead_of_404_when_the_api_failed(): void
    {
        $promoRepository = Mockery::mock(PromoRepositoryContract::class);
        $promoRepository->shouldReceive('getPromoView')->once()->andReturn(['promotion' => [], 'promo' => [], 'api_failed' => true]);

        $request = Request::create('/view/test-promo-42', 'GET');
        $request->setRouteResolver(function () use ($request) {
            return (new Route('GET', '{any?}view/{title}-{id}', []))
                ->where(['any' => '.*', 'title' => '.+', 'id' => '\d+'])
                ->bind($request);
        });

        try {
            app(PromoController::class, ['promo' => $promoRepository])->show($request);

            $this->fail('Expected a 503 HttpException');
        } catch (HttpException $e) {
            $this->assertEquals(503, $e->getStatusCode());
            $this->assertEquals(['Retry-After' => 300], $e->getHeaders());
        }
    }
}
