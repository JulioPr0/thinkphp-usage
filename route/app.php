<?php
declare(strict_types=1);

use app\middleware\Authenticate;
use think\facade\Route;

Route::get('/', static fn () => redirect('/blog'));
Route::get('blog', 'Blog/index');
Route::get('read/:slug', 'Blog/read')->pattern(['slug' => '[a-z0-9]+(?:-[a-z0-9]+)*']);
Route::get('login', 'Auth/form');
Route::post('login', 'Auth/login');

Route::group('', function (): void {
    Route::get('dashboard', 'Index/index');
    Route::post('logout', 'Auth/logout');
    Route::get('account', 'Auth/account');
    Route::post('account/password', 'Auth/password');
    Route::get('articles', 'Article/index');
    Route::get('articles/create', 'Article/create');
    Route::get('articles/export', 'Article/export');
    Route::post('articles/bulk', 'Article/bulk');
    Route::post('articles', 'Article/save');
    Route::get('articles/:id/edit', 'Article/edit')->pattern(['id' => '[1-9][0-9]{0,9}']);
    Route::get('articles/:id', 'Article/read')->pattern(['id' => '[1-9][0-9]{0,9}']);
    Route::post('articles/:id/update', 'Article/update')->pattern(['id' => '[1-9][0-9]{0,9}']);
    Route::post('articles/:id/trash', 'Article/trash')->pattern(['id' => '[1-9][0-9]{0,9}']);
    Route::post('articles/:id/restore', 'Article/restore')->pattern(['id' => '[1-9][0-9]{0,9}']);
    Route::post('articles/:id/duplicate', 'Article/duplicate')->pattern(['id' => '[1-9][0-9]{0,9}']);
    Route::get('categories', 'Category/index');
    Route::post('categories', 'Category/save');
    Route::post('categories/:id/update', 'Category/update')->pattern(['id' => '[1-9][0-9]{0,9}']);
    Route::post('categories/:id/delete', 'Category/delete')->pattern(['id' => '[1-9][0-9]{0,9}']);
})->middleware(Authenticate::class);
