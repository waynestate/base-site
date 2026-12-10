<?php

use App\Http\Controllers\CmsWebhookController;
use App\Http\Controllers\PromoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\WildCardController;

// Signed CMS/News/Profile/Event webhook endpoint (bypasses CMS page Data middleware)
Route::post('_cms/sync', CmsWebhookController::class)
    ->withoutMiddleware([\App\Http\Middleware\Data::class, \App\Http\Middleware\Formy::class]);

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Individual promo view route
Route::get('{any?}view/{title}-{id}', [PromoController::class, 'show'])
    ->where(['any' => '.*', 'title' => '.+', 'id' => '\d+']);

// Profile view
Route::get('{any?}profile/{accessid?}', [ProfileController::class, 'show'])
    ->where(['any' => '.*', 'accessid' => '[a-zA-Z]{2}\d{4}']);

// News listing by topic
Route::get('{any?}'.config('base.news_listing_route').'/'.config('base.news_topic_route').'/{slug}', [config('base.news_controller'), 'index'])
    ->where(['any' => '.*', 'slug' => '.+']);

// News view
Route::get('{any?}'.config('base.news_view_route').'/{slug}-{id}', [config('base.news_controller'), 'show'])
    ->where(['any' => '.*', 'slug' => '.+', 'id' => '\d+']);

// The wild card route is a catch all route that tries to resolve the requests path to a json file
Route::match(['get', 'post'], '{path}', [WildCardController::class, 'index'])
    ->where('path', '^[a-zA-Z0-9\/\-_]*$');
