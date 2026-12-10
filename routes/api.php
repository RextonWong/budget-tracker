<?php

use App\Http\Controllers\ShortcutTransactionController;
use Illuminate\Support\Facades\Route;

Route::post('/shortcuts/transactions', ShortcutTransactionController::class)
    ->middleware('throttle:60,1');
