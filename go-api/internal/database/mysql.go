package database

import (
	"fmt"
	"log"

	"gorm.io/driver/mysql"
	"gorm.io/gorm"
)

// Laravel karşılığı: config/database.php + DB facade
// Laravel'de .env'den okur, Go'da da aynısını yapıyoruz
//
// Laravel:
//   DB_CONNECTION=mysql
//   DB_HOST=127.0.0.1
//   DB_DATABASE=golang
//
// Go'da GORM = Eloquent karşılığı

var DB *gorm.DB

type Config struct {
	Host     string
	Port     string
	Database string
	Username string
	Password string
}

// Laravel'deki database bağlantısının Go karşılığı
// Laravel boot sırasında otomatik bağlanır
// Go'da biz açıkça bağlanıyoruz
func Connect(cfg Config) *gorm.DB {
	// Laravel'deki .env -> config('database.connections.mysql') karşılığı
	dsn := fmt.Sprintf("%s:%s@tcp(%s:%s)/%s?charset=utf8mb4&parseTime=True&loc=Local",
		cfg.Username,
		cfg.Password,
		cfg.Host,
		cfg.Port,
		cfg.Database,
	)

	db, err := gorm.Open(mysql.Open(dsn), &gorm.Config{})
	if err != nil {
		log.Fatal("MySQL bağlantı hatası:", err)
	}

	DB = db
	log.Println("MySQL bağlantısı başarılı:", cfg.Database)
	return db
}
