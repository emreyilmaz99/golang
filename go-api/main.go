package main

// Laravel karsiligi: routes/api.php + php artisan serve
// Laravel'de routing ve server ayri dosyalardadir.
// Go'da her seyi kendimiz baglariz.

import (
	"fmt"
	"go-api/handlers"
	"go-api/models"
	"net/http"
)

func main() {
	// Bos slice ile baslat (Laravel'de migration + DB gerekir, Go'da simdilik memory)
	models.Todos = []models.Todo{}

	// Laravel: Route::apiResource('todos', TodoController::class);
	// Go'da her route'u tek tek tanimliyoruz.
	http.HandleFunc("/api/todos", func(w http.ResponseWriter, r *http.Request) {
		switch r.Method {
		case "GET":
			handlers.Index(w, r) // Laravel: TodoController@index
		case "POST":
			handlers.Store(w, r) // Laravel: TodoController@store
		default:
			http.Error(w, `{"error":"Method not allowed"}`, http.StatusMethodNotAllowed)
		}
	})

	http.HandleFunc("/api/todos/", func(w http.ResponseWriter, r *http.Request) {
		switch r.Method {
		case "GET":
			handlers.Show(w, r) // Laravel: TodoController@show
		case "PUT":
			handlers.Update(w, r) // Laravel: TodoController@update
		case "DELETE":
			handlers.Destroy(w, r) // Laravel: TodoController@destroy
		default:
			http.Error(w, `{"error":"Method not allowed"}`, http.StatusMethodNotAllowed)
		}
	})

	// Laravel: php artisan serve (varsayilan 8000 portu)
	// Go'da kendi HTTP server'imizi baslatiyoruz
	port := ":8080"
	fmt.Println("Go API sunucusu baslatildi: http://localhost" + port)
	fmt.Println("Laravel karsiligi: php artisan serve")
	http.ListenAndServe(port, nil)
}
