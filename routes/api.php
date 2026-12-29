<?php

use App\Http\Controllers\StockDeskController;
use Illuminate\Support\Facades\Route;

Route::get('/snapshot', [StockDeskController::class, 'snapshot']);
Route::post('/orders', [StockDeskController::class, 'createOrder'])->middleware('throttle:30,1');
