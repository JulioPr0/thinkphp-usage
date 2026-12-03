<?php
declare(strict_types=1);

use app\controller\{Auth, Catalog, Index, Pos, Product, Report, Sales, Setting, Stock, User};
use app\middleware\{AdminOnly, Authenticate};
use think\facade\Route;

Route::get('/', static fn () => redirect('/dashboard'));
Route::get('login', Auth::class . '@form');
Route::post('login', Auth::class . '@login');

Route::group('', function (): void {
    Route::get('dashboard', Index::class . '@index');
    Route::post('logout', Auth::class . '@logout');
    Route::get('account', Auth::class . '@account');
    Route::post('account/password', Auth::class . '@password');

    Route::get('pos', Pos::class . '@index');
    Route::post('pos/checkout', Pos::class . '@checkout');
    Route::get('pos/receipt/:id', Pos::class . '@receipt')->pattern(['id' => '[1-9][0-9]{0,9}']);
    Route::get('sales', Sales::class . '@index');
    Route::get('sales/:id', Sales::class . '@show')->pattern(['id' => '[1-9][0-9]{0,9}']);
    Route::get('catalog/customers', Catalog::class . '@index')->defaults(['type' => 'customers']);
    Route::post('catalog/customers', Catalog::class . '@save')->defaults(['type' => 'customers']);
    Route::post('catalog/customers/:id/update', Catalog::class . '@save')->pattern(['id' => '[1-9][0-9]{0,9}'])->defaults(['type' => 'customers']);
    Route::post('catalog/customers/:id/toggle', Catalog::class . '@toggle')->pattern(['id' => '[1-9][0-9]{0,9}'])->defaults(['type' => 'customers']);

    Route::group('', function (): void {
        Route::get('products', Product::class . '@index');
        Route::get('products/create', Product::class . '@create');
        Route::get('products/export', Product::class . '@export');
        Route::post('products', Product::class . '@save');
        Route::get('products/:id/edit', Product::class . '@edit')->pattern(['id' => '[1-9][0-9]{0,9}']);
        Route::post('products/:id/update', Product::class . '@save')->pattern(['id' => '[1-9][0-9]{0,9}']);
        Route::post('products/:id/toggle', Product::class . '@toggle')->pattern(['id' => '[1-9][0-9]{0,9}']);
        Route::get('stock', Stock::class . '@index');
        Route::post('stock/adjust', Stock::class . '@adjust');
        Route::get('reports', Report::class . '@index');
        Route::get('reports/export', Report::class . '@export');
        Route::get('users', User::class . '@index');
        Route::post('users', User::class . '@save');
        Route::get('users/:id/edit', User::class . '@edit')->pattern(['id' => '[1-9][0-9]{0,9}']);
        Route::post('users/:id/update', User::class . '@save')->pattern(['id' => '[1-9][0-9]{0,9}']);
        Route::get('settings', Setting::class . '@index');
        Route::post('settings', Setting::class . '@save');
        Route::post('sales/:id/return', Sales::class . '@return')->pattern(['id' => '[1-9][0-9]{0,9}']);
        Route::get('catalog/:type', Catalog::class . '@index')->pattern(['type' => 'categories|suppliers']);
        Route::post('catalog/:type', Catalog::class . '@save')->pattern(['type' => 'categories|suppliers']);
        Route::post('catalog/:type/:id/update', Catalog::class . '@save')->pattern(['type' => 'categories|suppliers', 'id' => '[1-9][0-9]{0,9}']);
        Route::post('catalog/:type/:id/toggle', Catalog::class . '@toggle')->pattern(['type' => 'categories|suppliers', 'id' => '[1-9][0-9]{0,9}']);
    })->middleware(AdminOnly::class);
})->middleware(Authenticate::class);
