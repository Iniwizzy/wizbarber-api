<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'app' => 'Wiz Barber API',
        'version' => '1.0.0',
        'status' => 'running',
    ]);
});
