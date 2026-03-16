<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Laravel'den Go API'sine istek atan Service
 *
 * Gerçek dünyada Laravel bazı servisleri Go'ya delege eder:
 * - Yoğun hesaplama (raporlama, veri işleme)
 * - Yüksek trafikli endpoint'ler
 * - WebSocket, real-time işlemler
 *
 * Bu service Go API ile iletişimi soyutlar (Repository Pattern gibi)
 */
class GoApiService
{
    private string $baseUrl;

    public function __construct()
    {
        // .env'den: GO_API_URL=http://localhost:8080
        $this->baseUrl = config('services.go_api.url', 'http://localhost:8080');
    }

    /**
     * Go API'den tüm todoları getir
     * Go karşılığı: GET /api/todos → handler.Index()
     */
    public function getAllTodos(): array
    {
        $response = Http::get("{$this->baseUrl}/api/todos");
        return $response->json();
    }

    /**
     * Go API'de yeni todo oluştur
     * Go karşılığı: POST /api/todos → handler.Store()
     */
    public function createTodo(string $title, bool $completed = false): array
    {
        $response = Http::post("{$this->baseUrl}/api/todos", [
            'title' => $title,
            'completed' => $completed,
        ]);

        return $response->json();
    }

    /**
     * Go API'den tek todo getir
     * Go karşılığı: GET /api/todos/{id} → handler.Show()
     */
    public function getTodo(int $id): array
    {
        $response = Http::get("{$this->baseUrl}/api/todos/{$id}");
        return $response->json();
    }

    /**
     * Go API'de todo güncelle
     * Go karşılığı: PUT /api/todos/{id} → handler.Update()
     */
    public function updateTodo(int $id, array $data): array
    {
        $response = Http::put("{$this->baseUrl}/api/todos/{$id}", $data);
        return $response->json();
    }

    /**
     * Go API'de todo sil
     * Go karşılığı: DELETE /api/todos/{id} → handler.Destroy()
     */
    public function deleteTodo(int $id): bool
    {
        $response = Http::delete("{$this->baseUrl}/api/todos/{$id}");
        return $response->status() === 204;
    }
}
