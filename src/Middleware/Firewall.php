<?php

namespace PratikDabhi\Firewall\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PratikDabhi\Firewall\Jobs\WriteFirewallLogs;
use PratikDabhi\Firewall\Services\FirewallManager;
use PratikDabhi\Firewall\Services\LogWriter;
use PratikDabhi\Firewall\Support\SetupChecks;
use Throwable;

class Firewall
{
    public function __construct(protected FirewallManager $firewall) {}

    public function handle(Request $request, Closure $next)
    {
        SetupChecks::heartbeat();

        $decision = $this->firewall->evaluate($request);
        $ip = $request->ip();

        if ($decision['allowed']) {
            return $next($request);
        }

        $config = config('firewall.response', []);
        $status = $config['status'] ?? 403;
        $message = $config['message'] ?? 'Access denied by firewall.';
        $headers = [];

        if ($decision['action'] === 'ratelimit') {
            $status = 429;
            $headers['Retry-After'] = $decision['retry_after'] ?? 60;
        }

        if ($request->expectsJson() || ($config['type'] ?? 'auto') === 'json') {
            return new JsonResponse([
                'message' => $message,
                'ip' => $ip,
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

        $this->firewall->clearLogQueue();

        if (config('firewall.logging.queue.enabled', false)) {
            try {
                $job = new WriteFirewallLogs($queue);

                if ($connection = config('firewall.logging.queue.connection')) {
                    $job->onConnection($connection);
                }
                if ($name = config('firewall.logging.queue.name')) {
                    $job->onQueue($name);
                }

                dispatch($job);

                return;
            } catch (Throwable $e) {
                report($e);
            }
        }

        app(LogWriter::class)->write($queue);
    }
}
