# Wikit for [LocalGPT](https://github.com/PromtEngineer/localGPT)
Wikit-Local Plugin for GLPI — a lightweight and customizable web-based chat interface for interacting with Qwen3:8B or any compatible LLM backend.
This plugin provides a ready-to-use chat UI with conversation history, Markdown rendering, loading indicators, fullscreen mode, and seamless API integration.

## 📦 Installation
1. Install the Wikit plugin from the marketplace or any other available source.
2. Open the plugin directory.
3. Clone this repository, or simply copy the provided HTML/JS/CSS files into your project.

## ⚙️ Configuration

Open `js/wikit.js.php` and set your backend API endpoint:
```javascript
const LOCALGPT_HOST = "http://localhost:8000";
```

Select the desired model inside the sendToLocalGPT function (qwen3:8b is used by default).
Below is an example of the expected request format:
```javascript
const payload = {
    session_id: sessionId,
    message: text,
    conversation_history: conversationHistory,
    model: "qwen3:8b"
  };
```
