package handler

import (
	"encoding/json"
	"go-api/internal/model"
	"go-api/internal/service"
	"net/http"
	"strconv"
	"strings"
)

// Laravel karşılığı: app/Http/Controllers/TodoController.php
// Laravel'de Controller doğrudan DB'ye erişir (veya Service kullanır)
// Go'da Handler sadece HTTP işlerini yapar, iş mantığı Service'de

type TodoHandler struct {
	service service.TodoService // Laravel: private TodoService $todoService;
}

func NewTodoHandler(s service.TodoService) *TodoHandler {
	return &TodoHandler{service: s}
}

// Yardımcı: JSON response gönder
// Laravel bunu otomatik yapar (return $data → JSON)
func jsonResponse(w http.ResponseWriter, status int, data any) {
	w.Header().Set("Content-Type", "application/json")
	w.WriteHeader(status)
	json.NewEncoder(w).Encode(data)
}

func errorResponse(w http.ResponseWriter, status int, message string) {
	jsonResponse(w, status, map[string]string{"error": message})
}

// URL'den ID çıkar: /api/todos/3 → 3
// Laravel bunu Route Model Binding ile otomatik yapar
func extractID(path string) (uint, error) {
	parts := strings.Split(strings.TrimRight(path, "/"), "/")
	id, err := strconv.ParseUint(parts[len(parts)-1], 10, 64)
	return uint(id), err
}

// ============================================================
// Laravel: public function index()
// Route:   GET /api/todos
// ============================================================
func (h *TodoHandler) Index(w http.ResponseWriter, r *http.Request) {
	todos, err := h.service.GetAll()
	if err != nil {
		errorResponse(w, http.StatusInternalServerError, err.Error())
		return
	}
	jsonResponse(w, http.StatusOK, todos)
}

// ============================================================
// Laravel: public function store(Request $request)
// Route:   POST /api/todos
// ============================================================
func (h *TodoHandler) Store(w http.ResponseWriter, r *http.Request) {
	var req model.CreateTodoRequest

	if err := json.NewDecoder(r.Body).Decode(&req); err != nil {
		errorResponse(w, http.StatusBadRequest, "Geçersiz JSON")
		return
	}

	todo, err := h.service.Create(req)
	if err != nil {
		errorResponse(w, http.StatusUnprocessableEntity, err.Error())
		return
	}

	jsonResponse(w, http.StatusCreated, todo)
}

// ============================================================
// Laravel: public function show(Todo $todo)
// Route:   GET /api/todos/{id}
// ============================================================
func (h *TodoHandler) Show(w http.ResponseWriter, r *http.Request) {
	id, err := extractID(r.URL.Path)
	if err != nil {
		errorResponse(w, http.StatusBadRequest, "Geçersiz ID")
		return
	}

	todo, err := h.service.GetByID(id)
	if err != nil {
		errorResponse(w, http.StatusNotFound, err.Error())
		return
	}

	jsonResponse(w, http.StatusOK, todo)
}

// ============================================================
// Laravel: public function update(Request $request, Todo $todo)
// Route:   PUT /api/todos/{id}
// ============================================================
func (h *TodoHandler) Update(w http.ResponseWriter, r *http.Request) {
	id, err := extractID(r.URL.Path)
	if err != nil {
		errorResponse(w, http.StatusBadRequest, "Geçersiz ID")
		return
	}

	var req model.UpdateTodoRequest
	if err := json.NewDecoder(r.Body).Decode(&req); err != nil {
		errorResponse(w, http.StatusBadRequest, "Geçersiz JSON")
		return
	}

	todo, err := h.service.Update(id, req)
	if err != nil {
		errorResponse(w, http.StatusUnprocessableEntity, err.Error())
		return
	}

	jsonResponse(w, http.StatusOK, todo)
}

// ============================================================
// Laravel: public function destroy(Todo $todo)
// Route:   DELETE /api/todos/{id}
// ============================================================
func (h *TodoHandler) Destroy(w http.ResponseWriter, r *http.Request) {
	id, err := extractID(r.URL.Path)
	if err != nil {
		errorResponse(w, http.StatusBadRequest, "Geçersiz ID")
		return
	}

	if err := h.service.Delete(id); err != nil {
		errorResponse(w, http.StatusNotFound, err.Error())
		return
	}

	w.WriteHeader(http.StatusNoContent)
}
