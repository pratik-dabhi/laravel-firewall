<?php

namespace PratikDabhi\Firewall\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use PratikDabhi\Firewall\Support\Dashboard;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves the two dashboard asset files. Only names on the allow-list exist,
 * so a request can never reach any other file.
 */
class AssetController extends Controller
{
    public function __invoke(Request $request, string $file): Response
    {
        abort_unless(array_key_exists($file, Dashboard::ASSETS), 404);

        $path = Dashboard::assetPath($file);
        abort_unless(is_file($path), 404);

        $response = response(file_get_contents($path), 200, [
            'Content-Type' => Dashboard::ASSETS[$file],
            'X-Content-Type-Options' => 'nosniff',
        ]);

        $response->setEtag(md5_file($path));
        // Private: the route sits behind the dashboard gate.
        $response->setPrivate();
        $response->setMaxAge(31536000);

        $response->isNotModified($request);

        return $response;
    }
}
