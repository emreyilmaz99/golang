package chat

import (
	"log"
	"net/http"
	"time"

	"github.com/gorilla/websocket"
	"gorm.io/gorm"
)

// WebSocket Handler — artık token auth ile
//
// Laravel karşılığı: BroadcastController + Sanctum auth
// Laravel'de: Broadcast::routes(['middleware' => ['auth:sanctum']])
// Go'da: token'ı query param'dan alıp DB'den doğruluyoruz

var upgrader = websocket.Upgrader{
	ReadBufferSize:  1024,
	WriteBufferSize: 1024,
	CheckOrigin: func(r *http.Request) bool {
		return true
	},
}

// ServeWs — Token ile WebSocket bağlantısı
// URL: ws://localhost:8081/ws?token=xxx&room=genel
func ServeWs(hub *Hub, auth *AuthHandler, w http.ResponseWriter, r *http.Request) {
	token := r.URL.Query().Get("token")
	room := r.URL.Query().Get("room")

	// Token doğrula — Laravel'deki auth:sanctum middleware karşılığı
	user := auth.ValidateToken(token)
	if user == nil {
		http.Error(w, `{"error":"Geçersiz token"}`, http.StatusUnauthorized)
		return
	}

	if room == "" {
		room = "genel"
	}

	conn, err := upgrader.Upgrade(w, r, nil)
	if err != nil {
		log.Println("WebSocket upgrade hatası:", err)
		return
	}

	client := &Client{
		hub:      hub,
		conn:     conn,
		send:     make(chan []byte, 256),
		Username: user.Username,
		Room:     room,
		db:       hub.db,
	}

	hub.register <- client

	go client.WritePump()
	go client.ReadPump()
}

// SetUserOffline — Kullanıcı çıkınca online durumunu güncelle
func SetUserOffline(db *gorm.DB, username string) {
	now := time.Now()
	db.Table("chat_users").Where("username = ?", username).
		Updates(map[string]any{"is_online": false, "last_seen": now})
}
