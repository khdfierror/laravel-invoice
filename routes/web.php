<?php

use App\Livewire\Home;
use App\Livewire\Invoice;
use Illuminate\Support\Facades\Route;

Route::get('/', Home::class)->name('home');
Route::get('/invoice/{invoice}', Invoice::class)->name('invoice');
