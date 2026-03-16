package main

import (
	"fmt"
	"go-api/internal/handler"
	"go-api/internal/middleware"
	"go-api/internal/repository"
	"go-api/internal/service"
	"net/http"
)

// Laravel karşılığı: php artisan serve
// Laravel'de her şeyi framework halleder
// Go'da biz bağlıyoruz: Repository → Service → Handler → Router

func main() {
	// ============================================================
	// Dependency Injection — Laravel Service Container karşılığı
	// ============================================================
	//
	// Laravel'de AppServiceProvider'da yapılır:
	// $this->app->bind(TodoRepository::class, EloquentTodoRepository::class);
	//
	// Go'da elle yapıyoruz:
	// İleride DB'ye geçmek istersen sadece burayı değiştirirsin!
	// repo := NewSQLiteTodoRepository(db)  ← tek satır değişiklik

	repo := repository.NewMemoryTodoRepository() // Eloquent yerine memory
	todoService := service.NewTodoService(repo)   // Service katmanı
	todoHandler := handler.NewTodoHandler(todoService) // Controller

	// ============================================================
	// Routes — Laravel routes/api.php karşılığı
	// ============================================================
	//
	// Laravel: Route::apiResource('todos', TodoController::class);
	// Go'da her route'u tek tek yazıyoruz

	mux := http.NewServeMux()

	mux.HandleFunc("/api/todos", func(w http.ResponseWriter, r *http.Request) {
		switch r.Method {
		case http.MethodGet:
			todoHandler.Index(w, r)
		case http.MethodPost:
			todoHandler.Store(w, r)
		default:
			http.Error(w, `{"error":"Method not allowed"}`, http.StatusMethodNotAllowed)
		}
	})

	mux.HandleFunc("/api/todos/", func(w http.ResponseWriter, r *http.Request) {
		switch r.Method {
		case http.MethodGet:
			todoHandler.Show(w, r)
		case http.MethodPut:
			todoHandler.Update(w, r)
		case http.MethodDelete:
			todoHandler.Destroy(w, r)
		default:
			http.Error(w, `{"error":"Method not allowed"}`, http.StatusMethodNotAllowed)
		}
	})

	// ============================================================
	// Middleware Stack — Laravel app/Http/Kernel.php karşılığı
	// ============================================================
	//
	// Laravel: protected $middleware = [CorsMiddleware::class, ...];
	// Go'da middleware'leri iç içe sarıyoruz (onion pattern)

	stack := middleware.Logger(middleware.CORS(mux))

	// ============================================================
	// Server Başlat
	// ============================================================
	port := ":8080"
	fmt.Println("=== Go API (Clean Architecture) ===")
	fmt.Println("Server:     http://localhost" + port)
	fmt.Println("Endpoints:  GET|POST /api/todos")
	fmt.Println("            GET|PUT|DELETE /api/todos/{id}")
	fmt.Println("")
	fmt.Println("Laravel docs: php artisan serve → http://localhost:8000/docs")
	fmt.Println("==================================")

	http.ListenAndServe(port, stack)
}
