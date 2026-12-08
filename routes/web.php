<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return ['status' => 'FIECfy API online'];
});