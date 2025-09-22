<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CustomerController;

Route::get('/api/customers', [CustomerController::class, 'getCustomers']);

use App\Http\Controllers\OrderController;

Route::get('/api/orders', [OrderController::class, 'getOrders']);