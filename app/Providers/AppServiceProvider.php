<?php

namespace App\Providers;

use App;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use App\Services\ApiCallCounter;
use App\Support\FakerFactory;
use App\Support\TrackedConnector;
use App\Support\TrackedNews;
use Faker\Factory;
use Faker\Generator;
use URL;
use Waynestate\Api\Connector;
use Waynestate\Api\News;

class AppServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/home';

    protected string $prefix = 'App';

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Tell @vite() to look for the manifest in public/_resources/
        Vite::useBuildDirectory('_resources');

        // Root-relative asset URLs, so they never depend on the request's scheme or host
        Vite::createAssetPathsUsing(fn (string $path): string => '/'.$path);

        // Allow http when on www-dev
        if (App::environment('dev')) {
            URL::forceScheme('http');
        }

        Blade::directive('image', function ($expression) {
            // Since all paramters are concated into a string we need to parse them out into an array
            $params = explode(',', $expression);

            // We have three parameters that are optional so we need to set them as blank strings if they weren't passed in
            for ($i = 0; $i <= 2; $i++) {
                if (empty($params[$i])) {
                    $params[$i] = "''";
                }
            }

            return "<?php echo view('partials.image-lazy', ['src' => $params[0], 'alt' => $params[1], 'class' => $params[2]])->render(); ?>";
        });

        Blade::directive('svg', function ($expression) {
            // Since all paramters are concated into a string we need to parse them out into an array
            $params = explode(',', $expression);

            // Default the label to the title
            if (empty($params[2])) {
                $params[2] = $params[0];
            }

            // We have three parameters that are optional so we need to set them as blank strings if they weren't passed in
            for ($i = 0; $i <= 2; $i++) {
                if (empty($params[$i])) {
                    $params[$i] = "''";
                }
            }

            return "<?php if(view()->exists('svg.'.strtolower(trim(".$params[0].")))) { echo view('svg.'.strtolower(trim(".$params[0].")), ['name' => strtolower(trim($params[0])), 'class' => $params[1], 'label' => strtolower(trim($params[2]))])->render(); } ?>";
        });
    }

    /**
     * Register any application services.
     */
    public function register(): void
    {
        if (using_styleguide()) {
            $this->prefix = 'Styleguide';
        }

        // Faker
        $this->app->singleton(Factory::class, FakerFactory::class);
        $this->app->singleton(Generator::class, function () {
            return fake();
        });

        // API call counter (powers X-Base-Api-Calls verification header)
        $this->app->singleton(ApiCallCounter::class);

        // WSU API
        $this->app->bind(Connector::class, function ($app) {
            return new TrackedConnector(
                config('base.wsu_api_key'),
                $app->make(ApiCallCounter::class)
            );
        });

        // News API
        $this->app->bind(News::class, function ($app) {
            return new TrackedNews($app->make(ApiCallCounter::class));
        });

        // Bind all repositories following the filename convention
        collect(Storage::disk('base')->allFiles('contracts'))
            ->reject(function ($filename) {
                return in_array(basename($filename), ['RequestDataRepositoryContract.php']);
            })
            ->each(function ($filename) {
                $contract = 'Contracts\Repositories\\'.basename($filename, '.php');
                $repoClass = basename(str_replace('Contract', '', $filename), '.php');

                $this->app->bind($contract, function ($app) use ($repoClass) {
                    $prefix = using_local_content() ? 'App' : $this->getPrefix();

                    return $app->make($prefix.'\Repositories\\'.$repoClass);
                });
            });
    }

    /**
     * Get the prefix.
     */
    public function getPrefix(): string
    {
        return $this->prefix;
    }
}
