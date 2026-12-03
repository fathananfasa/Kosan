<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Owner\PropertyController;
use App\Http\Controllers\Owner\RoomBulkController;
use App\Http\Controllers\Owner\RoomController;
use App\Http\Controllers\ProfileCompletionController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/kos/{slug}', [CatalogController::class, 'show'])->name('catalog.show');

Route::middleware(['auth', 'verified', 'role:tenant', 'profile.complete'])->group(function () {
    Route::get('/rooms/{room}/book', [BookingController::class, 'create'])
        ->name('bookings.create');
    Route::post('/rooms/{room}/book', [BookingController::class, 'store'])
        ->middleware('throttle:booking')
        ->name('bookings.store');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])
        ->name('bookings.show');
    Route::post('/bookings/{booking}/stop', [BookingController::class, 'stop'])
        ->name('bookings.stop');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('index');
    Route::patch('/properties/{property}/toggle', [AdminController::class, 'toggleProperty'])->name('properties.toggle');
    Route::patch('/users/{user}/toggle', [AdminController::class, 'toggleUser'])->name('users.toggle');
});

Route::middleware(['auth', 'role:owner'])->prefix('owner')->name('owner.')->group(function () {
    Route::resource('properties', PropertyController::class)->except('show');

    Route::get('properties/{property}/rooms/bulk/create', [RoomBulkController::class, 'create'])
        ->name('properties.rooms.bulk-create');
    Route::get('properties/{property}/rooms/bulk/edit', [RoomBulkController::class, 'edit'])
        ->name('properties.rooms.bulk-edit');
    Route::post('properties/{property}/rooms/bulk', [RoomBulkController::class, 'store'])
        ->name('properties.rooms.bulk-store');
    Route::patch('properties/{property}/rooms/bulk', [RoomBulkController::class, 'update'])
        ->name('properties.rooms.bulk-update');

    Route::resource('properties.rooms', RoomController::class)->except('show');
    Route::delete('properties/{property}/rooms/{room}/photos/{photo}', [RoomController::class, 'destroyPhoto'])
        ->name('properties.rooms.photos.destroy');
    Route::patch('properties/{property}/publish', [PropertyController::class, 'publish'])
        ->middleware('profile.complete')
        ->name('properties.publish');
    Route::patch('properties/{property}/unpublish', [PropertyController::class, 'unpublish'])
        ->name('properties.unpublish');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile/complete', [ProfileCompletionController::class, 'show'])->name('profile.complete.show');
    Route::post('/profile/complete', [ProfileCompletionController::class, 'store'])->name('profile.complete.store');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
