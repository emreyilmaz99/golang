package chat

import (
	"encoding/json"
	"log"
	"time"

	"github.com/gorilla/websocket"
	"gorm.io/gorm"
)

const (
	writeWait      = 10 * time.Second
	pongWait       = 60 * time.Second
	pingPeriod     = (pongWait * 9) / 10
	maxMessageSize = 65536 // 64KB — sesli mesaj base64 için
)

type Client struct {
	hub      *Hub
	conn     *websocket.Conn
	send     chan []byte
	Username string
	Room     string
	db       *gorm.DB
}

// Tüm event tipleri tek struct'ta
type Message struct {
	Type       string  `json:"type"`                  // message, join, leave, typing, stop_typing, read, delete, media, voice, reply, reaction
	Username   string  `json:"username"`
	Content    string  `json:"content"`
	Room       string  `json:"room"`
	Time       string  `json:"time"`
	MessageID  uint    `json:"message_id,omitempty"`   // delete, read, reaction için
	MediaURL   *string `json:"media_url,omitempty"`
	MediaType  *string `json:"media_type,omitempty"`
	IsRead     bool    `json:"is_read,omitempty"`
	ReplyToID  *uint   `json:"reply_to_id,omitempty"`  // reply için
	ReplyText  string  `json:"reply_text,omitempty"`   // reply preview
	ReplyUser  string  `json:"reply_user,omitempty"`   // reply kimin mesajı
	Emoji      string  `json:"emoji,omitempty"`        // reaction için
	VoiceData  string  `json:"voice_data,omitempty"`   // sesli mesaj base64
}

func (c *Client) ReadPump() {
	defer func() {
		c.hub.unregister <- c
		c.conn.Close()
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

		data, _ := json.Marshal(msg)

		c.hub.broadcast <- &BroadcastMessage{
			room:      c.Room,
			data:      data,
			msg:       msg,
		}
	}
}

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
				c.conn.WriteMessage(websocket.CloseMessage, []byte{})
				return
			}
			c.conn.WriteMessage(websocket.TextMessage, message)

		case <-ticker.C:
			c.conn.SetWriteDeadline(time.Now().Add(writeWait))
			if err := c.conn.WriteMessage(websocket.PingMessage, nil); err != nil {
				return
			}
		}
	}
}

type BroadcastMessage struct {
	room string
	data []byte
	msg  Message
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
