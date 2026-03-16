package handlers

// Laravel karsiligi: app/Http/Controllers/TodoController.php
// Laravel'de her method bir Request alir ve response doner.
// Go'da http.ResponseWriter (response) ve *http.Request (request) alir.

import (
	"encoding/json"
	"go-api/models"
	"net/http"
	"strconv"
	"strings"
)

// Laravel: public function index() { return Todo::all(); }
func Index(w http.ResponseWriter, r *http.Request) {
	w.Header().Set("Content-Type", "application/json")
	json.NewEncoder(w).Encode(models.Todos)
}

// Laravel: public function store(Request $request) { ... }
func Store(w http.ResponseWriter, r *http.Request) {
	var todo models.Todo

	// Laravel'de $request->validate() ile yapilan is
	// Go'da JSON decode + manuel kontrol ile yapilir
	err := json.NewDecoder(r.Body).Decode(&todo)
	if err != nil {
		http.Error(w, `{"error":"Gecersiz JSON"}`, http.StatusBadRequest)
		return
	}

	if strings.TrimSpace(todo.Title) == "" {
		http.Error(w, `{"error":"title alani zorunlu"}`, http.StatusBadRequest)
		return
	}

	todo.ID = models.NextID
	models.NextID++
	models.Todos = append(models.Todos, todo)

	// Laravel'de response()->json($todo, 201)
	w.Header().Set("Content-Type", "application/json")
	w.WriteHeader(http.StatusCreated) // 201
	json.NewEncoder(w).Encode(todo)
}

// Laravel: public function show(Todo $todo) { return $todo; }
// Laravel'de route model binding otomatik bulur.
// Go'da ID'yi URL'den parse edip kendimiz ariyoruz.
func Show(w http.ResponseWriter, r *http.Request) {
	id := extractID(r.URL.Path)
	if id == -1 {
		http.Error(w, `{"error":"Gecersiz ID"}`, http.StatusBadRequest)
		return
	}

	for _, todo := range models.Todos {
		if todo.ID == id {
			w.Header().Set("Content-Type", "application/json")
			json.NewEncoder(w).Encode(todo)
			return
		}
	}

	// Laravel'de model bulunamazsa otomatik 404 doner
	http.Error(w, `{"error":"Todo bulunamadi"}`, http.StatusNotFound)
}

// Laravel: public function update(Request $request, Todo $todo) { ... }
func Update(w http.ResponseWriter, r *http.Request) {
	id := extractID(r.URL.Path)
	if id == -1 {
		http.Error(w, `{"error":"Gecersiz ID"}`, http.StatusBadRequest)
		return
	}

	var input models.Todo
	err := json.NewDecoder(r.Body).Decode(&input)
	if err != nil {
		http.Error(w, `{"error":"Gecersiz JSON"}`, http.StatusBadRequest)
		return
	}

	for i, todo := range models.Todos {
		if todo.ID == id {
			// Laravel'de $todo->update($validated) tek satirda yapar
			if strings.TrimSpace(input.Title) != "" {
				models.Todos[i].Title = input.Title
			}
			models.Todos[i].Completed = input.Completed

			w.Header().Set("Content-Type", "application/json")
			json.NewEncoder(w).Encode(models.Todos[i])
			return
		}
	}

	http.Error(w, `{"error":"Todo bulunamadi"}`, http.StatusNotFound)
}

// Laravel: public function destroy(Todo $todo) { $todo->delete(); }
func Destroy(w http.ResponseWriter, r *http.Request) {
	id := extractID(r.URL.Path)
	if id == -1 {
		http.Error(w, `{"error":"Gecersiz ID"}`, http.StatusBadRequest)
		return
	}

	for i, todo := range models.Todos {
		if todo.ID == id {
			// Go'da slice'dan eleman silme
			models.Todos = append(models.Todos[:i], models.Todos[i+1:]...)
			w.WriteHeader(http.StatusNoContent) // 204
			return
		}
	}

	http.Error(w, `{"error":"Todo bulunamadi"}`, http.StatusNotFound)
}

// URL'den ID cikarmak icin yardimci fonksiyon
// /api/todos/3 -> 3
func extractID(path string) int {
	parts := strings.Split(strings.TrimRight(path, "/"), "/")
	idStr := parts[len(parts)-1]
	id, err := strconv.Atoi(idStr)
	if err != nil {
		return -1
	}
	return id
}
