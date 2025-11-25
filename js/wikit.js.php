<?php
header('Content-Type: text/javascript');
?>
// ----------------- Подгрузка внешних библиотек (marked + DOMPurify) -----------------
function loadScriptAsync(url) {
  return new Promise((resolve, reject) => {
    const s = document.createElement('script');
    s.src = url;
    s.onload = () => resolve();
    s.onerror = () => reject(new Error('Failed to load ' + url));
    document.head.appendChild(s);
  });
}

const libsReady = (async () => {
  // CDN-версии (можно сменить на локальные, если нужно)
  await loadScriptAsync('https://cdn.jsdelivr.net/npm/marked/marked.min.js');
  await loadScriptAsync('https://cdn.jsdelivr.net/npm/dompurify@2.4.0/dist/purify.min.js');
})().catch(err => {
  console.error('Ошибка загрузки markdown/libs:', err);
});
// ----------------- Стили для markdown -----------------
const mdStyle = document.createElement('style');
mdStyle.innerHTML = `
.markdown-body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial; color: #222; }
.markdown-body h1, .markdown-body h2, .markdown-body h3 { margin: 10px 0 6px; font-weight:600; }
.markdown-body p { margin: 6px 0; line-height:1.45; }
.markdown-body ul, .markdown-body ol { margin: 6px 0 6px 18px; }
.markdown-body pre { background:#f6f8fa; padding:10px; border-radius:6px; overflow:auto; }
.markdown-body code { background:#f2f2f2; padding:2px 6px; border-radius:4px; font-family: monospace; }
.markdown-body a { color: #0a55c2; text-decoration: none; }
.markdown-body hr { border: none; border-top: 1px solid #e6e6e6; margin: 10px 0; }
.markdown-body table { border-collapse: collapse; width:100%; }
.markdown-body th, .markdown-body td { border: 1px solid #ddd; padding:6px; text-align:left; }
`;
document.head.appendChild(mdStyle);

// ---- Настройки LocalGPT ----
let sessionId = null;
const LOCALGPT_HOST = "http://localhost:8000"; # LocalGPT backend server address

// ***** История диалога (очищается при reload страницы) *****
let conversationHistory = []; 

// UI State
let fullScreen = false;
let waiting = false;

// ***** Создание сессии *****
async function initLocalGPT() {
  const r = await fetch(`${LOCALGPT_HOST}/sessions`, {
    method: "POST",
    headers: {"Content-Type": "application/json"},
    body: JSON.stringify({ name: "GLPI Chat" })
  });

  const data = await r.json();
  sessionId = data.session_id;
  console.log("✅ LocalGPT session:", sessionId);
}

initLocalGPT();

// ***** UI кнопка *****
const chatBtn = document.createElement("button");
chatBtn.innerHTML = "💬 LocalGPT";
chatBtn.style = `
  position:fixed; bottom:20px; right:20px; padding:10px 15px;
  z-index:9999; background:#243469; color:#fff; border-radius:8px;
`;
document.body.appendChild(chatBtn);

// ***** UI окно *****
const chatWindow = document.createElement("div");
chatWindow.style = `
  display:none; position:fixed; bottom:70px; right:20px; width:350px; height:450px;
  background:white; border:1px solid #ccc; border-radius:8px; z-index:9999;
  padding:10px; display:none; flex-direction:column;
`;

chatWindow.innerHTML = `
  <div style="display:flex; justify-content:space-between; margin-bottom:5px;">
    <b>LocalGPT Chat</b>
    <button id="toggleSize" style="padding:2px 6px;">⤢</button>
  </div>
  <div id="chatMessages" style="flex:1; overflow-y:auto; padding:5px;"></div>
  
  <div id="loader" style="display:none; text-align:center; padding:5px;">
    <span class="loader"></span> Ждём ответ...
  </div>

  <input id="chatInput" type="text" style="width:100%; padding:5px;" placeholder="Введите вопрос...">
  <button id="chatSend" style="margin-top:5px; padding:5px;">Отправить</button>
`;

document.body.appendChild(chatWindow);

// ***** CSS Loader *****
const style = document.createElement("style");
style.innerHTML = `
.loader {
  border: 4px solid #f3f3f3; 
  border-top: 4px solid #243469; 
  border-radius: 50%; 
  width: 22px; 
  height: 22px; 
  animation: spin 1s linear infinite;
}
@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}
`;
document.head.appendChild(style);

