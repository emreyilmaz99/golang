<?php

namespace App\Http\Controllers;

use App\Models\Todo;
use Illuminate\Http\Request;

/**
 * @group Todo Yönetimi
 *
 * Todo CRUD işlemleri. Bu API'nin Go karşılığı go-api/ klasöründe.
 */
class TodoController extends Controller
{
    /**
     * Tüm todoları listele
     *
     * @response 200 [{"id": 1, "title": "Go öğren", "completed": false}]
     */
    public function index()
    {
        return Todo::all();
    }

    /**
     * Yeni todo oluştur
     *
     * @bodyParam title string required Todo başlığı. Example: Go öğren
     * @bodyParam completed boolean Tamamlandı mı? Example: false
     *
     * @response 201 {"id": 1, "title": "Go öğren", "completed": false}
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'completed' => 'boolean',
        ]);

        $todo = Todo::create($validated);

        return response()->json($todo, 201);
    }

    /**
     * Tek todo getir
     *
     * @urlParam todo integer required Todo ID. Example: 1
     *
     * @response 200 {"id": 1, "title": "Go öğren", "completed": false}
     */
    public function show(Todo $todo)
    {
        return $todo;
    }

    /**
     * Todo güncelle
     *
     * @urlParam todo integer required Todo ID. Example: 1
     * @bodyParam title string Todo başlığı. Example: Go öğrendim
     * @bodyParam completed boolean Tamamlandı mı? Example: true
     *
     * @response 200 {"id": 1, "title": "Go öğrendim", "completed": true}
     */
    public function update(Request $request, Todo $todo)
    {
        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'completed' => 'sometimes|boolean',
        ]);

        $todo->update($validated);

        return $todo;
    }

    /**
     * Todo sil
     *
     * @urlParam todo integer required Todo ID. Example: 1
     *
     * @response 204
     */
    public function destroy(Todo $todo)
    {
        $todo->delete();

        return response()->json(null, 204);
    }
}
