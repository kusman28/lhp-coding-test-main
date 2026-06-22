<?php

use App\Http\Controllers\EventController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/events')->name('home');

Route::get('events', [EventController::class, 'index'])->name('events.index');
Route::get('events/data', [EventController::class, 'data'])->name('events.data');
Route::get('events/visual-data', [EventController::class, 'visualData'])->name('events.visual-data');
Route::get('events/{event}', [EventController::class, 'show'])->name('events.show');
Route::get('events/{event}/register', [EventController::class, 'showRegister'])->name('events.register');
Route::post('events/{event}/attendees', [EventController::class, 'storeAttendee'])->name('events.attendees.store');

Route::get('events-grid', [EventController::class, 'visualOne'])->name('events.visual1');
Route::get('events-timeline', [EventController::class, 'visualTwo'])->name('events.visual2');

Route::inertia('dashboard', 'Dashboard')->name('dashboard');

require __DIR__.'/settings.php';
