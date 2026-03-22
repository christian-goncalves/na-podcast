<?php

use App\Http\Controllers\Manual\ManualYoutubeSendController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/manual/youtube', [ManualYoutubeSendController::class, 'index'])
    ->name('manual.youtube.index');

Route::post('/manual/youtube', [ManualYoutubeSendController::class, 'store'])
    ->name('manual.youtube.store');