package chat

import (
	"go-api/internal/model"
	"log"

	"gorm.io/gorm"
)

// Hub — Tüm WebSocket bağlantılarını yöneten merkez
//
// Laravel karşılığı: BroadcastManager + Redis Pub/Sub
// Şimdi ek olarak: DB'ye mesaj kaydetme (Laravel'deki Observer gibi)

type Hub struct {
	rooms      map[string]map[*Client]bool
	register   chan *Client
	unregister chan *Client
	broadcast  chan *BroadcastMessage
	db         *gorm.DB // Laravel'deki DB facade karşılığı
}

func NewHub(db *gorm.DB) *Hub {
	return &Hub{
		rooms:      make(map[string]map[*Client]bool),
		register:   make(chan *Client),
		unregister: make(chan *Client),
		broadcast:  make(chan *BroadcastMessage),
		db:         db,
	}
}

func (h *Hub) Run() {
	for {
		select {

		case client := <-h.register:
			room := client.Room

			if h.rooms[room] == nil {
				h.rooms[room] = make(map[*Client]bool)
			}
			h.rooms[room][client] = true

			log.Printf("[%s] %s odaya katıldı (%d kişi)",
				room, client.Username, len(h.rooms[room]))

			// DB'ye kaydet — Laravel'deki Observer::created() gibi
			h.saveMessage("join", client.Username, "", room)

			joinMsg := NewMessage("join", client.Username, "", room)
			h.broadcastToRoom(room, joinMsg, nil)

		case client := <-h.unregister:
			room := client.Room
			if _, ok := h.rooms[room]; ok {
				delete(h.rooms[room], client)
				close(client.send)

				log.Printf("[%s] %s odadan ayrıldı (%d kişi)",
					room, client.Username, len(h.rooms[room]))

				h.saveMessage("leave", client.Username, "", room)

				leaveMsg := NewMessage("leave", client.Username, "", room)
				h.broadcastToRoom(room, leaveMsg, nil)

				if len(h.rooms[room]) == 0 {
					delete(h.rooms, room)
				}
			}

		case msg := <-h.broadcast:
			// Mesajı DB'ye kaydet — Laravel'deki ChatMessage::create() karşılığı
			h.saveMessage(msg.msgType, msg.username, msg.content, msg.room)
			h.broadcastToRoom(msg.room, msg.data, nil)
		}
	}
}

// DB'ye mesaj kaydet
// Laravel karşılığı:
//   ChatMessage::create(['username' => $user, 'content' => $msg, 'room' => $room])
func (h *Hub) saveMessage(msgType, username, content, room string) {
	if h.db == nil {
		return
	}

	msg := model.ChatMessage{
		Username: username,
		Room:     room,
		Content:  content,
		Type:     msgType,
	}

	// GORM Create = Eloquent create()
	// Bu ayrı goroutine'de yapılabilir ama basit tutuyoruz
	if err := h.db.Create(&msg).Error; err != nil {
		log.Println("Mesaj kaydetme hatası:", err)
	}
}

func (h *Hub) broadcastToRoom(room string, data []byte, except *Client) {
	clients, ok := h.rooms[room]
	if !ok {
		return
	}

	for client := range clients {
		if client == except {
			continue
		}
		select {
		case client.send <- data:
		default:
			close(client.send)
			delete(clients, client)
		}
	}
}
