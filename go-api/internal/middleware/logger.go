package middleware

import (
	"fmt"
	"net/http"
	"time"
)

// Laravel karşılığı: app/Http/Middleware/
// Laravel'de: php artisan make:middleware LogRequest
//
// Laravel middleware:
// public function handle(Request $request, Closure $next) {
//     Log::info($request->method() . ' ' . $request->path());
//     return $next($request);
// }
//
// Go'da middleware bir fonksiyondur: handler alır, handler döner
// func(next http.Handler) http.Handler

func Logger(next http.Handler) http.Handler {
	return http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		start := time.Now()

		// Laravel'deki $next($request) — bir sonraki middleware/controller'a geç
		next.ServeHTTP(w, r)

		// İstek tamamlandıktan sonra logla
		fmt.Printf("[%s] %s %s %v\n",
			r.Method,
			r.URL.Path,
			r.RemoteAddr,
			time.Since(start),
		)
	})
}

// Laravel: CORS Middleware
// Laravel'de config/cors.php ile ayarlanır
// Go'da kendimiz yazıyoruz
func CORS(next http.Handler) http.Handler {
	return http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		// Laravel'deki config/cors.php karşılığı
		w.Header().Set("Access-Control-Allow-Origin", "*")
		w.Header().Set("Access-Control-Allow-Methods", "GET, POST, PUT, DELETE, OPTIONS")
		w.Header().Set("Access-Control-Allow-Headers", "Content-Type, Authorization")

		// Preflight request (OPTIONS)
		if r.Method == http.MethodOptions {
			w.WriteHeader(http.StatusOK)
			return
		}

		next.ServeHTTP(w, r)
	})
}
