package main

import (
	"encoding/json"
	"fmt"
	"go-api/internal/chat"
	"go-api/internal/database"
	"go-api/internal/model"
	"net/http"
)

func main() {
	// MySQL bağlantısı — Laravel .env ile aynı ayarlar
	db := database.Connect(database.Config{
		Host:     "127.0.0.1",
		Port:     "3306",
		Database: "golang",
		Username: "root",
		Password: "",
	})

	// Auth handler — Laravel Sanctum karşılığı
	auth := chat.NewAuthHandler(db)

	// Hub — artık DB ile
	hub := chat.NewHub(db)
	go hub.Run()

	// ============================================================
	// Routes
	// ============================================================

	// Login — kullanıcı adı gir, token al
	// Laravel: Route::post('/login', [AuthController::class, 'login'])
	http.HandleFunc("/api/login", auth.Login)

	// Me — token ile kullanıcı bilgisi
	// Laravel: Route::get('/me', fn() => auth()->user())->middleware('auth:sanctum')
	http.HandleFunc("/api/me", auth.Me)

	// CORS preflight
	http.HandleFunc("/api/", func(w http.ResponseWriter, r *http.Request) {
		w.Header().Set("Access-Control-Allow-Origin", "*")
		w.Header().Set("Access-Control-Allow-Methods", "GET, POST, OPTIONS")
		w.Header().Set("Access-Control-Allow-Headers", "Content-Type, Authorization")
		if r.Method == http.MethodOptions {
			w.WriteHeader(http.StatusOK)
			return
		}
	})

	// WebSocket — token ile bağlan
	http.HandleFunc("/ws", func(w http.ResponseWriter, r *http.Request) {
		chat.ServeWs(hub, auth, w, r)
	})

	// Mesaj geçmişi — token gerekli
	http.HandleFunc("/api/messages", func(w http.ResponseWriter, r *http.Request) {
		w.Header().Set("Access-Control-Allow-Origin", "*")
		w.Header().Set("Access-Control-Allow-Headers", "Content-Type, Authorization")

		if r.Method == http.MethodOptions {
			w.WriteHeader(http.StatusOK)
			return
		}

		// Token doğrula
		token := r.URL.Query().Get("token")
		user := auth.ValidateToken(token)
		if user == nil {
			w.Header().Set("Content-Type", "application/json")
			w.WriteHeader(http.StatusUnauthorized)
			json.NewEncoder(w).Encode(map[string]string{"error": "Geçersiz token"})
			return
		}

		room := r.URL.Query().Get("room")
		if room == "" {
			room = "genel"
		}

		var messages []model.ChatMessage
		db.Where("room = ? AND type = ?", room, "message").
			Order("created_at DESC").
			Limit(50).
			Find(&messages)

		// Ters çevir (eski → yeni)
		for i, j := 0, len(messages)-1; i < j; i, j = i+1, j-1 {
			messages[i], messages[j] = messages[j], messages[i]
		}

		w.Header().Set("Content-Type", "application/json")
		json.NewEncoder(w).Encode(messages)
	})

	port := ":8081"
	fmt.Println("=== GoChat WhatsApp Clone ===")
	fmt.Println("WebSocket:  ws://localhost" + port + "/ws?token=xxx&room=genel")
	fmt.Println("Login:      POST http://localhost" + port + "/api/login")
	fmt.Println("Geçmiş:    http://localhost" + port + "/api/messages?token=xxx&room=genel")
	fmt.Println("MySQL:      golang DB'ye bağlı")
	fmt.Println("Kullanıcılar: test1, test2")
	fmt.Println("=============================")

	http.ListenAndServe(port, nil)
}
