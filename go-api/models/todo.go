package models

// Laravel karsiligi: app/Models/Todo.php
// Laravel'de Model class extend edilir, Go'da struct tanimliyoruz.
// Laravel'deki $fillable = ['title', 'completed'] yerine
// Go'da struct field'lari ve json tag'leri kullaniyoruz.

type Todo struct {
	ID        int    `json:"id"`
	Title     string `json:"title"`
	Completed bool   `json:"completed"`
}

// Laravel'de Todo::all() Eloquent uzerinden gelir.
// Go'da veriyi kendimiz yonetiyoruz (simdilik in-memory slice).

var Todos []Todo
var NextID int = 1