// ***** Toggle chat visibility *****
chatBtn.onclick = () => {
  chatWindow.style.display = chatWindow.style.display === "none" ? "flex" : "none";
};

// ***** Toggle fullscreen *****
document.getElementById("toggleSize").onclick = () => {
  fullScreen = !fullScreen;

  if (fullScreen) {
    chatWindow.style.width = "90vw";
    chatWindow.style.height = "90vh";
    chatWindow.style.bottom = "5vh";
    chatWindow.style.right = "5vw";
  } else {
    chatWindow.style.width = "350px";
    chatWindow.style.height = "450px";
    chatWindow.style.bottom = "70px";
    chatWindow.style.right = "20px";
  }
};

// ***** Отправка запроса к модели *****
async function sendToLocalGPT(text) {
  waiting = true;
  document.getElementById("loader").style.display = "block";

  const payload = {
    session_id: sessionId,
    message: text,
    conversation_history: conversationHistory,
    model: "qwen3:8b"
  };

  const r = await fetch(`${LOCALGPT_HOST}/chat`, {
    method: "POST",
    headers: {"Content-Type": "application/json"},
    body: JSON.stringify(payload)
  });

  const data = await r.json();

  waiting = false;
  document.getElementById("loader").style.display = "none";

  return data.response ?? "❌ Ошибка: нет ответа";
}

// ----------------- Рендер ответа модели с Markdown + очисткой -----------------
async function renderAIReply(containerElement, rawReply) {
  rawReply = rawReply.replace(/([^\n])\n([^\n])/g, '$1\n\n$2');
  // дождёмся загрузки библиотек
  try {
    await libsReady;
  } catch (e) {
    // если библиотеки не загрузились, просто вставляем "сырой" текст с экранированием
    containerElement.innerHTML += `<div><b>AI:</b> <pre>${escapeHtml(rawReply)}</pre></div>`;
    return;
  }

  // marked -> HTML
  // marked.parse или marked() зависит от версии; используем parse если доступно, иначе marked()
  const mdToHtml = (typeof marked.parse === 'function') ? marked.parse : marked;
  let html = '';
  try {
    html = mdToHtml(rawReply);
  } catch (e) {
    html = '<pre>' + escapeHtml(rawReply) + '</pre>';
  }

  // небольшая правка: обернуть таблицы в контейнер для горизонтальной прокрутки
  html = html.replace(/<table/g, '<div style="overflow-x:auto"><table').replace(/<\/table>/g, '</table></div>');

  // DOMPurify очистит HTML от потенциального XSS
  const clean = DOMPurify.sanitize(html, {ALLOWED_TAGS: false, ALLOWED_ATTR: false});
  let formatted = clean.replace(/(?<!<\/?pre[^>]*>)(?<!<\/?code[^>]*>)(?<!<\/?tr[^>]*>)(?<!<\/?td[^>]*>)(?<!<\/?th[^>]*>)\n/g, '<br>');

  // вставка в контейнер: сохраняем абзацы и заголовки
  const wrapper = document.createElement('div');
  wrapper.style.marginTop = '8px';
  wrapper.innerHTML = `<b>AI:</b><div class="markdown-body" style="margin-top:6px;">${formatted}</div>`;
  containerElement.appendChild(wrapper);
  containerElement.scrollTop = containerElement.scrollHeight;
}

// вспомогательная функция экранирования (на случай фолбэка)
function escapeHtml(unsafe) {
  return unsafe
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#039;");
}


// ***** Отправка сообщения *****
async function sendMessage() {
  if (waiting) return;

  const input = document.getElementById("chatInput");
  const msgBox = document.getElementById("chatMessages");
  const userMessage = input.value.trim();
  if (!userMessage) return;

  conversationHistory.push({ role: "user", content: userMessage });

  msgBox.innerHTML += `<div><b>Вы:</b> ${userMessage}</div>`;
  input.value = "";
  msgBox.scrollTop = msgBox.scrollHeight;

  const reply = await sendToLocalGPT(userMessage);

  conversationHistory.push({ role: "assistant", content: reply });
  await renderAIReply(msgBox, reply);

}

// ***** Click button to send *****
document.getElementById("chatSend").onclick = sendMessage;

// ***** Enter key sends message *****
document.getElementById("chatInput").addEventListener("keypress", (e) => {
  if (e.key === "Enter") sendMessage();
});

