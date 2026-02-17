<?php
session_set_cookie_params(0, '/');
session_name('VANTA_SESSION');
session_start();
if (!isset($_SESSION['vanta_user'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vanta - Dashboard</title>
    <!-- Use the key resources -->
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="fog-effects.css?v=<?php echo time(); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r134/three.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/vanta/0.5.24/vanta.fog.min.js"></script>
    <!-- Marked.js for Markdown parsing -->
    <script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
    <!-- PDF.js for Client-Side Extraction -->
    <script src="https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.min.js"></script>
    <script>
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.worker.min.js';
    </script>
</head>

<body>

    <!-- Noise Overlay -->
    <div class="noise-overlay"></div>

    <!-- Background -->
    <div class="hero-bg" id="vanta-bg"></div>

    <!-- Dashboard Container -->
    <div class="dashboard-layout">

        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <a href="index.php" class="logo-text text-lg">VANTA</a>
                <span class="version">v2.0</span>
            </div>

            <div class="sidebar-section">
                <label class="sidebar-label">Mode</label>
                <!-- Custom Select that acts as model selector -->
                <div class="custom-select" id="mode-select">
                    <div class="selected-option">
                        <span class="status-dot chat"></span> Chat Mode
                    </div>
                    <!-- Hidden inputs to store values -->
                    <input type="hidden" id="model-value" value="llama-3.1-8b-instant">
                    <input type="hidden" id="mode-value" value="chat">

                    <div class="options-list">
                        <div class="option active" data-value="llama-3.1-8b-instant" data-type="chat">
                            <span class="status-dot chat"></span> Chat Mode
                        </div>
                        <div class="option" data-value="moonshotai/kimi-k2-instruct-0905" data-type="coding">
                            <span class="status-dot code"></span> Coding Mode
                        </div>
                        <div class="option" data-value="openai/gpt-oss-120b" data-type="thinking">
                            <span class="status-dot thinking"></span> Deep Think
                        </div>
                        <div class="option" data-value="moonshotai/kimi-k2-instruct-0905" data-type="blacksite">
                            <span class="status-dot blacksite"></span> Blacksite Mode
                        </div>
                    </div>
                </div>
                <!-- Hidden Select for compatibility if needed, or we just use JS var -->
                <select id="model-select" style="display:none;">
                    <option value="llama-3.1-8b-instant" selected>Chat Mode</option>
                    <option value="moonshotai/kimi-k2-instruct-0905">Coding Mode</option>
                    <option value="openai/gpt-oss-120b">Deep Think</option>
                    <option value="openai/gpt-oss-120b">Deep Think</option>
                    <option value="moonshotai/kimi-k2-instruct-0905">Blacksite Mode</option>
                </select>
            </div>
            <!-- Web Intelligence Selector -->
            <div class="sidebar-section web-intel-section">
                <label class="sidebar-label">Web Intelligence</label>
                <div class="web-intel-toggle" id="search-mode-toggle" data-testid="search-mode-toggle">
                    <button class="web-intel-btn active" data-mode="none" data-testid="search-mode-none">
                        <svg class="web-intel-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.5">
                            <circle cx="12" cy="12" r="9" />
                            <line x1="8" y1="12" x2="16" y2="12" />
                        </svg>
                        <span class="web-intel-label">None</span>
                    </button>
                    <button class="web-intel-btn" data-mode="search" data-testid="search-mode-search">
                        <svg class="web-intel-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.5">
                            <circle cx="11" cy="11" r="7" />
                            <path d="M21 21l-4.35-4.35" />
                            <path d="M11 8v6M8 11h6" />
                        </svg>
                        <span class="web-intel-label">Search</span>
                    </button>
                    <button class="web-intel-btn" data-mode="research" data-testid="search-mode-research">
                        <svg class="web-intel-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.5">
                            <path d="M9 3h6v2H9zM12 5v3" />
                            <circle cx="12" cy="14" r="6" />
                            <path d="M12 11v6M9 14h6" />
                            <path d="M8 20l-2 2M16 20l2 2" />
                        </svg>
                        <span class="web-intel-label">Research</span>
                    </button>
                </div>
                <input type="hidden" id="search-mode-value" value="none">
            </div>

            <div class="sidebar-section flex-grow">
                <div class="section-header-row">
                    <label class="sidebar-label">History</label>
                    <button class="icon-btn-sm" id="new-chat-btn" aria-label="New Chat">+</button>
                </div>

                <!-- History Search -->
                <div class="history-search" id="history-search-container">
                    <svg class="history-search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="7" />
                        <path d="M21 21l-4.35-4.35" />
                    </svg>
                    <input type="text" class="history-search-input" id="history-search-input"
                        placeholder="Search history..." autocomplete="off">
                    <div class="search-results" id="search-results" style="display: none;"></div>
                </div>

                <!-- Thread List Container -->
                <ul class="history-list" id="thread-list">
                    <!-- Threads will be loaded here dynamically -->
                </ul>
            </div>

            <div class="sidebar-footer">
                <!-- Export Button -->
                <div style="position: relative; margin-bottom: var(--space-sm);">
                    <button class="export-btn" id="export-btn" aria-label="Export conversation">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                            <polyline points="7 10 12 15 17 10" />
                            <line x1="12" y1="15" x2="12" y2="3" />
                        </svg>
                        <span>Export</span>
                    </button>
                    <div class="export-dropdown" id="export-dropdown" style="display: none;">
                        <div class="export-option" data-format="markdown">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                <polyline points="14 2 14 8 20 8" />
                            </svg>
                            <span>Markdown</span>
                        </div>
                        <div class="export-option" data-format="html">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2">
                                <path d="M12 2L2 7l10 5 10-5-10-5z" />
                                <path d="M2 17l10 5 10-5" />
                                <path d="M2 12l10 5 10-5" />
                            </svg>
                            <span>HTML</span>
                        </div>
                        <div class="export-option" data-format="json">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2">
                                <rect x="2" y="3" width="20" height="14" rx="2" ry="2" />
                                <line x1="8" y1="21" x2="16" y2="21" />
                                <line x1="12" y1="17" x2="12" y2="21" />
                            </svg>
                            <span>JSON</span>
                        </div>
                        <div class="export-option" data-format="pdf">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                <polyline points="14 2 14 8 20 8" />
                                <path d="M9 13h6" />
                                <path d="M9 17h6" />
                            </svg>
                            <span>PDF</span>
                        </div>
                    </div>
                </div>

                <button class="settings-btn" id="settings-btn" aria-label="Settings">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="3"></circle>
                        <path
                            d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z">
                        </path>
                    </svg>
                    <span>Settings</span>
                </button>
                <div class="user-profile">
                    <div class="avatar"><?php echo strtoupper(substr($_SESSION['vanta_user'], 0, 1)); ?></div>
                    <div class="user-info">
                        <span class="user-name"><?php echo htmlspecialchars($_SESSION['vanta_user']); ?></span>
                        <a href="logout.php" class="logout-link">Logout</a>
                    </div>
                </div>
                <p class="hps-labs-mini">Made by <span class="hps-brand">HPS Labs</span></p>
            </div>
        </aside>

        <!-- Settings Modal -->
        <div id="settings-modal" class="settings-modal" style="display: none;">
            <div class="settings-overlay" onclick="closeSettings()"></div>
            <div class="settings-content">
                <div class="settings-header">
                    <h2>Settings</h2>
                    <button class="settings-close" onclick="closeSettings()">×</button>
                </div>
                <div class="settings-body">
                    <div class="settings-section">
                        <div class="setting-item">
                            <div class="setting-info">
                                <h3>Performance Mode</h3>
                                <p>Reduce visual effects for smoother experience on weaker systems</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" id="perf-mode-toggle" checked>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                        <div class="settings-divider"></div>
                        <div class="setting-item">
                            <div class="setting-info">
                                <h3>Active Model</h3>
                                <p id="active-model-display">Chat Mode: llama-3.1-8b-instant</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Keyboard Shortcuts Modal -->
        <div id="shortcuts-modal" class="shortcuts-modal" style="display: none;">
            <div class="shortcuts-overlay" onclick="closeShortcutsModal()"></div>
            <div class="shortcuts-content">
                <div class="shortcuts-header">
                    <h2>Keyboard Shortcuts</h2>
                    <button class="shortcuts-close" onclick="closeShortcutsModal()">×</button>
                </div>
                <div class="shortcuts-body">
                    <div class="shortcut-row">
                        <span class="shortcut-label">Send message</span>
                        <div class="shortcut-keys">
                            <span class="shortcut-key">Ctrl</span>
                            <span class="shortcut-key">Enter</span>
                        </div>
                    </div>
                    <div class="shortcut-row">
                        <span class="shortcut-label">New conversation</span>
                        <div class="shortcut-keys">
                            <span class="shortcut-key">Ctrl</span>
                            <span class="shortcut-key">N</span>
                        </div>
                    </div>
                    <div class="shortcut-row">
                        <span class="shortcut-label">Focus search</span>
                        <div class="shortcut-keys">
                            <span class="shortcut-key">Ctrl</span>
                            <span class="shortcut-key">K</span>
                        </div>
                    </div>
                    <div class="shortcut-row">
                        <span class="shortcut-label">Export conversation</span>
                        <div class="shortcut-keys">
                            <span class="shortcut-key">Ctrl</span>
                            <span class="shortcut-key">Shift</span>
                            <span class="shortcut-key">E</span>
                        </div>
                    </div>
                    <div class="shortcut-row">
                        <span class="shortcut-label">Edit last message</span>
                        <div class="shortcut-keys">
                            <span class="shortcut-key">Ctrl</span>
                            <span class="shortcut-key">↑</span>
                        </div>
                    </div>
                    <div class="shortcut-row">
                        <span class="shortcut-label">Navigate threads</span>
                        <div class="shortcut-keys">
                            <span class="shortcut-key">Ctrl</span>
                            <span class="shortcut-key">Shift</span>
                            <span class="shortcut-key">↑/↓</span>
                        </div>
                    </div>
                    <div class="shortcut-row">
                        <span class="shortcut-label">Close modals / Cancel</span>
                        <div class="shortcut-keys">
                            <span class="shortcut-key">Esc</span>
                        </div>
                    </div>
                    <div class="shortcut-row">
                        <span class="shortcut-label">Show this help</span>
                        <div class="shortcut-keys">
                            <span class="shortcut-key">?</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Chat Area -->
        <main class="chat-main">
            <div class="chat-container" id="chat-container">
                <!-- Chat Messages will be injected here -->
                <div class="message ai-message">
                    <div class="ai-avatar-sm">V</div>
                    <div class="message-content">
                        <p>I am Vanta. How can I help you today?</p>
                    </div>
                </div>
            </div>

            <!-- Input Area -->
            <div class="input-area-wrapper">

                <!-- Legacy Document Panel (Hidden by default) -->
                <div id="document-panel" class="document-panel" style="display: none;">
                    <div class="document-panel-header">
                        <span>📄 Documents</span>
                        <button type="button" class="btn-close-panel" onclick="closeDocumentPanel()">×</button>
                    </div>
                    <div id="document-list" class="document-list"></div>
                    <div class="document-upload-area">
                        <input type="file" id="document-input" accept=".pdf,.png,.jpg,.jpeg" hidden>
                        <button type="button" class="btn-upload"
                            onclick="document.getElementById('document-input').click()">
                            <span>+</span> Upload Document
                        </button>
                        <span class="file-hint">PDF, PNG, JPG (max 10MB)</span>
                    </div>
                </div>

                <!-- Document Preview (Small pill above input) -->
                <div id="document-preview" class="document-preview"
                    style="display: none; width: fit-content; margin-left: 10px;">
                    <div class="preview-content">
                        <div class="preview-icon">📄</div>
                        <div class="preview-info">
                            <div class="preview-name" id="preview-name"></div>
                        </div>
                        <button type="button" class="btn-remove-doc" onclick="removeDocument()">×</button>
                    </div>
                    <div id="extracted-text" style="display: none;"></div>
                </div>

                <div class="input-bar">
                    <button class="attach-btn" id="doc-toggle-btn" aria-label="Upload file">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2">
                            <path
                                d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48">
                            </path>
                        </svg>
                    </button>
                    <textarea id="user-input" placeholder="Send a message or upload a document..." class="chat-input"
                        rows="1"></textarea>
                    <button class="send-btn" id="send-btn" aria-label="Send message">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2">
                            <line x1="22" y1="2" x2="11" y2="13"></line>
                            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                        </svg>
                    </button>
                </div>
                <div class="disclaimer">HPS Labs | AI outputs may be incorrect. Verify before use.</div>
            </div>
        </main>
    </div>

    <script>
        // Performance Mode & Settings System
        const VANTA_PERF_MODE_KEY = 'vanta_perf_mode';

        // Initialize performance mode on page load
        document.addEventListener('DOMContentLoaded', function () {
            const perfToggle = document.getElementById('perf-mode-toggle');
            const savedPerfMode = localStorage.getItem(VANTA_PERF_MODE_KEY);

            // Default to enabled (true) if not set
            const isPerfMode = savedPerfMode !== 'false';
            perfToggle.checked = isPerfMode;

            // Apply performance mode
            applyPerformanceMode(isPerfMode);

            // Listen for toggle changes
            perfToggle.addEventListener('change', function () {
                const isEnabled = this.checked;
                localStorage.setItem(VANTA_PERF_MODE_KEY, isEnabled);
                applyPerformanceMode(isEnabled);

                // Show toast notification
                showToast(isEnabled ? 'Performance mode enabled' : 'Performance mode disabled');
            });
        });

        // Apply performance mode effects
        function applyPerformanceMode(enabled) {
            const body = document.body;

            if (enabled) {
                // Performance mode: Disable animations and visual effects
                body.classList.add('perf-mode');

                // Hide CSS Fog animation
                const bgElement = document.getElementById('vanta-bg');
                if (bgElement) {
                    const fogContainer = bgElement.querySelector('.fog-container');
                    if (fogContainer) {
                        fogContainer.style.display = 'none';
                    }
                    bgElement.style.opacity = '0';
                }

                // Destroy Vanta.js background if active (legacy support)
                if (window.vantaEffect) {
                    window.vantaEffect.destroy();
                    window.vantaEffect = null;
                }
            } else {
                // Normal mode: Enable animations and visual effects
                body.classList.remove('perf-mode');

                // Show CSS Fog animation
                const bgElement = document.getElementById('vanta-bg');
                if (bgElement) {
                    bgElement.style.opacity = '1';
                    const fogContainer = bgElement.querySelector('.fog-container');
                    if (fogContainer) {
                        fogContainer.style.display = 'block';
                    }
                }

                // Re-initialize background (CSS fog)
                initVantaBackground();
            }
        }

        // Initialize Fog Animation Background (CSS-based - much more performant)
        function initVantaBackground() {
            // Check if already initialized with CSS fog
            const bgElement = document.getElementById('vanta-bg');
            if (!bgElement) return;

            // Check if CSS fog is already applied
            if (bgElement.querySelector('.fog-container')) return;

            // Replace WebGL canvas with CSS fog animation
            // This is much more performant than live WebGL rendering
            bgElement.innerHTML = `
                <div class="fog-container">
                    <div class="fog-layer fog-layer-1"></div>
                    <div class="fog-layer fog-layer-2"></div>
                    <div class="fog-layer fog-layer-3"></div>
                    <div class="fog-tint"></div>
                </div>
            `;

            // Add subtle mouse parallax effect
            bgElement.classList.add('parallax-enabled');
            let targetX = 0, targetY = 0;
            let currentX = 0, currentY = 0;

            document.addEventListener('mousemove', (e) => {
                targetX = (e.clientX / window.innerWidth - 0.5) * 15;
                targetY = (e.clientY / window.innerHeight - 0.5) * 8;
            });

            // Smooth parallax animation
            function updateParallax() {
                currentX += (targetX - currentX) * 0.05;
                currentY += (targetY - currentY) * 0.05;

                const fogContainer = document.querySelector('.fog-container');
                if (fogContainer) {
                    fogContainer.style.transform = `translate(${currentX}px, ${currentY}px)`;
                }

                requestAnimationFrame(updateParallax);
            }

            // Start parallax only after initial fog fade-in (2 seconds)
            setTimeout(() => {
                updateParallax();
            }, 2000);
        }

        // Settings Modal Functions
        const settingsModal = document.getElementById('settings-modal');
        const settingsBtn = document.getElementById('settings-btn');

        // Open settings
        settingsBtn.addEventListener('click', function () {
            updateActiveModelDisplay();
            settingsModal.style.display = 'flex';
        });

        // Close settings
        function closeSettings() {
            settingsModal.style.display = 'none';
        }

        // Keyboard Shortcuts Modal Functions
        const shortcutsModal = document.getElementById('shortcuts-modal');

        function openShortcutsModal() {
            shortcutsModal.style.display = 'flex';
        }

        function closeShortcutsModal() {
            shortcutsModal.style.display = 'none';
        }

        // Close on escape key
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                if (settingsModal.style.display === 'flex') {
                    closeSettings();
                }
                if (shortcutsModal.style.display === 'flex') {
                    closeShortcutsModal();
                }
            }
            // Show shortcuts on ? key (when not typing in input)
            if (e.key === '?' && !e.shiftKey && document.activeElement.tagName !== 'TEXTAREA' && document.activeElement.tagName !== 'INPUT') {
                e.preventDefault();
                openShortcutsModal();
            }
        });

        // Update active model display
        function updateActiveModelDisplay() {
            const modelInput = document.getElementById('model-value');
            const modeSelect = document.getElementById('mode-select');
            const selectedOption = modeSelect.querySelector('.selected-option');

            let modeText = selectedOption.textContent.trim();
            let modelId = modelInput.value;

            const displayEl = document.getElementById('active-model-display');
            displayEl.textContent = `${modeText}: ${modelId}`;
        }

        // Toast notification
        function showToast(message) {
            // Remove existing toast
            const existingToast = document.querySelector('.toast-notification');
            if (existingToast) existingToast.remove();

            const toast = document.createElement('div');
            toast.className = 'toast-notification';
            toast.textContent = message;
            document.body.appendChild(toast);

            // Trigger animation
            setTimeout(() => toast.classList.add('show'), 10);

            // Remove after delay
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 300);
            }, 2000);
        }
    </script>
    <script src="script.js?v=<?php echo time(); ?>"></script>
</body>

</html>