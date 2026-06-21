<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\Catalog\ProductController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\Frontend\CheckoutPageController;
use App\Http\Controllers\Frontend\QuizPageController;
use App\Http\Controllers\Frontend\SampleBoxController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Product\ProductShowController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/quiz', QuizPageController::class)->name('quiz');
Route::get('/discovery-set', SampleBoxController::class)->name('discovery-set');
Route::get('/about', AboutController::class)->name('about');
Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
Route::get('/articles', [ArticleController::class, 'index'])->name('articles.index');
Route::get('/articles/{article}', [ArticleController::class, 'show'])->name('articles.show');
Route::get('/checkout', [CheckoutPageController::class, 'index'])->name('checkout');
Route::get('/checkout/success', [CheckoutPageController::class, 'success'])->name('checkout.success');
Route::get('/catalog', [ProductController::class, 'index'])->name('catalog.index');
Route::get('/catalog/{product:slug}', ProductShowController::class)->name('products.show');
