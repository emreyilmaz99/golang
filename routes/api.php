<?php

use App\Http\Controllers\TodoController;
use App\Services\GoApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// ============================================================
// Laravel kendi Todo API'si (SQLite/MySQL)
// ============================================================
Route::apiResource('todos', TodoController::class);

// ============================================================
// Go API proxy route'ları
// Laravel → Go servisine istek atar
// Gerçek dünyada: ağır işleri Go'ya delege etmek için kullanılır
// ============================================================
Route::prefix('go')->group(function () {

    Route::get('/todos', function (GoApiService $service) {
        return response()->json($service->getAllTodos());
    });

    Route::post('/todos', function (Request $request, GoApiService $service) {
        return response()->json(
            $service->createTodo($request->title, $request->boolean('completed')),
            201
        );
    });

    Route::get('/todos/{id}', function (int $id, GoApiService $service) {
        return response()->json($service->getTodo($id));
    });

    Route::put('/todos/{id}', function (Request $request, int $id, GoApiService $service) {
        return response()->json($service->updateTodo($id, $request->all()));
    });

    Route::delete('/todos/{id}', function (int $id, GoApiService $service) {
        $service->deleteTodo($id);
        return response()->json(null, 204);
    });
});
