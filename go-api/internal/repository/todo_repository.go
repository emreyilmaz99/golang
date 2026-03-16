package repository

import "go-api/internal/model"

// Laravel karşılığı: Eloquent Model methodları
// Laravel'de Todo::all(), Todo::find(), Todo::create() gibi methodlar
// Eloquent'in arkasında Repository Pattern zaten var
//
// Go'da Interface tanımlarız — Laravel'deki Trait gibi düşün:
// "Bu interface'i implement eden her şey TodoRepository'dir"
// Laravel'de: trait HasTodos { ... }
// Go'da:     interface TodoRepository { ... }

type TodoRepository interface {
	FindAll() ([]model.Todo, error)             // Todo::all()
	FindByID(id uint) (*model.Todo, error)      // Todo::find($id)
	Create(todo *model.Todo) error              // Todo::create($data)
	Update(todo *model.Todo) error              // $todo->update($data)
	Delete(id uint) error                       // $todo->delete()
}
