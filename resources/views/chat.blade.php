<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WhatsApp Clone</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><circle cx='50' cy='50' r='45' fill='%2325D366'/><text x='50' y='68' text-anchor='middle' font-size='55' fill='white'>W</text></svg>">
    <style>
        *{margin:0;padding:0;box-sizing:border-box}
        body{font-family:'Segoe UI',sans-serif;height:100vh;display:flex;background:#111b21;color:#e9edef;overflow:hidden}

        /* ===== ANIMATIONS ===== */
        @keyframes fadeInUp{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}
        @keyframes fadeIn{from{opacity:0}to{opacity:1}}
        @keyframes slideInLeft{from{opacity:0;transform:translateX(-30px)}to{opacity:1;transform:translateX(0)}}
        @keyframes slideInRight{from{opacity:0;transform:translateX(30px)}to{opacity:1;transform:translateX(0)}}
        @keyframes scaleIn{from{opacity:0;transform:scale(0.8)}to{opacity:1;transform:scale(1)}}
        @keyframes popIn{from{opacity:0;transform:scale(0.5)}to{opacity:1;transform:scale(1)}}
        @keyframes msgIn{from{opacity:0;transform:translateY(12px) scale(0.97)}to{opacity:1;transform:translateY(0) scale(1)}}
        @keyframes slideUp{from{opacity:0;transform:translateY(100%)}to{opacity:1;transform:translateY(0)}}
        @keyframes typingDot{0%,60%,100%{transform:translateY(0)}30%{transform:translateY(-4px)}}
        @keyframes badgePulse{0%,100%{transform:scale(1)}50%{transform:scale(1.15)}}
        @keyframes shake{0%,100%{transform:translateX(0)}20%,60%{transform:translateX(-4px)}40%,80%{transform:translateX(4px)}}
        @keyframes ripple{to{transform:scale(2.5);opacity:0}}
        @keyframes bellSwing{0%,100%{transform:rotate(0)}25%{transform:rotate(15deg)}50%{transform:rotate(-10deg)}75%{transform:rotate(5deg)}}

        #login{position:fixed;inset:0;background:#111b21;display:flex;align-items:center;justify-content:center;z-index:100;animation:fadeIn 0.4s ease}
        .login-box{background:#202c33;padding:40px;border-radius:12px;text-align:center;min-width:400px;animation:fadeInUp 0.6s ease;transition:transform 0.2s ease,box-shadow 0.2s ease}
        .login-box h1{margin-bottom:4px}
        .login-box p{color:#8696a0;margin-bottom:20px;font-size:14px}
        .login-box input{width:100%;padding:12px;margin-bottom:10px;border:1px solid #2a3942;border-radius:8px;background:#2a3942;color:#e9edef;font-size:16px}
        .login-box input{transition:border-color 0.2s,box-shadow 0.2s}
        .login-box input:focus{border-color:#00a884;outline:none;box-shadow:0 0 0 2px rgba(0,168,132,0.15)}
        .login-box .btn-row{display:flex;gap:8px}
        .login-box button{flex:1;padding:12px;border:none;border-radius:8px;font-size:15px;font-weight:bold;cursor:pointer}
        .login-box .btn-login{background:#00a884;color:#fff;transition:background 0.2s,transform 0.15s}
        .login-box .btn-login:hover{background:#00c896;transform:scale(1.03)}
        .login-box .btn-login:active{transform:scale(0.97)}
        .login-box .btn-register{background:#2a3942;color:#00a884;transition:background 0.2s,transform 0.15s}
        .login-box .btn-register:hover{background:#354550;transform:scale(1.03)}
        .login-box .btn-register:active{transform:scale(0.97)}
        .login-box .err{animation:shake 0.4s ease}
        .login-box .err{color:#e74c3c;font-size:13px;margin-top:8px;display:none}
        .login-box .hint{color:#8696a0;font-size:12px;margin-top:16px}
        .login-box .hint code{color:#00a884;background:#111b21;padding:2px 6px;border-radius:4px}

        .sidebar{width:350px;background:#111b21;border-right:1px solid #2a3942;display:none;flex-direction:column}
        .sb-header{padding:10px 16px;background:#202c33;display:flex;justify-content:space-between;align-items:center}
        .sb-header .left{display:flex;align-items:center;gap:10px}
        .sb-header .av{width:36px;height:36px;border-radius:50%;background:#00a884;display:flex;align-items:center;justify-content:center;font-weight:bold;overflow:hidden;cursor:pointer}
        .sb-header .av img{width:100%;height:100%;object-fit:cover}
        .sb-header .right{display:flex;gap:14px;align-items:center}
        .sb-header .right span{cursor:pointer;font-size:18px;color:#8696a0;transition:color 0.2s,transform 0.2s}
        .sb-header .right span:hover{color:#e9edef;transform:scale(1.15)}
        .search-bar{padding:6px 12px;background:#111b21}
        .search-bar input{width:100%;padding:7px 12px;border-radius:8px;border:none;background:#202c33;color:#e9edef;font-size:13px}
        .search-bar input::placeholder{color:#8696a0}
        .contact-list{flex:1;overflow-y:auto}
        .contact{padding:10px 16px;display:flex;align-items:center;gap:12px;cursor:pointer;border-bottom:1px solid #1a2930;transition:background 0.2s,transform 0.15s}
        .contact:hover,.contact.active{background:#2a3942}
        .contact:active{transform:scale(0.98)}
        .contact .av{width:45px;height:45px;border-radius:50%;background:#00a884;display:flex;align-items:center;justify-content:center;font-weight:bold;font-size:18px;flex-shrink:0;position:relative;overflow:hidden}
        .contact .av img{width:100%;height:100%;object-fit:cover}
        .contact .av .dot{position:absolute;bottom:1px;right:1px;width:10px;height:10px;border-radius:50%;border:2px solid #111b21}
        .contact .av .dot.on{background:#00a884;box-shadow:0 0 6px rgba(0,168,132,0.6)}
        .contact .av .dot.off{background:#8696a0}
        .contact .info{flex:1;min-width:0}
        .contact .info .name{font-size:15px}
        .contact .info .last{color:#8696a0;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .contact .meta{text-align:right;flex-shrink:0;display:flex;flex-direction:column;align-items:flex-end;gap:4px}
        .contact .meta .time{font-size:11px;color:#8696a0}
        .contact .meta .badge{background:#25D366;color:#111b21;font-size:11px;font-weight:bold;padding:2px 7px;border-radius:10px;min-width:20px;text-align:center;animation:popIn 0.3s ease,badgePulse 2s ease infinite}

        .notif-bell{cursor:pointer;font-size:18px;color:#8696a0;position:relative;display:inline-block;transition:color 0.2s}
        .notif-bell:hover{color:#e9edef;animation:bellSwing 0.5s ease}
        .notif-bell .notif-dot{position:absolute;top:-2px;right:-4px;width:18px;height:18px;background:#25D366;color:#111b21;font-size:10px;font-weight:bold;border-radius:50%;display:flex;align-items:center;justify-content:center;line-height:1;animation:popIn 0.3s ease,badgePulse 2s ease infinite}

        .notif-slide{position:fixed;top:0;right:-400px;width:380px;height:100vh;background:#111b21;z-index:100;transition:right 0.3s ease;display:flex;flex-direction:column;box-shadow:-4px 0 20px rgba(0,0,0,0.5)}
        .notif-slide.open{right:0}
        .notif-slide .ns-header{padding:16px 20px;background:#202c33;display:flex;align-items:center;gap:14px}
        .notif-slide .ns-header .ns-back{cursor:pointer;font-size:20px;color:#8696a0}
        .notif-slide .ns-header .ns-back:hover{color:#e9edef}
        .notif-slide .ns-header h3{flex:1;font-size:17px;font-weight:500}
        .notif-slide .ns-header .ns-clear{font-size:12px;color:#25D366;cursor:pointer}
        .notif-slide .ns-header .ns-clear:hover{text-decoration:underline}
        .notif-slide .ns-list{flex:1;overflow-y:auto}
        .notif-slide .ns-item{padding:12px 20px;border-bottom:1px solid #1a2930;cursor:pointer;display:flex;gap:12px;align-items:flex-start;transition:background 0.15s}
        .notif-slide .ns-item:hover{background:#202c33}
        .notif-slide .ns-item .ns-av{width:42px;height:42px;border-radius:50%;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-weight:bold;font-size:16px;overflow:hidden}
        .notif-slide .ns-item .ns-av img{width:100%;height:100%;object-fit:cover}
        .notif-slide .ns-item .ns-body{flex:1;min-width:0}
        .notif-slide .ns-item .ns-body .ns-name{font-size:14px;font-weight:500;color:#e9edef;margin-bottom:2px}
        .notif-slide .ns-item .ns-body .ns-room{font-size:11px;color:#25D366}
        .notif-slide .ns-item .ns-body .ns-text{font-size:13px;color:#8696a0;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .notif-slide .ns-item .ns-meta{flex-shrink:0;text-align:right}
        .notif-slide .ns-item .ns-meta .ns-time{font-size:11px;color:#667781}
        .notif-slide .ns-item .ns-meta .ns-type{font-size:16px;margin-top:4px}
        .notif-slide .ns-empty{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#8696a0;gap:12px}
        .notif-slide .ns-empty span{font-size:48px;opacity:0.3}
        .notif-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.4);z-index:99;transition:opacity 0.3s}
        .notif-overlay.open{display:block;animation:fadeIn 0.3s ease}

        .chat-area{flex:1;display:none;flex-direction:column;background:#0b141a;position:relative}
        .ch-header{padding:10px 16px;background:#202c33;display:flex;align-items:center;gap:12px}
        .ch-header .av{width:36px;height:36px;border-radius:50%;background:#00a884;display:flex;align-items:center;justify-content:center;font-weight:bold;overflow:hidden}
        .ch-header .av img{width:100%;height:100%;object-fit:cover}
        .ch-header .info h3{font-size:15px}
        .ch-header .info span{color:#8696a0;font-size:12px}
        .ch-header .actions{margin-left:auto;display:flex;gap:16px;color:#8696a0}
        .ch-header .actions span{cursor:pointer;font-size:18px}

        .msgs{flex:1;overflow-y:auto;padding:16px 60px;display:flex;flex-direction:column;gap:3px;background-image:url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23182229' fill-opacity='0.6'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E")}
        .msg-row{display:flex;gap:6px;margin-bottom:1px;max-width:75%;align-items:flex-end;animation:msgIn 0.3s ease both}
        .msg-row.mine{align-self:flex-end;flex-direction:row-reverse}
        .msg-row.other{align-self:flex-start}
        .msg-row.sys{align-self:center;max-width:none}
        .msg-row .msg-av{width:28px;height:28px;border-radius:50%;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:bold;overflow:hidden;margin-bottom:2px}
        .msg-row .msg-av img{width:100%;height:100%;object-fit:cover}
        .msg-row.mine .msg-av{display:none}
        .msg{padding:6px 12px 8px;border-radius:8px;position:relative;min-width:80px;flex:1}
        .msg-row.mine .msg{background:#005c4b;border-top-right-radius:0}
        .msg-row.other .msg{background:#202c33;border-top-left-radius:0}
        .msg-row.sys .msg{background:#182229;color:#8696a0;font-size:12px;padding:4px 16px;border-radius:6px;text-align:center}
        .msg .sender{font-size:12px;color:#00a884;font-weight:500;margin-bottom:2px}
        .msg .text{font-size:14px;line-height:1.4;word-wrap:break-word}
        .msg .media img{max-width:280px;border-radius:6px;cursor:pointer}
        .msg .voice-player{display:flex;align-items:center;gap:8px}
        .msg .voice-player audio{height:32px}
        .msg .reply-box{background:rgba(0,0,0,0.2);border-left:3px solid #00a884;padding:4px 8px;border-radius:4px;margin-bottom:4px;font-size:12px;cursor:pointer}
        .msg .reply-box .reply-name{color:#00a884;font-weight:500}
        .msg .reply-box .reply-text{color:#8696a0}
        .msg .meta{font-size:11px;color:#8696a0;text-align:right;margin-top:2px;display:flex;align-items:center;justify-content:flex-end;gap:4px}
        .msg .meta .ticks{color:#8696a0}
        .msg .meta .ticks.read{color:#53bdeb}
        .msg .reactions-bar{display:flex;gap:4px;margin-top:4px;flex-wrap:wrap}
        .msg .reactions-bar .reaction{background:rgba(255,255,255,0.1);border-radius:12px;padding:2px 6px;font-size:13px;cursor:pointer;animation:popIn 0.25s ease;transition:transform 0.15s,background 0.15s}
        .msg .reactions-bar .reaction:hover{background:rgba(255,255,255,0.2);transform:scale(1.2)}
        .msg .msg-actions{position:absolute;top:4px;right:4px;display:none;gap:4px}
        .msg:hover .msg-actions{display:flex;animation:fadeIn 0.2s ease}
        .msg-row:hover .msg-actions{display:flex}
        .msg .msg-actions span{cursor:pointer;font-size:14px;background:#202c33;border-radius:4px;padding:2px 4px}
        .divider{align-self:center;background:#182229;color:#8696a0;font-size:12px;padding:4px 12px;border-radius:6px;margin:12px 0;animation:scaleIn 0.3s ease}
        .typing-ind{align-self:flex-start;color:#8696a0;font-size:13px;font-style:italic;padding:4px 0;animation:fadeIn 0.3s ease}
        .typing-dots span{animation:typingDot 1.2s ease infinite;display:inline-block;font-style:normal}
        .typing-dots span:nth-child(2){animation-delay:0.2s}
        .typing-dots span:nth-child(3){animation-delay:0.4s}

        .ch-input{padding:8px 16px;background:#202c33;display:flex;align-items:center;gap:8px}
        .ch-input .attach{font-size:20px;color:#8696a0;cursor:pointer;transform:rotate(45deg);transition:color 0.2s,transform 0.2s}
        .ch-input .attach:hover{color:#e9edef;transform:rotate(45deg) scale(1.15)}
        .ch-input .mic{font-size:20px;color:#8696a0;cursor:pointer;transition:color 0.2s,transform 0.2s}
        .ch-input .mic:hover{color:#e9edef;transform:scale(1.15)}
        .ch-input .mic.recording{color:#e74c3c;animation:pulse 1s infinite}
        @keyframes pulse{0%,100%{opacity:1}50%{opacity:0.5}}
        .ch-input input[type=text]{flex:1;padding:9px 14px;border-radius:8px;border:2px solid transparent;background:#2a3942;color:#e9edef;font-size:14px;outline:none;transition:border-color 0.2s,box-shadow 0.2s}
        .ch-input input[type=text]:focus{border-color:#00a884;box-shadow:0 0 0 2px rgba(0,168,132,0.1)}
        .ch-input input[type=text]::placeholder{color:#8696a0}
        .ch-input input[type=file]{display:none}
        .ch-input .send{width:38px;height:38px;border-radius:50%;border:none;background:#00a884;color:#fff;font-size:16px;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:background 0.2s,transform 0.15s}
        .ch-input .send:hover{background:#00c896;transform:scale(1.1)}
        .ch-input .send:active{transform:scale(0.9)}
        .reply-preview{display:none;padding:8px 16px;background:#1a2930;border-left:3px solid #00a884;margin:0 16px;border-radius:4px}
        .reply-preview[style*='display: block'],.reply-preview[style*='display:block']{animation:slideUp 0.2s ease}
        .reply-preview .rp-name{color:#00a884;font-size:12px;font-weight:500}
        .reply-preview .rp-text{color:#8696a0;font-size:13px}
        .reply-preview .rp-close{float:right;cursor:pointer;color:#8696a0}

        .emoji-picker{display:none;position:absolute;bottom:60px;right:16px;background:#202c33;border-radius:8px;padding:8px;z-index:20;box-shadow:0 2px 10px rgba(0,0,0,0.3)}
        .emoji-picker.open{display:flex;flex-wrap:wrap;gap:4px;max-width:280px;animation:scaleIn 0.2s ease}
        .emoji-picker span{font-size:22px;cursor:pointer;padding:4px;border-radius:4px;transition:transform 0.15s}
        .emoji-picker span:hover{background:#2a3942;transform:scale(1.25)}

        .modal-bg{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.6);z-index:50;align-items:center;justify-content:center}
        .modal-bg.open{display:flex;animation:fadeIn 0.2s ease}
        .modal{background:#202c33;padding:24px;border-radius:12px;min-width:360px;animation:scaleIn 0.3s ease}
        .modal h3{margin-bottom:16px}
        .modal input{width:100%;padding:10px;margin-bottom:8px;border:1px solid #2a3942;border-radius:8px;background:#2a3942;color:#e9edef}
        .modal label{display:flex;align-items:center;gap:8px;padding:6px 0;color:#e9edef;font-size:14px;cursor:pointer}
        .modal button{width:100%;padding:10px;background:#00a884;color:#fff;border:none;border-radius:8px;font-weight:bold;cursor:pointer;margin-top:8px;transition:background 0.2s,transform 0.15s}
        .modal button:hover{background:#00c896;transform:scale(1.02)}
        .modal button:active{transform:scale(0.97)}

        .profile-modal .avatar-upload{width:100px;height:100px;border-radius:50%;background:#2a3942;margin:0 auto 16px;display:flex;align-items:center;justify-content:center;cursor:pointer;overflow:hidden;font-size:40px}
        .profile-modal .avatar-upload img{width:100%;height:100%;object-fit:cover}

        ::-webkit-scrollbar{width:6px}::-webkit-scrollbar-thumb{background:#374045;border-radius:3px}

        /* ===== MOBILE RESPONSIVE ===== */
        .ch-header .mobile-back{display:none}

        @media(max-width:768px){
            body{flex-direction:column}

            /* Login */
            .login-box{min-width:auto;width:90vw;max-width:400px;padding:24px 20px}
            .login-box h1{font-size:22px}

            /* Sidebar: mobilde tam ekran, varsayılan göster */
            .sidebar{width:100%!important;height:100vh;position:fixed;inset:0;z-index:10;border-right:none}

            /* Chat area: mobilde tam ekran, varsayılan GİZLE */
            .chat-area{position:fixed!important;inset:0;z-index:11;display:none!important}

            /* body.mobile-chat-open → sidebar gizle, chat göster */
            body.mobile-chat-open .sidebar{display:none!important}
            body.mobile-chat-open .chat-area{display:flex!important}

            /* Chat header - geri butonu */
            .ch-header .mobile-back{display:inline-flex!important;cursor:pointer;font-size:20px;color:#8696a0;margin-right:4px}
            .ch-header .mobile-back:hover{color:#e9edef}

            /* Mesajlar */
            .msgs{padding:10px 12px!important}
            .msg-row{max-width:88%}
            .msg .media img{max-width:200px}
            .msg .text{font-size:13px}

            /* Input bar */
            .ch-input{padding:6px 8px;gap:6px}
            .ch-input input[type=text]{padding:8px 10px;font-size:14px}
            .ch-input .send{width:34px;height:34px;font-size:14px}

            /* Bildirim paneli */
            .notif-slide{width:100vw;right:-100vw}
            .notif-slide.open{right:0}

            /* Arama paneli */
            .search-panel{width:100%!important}

            /* Modaller */
            .modal{min-width:auto!important;width:90vw;max-width:360px}

            /* Emoji picker */
            .emoji-picker{right:8px;bottom:56px;max-width:250px}

            /* Welcome screen */
            #welcome-screen h2{font-size:22px!important}
            #welcome-screen p{font-size:13px!important;padding:0 16px}

            /* Kişi listesi */
            .contact{padding:10px 12px}
            .contact .av{width:40px;height:40px;font-size:16px}
            .contact .info .name{font-size:14px}
            .contact .info .last{font-size:12px}

            /* Sidebar header */
            .sb-header{padding:8px 12px}
            .search-bar{padding:4px 10px}

            /* Reply preview */
            .reply-preview{margin:0 8px}
        }

        /* Çok küçük ekranlar (iPhone SE vs.) */
        @media(max-width:380px){
            .login-box{padding:20px 16px}
            .login-box h1{font-size:20px}
            .login-box input{padding:10px;font-size:14px}
            .contact .av{width:36px;height:36px;font-size:14px}
            .msgs{padding:8px 8px!important}
            .msg .text{font-size:12.5px}
        }
    </style>
</head>
<body>

<div id="login">
    <div class="login-box">
        <div style="margin-bottom:16px">
            <svg width="60" height="60" viewBox="0 0 100 100"><circle cx="50" cy="50" r="48" fill="#25D366"/><path d="M68 32c-4.5-4.5-10.5-7-17-7-13.3 0-24 10.8-24 24 0 4.2 1.1 8.3 3.2 12L27 74l13.3-3.5c3.5 1.9 7.4 2.9 11.4 2.9h0c13.2 0 24-10.8 24-24 0-6.4-2.5-12.4-7-16.9zM51.7 67.5c-3.6 0-7.1-1-10.2-2.8l-.7-.4-7.5 2 2-7.3-.5-.8c-2-3.2-3.1-6.9-3.1-10.8 0-11 9-20 20-20 5.3 0 10.3 2.1 14.1 5.9 3.8 3.8 5.9 8.8 5.9 14.1 0 11.1-9 20.1-20 20.1zm11-15c-.6-.3-3.6-1.8-4.1-2-.6-.2-1-.3-1.4.3-.4.6-1.6 2-2 2.4-.4.4-.7.5-1.3.2-.6-.3-2.5-.9-4.8-2.9-1.8-1.6-3-3.5-3.3-4.1-.3-.6 0-.9.3-1.2.3-.3.6-.7.9-1 .3-.4.4-.6.6-1 .2-.4.1-.8 0-1.1-.1-.3-1.4-3.3-1.9-4.6-.5-1.2-1-1-1.4-1h-1.2c-.4 0-1 .1-1.6.8-.5.6-2.1 2.1-2.1 5s2.2 5.8 2.5 6.2c.3.4 4.3 6.5 10.4 9.1 1.4.6 2.6 1 3.5 1.3 1.5.5 2.8.4 3.9.2 1.2-.2 3.6-1.5 4.1-2.9.5-1.4.5-2.6.4-2.9-.2-.3-.6-.5-1.2-.8z" fill="white"/></svg>
        </div>
        <h1 style="color:#25D366">WhatsApp Clone</h1>
        <p>Go + MySQL + WebSocket ile gelistirildi</p>
        <input type="text" id="inp-user" placeholder="Kullanici adi" autofocus>
        <div class="btn-row">
            <button class="btn-login" onclick="doLogin()">Giris Yap</button>
            <button class="btn-register" onclick="doRegister()">Kayit Ol</button>
        </div>
        <div class="err" id="login-err"></div>
        <div class="hint">Mevcut: <code>test1</code> <code>test2</code> veya yeni hesap olustur</div>
    </div>
</div>

<div class="sidebar" id="sidebar">
    <div class="sb-header">
        <div class="left">
            <div class="av" id="my-av" onclick="openProfile()" title="Profil"><span id="my-av-letter">?</span></div>
            <span id="my-name" style="font-size:15px"></span>
        </div>
        <div class="right">
            <div class="notif-bell" title="Bildirimler" onclick="toggleNotifPanel()">&#128276;<div class="notif-dot" id="notif-count" style="display:none">0</div></div>
            <span title="Yeni Grup" onclick="openGroupModal()">&#128101;</span>
            <span title="Cikis" onclick="logout()">&#9211;</span>
        </div>
    </div>
    <div class="search-bar"><input type="text" placeholder="Ara..." id="sb-search" oninput="filterContacts(this.value)"></div>
    <div class="contact-list" id="contacts"></div>
</div>

<div class="chat-area" id="chat-area">
    <div id="welcome-screen" style="flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#8696a0;gap:16px;text-align:center">
        <svg width="80" height="80" viewBox="0 0 100 100"><circle cx="50" cy="50" r="48" fill="#25D366" opacity="0.15"/><path d="M68 32c-4.5-4.5-10.5-7-17-7-13.3 0-24 10.8-24 24 0 4.2 1.1 8.3 3.2 12L27 74l13.3-3.5c3.5 1.9 7.4 2.9 11.4 2.9h0c13.2 0 24-10.8 24-24 0-6.4-2.5-12.4-7-16.9zM51.7 67.5c-3.6 0-7.1-1-10.2-2.8l-.7-.4-7.5 2 2-7.3-.5-.8c-2-3.2-3.1-6.9-3.1-10.8 0-11 9-20 20-20 5.3 0 10.3 2.1 14.1 5.9 3.8 3.8 5.9 8.8 5.9 14.1 0 11.1-9 20.1-20 20.1zm11-15c-.6-.3-3.6-1.8-4.1-2-.6-.2-1-.3-1.4.3-.4.6-1.6 2-2 2.4-.4.4-.7.5-1.3.2-.6-.3-2.5-.9-4.8-2.9-1.8-1.6-3-3.5-3.3-4.1-.3-.6 0-.9.3-1.2.3-.3.6-.7.9-1 .3-.4.4-.6.6-1 .2-.4.1-.8 0-1.1-.1-.3-1.4-3.3-1.9-4.6-.5-1.2-1-1-1.4-1h-1.2c-.4 0-1 .1-1.6.8-.5.6-2.1 2.1-2.1 5s2.2 5.8 2.5 6.2c.3.4 4.3 6.5 10.4 9.1 1.4.6 2.6 1 3.5 1.3 1.5.5 2.8.4 3.9.2 1.2-.2 3.6-1.5 4.1-2.9.5-1.4.5-2.6.4-2.9-.2-.3-.6-.5-1.2-.8z" fill="#25D366" opacity="0.4"/></svg>
        <h2 style="color:#e9edef;font-weight:300;font-size:28px">WhatsApp Clone</h2>
        <p style="max-width:400px;line-height:1.6">Mesajlarini hizli ve guvenli bir sekilde gonder.<br>Soldaki listeden bir sohbet sec ve baslayalim.</p>
        <p style="font-size:12px;margin-top:16px;color:#667781">Go + MySQL + WebSocket ile gelistirildi</p>
    </div>
</div>

<!-- Profil Modal -->
<div class="modal-bg" id="profile-modal" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="modal profile-modal">
        <h3>Profil</h3>
        <div class="avatar-upload" id="avatar-preview" onclick="document.getElementById('avatar-file').click()">
            <span id="avatar-letter">?</span>
        </div>
        <input type="file" id="avatar-file" accept="image/*" onchange="uploadAvatar(this)" style="display:none">
        <p style="text-align:center;color:#8696a0;font-size:12px;margin-bottom:12px">Fotograf degistirmek icin tikla</p>
        <input type="text" id="status-input" placeholder="Durum mesajin">
        <button onclick="updateProfile()">Kaydet</button>
    </div>
</div>

<!-- Bildirim Paneli — Sağdan kayan -->
<div class="notif-overlay" id="notif-overlay" onclick="closeNotifPanel()"></div>
<div class="notif-slide" id="notif-panel">
    <div class="ns-header">
        <span class="ns-back" onclick="closeNotifPanel()">&#10094;</span>
        <h3>Bildirimler</h3>
        <span class="ns-clear" onclick="markAllRead()">Tumunu oku</span>
    </div>
    <div class="ns-list" id="notif-list"></div>
</div>

<!-- Grup Modal -->
<div class="modal-bg" id="group-modal" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="modal">
        <h3>Yeni Grup</h3>
        <input type="text" id="grp-name" placeholder="Grup adi">
        <div id="grp-users"></div>
        <button onclick="createGroup()">Olustur</button>
    </div>
</div>

<script>
const API=window.location.hostname==='localhost'||window.location.hostname==='127.0.0.1'?'http://localhost:8081':window.location.origin;
let ws,myUser='',myToken='',myAvatar=null,curRoom='',allUsers=[],typingTimer,replyTo=null,mediaRecorder,audioChunks=[];
let unreadCounts={},notifications=[],unreadInterval=null;

// ========== AUTH ==========
window.onload=async()=>{
    const t=localStorage.getItem('ct'),u=localStorage.getItem('cu');
    if(t&&u){try{const r=await fetch(`${API}/api/me?token=${t}`);if(r.ok){const d=await r.json();myToken=t;myUser=u;myAvatar=d.avatar;showApp();return}}catch(e){}}
};

async function doLogin(){await auth('login')}
async function doRegister(){await auth('register')}

async function auth(endpoint){
    const u=document.getElementById('inp-user').value.trim();if(!u)return;
    const err=document.getElementById('login-err');
    try{
        const r=await fetch(`${API}/api/${endpoint}`,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({username:u})});
        const d=await r.json();
        if(!r.ok){err.textContent=d.error;err.style.display='block';return}
        myToken=d.token;myUser=d.username;myAvatar=d.avatar||null;
        localStorage.setItem('ct',myToken);localStorage.setItem('cu',myUser);
        showApp();
    }catch(e){err.textContent='Go server calisiyor mu? (8081)';err.style.display='block'}
}

function logout(){localStorage.clear();if(ws)ws.close();location.reload()}

async function showApp(){
    document.getElementById('login').style.display='none';
    document.getElementById('sidebar').style.display='flex';
    document.getElementById('chat-area').style.display='flex';
    // Mobilde: sidebar göster, chat gizle (body class ile kontrol)
    document.body.classList.remove('mobile-chat-open');
    setAvatar('my-av',myUser,myAvatar);
    document.getElementById('my-name').textContent=myUser;
    await loadContacts();
    await loadUnreadCounts();
    await loadNotifications();
    // Her 10 saniyede bir unread güncelle
    if(unreadInterval)clearInterval(unreadInterval);
    unreadInterval=setInterval(()=>{loadUnreadCounts();loadNotifications()},10000);
}

function setAvatar(elId,name,url){
    const el=document.getElementById(elId);if(!el)return;
    if(url){el.innerHTML=`<img src="${API}${url}">`}
    else{el.innerHTML=`<span>${name[0].toUpperCase()}</span>`}
}

// ========== PROFILE ==========
function openProfile(){
    document.getElementById('profile-modal').classList.add('open');
    const prev=document.getElementById('avatar-preview');
    if(myAvatar)prev.innerHTML=`<img src="${API}${myAvatar}">`;
    else prev.innerHTML=`<span style="font-size:40px">${myUser[0].toUpperCase()}</span>`;
}

async function uploadAvatar(input){
    const file=input.files[0];if(!file)return;
    const form=new FormData();form.append('avatar',file);
    const r=await fetch(`${API}/api/avatar?token=${myToken}`,{method:'POST',body:form});
    const d=await r.json();
    if(d.avatar){myAvatar=d.avatar;setAvatar('my-av',myUser,myAvatar);
        document.getElementById('avatar-preview').innerHTML=`<img src="${API}${myAvatar}">`}
}

async function updateProfile(){
    const status=document.getElementById('status-input').value;
    if(status)await fetch(`${API}/api/profile?token=${myToken}`,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({status_text:status})});
    document.getElementById('profile-modal').classList.remove('open');
}

// ========== CONTACTS ==========
async function loadContacts(){
    try{const r=await fetch(`${API}/api/users?token=${myToken}`);allUsers=await r.json()||[]}catch(e){allUsers=[]}
    renderContacts();
}

function renderContacts(){
    const el=document.getElementById('contacts');
    const genelCount=unreadCounts['genel']||0;
    let html=`<div class="contact" style="animation:slideInLeft 0.3s ease both;animation-delay:0.05s" data-room="genel" onclick="joinRoom('genel','Genel',null)" data-name="genel">
        <div class="av" style="background:#6c5ce7"><span>G</span></div>
        <div class="info"><div class="name">Genel</div><div class="last">Herkes icin</div></div>
        <div class="meta">${genelCount>0?`<span class="badge">${genelCount}</span>`:''}</div></div>`;

    allUsers.filter(u=>u.username!==myUser).forEach((u,i)=>{
        const room=getDMRoom(u.username);
        const count=unreadCounts[room]||0;
        const delay=((i+1)*0.05+0.05).toFixed(2);
        html+=`<div class="contact" style="animation:slideInLeft 0.3s ease both;animation-delay:${delay}s" data-room="${room}" onclick="joinRoom('${room}','${esc(u.username)}','${u.avatar||''}')" data-name="${u.username}">
            <div class="av" style="background:${col(u.username)}">${u.avatar?`<img src="${API}${u.avatar}">`:`<span>${u.username[0].toUpperCase()}</span>`}
                <div class="dot ${u.is_online?'on':'off'}"></div>
            </div>
            <div class="info">
                <div class="name">${esc(u.username)}</div>
                <div class="last">${u.is_online?'Cevrimici':u.last_seen?'Son: '+new Date(u.last_seen).toLocaleTimeString('tr-TR',{hour:'2-digit',minute:'2-digit'}):u.status_text||''}</div>
            </div>
            <div class="meta">${count>0?`<span class="badge">${count}</span>`:''}</div></div>`;
    });
    el.innerHTML=html;
    // Aktif sohbeti tekrar işaretle
    if(curRoom)document.querySelectorAll('.contact').forEach(c=>c.classList.toggle('active',c.dataset.room===curRoom));
}

function filterContacts(q){document.querySelectorAll('.contact').forEach(c=>{c.style.display=c.dataset.name.includes(q.toLowerCase())?'flex':'none'})}
function getDMRoom(o){return [myUser,o].sort().join('-')}

// ========== CHAT ==========
function joinRoom(room,label,avatar){
    if(curRoom===room&&ws&&ws.readyState===WebSocket.OPEN)return;
    if(ws)ws.close();curRoom=room;replyTo=null;
    document.querySelectorAll('.contact').forEach(c=>c.classList.toggle('active',c.dataset.room===room));

    // Mobilde: chat göster, sidebar gizle
    document.body.classList.add('mobile-chat-open');

    const avHtml=avatar?`<img src="${API}${avatar}">`:`<span>${(label||room)[0].toUpperCase()}</span>`;

    document.getElementById('chat-area').innerHTML=`
        <div class="ch-header">
            <span class="mobile-back" onclick="mobileBack()">&#10094;</span>
            <div class="av" style="background:${col(label||room)}">${avHtml}</div>
            <div class="info"><h3>${esc(label||room)}</h3><span id="ch-status">Baglaniyor...</span></div>
            <div class="actions"><span title="Ara" onclick="openSearch()">&#128269;</span></div>
        </div>
        <div class="msgs" id="msgs"></div>
        <div class="reply-preview" id="reply-preview"><span class="rp-close" onclick="cancelReply()">&#10005;</span><div class="rp-name" id="rp-name"></div><div class="rp-text" id="rp-text"></div></div>
        <div class="ch-input">
            <label class="attach" title="Dosya">&#128206;<input type="file" id="file-inp" accept="image/*,.pdf,.doc,.zip" onchange="uploadFile(this)"></label>
            <input type="text" id="msg-inp" placeholder="Mesaj yaz..." onkeydown="if(event.key==='Enter')sendMsg()" oninput="sendTyping()">
            <span class="mic" id="mic-btn" title="Sesli mesaj" onclick="toggleRecording()">&#127908;</span>
            <button class="send" onclick="sendMsg()">&#10148;</button>
        </div>
        <div class="emoji-picker" id="emoji-picker"></div>
        <div class="search-panel" id="search-panel" style="position:absolute;right:0;top:0;width:300px;height:100%;background:#111b21;border-left:1px solid #2a3942;z-index:10;display:none;flex-direction:column">
            <div style="padding:12px;background:#202c33;display:flex;align-items:center;gap:12px"><span style="cursor:pointer" onclick="closeSearch()">&#10005;</span><b>Mesaj Ara</b></div>
            <input type="text" style="margin:8px;padding:8px;border-radius:8px;border:none;background:#202c33;color:#e9edef" placeholder="Ara..." oninput="doSearch(this.value)">
            <div id="search-results" style="flex:1;overflow-y:auto;padding:8px"></div>
        </div>
    `;

    fetch(`${API}/api/messages/read?token=${myToken}`,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({room})})
        .then(()=>{delete unreadCounts[room];updateUnreadBadges();loadUnreadCounts()});
    loadHistory(room);
    connectWs(room);
}

function connectWs(room){
    ws=new WebSocket(`${API.replace(/^http/,'ws')}/ws?token=${encodeURIComponent(myToken)}&room=${encodeURIComponent(room)}`);
    ws.onopen=()=>{const s=document.getElementById('ch-status');if(s)s.textContent='Cevrimici';document.getElementById('msg-inp')?.focus()};
    ws.onmessage=e=>{handleMsg(JSON.parse(e.data))};
    ws.onclose=()=>{const s=document.getElementById('ch-status');if(s){s.textContent='Baglanti koptu';s.style.color='#e74c3c'}};
}

async function loadHistory(room){
    const c=document.getElementById('msgs');if(!c)return;
    try{
        const r=await fetch(`${API}/api/messages?room=${room}&token=${myToken}`);
        const msgs=await r.json();c.innerHTML='';
        if(msgs&&msgs.length){msgs.forEach(m=>addMsg({type:m.type,username:m.username,content:m.content,time:new Date(m.created_at).toLocaleTimeString('tr-TR',{hour:'2-digit',minute:'2-digit'}),message_id:m.id,is_read:m.is_read,media_url:m.media_url,media_type:m.media_type,reply_to:m.reply_to,reactions:m.reactions}))}
        else{c.innerHTML='<div class="divider">Henuz mesaj yok</div>'}
    }catch(e){if(c)c.innerHTML='<div class="divider">Yuklenemedi</div>'}
}

function handleMsg(msg){
    if(msg.type==='typing'){showTyping(msg.username);return}
    if(msg.type==='stop_typing'){hideTyping();return}
    if(msg.type==='delete'){removeMsg(msg.message_id);return}
    if(msg.type==='read'){markRead(msg.message_id);return}
    if(msg.type==='reaction'){updateReaction(msg);return}
    addMsg(msg);
    if(['message','media','voice','reply'].includes(msg.type)&&msg.username!==myUser){
        playNotifSound();
        addLiveNotification(msg);
        loadUnreadCounts();
        showBrowserNotification(msg);
    }
}

function getUserAvatar(username){
    const u=allUsers.find(x=>x.username===username);
    return u&&u.avatar?u.avatar:null;
}

function addMsg(msg){
    const c=document.getElementById('msgs');if(!c)return;
    const row=document.createElement('div');

    if(msg.type==='join'){row.className='msg-row sys';row.innerHTML=`<div class="msg">${esc(msg.username)} katildi</div>`}
    else if(msg.type==='leave'){row.className='msg-row sys';row.innerHTML=`<div class="msg">${esc(msg.username)} ayrildi</div>`}
    else{
        const mine=msg.username===myUser;
        row.className=`msg-row ${mine?'mine':'other'}`;

        // Avatar HTML
        const av=getUserAvatar(msg.username);
        const avHtml=mine?'':`<div class="msg-av" style="background:${col(msg.username)}">${av?`<img src="${API}${av}">`:`<span>${msg.username[0].toUpperCase()}</span>`}</div>`;

        let replyHtml='';
        if(msg.reply_to){replyHtml=`<div class="reply-box"><div class="reply-name">${esc(msg.reply_to.username)}</div><div class="reply-text">${esc(msg.reply_to.content||'').substring(0,50)}</div></div>`}
        else if(msg.reply_text){replyHtml=`<div class="reply-box"><div class="reply-name">${esc(msg.reply_user||'')}</div><div class="reply-text">${esc(msg.reply_text).substring(0,50)}</div></div>`}

        let media='';
        if(msg.media_url){
            if(msg.media_type==='image')media=`<div class="media"><img src="${API}${msg.media_url}" onclick="window.open('${API}${msg.media_url}')"></div>`;
            else if(msg.media_type==='voice')media=`<div class="voice-player">&#127908;<audio controls src="${API}${msg.media_url}"></audio></div>`;
            else media=`<div class="media"><a href="${API}${msg.media_url}" target="_blank" style="color:#53bdeb">&#128206; Dosya</a></div>`;
        }
        if(msg.voice_data)media=`<div class="voice-player">&#127908;<audio controls src="${msg.voice_data}"></audio></div>`;

        const ticks=mine?`<span class="ticks ${msg.is_read?'read':''}">${msg.is_read?'✓✓':'✓✓'}</span>`:'';
        const reactions=msg.reactions&&msg.reactions.length?`<div class="reactions-bar">${msg.reactions.map(r=>`<span class="reaction" onclick="react(${msg.message_id},'${r.emoji}')">${r.emoji}</span>`).join('')}</div>`:'';

        const actions=msg.message_id?`<div class="msg-actions">
            <span title="Yanit" onclick="setReply(${msg.message_id},'${esc(msg.username)}','${esc((msg.content||'').substring(0,50))}')">&#8617;</span>
            <span title="Tepki" onclick="showEmojis(${msg.message_id})">&#128515;</span>
            ${mine?`<span title="Sil" onclick="deleteMsg(${msg.message_id})">&#128465;</span>`:''}
        </div>`:'';

        const msgDiv=`<div class="msg" ${msg.message_id?`id="msg-${msg.message_id}"`:''}>${replyHtml}${!mine?`<div class="sender" style="color:${col(msg.username)}">${esc(msg.username)}</div>`:''}${media}${msg.content?`<div class="text">${esc(msg.content)}</div>`:''}
        <div class="meta">${msg.time||''} ${ticks}</div>${reactions}${actions}</div>`;

        row.innerHTML=`${avHtml}${msgDiv}`;
    }
    c.appendChild(row);c.scrollTop=c.scrollHeight;
}

// ========== TYPING ==========
function sendTyping(){if(!ws)return;ws.send(JSON.stringify({type:'typing'}));clearTimeout(typingTimer);typingTimer=setTimeout(()=>{ws.send(JSON.stringify({type:'stop_typing'}))},2000)}
function showTyping(u){if(u===myUser)return;let el=document.getElementById('typing-ind');if(!el){el=document.createElement('div');el.id='typing-ind';el.className='typing-ind';document.getElementById('msgs')?.appendChild(el)}el.innerHTML=`${esc(u)} yaziyor<span class="typing-dots"><span>.</span><span>.</span><span>.</span></span>`;const s=document.getElementById('ch-status');if(s)s.innerHTML=`${esc(u)} yaziyor<span class="typing-dots"><span>.</span><span>.</span><span>.</span></span>`}
function hideTyping(){document.getElementById('typing-ind')?.remove();const s=document.getElementById('ch-status');if(s)s.textContent='Cevrimici'}
function handleKey(e){if(e.key==='Enter')sendMsg()}

// ========== SEND ==========
function sendMsg(){
    const inp=document.getElementById('msg-inp');const txt=inp.value.trim();if(!txt||!ws)return;
    const data={type:replyTo?'reply':'message',content:txt};
    if(replyTo){data.reply_to_id=replyTo.id;data.reply_text=replyTo.text;data.reply_user=replyTo.user}
    ws.send(JSON.stringify(data));inp.value='';cancelReply();
    ws.send(JSON.stringify({type:'stop_typing'}));
}

// ========== REPLY ==========
function setReply(id,user,text){
    replyTo={id,user,text};
    const rp=document.getElementById('reply-preview');rp.style.display='block';
    document.getElementById('rp-name').textContent=user;
    document.getElementById('rp-text').textContent=text;
    document.getElementById('msg-inp')?.focus();
}
function cancelReply(){replyTo=null;const rp=document.getElementById('reply-preview');if(rp)rp.style.display='none'}

// ========== REACTION ==========
const emojis=['👍','❤️','😂','😮','😢','🙏','🔥','👏','🎉','💯'];
function showEmojis(msgId){
    const el=document.getElementById('emoji-picker');
    el.innerHTML=emojis.map(e=>`<span onclick="react(${msgId},'${e}')">${e}</span>`).join('');
    el.classList.toggle('open');
}
function react(msgId,emoji){
    if(ws)ws.send(JSON.stringify({type:'reaction',message_id:msgId,emoji}));
    document.getElementById('emoji-picker')?.classList.remove('open');
}
function updateReaction(msg){
    // Reload reactions for simplicity
    const el=document.getElementById(`msg-${msg.message_id}`);
    if(!el)return;
    let bar=el.querySelector('.reactions-bar');
    if(!bar){bar=document.createElement('div');bar.className='reactions-bar';el.appendChild(bar)}
    const existing=bar.querySelector(`[data-emoji="${msg.emoji}"]`);
    if(existing)existing.remove();
    else{const s=document.createElement('span');s.className='reaction';s.dataset.emoji=msg.emoji;s.onclick=()=>react(msg.message_id,msg.emoji);s.textContent=msg.emoji;bar.appendChild(s)}
}

// ========== MEDIA ==========
async function uploadFile(input){
    const file=input.files[0];if(!file)return;
    const form=new FormData();form.append('file',file);
    try{const r=await fetch(`${API}/api/upload?token=${myToken}`,{method:'POST',body:form});const d=await r.json();
    if(d.url&&ws)ws.send(JSON.stringify({type:'media',content:file.name,media_url:d.url,media_type:d.media_type}))}catch(e){alert('Upload basarisiz')}
    input.value='';
}

// ========== VOICE ==========
function toggleRecording(){
    const btn=document.getElementById('mic-btn');
    if(mediaRecorder&&mediaRecorder.state==='recording'){mediaRecorder.stop();btn.classList.remove('recording');return}
    navigator.mediaDevices.getUserMedia({audio:true}).then(stream=>{
        audioChunks=[];mediaRecorder=new MediaRecorder(stream);
        mediaRecorder.ondataavailable=e=>{audioChunks.push(e.data)};
        mediaRecorder.onstop=async()=>{
            stream.getTracks().forEach(t=>t.stop());
            const blob=new Blob(audioChunks,{type:'audio/webm'});
            const form=new FormData();form.append('voice',blob,'voice.webm');
            try{const r=await fetch(`${API}/api/voice?token=${myToken}`,{method:'POST',body:form});const d=await r.json();
            if(d.url&&ws)ws.send(JSON.stringify({type:'voice',content:'Sesli mesaj',media_url:d.url,media_type:'voice'}))}catch(e){}
        };
        mediaRecorder.start();btn.classList.add('recording');
    }).catch(()=>alert('Mikrofon izni gerekli'));
}

// ========== DELETE ==========
function deleteMsg(id){if(!confirm('Silinsin mi?'))return;if(ws)ws.send(JSON.stringify({type:'delete',message_id:id}))}
function removeMsg(id){const el=document.getElementById(`msg-${id}`);if(el){const row=el.closest('.msg-row');if(row){row.style.transition='opacity 0.3s,transform 0.3s';row.style.opacity='0';row.style.transform='scale(0.9)';setTimeout(()=>{row.className='msg-row sys';row.innerHTML='<div class="msg">&#128465; Mesaj silindi</div>';row.style.opacity='1';row.style.transform='scale(1)'},300)}else{el.style.transition='opacity 0.3s';el.style.opacity='0';setTimeout(()=>{el.className='msg sys';el.innerHTML='&#128465; Mesaj silindi';el.style.opacity='1'},300)}}}
function markRead(id){const el=document.getElementById(`msg-${id}`);if(el){const t=el.querySelector('.ticks');if(t)t.classList.add('read')}}

// ========== SEARCH ==========
function openSearch(){const p=document.getElementById('search-panel');p.style.display='flex'}
function closeSearch(){document.getElementById('search-panel').style.display='none'}
async function doSearch(q){if(q.length<2)return;try{const r=await fetch(`${API}/api/messages/search?token=${myToken}&q=${encodeURIComponent(q)}&room=${curRoom}`);const msgs=await r.json();
document.getElementById('search-results').innerHTML=(msgs||[]).map(m=>`<div style="padding:8px;border-bottom:1px solid #2a3942;font-size:13px"><div style="color:#00a884;font-size:12px">${esc(m.username)}</div>${esc(m.content)}</div>`).join('')||'<div style="padding:12px;color:#8696a0">Sonuc yok</div>'}catch(e){}}

// ========== GROUP ==========
function openGroupModal(){document.getElementById('group-modal').classList.add('open');document.getElementById('grp-users').innerHTML=allUsers.filter(u=>u.username!==myUser).map(u=>`<label><input type="checkbox" value="${u.id}"> ${u.username}</label>`).join('')}
async function createGroup(){const name=document.getElementById('grp-name').value.trim();if(!name)return;const ids=[...document.querySelectorAll('#grp-users input:checked')].map(c=>parseInt(c.value));
try{const r=await fetch(`${API}/api/groups?token=${myToken}`,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({name,member_ids:ids})});const g=await r.json();document.getElementById('group-modal').classList.remove('open');await loadContacts();joinRoom('group-'+g.slug,g.name,null)}catch(e){}}

// ========== UTILS ==========
function esc(t){if(!t)return'';const d=document.createElement('div');d.textContent=t;return d.innerHTML}
function col(n){const c=['#00a884','#6c5ce7','#e74c3c','#f39c12','#3498db','#e84393','#00b894','#fd79a8'];let h=0;for(let i=0;i<n.length;i++)h=((h<<5)-h)+n.charCodeAt(i);return c[Math.abs(h)%c.length]}

// ========== MOBILE BACK ==========
function mobileBack(){
    document.body.classList.remove('mobile-chat-open');
}

document.getElementById('inp-user').addEventListener('keydown',e=>{if(e.key==='Enter')doLogin()});
setInterval(async()=>{if(myToken){await loadContacts();loadUnreadCounts()}},30000);

// ========== NOTIFICATION SYSTEM ==========

// Bildirim sesi — WhatsApp tarzı kısa "ting"
const notifAudioCtx=new (window.AudioContext||window.webkitAudioContext)();
function playNotifSound(){
    try{
        const o=notifAudioCtx.createOscillator(),g=notifAudioCtx.createGain();
        o.connect(g);g.connect(notifAudioCtx.destination);
        o.frequency.setValueAtTime(880,notifAudioCtx.currentTime);
        o.frequency.setValueAtTime(1200,notifAudioCtx.currentTime+0.05);
        g.gain.setValueAtTime(0.3,notifAudioCtx.currentTime);
        g.gain.exponentialRampToValueAtTime(0.01,notifAudioCtx.currentTime+0.15);
        o.start(notifAudioCtx.currentTime);o.stop(notifAudioCtx.currentTime+0.15);
    }catch(e){}
}

// Okunmamış sayıları yükle
async function loadUnreadCounts(){
    if(!myToken)return;
    try{
        const r=await fetch(`${API}/api/unread?token=${myToken}`);
        const d=await r.json();
        unreadCounts=d.rooms||{};
        updateUnreadBadges();
        updateNotifCount(d.total||0);
    }catch(e){}
}

// Sidebar badge'lerini güncelle
function updateUnreadBadges(){
    document.querySelectorAll('.contact').forEach(c=>{
        const room=c.dataset.room;
        const count=unreadCounts[room]||0;
        let meta=c.querySelector('.meta');
        if(!meta){meta=document.createElement('div');meta.className='meta';c.appendChild(meta)}
        meta.innerHTML=count>0?`<span class="badge">${count>99?'99+':count}</span>`:'';
    });
}

// Bildirim sayacı güncelle
function updateNotifCount(total){
    const el=document.getElementById('notif-count');
    if(!el)return;
    if(total>0){el.textContent=total>99?'99+':total;el.style.display='inline-block';
        document.title=`(${total}) WhatsApp Clone`}
    else{el.style.display='none';document.title='WhatsApp Clone'}
}

// Bildirimleri yükle
async function loadNotifications(){
    if(!myToken)return;
    try{
        const r=await fetch(`${API}/api/notifications?token=${myToken}`);
        notifications=await r.json()||[];
        renderNotifications();
    }catch(e){}
}

// Bildirim panelini render et
function renderNotifications(){
    const list=document.getElementById('notif-list');
    if(!list)return;
    if(!notifications.length){
        list.innerHTML='<div class="ns-empty"><span>&#128276;</span><p>Bildirim yok</p><p style="font-size:12px">Yeni mesajlar burada gorunecek</p></div>';
        return;
    }
    list.innerHTML=notifications.map(n=>{
        const av=getUserAvatar(n.username);
        const avHtml=av?`<img src="${API}${av}">`:`<span>${(n.username||'?')[0].toUpperCase()}</span>`;
        const time=new Date(n.created_at).toLocaleTimeString('tr-TR',{hour:'2-digit',minute:'2-digit'});
        const typeIcon=n.type==='voice'?'&#127908;':n.type==='media'?'&#128247;':'&#128172;';
        const text=n.type==='voice'?'Sesli mesaj':n.type==='media'?'Medya gonderdi':esc((n.content||'').substring(0,50));
        const roomLabel=n.room==='genel'?'Genel':n.room.replace(myUser,'').replace(/-/g,'');
        return `<div class="ns-item" onclick="goToNotif('${esc(n.room)}','${esc(roomLabel)}')">
            <div class="ns-av" style="background:${col(n.username)}">${avHtml}</div>
            <div class="ns-body">
                <div class="ns-name">${esc(n.username)}</div>
                <div class="ns-room">${esc(roomLabel)}</div>
                <div class="ns-text">${text}</div>
            </div>
            <div class="ns-meta">
                <div class="ns-time">${time}</div>
                <div class="ns-type">${typeIcon}</div>
            </div>
        </div>`
    }).join('');
}

// Bildirime tıklayınca sohbete git
function goToNotif(room,label){
    const av=getUserAvatar(label);
    closeNotifPanel();
    joinRoom(room,label,av||'');
}

// Bildirim panelini aç
function toggleNotifPanel(){
    const panel=document.getElementById('notif-panel');
    const overlay=document.getElementById('notif-overlay');
    panel.classList.add('open');
    overlay.classList.add('open');
    loadNotifications();
}

// Bildirim panelini kapat
function closeNotifPanel(){
    document.getElementById('notif-panel').classList.remove('open');
    document.getElementById('notif-overlay').classList.remove('open');
}

// Tümünü okundu işaretle
async function markAllRead(){
    if(!myToken)return;
    // Tüm room'lardaki mesajları okundu yap
    const rooms=Object.keys(unreadCounts);
    for(const room of rooms){
        await fetch(`${API}/api/messages/read?token=${myToken}`,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({room})});
    }
    await loadUnreadCounts();
    await loadNotifications();
}

// Gerçek zamanlı bildirim ekleme (WebSocket'ten gelen)
function addLiveNotification(msg){
    notifications.unshift({username:msg.username,content:msg.content,room:msg.room||curRoom,type:msg.type,created_at:new Date().toISOString()});
    if(notifications.length>20)notifications=notifications.slice(0,20);
    renderNotifications();
}

// Tarayıcı bildirimi (masaüstü)
function showBrowserNotification(msg){
    if(!('Notification' in window))return;
    if(Notification.permission==='granted'){
        const icon=getUserAvatar(msg.username);
        const body=msg.type==='voice'?'Sesli mesaj':msg.type==='media'?'Medya gonderdi':(msg.content||'').substring(0,60);
        const n=new Notification(msg.username,{body,icon:icon?API+icon:undefined,tag:'wa-'+msg.message_id});
        n.onclick=()=>{window.focus();n.close()};
        setTimeout(()=>n.close(),5000);
    }else if(Notification.permission!=='denied'){
        Notification.requestPermission();
    }
}

// Sayfa yüklendiğinde bildirim izni iste
if('Notification' in window&&Notification.permission==='default'){Notification.requestPermission()}
</script>
</body>
</html>
