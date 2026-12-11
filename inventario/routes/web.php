<?php

use App\Http\Controllers\InventoryController;
use Illuminate\Support\Facades\Route;

Route::get('/', [InventoryController::class, 'index'])->name('inventory');
Route::post('/productos', [InventoryController::class, 'create'])->name('products.create');
Route::post('/productos/{product}/movimientos', [InventoryController::class, 'move'])->name('products.move');
