# VANTA – Elite AI Intelligence Platform

![Vanta Banner](https://img.shields.io/badge/Vanta-v2.3-blueviolet?style=for-the-badge&logoColor=white)
![HPS Labs](https://img.shields.io/badge/Engineered_by-HPS_Labs-orange?style=for-the-badge)

Vanta is a high-performance, multi-mode AI ecosystem designed by **HPS Labs**. It combines cutting-edge large language models with a cinematic, highly interactive user interface to provide a premium AI assistance experience.

---

## 🌌 The Ecosystem

Vanta is more than just a chatbot; it is an integrated intelligence layer capable of handling diverse tasks through specialized modes:

### 🧠 Intelligence Modes

- **💬 Chat Mode**: Optimized for natural, helpful, and witty conversation using **Llama 3.1 8B**.
- **💻 Coding Mode**: Tailored for high-level software engineering and system architecture with **Kimi K2 Instruct**.
- **⚡ Deep Think**: A reasoning-heavy mode that exposes the AI's "thought process" using **GPT OSS 120B**.
- **🕶️ Blacksite Mode**: An unfiltered, brutal, and aggressively honest intelligence mode with zero tolerance for incompetence.

### 🔍 Advanced Capabilities

- **🌐 Web Intelligence**: Integrated **Tavily Agentic Search** & Research pipeline for real-time grounding in live data.
- **👁️ Vision & Documents**: Multi-modal analysis of images and documents (PDF, JPG, PNG) via **Llama 3.2 Vision**.
- **💾 Knowledge Caching**: Thread-specific memory that persists document context and vision analysis across conversation turns.
- **📡 API Resilience**: Advanced key rotation and automatic fallback mechanisms to ensure 99.9% uptime.
- **🎙️ Voice Output**: High-quality Text-to-Speech (TTS) capabilities integrated into the chat flow.

---

## 🎨 Design Aesthetics

Vanta features a "Cyber-Dark" aesthetic designed to WOW:
- **Fog Effects**: High-performance CSS and WebGL (Vanta.js) fog animations.
- **Custom Interaction**: Magnetic buttons, proximity-aware parallax, and a bespoke cinematic cursor.
- **Scroll-Linked Storytelling**: Interactive landing page that reveals the Vanta narrative as you scroll.
- **Performance Optimized**: A dedicated "Performance Mode" for smoother experiences on weaker hardware.

---

## 🛠️ Stack & Technologies

- **Backend**: PHP 8+ (CURL-based API integration)
- **Frontend**: Vanilla JavaScript (ES6+), CSS, HTML5
- **Animations**: Three.js, Vanta.js
- **Processing**: Marked.js (Markdown), PDF.js (Client-side extraction)
- **APIs**: Groq, Tavily, Moonshot AI, OpenAI

---

## 🔐 Hidden Features

- **Ownership Protocol (Servitude Mode)**: Triggered by specific magic phrases, Vanta enters a "Servitude" state, becoming a humble and loyal servant to the user while maintaining its core power.

---

## 🚀 Getting Started

1. **Clone the Repository**:
   ```bash
   git clone https://github.com/yourusername/vanta.git
   ```
2. **Configure App**:
   - Copy `config/api_keys.example.php` to `config/api_keys.php` and add your keys.
   - Copy `config/credentials.example.php` to `config/credentials.php` and add authorized users.

3. **Deploy**:
   - Vanta runs on any standard PHP 8.x environment with `php-curl` enabled.

---

## 🔑 Authentication & Users

Vanta includes a built-in session-based authentication system. To manage users:

- Edit the `users` array in `config/credentials.php` to add your own usernames and passwords:
  ```php
  return [
      'users' => [
          'YourName' => 'YourSecretPassword',
          'TeamMember' => 'AnotherPassword'
      ]
  ];
  ```
- Direct access to the `config/` directory is protected by `.htaccess`.

---

## ⚖️ Disclaimer

Vanta is a product of **HPS Labs**. AI outputs may be incorrect. Always verify critical information.

**Founder**: [Harmanpreet Singh](https://github.com/Harmanpreet-Singh)
**Provider**: [HPS Labs](https://hpslabs.com)

---
<p align="center">Made with ❤️ by HPS Labs</p>
