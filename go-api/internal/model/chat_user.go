package model

import "time"

// Laravel karşılığı: app/Models/ChatUser.php
// WhatsApp'ta telefon + SMS kodu ile giriş
// Bizde username + token ile giriş

type ChatUser struct {
	ID        uint       `json:"id" gorm:"primaryKey"`
	Username  string     `json:"username" gorm:"uniqueIndex"`
	Token     string     `json:"token,omitempty" gorm:"uniqueIndex;size:64"`
	IsOnline  bool       `json:"is_online" gorm:"default:false"`
	LastSeen  *time.Time `json:"last_seen"`
	CreatedAt time.Time  `json:"created_at"`
	UpdatedAt time.Time  `json:"updated_at"`
}
