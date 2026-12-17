<?php

namespace PratikDabhi\Firewall;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use PratikDabhi\Firewall\Console\BlockCommand;
use PratikDabhi\Firewall\Console\GeoIPStatusCommand;
use PratikDabhi\Firewall\Console\ListCommand;
use PratikDabhi\Firewall\Console\PruneCommand;
use PratikDabhi\Firewall\Console\StatusCommand;
use PratikDabhi\Firewall\Console\UnblockCommand;
use PratikDabhi\Firewall\Middleware\Firewall as FirewallMiddleware;
use PratikDabhi\Firewall\Services\FirewallManager;
use PratikDabhi\Firewall\Services\GeoIPManager;
use PratikDabhi\Firewall\Services\GeoIPServiceInterface;

class FirewallServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/firewall.php', 'firewall');

        $this->app->singleton(GeoIPServiceInterface::class, GeoIPManager::class);

        $this->app->singleton(FirewallManager::class, function ($app) {
            $config = $app['config']->get('firewall', []);

            $ruleClasses = $config['rules'] ?? [];
            $rules = [];

            foreach ($ruleClasses as $ruleClass) {
                if (class_exists($ruleClass)) {
                    $rules[] = $app->make($ruleClass);
                }
            }

            return new FirewallManager($config, $rules);
        });

        $this->app->alias(FirewallManager::class, 'firewall');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/firewall.php' => config_path('firewall.php'),
        ], 'firewall-config');

        $this->publishes([
            __DIR__.'/../database/migrations/' => database_path('migrations'),
        ], 'firewall-migrations');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/firewall'),
        ], 'firewall-views');

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->app->make('router')->aliasMiddleware('firewall', FirewallMiddleware::class);

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'firewall');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'firewall');
        Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', 'firewall');

        $this->publishes([
            __DIR__.'/../resources/dist' => public_path('vendor/firewall'),
        ], 'firewall-assets');

        $this->publishes([
            __DIR__.'/../resources/lang' => $this->app->langPath('vendor/firewall'),
        ], 'firewall-lang');

        if (config('firewall.dashboard.enabled', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                BlockCommand::class,
                UnblockCommand::class,
                ListCommand::class,
                StatusCommand::class,
                PruneCommand::class,
                GeoIPStatusCommand::class,
            ]);
        }
    }
}
