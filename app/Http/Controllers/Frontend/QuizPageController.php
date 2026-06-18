<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class QuizPageController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Quiz');
    }
}
