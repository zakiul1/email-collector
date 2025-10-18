<?php

use App\Http\Controllers\JobController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;




Route::post('/jobs', [JobController::class, 'store']);    // create + queue a job
Route::get('/jobs/{job}', [JobController::class, 'show']);
Route::patch('/jobs/{job}/cancel', [JobController::class, 'cancel']);


Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');