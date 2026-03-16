package model

import "time"

// Laravel karşılığı: app/Models/Todo.php
// Laravel'de Model class extend edilir + $fillable tanımlanır
// Go'da struct + json tag'leri kullanırız

type Todo struct {
	ID        uint      `json:"id"`
	Title     string    `json:"title"`
	Completed bool      `json:"completed"`
	CreatedAt time.Time `json:"created_at"`
	UpdatedAt time.Time `json:"updated_at"`
}

// Laravel'deki Form Request veya $request->validate() karşılığı
// Laravel: app/Http/Requests/StoreTodoRequest.php
type CreateTodoRequest struct {
	Title     string `json:"title"`
	Completed *bool  `json:"completed"` // pointer: gönderilmedi mi yoksa false mı ayırt etmek için
}

// Laravel: app/Http/Requests/UpdateTodoRequest.php
type UpdateTodoRequest struct {
	Title     *string `json:"title"`     // pointer = "sometimes" kuralı
	Completed *bool   `json:"completed"` // pointer = "sometimes" kuralı
}
