package model

import "time"

type ChatGroup struct {
	ID        uint              `json:"id" gorm:"primaryKey"`
	Name      string            `json:"name"`
	Slug      string            `json:"slug" gorm:"uniqueIndex"`
	Avatar    *string           `json:"avatar"`
	AdminID   uint              `json:"admin_id"`
	Members   []ChatGroupMember `json:"members,omitempty" gorm:"foreignKey:GroupID"`
	CreatedAt time.Time         `json:"created_at"`
	UpdatedAt time.Time         `json:"updated_at"`
}

type ChatGroupMember struct {
	ID        uint      `json:"id" gorm:"primaryKey"`
	GroupID   uint      `json:"group_id"`
	UserID    uint      `json:"user_id"`
	Role      string    `json:"role" gorm:"default:member"` // admin, member
	User      ChatUser  `json:"user,omitempty" gorm:"foreignKey:UserID"`
	CreatedAt time.Time `json:"created_at"`
	UpdatedAt time.Time `json:"updated_at"`
}
