package chat

import (
	"encoding/json"
	"go-api/internal/model"
	"log"

	"gorm.io/gorm"
)

type Hub struct {
	rooms      map[string]map[*Client]bool
	register   chan *Client
	unregister chan *Client
	broadcast  chan *BroadcastMessage
	db         *gorm.DB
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
			log.Printf("[%s] %s katıldı (%d kişi)", room, client.Username, len(h.rooms[room]))

			h.saveMessage("join", client.Username, "", room, nil, nil, nil)
			joinMsg := NewMessage("join", client.Username, "", room)
			h.broadcastToRoom(room, joinMsg, nil)

		case client := <-h.unregister:
			room := client.Room
			if _, ok := h.rooms[room]; ok {
				delete(h.rooms[room], client)
				close(client.send)
				log.Printf("[%s] %s ayrıldı (%d kişi)", room, client.Username, len(h.rooms[room]))

				h.saveMessage("leave", client.Username, "", room, nil, nil, nil)
				leaveMsg := NewMessage("leave", client.Username, "", room)
				h.broadcastToRoom(room, leaveMsg, nil)

				if len(h.rooms[room]) == 0 {
					delete(h.rooms, room)
				}
			}

		case bm := <-h.broadcast:
			msg := bm.msg

			switch msg.Type {

			case "message", "reply":
				savedMsg := h.saveMessage(msg.Type, msg.Username, msg.Content, msg.Room, nil, nil, msg.ReplyToID)
				// Kaydedilen mesajın ID'sini broadcast'e ekle
				if savedMsg != nil {
					msg.MessageID = savedMsg.ID
					data, _ := json.Marshal(msg)
					h.broadcastToRoom(bm.room, data, nil)
				} else {
					h.broadcastToRoom(bm.room, bm.data, nil)
				}

			case "media":
				savedMsg := h.saveMessage("media", msg.Username, msg.Content, msg.Room, msg.MediaURL, msg.MediaType, nil)
				if savedMsg != nil {
					msg.MessageID = savedMsg.ID
					data, _ := json.Marshal(msg)
					h.broadcastToRoom(bm.room, data, nil)
				} else {
					h.broadcastToRoom(bm.room, bm.data, nil)
				}

			case "voice":
				// Sesli mesajı media olarak kaydet
				savedMsg := h.saveMessage("voice", msg.Username, msg.Content, msg.Room, msg.MediaURL, msg.MediaType, nil)
				if savedMsg != nil {
					msg.MessageID = savedMsg.ID
					data, _ := json.Marshal(msg)
					h.broadcastToRoom(bm.room, data, nil)
				} else {
					h.broadcastToRoom(bm.room, bm.data, nil)
				}

			case "typing", "stop_typing":
				h.broadcastToRoom(bm.room, bm.data, nil)

			case "read":
				if h.db != nil && msg.MessageID > 0 {
					h.db.Model(&model.ChatMessage{}).Where("id = ?", msg.MessageID).Update("is_read", true)
				}
				h.broadcastToRoom(bm.room, bm.data, nil)

			case "delete":
				if h.db != nil && msg.MessageID > 0 {
					h.db.Where("id = ? AND username = ?", msg.MessageID, msg.Username).Delete(&model.ChatMessage{})
				}
				h.broadcastToRoom(bm.room, bm.data, nil)

			case "reaction":
				if h.db != nil && msg.MessageID > 0 {
					// Toggle reaction — varsa sil, yoksa ekle
					var existing model.ChatReaction
					result := h.db.Where("message_id = ? AND username = ? AND emoji = ?", msg.MessageID, msg.Username, msg.Emoji).First(&existing)
					if result.Error == nil {
						h.db.Delete(&existing)
					} else {
						h.db.Create(&model.ChatReaction{
							MessageID: msg.MessageID,
							Username:  msg.Username,
							Emoji:     msg.Emoji,
						})
					}
				}
				h.broadcastToRoom(bm.room, bm.data, nil)

			default:
				h.broadcastToRoom(bm.room, bm.data, nil)
			}
		}
	}
}

func (h *Hub) saveMessage(msgType, username, content, room string, mediaURL, mediaType *string, replyToID *uint) *model.ChatMessage {
	if h.db == nil {
		return nil
	}

	msg := model.ChatMessage{
		Username:  username,
		Room:      room,
		Content:   content,
		Type:      msgType,
		MediaURL:  mediaURL,
		MediaType: mediaType,
		ReplyToID: replyToID,
	}

	if err := h.db.Create(&msg).Error; err != nil {
		log.Println("Mesaj kaydetme hatası:", err)
		return nil
	}
	return &msg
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
