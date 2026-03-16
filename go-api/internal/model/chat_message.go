package model

import "time"

// Laravel karşılığı: app/Models/ChatMessage.php
// Laravel: protected $fillable = ['username', 'room', 'content', 'type'];
//
// GORM'da tablo adı otomatik: ChatMessage → chat_messages (Laravel ile aynı!)

type ChatMessage struct {
	ID        uint      `json:"id" gorm:"primaryKey"`
	Username  string    `json:"username"`
	Room      string    `json:"room" gorm:"default:genel;index"`
	Content   string    `json:"content"`
	Type      string    `json:"type" gorm:"default:message"` // message, join, leave
	CreatedAt time.Time `json:"created_at" gorm:"index"`
	UpdatedAt time.Time `json:"updated_at"`
}
