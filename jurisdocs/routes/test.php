<?php

use Illuminate\Support\Facades\Route;

Route::get('/test-route', function () {
    return response()->json(['status' => 'OK', 'message' => 'Rota funcionando']);
});