package chat

import (
	"encoding/json"
	"log"
	"time"

	"github.com/gorilla/websocket"
	"gorm.io/gorm"
)

// Laravel karşılığı: Broadcasting Channel + Event Listener
// Laravel'de her kullanıcı Pusher/Soketi üzerinden bağlanır
// Go'da her kullanıcı bir goroutine (hafif thread) ile yönetilir
//
// Laravel: Echo.channel('chat').listen('MessageSent', callback)
// Go:      Her Client bir goroutine'de okur + yazar

const (
	writeWait      = 10 * time.Second    // Yazma timeout
	pongWait       = 60 * time.Second    // Pong bekleme süresi
	pingPeriod     = (pongWait * 9) / 10 // Ping gönderme aralığı
	maxMessageSize = 1024                // Max mesaj boyutu (byte)
)

// Client — WebSocket ile bağlı bir kullanıcı
// Laravel'deki "presence channel member" gibi düşün
type Client struct {
	hub      *Hub
	conn     *websocket.Conn
	send     chan []byte // Mesaj kuyruğu — Laravel'deki Queue gibi
	Username string
	Room     string
	db       *gorm.DB
}

// Mesaj yapısı — Laravel'deki Event class karşılığı
// Laravel: class MessageSent implements ShouldBroadcast { ... }
type Message struct {
	Type     string `json:"type"`     // "message", "join", "leave"
	Username string `json:"username"`
	Content  string `json:"content"`
	Room     string `json:"room"`
	Time     string `json:"time"`
}

// ReadPump — Client'tan gelen mesajları okur
// Laravel'de bu Pusher/Soketi tarafından yapılır, biz görmeyiz
// Go'da her client için ayrı bir goroutine çalışır
func (c *Client) ReadPump() {
	defer func() {
		c.hub.unregister <- c
		c.conn.Close()
		// Kullanıcıyı offline yap
		if c.db != nil {
			SetUserOffline(c.db, c.Username)
		}
	}()

	c.conn.SetReadLimit(maxMessageSize)
	c.conn.SetReadDeadline(time.Now().Add(pongWait))
	c.conn.SetPongHandler(func(string) error {
		c.conn.SetReadDeadline(time.Now().Add(pongWait))
		return nil
	})

	for {
		_, rawMsg, err := c.conn.ReadMessage()
		if err != nil {
			break
		}

		var msg Message
		if err := json.Unmarshal(rawMsg, &msg); err != nil {
			continue
		}

		msg.Username = c.Username
		msg.Room = c.Room
		msg.Time = time.Now().Format("15:04:05")

		// Hub'a gönder — Laravel'deki broadcast(new MessageSent($msg))
		data, _ := json.Marshal(msg)
		c.hub.broadcast <- &BroadcastMessage{
			room:     c.Room,
			data:     data,
			msgType:  msg.Type,
			username: msg.Username,
			content:  msg.Content,
		}
	}
}

// WritePump — Client'a mesaj yazar
// Go'da her client'ın ayrı bir yazma goroutine'i var
// Laravel'de Pusher bunu halleder
func (c *Client) WritePump() {
	ticker := time.NewTicker(pingPeriod)
	defer func() {
		ticker.Stop()
		c.conn.Close()
	}()

	for {
		select {
		case message, ok := <-c.send:
			c.conn.SetWriteDeadline(time.Now().Add(writeWait))
			if !ok {
				// Hub kapattı
				c.conn.WriteMessage(websocket.CloseMessage, []byte{})
				return
			}
			c.conn.WriteMessage(websocket.TextMessage, message)

		case <-ticker.C:
			// Ping gönder — bağlantı hala açık mı kontrol et
			c.conn.SetWriteDeadline(time.Now().Add(writeWait))
			if err := c.conn.WriteMessage(websocket.PingMessage, nil); err != nil {
				return
			}
		}
	}
}

// BroadcastMessage — Hangi odaya hangi mesaj gidecek
type BroadcastMessage struct {
	room     string
	data     []byte
	msgType  string
	username string
	content  string
}

func NewMessage(msgType, username, content, room string) []byte {
	msg := Message{
		Type:     msgType,
		Username: username,
		Content:  content,
		Room:     room,
		Time:     time.Now().Format("15:04:05"),
	}
	data, err := json.Marshal(msg)
	if err != nil {
		log.Println("JSON marshal error:", err)
		return nil
	}
	return data
}
