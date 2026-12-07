<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/focus');

Route::view('/focus', 'focus.index')
    ->middleware('auth')
    ->name('focus');
