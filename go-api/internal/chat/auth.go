package chat

import (
	"crypto/rand"
	"encoding/hex"
	"encoding/json"
	"fmt"
	"go-api/internal/model"
	"io"
	"net/http"
	"os"
	"path/filepath"
	"strings"
	"time"

	"gorm.io/gorm"
)

type AuthHandler struct {
	db *gorm.DB
}

func NewAuthHandler(db *gorm.DB) *AuthHandler {
	return &AuthHandler{db: db}
}

// Rastgele token üret
func generateToken() string {
	b := make([]byte, 32)
	rand.Read(b)
	return hex.EncodeToString(b)
}

// Login — var olan kullanıcıyla giriş
func (h *AuthHandler) Login(w http.ResponseWriter, r *http.Request) {
	if r.Method == http.MethodOptions {
		corsHeaders(w)
		w.WriteHeader(http.StatusOK)
		return
	}
	if r.Method != http.MethodPost {
		jsonResp(w, 405, map[string]string{"error": "Method not allowed"})
		return
	}

	var input struct {
		Username string `json:"username"`
	}
	if err := json.NewDecoder(r.Body).Decode(&input); err != nil {
		jsonResp(w, 400, map[string]string{"error": "Geçersiz JSON"})
		return
	}

	input.Username = strings.TrimSpace(strings.ToLower(input.Username))
	if input.Username == "" {
		jsonResp(w, 400, map[string]string{"error": "Kullanıcı adı gerekli"})
		return
	}

	var user model.ChatUser
	result := h.db.Where("username = ?", input.Username).First(&user)
	if result.Error != nil {
		jsonResp(w, 401, map[string]string{"error": "Kullanıcı bulunamadı. Kayıt ol: POST /api/register"})
		return
	}

	now := time.Now()
	h.db.Model(&user).Updates(map[string]any{"is_online": true, "last_seen": now})

	jsonResp(w, 200, map[string]any{
		"username": user.Username,
		"token":    user.Token,
		"avatar":   user.Avatar,
	})
}

// Register — yeni kullanıcı kaydı
// WhatsApp'ta telefon numarası ile kayıt
// Bizde kullanıcı adı ile kayıt — şifre yok, token üretilir
func (h *AuthHandler) Register(w http.ResponseWriter, r *http.Request) {
	if r.Method == http.MethodOptions {
		corsHeaders(w)
		w.WriteHeader(http.StatusOK)
		return
	}
	if r.Method != http.MethodPost {
		jsonResp(w, 405, map[string]string{"error": "Method not allowed"})
		return
	}

	var input struct {
		Username string `json:"username"`
	}
	if err := json.NewDecoder(r.Body).Decode(&input); err != nil {
		jsonResp(w, 400, map[string]string{"error": "Geçersiz JSON"})
		return
	}

	input.Username = strings.TrimSpace(strings.ToLower(input.Username))
	if input.Username == "" || len(input.Username) < 3 {
		jsonResp(w, 400, map[string]string{"error": "Kullanıcı adı en az 3 karakter olmalı"})
		return
	}

	// Zaten var mı?
	var existing model.ChatUser
	if h.db.Where("username = ?", input.Username).First(&existing).Error == nil {
		jsonResp(w, 409, map[string]string{"error": "Bu kullanıcı adı zaten alınmış"})
		return
	}

	// Yeni kullanıcı oluştur
	token := generateToken()
	now := time.Now()
	user := model.ChatUser{
		Username:   input.Username,
		Token:      token,
		StatusText: "Hey there! I am using GoChat",
		IsOnline:   true,
		LastSeen:   &now,
	}

	if err := h.db.Create(&user).Error; err != nil {
		jsonResp(w, 500, map[string]string{"error": "Kayıt oluşturulamadı"})
		return
	}

	jsonResp(w, 201, map[string]any{
		"username": user.Username,
		"token":    user.Token,
		"avatar":   user.Avatar,
	})
}

