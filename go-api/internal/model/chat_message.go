package model

import (
	"time"

	"gorm.io/gorm"
)

type ChatMessage struct {
	ID         uint           `json:"id" gorm:"primaryKey"`
	Username   string         `json:"username"`
	Room       string         `json:"room" gorm:"default:genel;index"`
	Content    string         `json:"content"`
	Type       string         `json:"type" gorm:"default:message"`
	ReplyToID  *uint          `json:"reply_to_id"`
	IsRead     bool           `json:"is_read" gorm:"default:false"`
	MediaURL   *string        `json:"media_url"`
	MediaType  *string        `json:"media_type"`
	CreatedAt  time.Time      `json:"created_at" gorm:"index"`
	UpdatedAt  time.Time      `json:"updated_at"`
	DeletedAt  gorm.DeletedAt `json:"deleted_at,omitempty" gorm:"index"`
	Reactions  []ChatReaction `json:"reactions,omitempty" gorm:"foreignKey:MessageID"`
	ReplyTo    *ChatMessage   `json:"reply_to,omitempty" gorm:"foreignKey:ReplyToID"`
}

type ChatReaction struct {
	ID        uint      `json:"id" gorm:"primaryKey"`
	MessageID uint      `json:"message_id"`
	Username  string    `json:"username"`
	Emoji     string    `json:"emoji" gorm:"size:10"`
	CreatedAt time.Time `json:"created_at"`
	UpdatedAt time.Time `json:"updated_at"`
}
