package service

import (
	"errors"
	"go-api/internal/model"
	"go-api/internal/repository"
	"strings"
)

// Laravel karşılığı: app/Services/TodoService.php
// Laravel'de service katmanı opsiyonel ama best practice
// Controller -> Service -> Repository -> DB
//
// Laravel'deki Service örneği:
// class TodoService {
//     public function __construct(private TodoRepository $repo) {}
//     public function createTodo(array $data): Todo { ... }
// }
//
// Go'da Interface kullanarak Dependency Injection yapıyoruz
// Laravel'deki Service Container gibi ama manuel

type TodoService interface {
	GetAll() ([]model.Todo, error)
	GetByID(id uint) (*model.Todo, error)
	Create(req model.CreateTodoRequest) (*model.Todo, error)
	Update(id uint, req model.UpdateTodoRequest) (*model.Todo, error)
	Delete(id uint) error
}

// Service implementasyonu
type todoService struct {
	repo repository.TodoRepository // Laravel: private TodoRepository $repo;
}

// Laravel'deki constructor injection:
// public function __construct(TodoRepository $repo)
// Laravel Service Container otomatik inject eder
// Go'da biz elle geçiriyoruz
func NewTodoService(repo repository.TodoRepository) TodoService {
	return &todoService{repo: repo}
}

func (s *todoService) GetAll() ([]model.Todo, error) {
	return s.repo.FindAll()
}

func (s *todoService) GetByID(id uint) (*model.Todo, error) {
	return s.repo.FindByID(id)
}

// Laravel'deki store() method'undaki iş mantığı burada
// Validation + business logic
func (s *todoService) Create(req model.CreateTodoRequest) (*model.Todo, error) {
	// Laravel: $request->validate(['title' => 'required|string'])
	if strings.TrimSpace(req.Title) == "" {
		return nil, errors.New("title alanı zorunludur")
	}

	completed := false
	if req.Completed != nil {
		completed = *req.Completed
	}

	todo := &model.Todo{
		Title:     req.Title,
		Completed: completed,
	}

	if err := s.repo.Create(todo); err != nil {
		return nil, err
	}

	return todo, nil
}

// Laravel'deki update() method'undaki iş mantığı
func (s *todoService) Update(id uint, req model.UpdateTodoRequest) (*model.Todo, error) {
	// Önce bul — Laravel'deki findOrFail()
	todo, err := s.repo.FindByID(id)
	if err != nil {
		return nil, err
	}

	// Laravel: 'title' => 'sometimes' — sadece gönderilmişse güncelle
	if req.Title != nil {
		if strings.TrimSpace(*req.Title) == "" {
			return nil, errors.New("title boş olamaz")
		}
		todo.Title = *req.Title
	}
	if req.Completed != nil {
		todo.Completed = *req.Completed
	}

	if err := s.repo.Update(todo); err != nil {
		return nil, err
	}

	return todo, nil
}

func (s *todoService) Delete(id uint) error {
	// Var mı kontrol et
	if _, err := s.repo.FindByID(id); err != nil {
		return err
	}
	return s.repo.Delete(id)
}