// Profil güncelle (durum metni)
func (h *AuthHandler) UpdateProfile(w http.ResponseWriter, r *http.Request) {
	if r.Method == http.MethodOptions {
		corsHeaders(w)
		w.WriteHeader(http.StatusOK)
		return
	}

	token := r.URL.Query().Get("token")
	user := h.ValidateToken(token)
	if user == nil {
		jsonResp(w, 401, map[string]string{"error": "Yetkisiz"})
		return
	}

	var input struct {
		StatusText string `json:"status_text"`
	}
	json.NewDecoder(r.Body).Decode(&input)

	if input.StatusText != "" {
		h.db.Model(user).Update("status_text", input.StatusText)
	}

	jsonResp(w, 200, map[string]string{"status": "ok"})
}

// Profil fotoğrafı yükle
func (h *AuthHandler) UploadAvatar(w http.ResponseWriter, r *http.Request) {
	if r.Method == http.MethodOptions {
		corsHeaders(w)
		w.WriteHeader(http.StatusOK)
		return
	}

	token := r.URL.Query().Get("token")
	user := h.ValidateToken(token)
	if user == nil {
		jsonResp(w, 401, map[string]string{"error": "Yetkisiz"})
		return
	}

	r.ParseMultipartForm(5 << 20) // 5MB max
	file, header, err := r.FormFile("avatar")
	if err != nil {
		jsonResp(w, 400, map[string]string{"error": "Dosya bulunamadı"})
		return
	}
	defer file.Close()

	// Sadece resim kabul et
	ext := strings.ToLower(filepath.Ext(header.Filename))
	if ext != ".jpg" && ext != ".jpeg" && ext != ".png" && ext != ".webp" {
		jsonResp(w, 400, map[string]string{"error": "Sadece JPG, PNG, WEBP kabul edilir"})
		return
	}

	// avatars klasörü
	os.MkdirAll("uploads/avatars", 0755)

	// Eski avatarı sil
	if user.Avatar != nil && *user.Avatar != "" {
		oldPath := "." + *user.Avatar
		os.Remove(oldPath)
	}

	// Dosya adı: username.ext
	filename := fmt.Sprintf("%s%s", user.Username, ext)
	savePath := filepath.Join("uploads", "avatars", filename)

	dst, err := os.Create(savePath)
	if err != nil {
		jsonResp(w, 500, map[string]string{"error": "Dosya kaydedilemedi"})
		return
	}
	defer dst.Close()
	io.Copy(dst, file)

	avatarURL := "/uploads/avatars/" + filename
	h.db.Model(user).Update("avatar", avatarURL)

	jsonResp(w, 200, map[string]any{
		"avatar":   avatarURL,
		"username": user.Username,
	})
}

func (h *AuthHandler) ValidateToken(token string) *model.ChatUser {
	var user model.ChatUser
	result := h.db.Where("token = ?", token).First(&user)
	if result.Error != nil {
		return nil
	}
	return &user
}

func (h *AuthHandler) Me(w http.ResponseWriter, r *http.Request) {
	if r.Method == http.MethodOptions {
		corsHeaders(w)
		w.WriteHeader(http.StatusOK)
		return
	}

	token := r.Header.Get("Authorization")
	if token == "" {
		token = r.URL.Query().Get("token")
	}

	user := h.ValidateToken(token)
	if user == nil {
		jsonResp(w, 401, map[string]string{"error": "Geçersiz token"})
		return
	}

	jsonResp(w, 200, map[string]any{
		"username":    user.Username,
		"avatar":      user.Avatar,
		"status_text": user.StatusText,
		"is_online":   user.IsOnline,
		"last_seen":   user.LastSeen,
	})
}

func corsHeaders(w http.ResponseWriter) {
	w.Header().Set("Access-Control-Allow-Origin", "*")
	w.Header().Set("Access-Control-Allow-Methods", "GET, POST, PUT, DELETE, OPTIONS")
	w.Header().Set("Access-Control-Allow-Headers", "Content-Type, Authorization")
}

func jsonResp(w http.ResponseWriter, status int, data any) {
	w.Header().Set("Content-Type", "application/json")
	corsHeaders(w)
	w.WriteHeader(status)
	json.NewEncoder(w).Encode(data)
}
