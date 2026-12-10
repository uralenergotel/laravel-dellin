<?php

use Illuminate\Support\Facades\Route;
use SergeevPasha\Dellin\Http\Controllers\DellinController;

Route::get('/cities', [DellinController::class, 'queryCity'])
    ->name('dellin.cities');
Route::get('/cities/{city}/streets', [DellinController::class, 'queryStreet'])
    ->name('dellin.cities.streets');
