<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class SampleBoxController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('SampleBox', [
            'flatPrice' => (string) config('discovery_set.flat_price', '35.00'),
        ]);
    }
}
