<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GoChat — WhatsApp Clone</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; height: 100vh; display: flex; background: #111b21; }

        /* Sol Panel */
        .sidebar { width: 350px; background: #111b21; border-right: 1px solid #2a3942; display: flex; flex-direction: column; }
        .sidebar-header { padding: 16px; background: #202c33; display: flex; justify-content: space-between; align-items: center; }
        .sidebar-header h2 { color: #e9edef; font-size: 18px; }
        .sidebar-header .avatar { width: 40px; height: 40px; border-radius: 50%; background: #00a884; display: flex; align-items: center; justify-content: center; color: #fff; font-weight: bold; font-size: 18px; }
        .sidebar-header .logout { color: #8696a0; cursor: pointer; font-size: 13px; }
        .sidebar-header .logout:hover { color: #e74c3c; }

        .room-list { flex: 1; overflow-y: auto; }
        .room-item { padding: 12px 16px; display: flex; align-items: center; gap: 12px; cursor: pointer; border-bottom: 1px solid #2a3942; }
        .room-item:hover, .room-item.active { background: #2a3942; }
        .room-item .room-avatar { width: 48px; height: 48px; border-radius: 50%; background: #00a884; display: flex; align-items: center; justify-content: center; color: #fff; font-weight: bold; font-size: 20px; flex-shrink: 0; }
        .room-item .room-info { flex: 1; }
        .room-item .room-name { color: #e9edef; font-size: 16px; }
        .room-item .room-last { color: #8696a0; font-size: 13px; }

        /* Sag Panel */
        .chat-area { flex: 1; display: flex; flex-direction: column; background: #0b141a; }
        .chat-header { padding: 12px 16px; background: #202c33; display: flex; align-items: center; gap: 12px; }
        .chat-header .room-avatar { width: 40px; height: 40px; border-radius: 50%; background: #00a884; display: flex; align-items: center; justify-content: center; color: #fff; font-weight: bold; }
        .chat-header .info h3 { color: #e9edef; font-size: 16px; }
        .chat-header .info span { color: #8696a0; font-size: 13px; }

        .messages { flex: 1; overflow-y: auto; padding: 20px 60px; display: flex; flex-direction: column; gap: 2px; background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23182229' fill-opacity='0.6'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"); }

        .message { max-width: 65%; padding: 6px 12px 8px; border-radius: 8px; margin-bottom: 2px; }
        .message.mine { align-self: flex-end; background: #005c4b; border-top-right-radius: 0; }
        .message.other { align-self: flex-start; background: #202c33; border-top-left-radius: 0; }
        .message.system { align-self: center; background: #182229; color: #8696a0; font-size: 12px; padding: 4px 16px; border-radius: 6px; }
        .message .sender { font-size: 12px; color: #00a884; font-weight: 500; margin-bottom: 2px; }
        .message .text { color: #e9edef; font-size: 14px; line-height: 1.4; word-wrap: break-word; }
        .message .meta { font-size: 11px; color: #8696a0; text-align: right; margin-top: 2px; }
        .message.mine .meta .check { color: #53bdeb; }

        .date-divider { align-self: center; background: #182229; color: #8696a0; font-size: 12px; padding: 4px 12px; border-radius: 6px; margin: 12px 0; }

        .chat-input { padding: 12px 16px; background: #202c33; display: flex; align-items: center; gap: 12px; }
        .chat-input input { flex: 1; padding: 10px 16px; border-radius: 8px; border: none; background: #2a3942; color: #e9edef; font-size: 15px; outline: none; }
        .chat-input input::placeholder { color: #8696a0; }
        .chat-input button { width: 42px; height: 42px; border-radius: 50%; border: none; background: #00a884; color: #fff; font-size: 20px; cursor: pointer; display: flex; align-items: center; justify-content: center; }
        .chat-input button:hover { background: #06cf9c; }

        /* Login */
        #login-screen { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: #111b21; display: flex; align-items: center; justify-content: center; z-index: 100; }
        .login-box { background: #202c33; padding: 40px; border-radius: 12px; text-align: center; min-width: 380px; }
        .login-box h1 { color: #e9edef; margin-bottom: 4px; }
        .login-box p { color: #8696a0; margin-bottom: 24px; font-size: 14px; }
        .login-box input { width: 100%; padding: 12px 16px; margin-bottom: 12px; border: 1px solid #2a3942; border-radius: 8px; background: #2a3942; color: #e9edef; font-size: 16px; }
        .login-box input::placeholder { color: #8696a0; }
        .login-box input:focus { border-color: #00a884; outline: none; }
        .login-box button { width: 100%; padding: 12px; background: #00a884; color: #fff; border: none; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer; }
        .login-box button:hover { background: #06cf9c; }
        .login-box .error { color: #e74c3c; font-size: 13px; margin-top: 8px; display: none; }
        .login-box .users-hint { color: #8696a0; font-size: 12px; margin-top: 16px; }
        .login-box .users-hint code { color: #00a884; background: #111b21; padding: 2px 6px; border-radius: 4px; }

        .empty-chat { flex: 1; display: flex; align-items: center; justify-content: center; flex-direction: column; color: #8696a0; }

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-thumb { background: #374045; border-radius: 3px; }
    </style>
</head>
<body>

<!-- Login -->
<div id="login-screen">
    <div class="login-box">
        <h1>GoChat</h1>
        <p>Go WebSocket + MySQL + Token Auth</p>
        <input type="text" id="username" placeholder="Kullanici adin" autofocus>
        <button onclick="login()">Giris Yap</button>
        <div class="error" id="login-error"></div>
        <div class="users-hint">
            Kayitli kullanicilar: <code>test1</code> ve <code>test2</code><br>
            <span style="font-size: 11px; color: #667781;">
                Token localStorage'a kaydedilir — F5'te oturum korunur
            </span>
        </div>
    </div>
</div>

<!-- App -->
<div class="sidebar" id="sidebar" style="display:none;">
    <div class="sidebar-header">
        <div style="display:flex; align-items:center; gap:12px;">
            <div class="avatar" id="my-avatar">?</div>
            <h2 id="my-name">GoChat</h2>
        </div>
        <span class="logout" onclick="logout()">Cikis</span>
    </div>
    <div class="room-list" id="room-list">
        <div class="room-item" onclick="joinRoom('genel')" data-room="genel">
            <div class="room-avatar">G</div>
            <div class="room-info">
                <div class="room-name">Genel</div>
                <div class="room-last">Herkes icin</div>
            </div>
        </div>
        <div class="room-item" onclick="joinRoom('test1-test2')" data-room="test1-test2">
            <div class="room-avatar" style="background:#6c5ce7">DM</div>
            <div class="room-info">
                <div class="room-name">test1 & test2</div>
                <div class="room-last">Ozel mesajlasma</div>
            </div>
        </div>
    </div>
</div>

<div class="chat-area" id="chat-area" style="display:none;">
    <div class="empty-chat">
        <p style="font-size: 18px; color: #e9edef;">GoChat</p>
        <p style="font-size: 13px; margin-top: 8px;">Soldan bir sohbet sec</p>
    </div>
</div>

<script>
const GO_API = 'http://localhost:8081';
let ws;
let myUsername = '';
let myToken = '';
let currentRoom = '';

// ============================================================
// Sayfa yuklenince — localStorage'dan token kontrol et
// Laravel karsiligi: Session::has('token') kontrolu
// WhatsApp: telefonda token varsa direkt giris yapar
// ============================================================
window.onload = async function() {
    const savedToken = localStorage.getItem('chat_token');
    const savedUsername = localStorage.getItem('chat_username');

    if (savedToken && savedUsername) {
        // Token gecerli mi kontrol et — Laravel: auth()->check()
        try {
            const res = await fetch(`${GO_API}/api/me?token=${savedToken}`);
            if (res.ok) {
                myToken = savedToken;
                myUsername = savedUsername;
                showApp();
                return;
            }
        } catch(e) {}
        // Token gecersizse temizle
        localStorage.removeItem('chat_token');
        localStorage.removeItem('chat_username');
    }
};

// ============================================================
// Login — Go API'ye kullanici adi gonder, token al
// Laravel karsiligi: Auth::attempt(['username' => $input])
// ============================================================
async function login() {
    const username = document.getElementById('username').value.trim();
    if (!username) return;

    const errorEl = document.getElementById('login-error');

    try {
        const res = await fetch(`${GO_API}/api/login`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ username: username })
        });

        const data = await res.json();

        if (!res.ok) {
            errorEl.textContent = data.error || 'Giris basarisiz';
            errorEl.style.display = 'block';
            return;
        }

        // Token'i localStorage'a kaydet — WhatsApp'in telefonda token saklamasi gibi
        // Laravel: session(['token' => $token])
        myToken = data.token;
        myUsername = data.username;
        localStorage.setItem('chat_token', myToken);
        localStorage.setItem('chat_username', myUsername);

        showApp();
    } catch(e) {
        errorEl.textContent = 'Go Chat Server calisiyor mu? (port 8081)';
        errorEl.style.display = 'block';
    }
}

function showApp() {
    document.getElementById('login-screen').style.display = 'none';
    document.getElementById('sidebar').style.display = 'flex';
    document.getElementById('chat-area').style.display = 'flex';
    document.getElementById('my-avatar').textContent = myUsername[0].toUpperCase();
    document.getElementById('my-name').textContent = myUsername;
}

function logout() {
    localStorage.removeItem('chat_token');
    localStorage.removeItem('chat_username');
    if (ws) ws.close();
    location.reload();
}

// ============================================================
// Odaya katil — WebSocket baglantisi token ile
// Laravel: Echo.join('chat.' + room) — ama Pusher + token gerekir
// Go: direkt WebSocket + token query param
// ============================================================
function joinRoom(room) {
    if (currentRoom === room && ws && ws.readyState === WebSocket.OPEN) return;
    if (ws) ws.close();
    currentRoom = room;

    // Sidebar aktif
    document.querySelectorAll('.room-item').forEach(el => el.classList.remove('active'));
    const el = document.querySelector(`[data-room="${room}"]`);
    if (el) el.classList.add('active');

    // Chat alanini olustur
    const roomLabel = room === 'test1-test2' ? 'test1 & test2 (DM)' : room;
    document.getElementById('chat-area').innerHTML = `
        <div class="chat-header">
            <div class="room-avatar" style="background:#00a884">${room[0].toUpperCase()}</div>
            <div class="info">
                <h3>${roomLabel}</h3>
                <span id="status" style="color:#00a884">Baglaniyor...</span>
            </div>
        </div>
        <div class="messages" id="messages">
            <div class="date-divider">Mesajlar yukleniyor...</div>
        </div>
        <div class="chat-input">
            <input type="text" id="msg-input" placeholder="Mesaj yaz..." onkeydown="if(event.key==='Enter') sendMessage()">
            <button onclick="sendMessage()">&#10148;</button>
        </div>
    `;

    // Gecmisi yukle
    loadHistory(room);

    // WebSocket baglan — TOKEN ile
    ws = new WebSocket(`ws://localhost:8081/ws?token=${encodeURIComponent(myToken)}&room=${encodeURIComponent(room)}`);

    ws.onopen = () => {
        document.getElementById('status').textContent = 'Cevrimici';
        document.getElementById('msg-input').focus();
    };

    ws.onmessage = (event) => {
        const msg = JSON.parse(event.data);
        addMessage(msg);
    };

    ws.onclose = () => {
        const s = document.getElementById('status');
        if (s) { s.textContent = 'Baglanti koptu'; s.style.color = '#e74c3c'; }
    };
}

// Mesaj gecmisini Go API'den yukle (token ile)
async function loadHistory(room) {
    try {
        const res = await fetch(`${GO_API}/api/messages?room=${room}&token=${myToken}`);
        const messages = await res.json();
        const container = document.getElementById('messages');
        container.innerHTML = '';

        if (messages && messages.length > 0) {
            container.innerHTML = '<div class="date-divider">Onceki mesajlar</div>';
            messages.forEach(msg => addMessage({
                type: msg.type,
                username: msg.username,
                content: msg.content,
                time: new Date(msg.created_at).toLocaleTimeString('tr-TR', {hour:'2-digit', minute:'2-digit'})
            }));
            container.innerHTML += '<div class="date-divider">Bugun</div>';
        } else {
            container.innerHTML = '<div class="date-divider">Henuz mesaj yok</div>';
        }
    } catch(e) {
        document.getElementById('messages').innerHTML = '<div class="date-divider">Mesaj gecmisi yuklenemedi</div>';
    }
}

function sendMessage() {
    const input = document.getElementById('msg-input');
    const content = input.value.trim();
    if (!content || !ws) return;
    ws.send(JSON.stringify({ type: 'message', content }));
    input.value = '';
}

function addMessage(msg) {
    const container = document.getElementById('messages');
    if (!container) return;
    const div = document.createElement('div');

    if (msg.type === 'join') {
        div.className = 'message system';
        div.textContent = `${msg.username} sohbete katildi`;
    } else if (msg.type === 'leave') {
        div.className = 'message system';
        div.textContent = `${msg.username} ayrildi`;
    } else {
        const isMine = msg.username === myUsername;
        div.className = `message ${isMine ? 'mine' : 'other'}`;
        div.innerHTML = `
            ${!isMine ? `<div class="sender">${esc(msg.username)}</div>` : ''}
            <div class="text">${esc(msg.content)}</div>
            <div class="meta">${msg.time || ''} ${isMine ? '<span class="check">&#10003;&#10003;</span>' : ''}</div>
        `;
    }

    container.appendChild(div);
    container.scrollTop = container.scrollHeight;
}

function esc(t) { const d = document.createElement('div'); d.textContent = t; return d.innerHTML; }

document.getElementById('username').addEventListener('keydown', e => { if (e.key === 'Enter') login(); });
</script>
</body>
</html>
