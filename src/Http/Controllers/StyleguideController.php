<?php

namespace PratikDabhi\Firewall\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\View\View;

/**
 * A page that shows every dashboard component, for working on the design.
 * It only exists in the local environment.
 */
class StyleguideController extends Controller
{
    public function __invoke(): View
    {
        abort_unless(app()->environment('local'), 404);

        return view('firewall::app.styleguide');
    }
}
