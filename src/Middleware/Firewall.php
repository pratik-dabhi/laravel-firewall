<?php

namespace PratikDabhi\Firewall\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PratikDabhi\Firewall\Services\FirewallManager;

class Firewall
{
    public function __construct(protected FirewallManager $firewall) {}

    public function handle(Request $request, Closure $next)
    {
        $decision = $this->firewall->evaluate($request);
        $ip       = $request->ip();

        if ($decision['allowed']) {
            return $next($request);
        }

        $config  = config('firewall.response', []);
        $status  = $config['status'] ?? 403;
        $message = $config['message'] ?? 'Access denied by firewall.';
        $headers = [];

        if ($decision['action'] === 'ratelimit') {
            $status = 429;
            $headers['Retry-After'] = $decision['retry_after'] ?? 60;
        }

        if ($request->expectsJson() || ($config['type'] ?? 'auto') === 'json') {
            return new JsonResponse([
                'message' => $message,
                'ip'      => $ip,
            ], $status, $headers);
        }

        abort($status, $message, $headers);
    }

    public function terminate(Request $request, $response)
    {
        $queue = $this->firewall->getLogQueue();

        if (empty($queue)) {
            return;
        }

        $modelClass = config('firewall.logging.model');

        if ($modelClass && class_exists($modelClass)) {
            $modelClass::insert($queue);
        } else {
            $table = config('firewall.logging.table', 'firewall_logs');
            \Illuminate\Support\Facades\DB::table($table)->insert($queue);
        }

        $this->firewall->clearLogQueue();
    }
}
