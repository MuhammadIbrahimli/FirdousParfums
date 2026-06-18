<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutPageController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Checkout');
    }

    public function success(): Response
    {
        $orderNumber = request()->query('order_number');

        return Inertia::render('OrderSuccess', [
            'orderNumber' => is_string($orderNumber) ? $orderNumber : '',
        ]);
    }
}
