package chat

import (
	"encoding/json"
	"go-api/internal/model"
	"net/http"
	"time"

	"gorm.io/gorm"
)

// Laravel karşılığı: AuthController + Sanctum token auth
// WhatsApp'ta: telefon gir → SMS kodu al → doğrula → giriş
// Bizde:       kullanıcı adı gir → token al → token ile bağlan

type AuthHandler struct {
	db *gorm.DB
}

func NewAuthHandler(db *gorm.DB) *AuthHandler {
	return &AuthHandler{db: db}
}

// Login — kullanıcı adı ile giriş, token döner
// Laravel karşılığı: Auth::attempt() + $user->createToken()
//
// POST /api/login
// Body: {"username": "test1"}
// Response: {"username": "test1", "token": "token-test1-xxx"}
func (h *AuthHandler) Login(w http.ResponseWriter, r *http.Request) {
	// CORS preflight — tarayıcı POST'tan önce OPTIONS gönderir
	// Laravel'de config/cors.php bunu otomatik halleder
	if r.Method == http.MethodOptions {
		w.Header().Set("Access-Control-Allow-Origin", "*")
		w.Header().Set("Access-Control-Allow-Methods", "POST, OPTIONS")
		w.Header().Set("Access-Control-Allow-Headers", "Content-Type, Authorization")
		w.WriteHeader(http.StatusOK)
		return
	}

	if r.Method != http.MethodPost {
		jsonResp(w, http.StatusMethodNotAllowed, map[string]string{"error": "Method not allowed"})
		return
	}

	var input struct {
		Username string `json:"username"`
	}

	if err := json.NewDecoder(r.Body).Decode(&input); err != nil {
		jsonResp(w, http.StatusBadRequest, map[string]string{"error": "Geçersiz JSON"})
		return
	}

	// Kullanıcıyı bul — Laravel: ChatUser::where('username', $username)->first()
	var user model.ChatUser
	result := h.db.Where("username = ?", input.Username).First(&user)
	if result.Error != nil {
		jsonResp(w, http.StatusUnauthorized, map[string]string{"error": "Kullanıcı bulunamadı"})
		return
	}

	// Online yap
	now := time.Now()
	h.db.Model(&user).Updates(map[string]any{"is_online": true, "last_seen": now})

	// Token döndür — Laravel: return ['token' => $user->createToken('chat')->plainTextToken]
	jsonResp(w, http.StatusOK, map[string]string{
		"username": user.Username,
		"token":    user.Token,
	})
}

// ValidateToken — Token doğrula, kullanıcıyı döndür
// Laravel karşılığı: auth('sanctum') middleware
func (h *AuthHandler) ValidateToken(token string) *model.ChatUser {
	var user model.ChatUser
	result := h.db.Where("token = ?", token).First(&user)
	if result.Error != nil {
		return nil
	}
	return &user
}

// Me — Token ile kullanıcı bilgisi
// Laravel karşılığı: Route::get('/user', fn() => auth()->user())->middleware('auth:sanctum')
func (h *AuthHandler) Me(w http.ResponseWriter, r *http.Request) {
	if r.Method == http.MethodOptions {
		w.Header().Set("Access-Control-Allow-Origin", "*")
		w.Header().Set("Access-Control-Allow-Methods", "GET, OPTIONS")
		w.Header().Set("Access-Control-Allow-Headers", "Content-Type, Authorization")
		w.WriteHeader(http.StatusOK)
		return
	}

	token := r.Header.Get("Authorization")
	if token == "" {
		token = r.URL.Query().Get("token")
	}

	user := h.ValidateToken(token)
	if user == nil {
		jsonResp(w, http.StatusUnauthorized, map[string]string{"error": "Geçersiz token"})
		return
	}

	jsonResp(w, http.StatusOK, map[string]any{
		"username":  user.Username,
		"is_online": user.IsOnline,
		"last_seen": user.LastSeen,
	})
}

func jsonResp(w http.ResponseWriter, status int, data any) {
	w.Header().Set("Content-Type", "application/json")
	w.Header().Set("Access-Control-Allow-Origin", "*")
	w.Header().Set("Access-Control-Allow-Headers", "Content-Type, Authorization")
	w.WriteHeader(status)
	json.NewEncoder(w).Encode(data)
}
