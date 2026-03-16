package model

import "time"

type ChatUser struct {
	ID         uint       `json:"id" gorm:"primaryKey"`
	Username   string     `json:"username" gorm:"uniqueIndex"`
	Token      string     `json:"token,omitempty" gorm:"uniqueIndex;size:64"`
	Avatar     *string    `json:"avatar"`
	StatusText string     `json:"status_text" gorm:"default:Hey there! I am using GoChat"`
	IsOnline   bool       `json:"is_online" gorm:"default:false"`
	LastSeen   *time.Time `json:"last_seen"`
	CreatedAt  time.Time  `json:"created_at"`
	UpdatedAt  time.Time  `json:"updated_at"`
}
