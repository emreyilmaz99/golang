package main

import (
	"encoding/json"
	"fmt"
	"go-api/internal/chat"
	"go-api/internal/database"
	"go-api/internal/model"
	"io"
	"net/http"
	"os"
	"path/filepath"
	"strconv"
	"strings"
	"time"
)

func main() {
	db := database.Connect(database.Config{
		Host:     "127.0.0.1",
		Port:     "3306",
		Database: "golang",
		Username: "root",
		Password: "",
	})

	auth := chat.NewAuthHandler(db)
	hub := chat.NewHub(db)
	go hub.Run()

	// Upload klasörü
	os.MkdirAll("uploads", 0755)

	// ============================================================
	// Auth
	// ============================================================
	http.HandleFunc("/api/login", auth.Login)
	http.HandleFunc("/api/register", auth.Register)
	http.HandleFunc("/api/me", auth.Me)
	http.HandleFunc("/api/profile", auth.UpdateProfile)
	http.HandleFunc("/api/avatar", auth.UploadAvatar)

	// ============================================================
	// WebSocket
	// ============================================================
	http.HandleFunc("/ws", func(w http.ResponseWriter, r *http.Request) {
		chat.ServeWs(hub, auth, w, r)
	})

	// ============================================================
	// Kullanıcı Listesi — WhatsApp'taki rehber
	// ============================================================
	http.HandleFunc("/api/users", func(w http.ResponseWriter, r *http.Request) {
		cors(w)
		if r.Method == http.MethodOptions {
			w.WriteHeader(200)
			return
		}

		token := r.URL.Query().Get("token")
		if auth.ValidateToken(token) == nil {
			jsonOut(w, 401, map[string]string{"error": "Yetkisiz"})
			return
		}

		var users []model.ChatUser
		db.Select("id, username, avatar, status_text, is_online, last_seen").Find(&users)
		jsonOut(w, 200, users)
	})

	// ============================================================
	// Mesaj Geçmişi
	// ============================================================
	http.HandleFunc("/api/messages", func(w http.ResponseWriter, r *http.Request) {
		cors(w)
		if r.Method == http.MethodOptions {
			w.WriteHeader(200)
			return
		}

		token := r.URL.Query().Get("token")
		if auth.ValidateToken(token) == nil {
			jsonOut(w, 401, map[string]string{"error": "Yetkisiz"})
			return
		}

		room := r.URL.Query().Get("room")
		if room == "" {
			room = "genel"
		}

		var messages []model.ChatMessage
		db.Preload("Reactions").Preload("ReplyTo").
			Where("room = ? AND type IN ?", room, []string{"message", "media", "voice", "reply"}).
			Order("created_at DESC").Limit(50).Find(&messages)

		for i, j := 0, len(messages)-1; i < j; i, j = i+1, j-1 {
			messages[i], messages[j] = messages[j], messages[i]
		}

		jsonOut(w, 200, messages)
	})

	// ============================================================
	// Mesaj Arama
	// ============================================================
	http.HandleFunc("/api/messages/search", func(w http.ResponseWriter, r *http.Request) {
		cors(w)
		if r.Method == http.MethodOptions {
			w.WriteHeader(200)
			return
		}

		token := r.URL.Query().Get("token")
		if auth.ValidateToken(token) == nil {
			jsonOut(w, 401, map[string]string{"error": "Yetkisiz"})
			return
		}

		query := r.URL.Query().Get("q")
		room := r.URL.Query().Get("room")

		var messages []model.ChatMessage
		q := db.Where("content LIKE ? AND type = ?", "%"+query+"%", "message")
		if room != "" {
			q = q.Where("room = ?", room)
		}
		q.Order("created_at DESC").Limit(20).Find(&messages)

		jsonOut(w, 200, messages)
	})

	// ============================================================
	// Okundu Bildirimi — Toplu
	// ============================================================
	http.HandleFunc("/api/messages/read", func(w http.ResponseWriter, r *http.Request) {
		cors(w)
		if r.Method == http.MethodOptions {
			w.WriteHeader(200)
			return
		}
		if r.Method != http.MethodPost {
			jsonOut(w, 405, map[string]string{"error": "Method not allowed"})
			return
		}

		token := r.URL.Query().Get("token")
		user := auth.ValidateToken(token)
		if user == nil {
			jsonOut(w, 401, map[string]string{"error": "Yetkisiz"})
			return
		}

		var input struct {
			Room string `json:"room"`
		}
		json.NewDecoder(r.Body).Decode(&input)

		db.Model(&model.ChatMessage{}).
			Where("room = ? AND username != ? AND is_read = ?", input.Room, user.Username, false).
			Update("is_read", true)

		jsonOut(w, 200, map[string]string{"status": "ok"})
	})

	// ============================================================
	// Medya Upload
	// ============================================================
	http.HandleFunc("/api/upload", func(w http.ResponseWriter, r *http.Request) {
		cors(w)
		if r.Method == http.MethodOptions {
			w.WriteHeader(200)
			return
		}
		if r.Method != http.MethodPost {
			jsonOut(w, 405, map[string]string{"error": "Method not allowed"})
			return
		}

		token := r.URL.Query().Get("token")
		if auth.ValidateToken(token) == nil {
			jsonOut(w, 401, map[string]string{"error": "Yetkisiz"})
			return
		}

		r.ParseMultipartForm(10 << 20) // 10MB max
		file, header, err := r.FormFile("file")
		if err != nil {
			jsonOut(w, 400, map[string]string{"error": "Dosya bulunamadı"})
			return
		}
		defer file.Close()

		// Dosya adı: timestamp_orijinal
		ext := filepath.Ext(header.Filename)
		filename := fmt.Sprintf("%d_%s%s", time.Now().UnixNano(), strings.TrimSuffix(header.Filename, ext), ext)
		savePath := filepath.Join("uploads", filename)

		dst, err := os.Create(savePath)
		if err != nil {
			jsonOut(w, 500, map[string]string{"error": "Dosya kaydedilemedi"})
			return
		}
		defer dst.Close()
		io.Copy(dst, file)

		// Medya tipi belirle
		mediaType := "file"
		lower := strings.ToLower(ext)
		if lower == ".jpg" || lower == ".jpeg" || lower == ".png" || lower == ".gif" || lower == ".webp" {
			mediaType = "image"
		}

		url := "/uploads/" + filename
		jsonOut(w, 200, map[string]string{
			"url":        url,
			"media_type": mediaType,
			"filename":   header.Filename,
		})
	})

	// Sesli mesaj upload
	http.HandleFunc("/api/voice", func(w http.ResponseWriter, r *http.Request) {
		cors(w)
		if r.Method == http.MethodOptions {
			w.WriteHeader(200)
			return
		}

		token := r.URL.Query().Get("token")
		if auth.ValidateToken(token) == nil {
			jsonOut(w, 401, map[string]string{"error": "Yetkisiz"})
			return
		}

		r.ParseMultipartForm(5 << 20)
		file, _, err := r.FormFile("voice")
		if err != nil {
			jsonOut(w, 400, map[string]string{"error": "Dosya bulunamadı"})
			return
		}
		defer file.Close()

		os.MkdirAll("uploads/voice", 0755)
		filename := fmt.Sprintf("voice_%d.webm", time.Now().UnixNano())
		savePath := filepath.Join("uploads", "voice", filename)

		dst, err := os.Create(savePath)
		if err != nil {
			jsonOut(w, 500, map[string]string{"error": "Kaydedilemedi"})
			return
		}
		defer dst.Close()
		io.Copy(dst, file)

		url := "/uploads/voice/" + filename
		mediaType := "voice"
		jsonOut(w, 200, map[string]string{"url": url, "media_type": mediaType})
	})

	// Reaction API (HTTP üzerinden)
	http.HandleFunc("/api/reactions", func(w http.ResponseWriter, r *http.Request) {
		cors(w)
		if r.Method == http.MethodOptions {
			w.WriteHeader(200)
			return
		}

		token := r.URL.Query().Get("token")
		user := auth.ValidateToken(token)
		if user == nil {
			jsonOut(w, 401, map[string]string{"error": "Yetkisiz"})
			return
		}

		if r.Method == http.MethodGet {
			msgID := r.URL.Query().Get("message_id")
			var reactions []model.ChatReaction
			db.Where("message_id = ?", msgID).Find(&reactions)
			jsonOut(w, 200, reactions)
			return
		}
	})

	// Static dosya serve
	http.Handle("/uploads/", http.StripPrefix("/uploads/", http.FileServer(http.Dir("uploads"))))

	// Ana sayfa — chat.html serve et
	http.HandleFunc("/", func(w http.ResponseWriter, r *http.Request) {
		if r.URL.Path != "/" {
			http.NotFound(w, r)
			return
		}
		http.ServeFile(w, r, "../resources/views/chat.blade.php")
	})

	// ============================================================
	// Grup API'leri
	// ============================================================

	// Grup oluştur
	http.HandleFunc("/api/groups", func(w http.ResponseWriter, r *http.Request) {
		cors(w)
		if r.Method == http.MethodOptions {
			w.WriteHeader(200)
			return
		}

		token := r.URL.Query().Get("token")
		user := auth.ValidateToken(token)
		if user == nil {
			jsonOut(w, 401, map[string]string{"error": "Yetkisiz"})
			return
		}

		if r.Method == http.MethodGet {
			// Kullanıcının gruplarını getir
			var members []model.ChatGroupMember
			db.Where("user_id = ?", user.ID).Find(&members)

			var groupIDs []uint
			for _, m := range members {
				groupIDs = append(groupIDs, m.GroupID)
			}

			var groups []model.ChatGroup
			if len(groupIDs) > 0 {
				db.Preload("Members.User").Where("id IN ?", groupIDs).Find(&groups)
			}
			jsonOut(w, 200, groups)
			return
		}

		if r.Method == http.MethodPost {
			var input struct {
				Name      string `json:"name"`
				MemberIDs []uint `json:"member_ids"`
			}
			json.NewDecoder(r.Body).Decode(&input)

			if input.Name == "" {
				jsonOut(w, 400, map[string]string{"error": "Grup adı gerekli"})
				return
			}

			slug := strings.ToLower(strings.ReplaceAll(input.Name, " ", "-"))
			slug = fmt.Sprintf("%s-%d", slug, time.Now().Unix())

			group := model.ChatGroup{
				Name:    input.Name,
				Slug:    slug,
				AdminID: user.ID,
			}
			db.Create(&group)

			// Admin'i üye olarak ekle
			db.Create(&model.ChatGroupMember{GroupID: group.ID, UserID: user.ID, Role: "admin"})

			// Diğer üyeleri ekle
			for _, memberID := range input.MemberIDs {
				if memberID != user.ID {
					db.Create(&model.ChatGroupMember{GroupID: group.ID, UserID: memberID, Role: "member"})
				}
			}

			db.Preload("Members.User").First(&group, group.ID)
			jsonOut(w, 201, group)
			return
		}
	})

	// Gruba üye ekle/çıkar
	http.HandleFunc("/api/groups/members", func(w http.ResponseWriter, r *http.Request) {
		cors(w)
		if r.Method == http.MethodOptions {
			w.WriteHeader(200)
			return
		}

		token := r.URL.Query().Get("token")
		user := auth.ValidateToken(token)
		if user == nil {
			jsonOut(w, 401, map[string]string{"error": "Yetkisiz"})
			return
		}

		var input struct {
			GroupID uint   `json:"group_id"`
			UserID  uint   `json:"user_id"`
			Action  string `json:"action"` // add, remove
		}
		json.NewDecoder(r.Body).Decode(&input)

		// Admin kontrolü
		var group model.ChatGroup
		db.First(&group, input.GroupID)
		if group.AdminID != user.ID {
			jsonOut(w, 403, map[string]string{"error": "Sadece admin üye ekleyebilir"})
			return
		}

		if input.Action == "add" {
			db.Create(&model.ChatGroupMember{GroupID: input.GroupID, UserID: input.UserID, Role: "member"})
		} else if input.Action == "remove" {
			db.Where("group_id = ? AND user_id = ?", input.GroupID, input.UserID).Delete(&model.ChatGroupMember{})
		}

		jsonOut(w, 200, map[string]string{"status": "ok"})
	})

	// ============================================================
	// Online durumu
	// ============================================================
	http.HandleFunc("/api/online", func(w http.ResponseWriter, r *http.Request) {
		cors(w)
		if r.Method == http.MethodOptions {
			w.WriteHeader(200)
			return
		}

		token := r.URL.Query().Get("token")
		if auth.ValidateToken(token) == nil {
			jsonOut(w, 401, map[string]string{"error": "Yetkisiz"})
			return
		}

		username := r.URL.Query().Get("username")
		var user model.ChatUser
		result := db.Where("username = ?", username).First(&user)
		if result.Error != nil {
			jsonOut(w, 404, map[string]string{"error": "Kullanıcı bulunamadı"})
			return
		}

		jsonOut(w, 200, map[string]any{
			"username":  user.Username,
			"is_online": user.IsOnline,
			"last_seen": user.LastSeen,
		})
	})

	// ============================================================
	// Mesaj silme (HTTP üzerinden de)
	// ============================================================
	http.HandleFunc("/api/messages/delete", func(w http.ResponseWriter, r *http.Request) {
		cors(w)
		if r.Method == http.MethodOptions {
			w.WriteHeader(200)
			return
		}
		if r.Method != http.MethodPost {
			jsonOut(w, 405, nil)
			return
		}

		token := r.URL.Query().Get("token")
		user := auth.ValidateToken(token)
		if user == nil {
			jsonOut(w, 401, map[string]string{"error": "Yetkisiz"})
			return
		}

		var input struct {
			MessageID uint `json:"message_id"`
		}
		json.NewDecoder(r.Body).Decode(&input)

		db.Where("id = ? AND username = ?", input.MessageID, user.Username).Delete(&model.ChatMessage{})
		jsonOut(w, 200, map[string]string{"status": "deleted"})
	})

	// ============================================================
	// Okunmamış mesaj sayısı (tek room veya tümü)
	// ============================================================
	http.HandleFunc("/api/unread", func(w http.ResponseWriter, r *http.Request) {
		cors(w)
		if r.Method == http.MethodOptions {
			w.WriteHeader(200)
			return
		}

		token := r.URL.Query().Get("token")
		user := auth.ValidateToken(token)
		if user == nil {
			jsonOut(w, 401, map[string]string{"error": "Yetkisiz"})
			return
		}

		room := r.URL.Query().Get("room")

		// Tek room sorgusu
		if room != "" {
			var count int64
			db.Model(&model.ChatMessage{}).
				Where("room = ? AND username != ? AND is_read = ? AND type IN ?", room, user.Username, false, []string{"message", "media", "voice", "reply"}).
				Count(&count)
			jsonOut(w, 200, map[string]any{"unread": count})
			return
		}

		// Tüm room'lar için okunmamış sayı — GROUP BY room
		type RoomCount struct {
			Room  string `json:"room"`
			Count int64  `json:"count"`
		}
		var results []RoomCount
		db.Model(&model.ChatMessage{}).
			Select("room, COUNT(*) as count").
			Where("username != ? AND is_read = ? AND type IN ?", user.Username, false, []string{"message", "media", "voice", "reply"}).
			Group("room").
			Find(&results)

		// Map olarak dön: { "genel": 3, "test1-test2": 1 }
		counts := make(map[string]int64)
		var total int64
		for _, r := range results {
			counts[r.Room] = r.Count
			total += r.Count
		}
		jsonOut(w, 200, map[string]any{"rooms": counts, "total": total})
	})

	// ============================================================
	// Bildirimler — Son okunmamış mesajlar (bildirim paneli)
	// ============================================================
	http.HandleFunc("/api/notifications", func(w http.ResponseWriter, r *http.Request) {
		cors(w)
		if r.Method == http.MethodOptions {
			w.WriteHeader(200)
			return
		}

		token := r.URL.Query().Get("token")
		user := auth.ValidateToken(token)
		if user == nil {
			jsonOut(w, 401, map[string]string{"error": "Yetkisiz"})
			return
		}

		var messages []model.ChatMessage
		db.Where("username != ? AND is_read = ? AND type IN ?", user.Username, false, []string{"message", "media", "voice", "reply"}).
			Order("created_at DESC").Limit(20).Find(&messages)

		jsonOut(w, 200, messages)
	})

	port := ":8081"
	fmt.Println("=== WhatsApp Clone — Go + MySQL + WebSocket ===")
	fmt.Println("WebSocket:  ws://localhost" + port + "/ws?token=xxx&room=genel")
	fmt.Println("Login:      POST /api/login")
	fmt.Println("Users:      GET  /api/users?token=xxx")
	fmt.Println("Messages:   GET  /api/messages?token=xxx&room=genel")
	fmt.Println("Search:     GET  /api/messages/search?token=xxx&q=hello")
	fmt.Println("Upload:     POST /api/upload?token=xxx")
	fmt.Println("Groups:     GET|POST /api/groups?token=xxx")
	fmt.Println("Online:     GET  /api/online?token=xxx&username=test1")
	fmt.Println("Unread:     GET  /api/unread?token=xxx&room=genel")
	fmt.Println("Port:       " + port)
	fmt.Println("==============================================")

	// uploads klasörünü port numarasıyla logla
	absPath, _ := filepath.Abs("uploads")
	fmt.Println("Uploads:    " + absPath)

	_ = strconv.Itoa(0) // import kullanımı için
	http.ListenAndServe(port, nil)
}

func cors(w http.ResponseWriter) {
	w.Header().Set("Access-Control-Allow-Origin", "*")
	w.Header().Set("Access-Control-Allow-Methods", "GET, POST, DELETE, OPTIONS")
	w.Header().Set("Access-Control-Allow-Headers", "Content-Type, Authorization")
}

func jsonOut(w http.ResponseWriter, status int, data any) {
	w.Header().Set("Content-Type", "application/json")
	w.Header().Set("Access-Control-Allow-Origin", "*")
	w.WriteHeader(status)
	if data != nil {
		json.NewEncoder(w).Encode(data)
	}
}
