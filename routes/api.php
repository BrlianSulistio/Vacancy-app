<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LamaranController;
use App\Http\Controllers\Api\VacancyController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::prefix('vacancies')->controller(VacancyController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('/{code}', 'show');
        Route::middleware('role:perusahaan')->group(function () {
            Route::post('/', 'store');
            Route::put('/{code}', 'update');
            Route::delete('/{code}', 'destroy');
            Route::post('/close/{code}', 'close');
        });
    });
    Route::prefix('lamaran')->controller(LamaranController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('/{code}', 'show');
        Route::post('/', 'store')->middleware('role:freelancer');
    });
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    Route::post('/logout', [AuthController::class, 'logout']);
});
