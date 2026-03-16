package repository

import (
	"errors"
	"go-api/internal/model"
	"sync"
	"time"
)

// Laravel karşılığı: Eloquent MySQL driver
// Laravel'de driver değiştirmek = config/database.php'de 'mysql' -> 'pgsql'
// Go'da Repository interface'ini farklı struct'lar implement eder
//
// Bu dosya: In-Memory implementasyonu (test/geliştirme için)
// İleride: SQLite, PostgreSQL implementasyonu yazılabilir
// Interface sayesinde hiçbir şeyi değiştirmene gerek kalmaz!

type MemoryTodoRepository struct {
	todos  []model.Todo
	nextID uint
	mu     sync.RWMutex // concurrent erişim için (Laravel'de gerek yok çünkü PHP tek thread)
}

func NewMemoryTodoRepository() *MemoryTodoRepository {
	return &MemoryTodoRepository{
		todos:  []model.Todo{},
		nextID: 1,
	}
}

// Laravel: Todo::all()
func (r *MemoryTodoRepository) FindAll() ([]model.Todo, error) {
	r.mu.RLock()
	defer r.mu.RUnlock()
	return r.todos, nil
}

// Laravel: Todo::findOrFail($id)
func (r *MemoryTodoRepository) FindByID(id uint) (*model.Todo, error) {
	r.mu.RLock()
	defer r.mu.RUnlock()

	for _, todo := range r.todos {
		if todo.ID == id {
			return &todo, nil
		}
	}
	return nil, errors.New("todo bulunamadı")
}

// Laravel: Todo::create($data)
func (r *MemoryTodoRepository) Create(todo *model.Todo) error {
	r.mu.Lock()
	defer r.mu.Unlock()

	todo.ID = r.nextID
	todo.CreatedAt = time.Now()
	todo.UpdatedAt = time.Now()
	r.nextID++
	r.todos = append(r.todos, *todo)
	return nil
}

// Laravel: $todo->update($data)
func (r *MemoryTodoRepository) Update(todo *model.Todo) error {
	r.mu.Lock()
	defer r.mu.Unlock()

	for i, t := range r.todos {
		if t.ID == todo.ID {
			todo.UpdatedAt = time.Now()
			r.todos[i] = *todo
			return nil
		}
	}
	return errors.New("todo bulunamadı")
}

// Laravel: $todo->delete()
func (r *MemoryTodoRepository) Delete(id uint) error {
	r.mu.Lock()
	defer r.mu.Unlock()

	for i, t := range r.todos {
		if t.ID == id {
			r.todos = append(r.todos[:i], r.todos[i+1:]...)
			return nil
		}
	}
	return errors.New("todo bulunamadı")
}
