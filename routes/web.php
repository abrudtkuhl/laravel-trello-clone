<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/boards')->name('home');

Route::redirect('/dashboard', '/boards')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::livewire('/boards', 'pages::boards.index')
    ->middleware(['auth', 'verified'])
    ->name('boards.index');

Route::livewire('/boards/{board}', 'pages::boards.show')
    ->middleware(['auth', 'verified'])
    ->name('boards.show');

require __DIR__.'/settings.php';
