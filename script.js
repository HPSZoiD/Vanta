/**
 * VANTA V2 - Main Application Script
 * Combines new UI visualizations with Vanta chat logic.
 */
"use strict";

document.addEventListener('DOMContentLoaded', () => {
    // ================================================
    // CORE APP VARIABLES
    // ================================================
    const chatContainer = document.getElementById('chat-container');
    const userInput = document.getElementById('user-input');
    const sendBtn = document.getElementById('send-btn');
    const newChatBtn = document.getElementById('new-chat-btn');
    const threadListEl = document.getElementById('thread-list');

    // Document Panel Vars
    const docToggleBtn = document.getElementById('doc-toggle-btn');
    const documentInput = document.getElementById('document-input');

    // State
    let currentThreadId = null;
    let currentDocument = null;

    // NEW: Client-side Attachment State
    let currentAttachmentData = null; // Base64 for images, Text for PDFs
    let currentAttachmentType = null; // 'image' or 'document'

    let vantaEffect = null;
    let currentSearchMode = 'none'; // none, search, research

    // ================================================
    // UI INITIALIZATION (From vntmain2)
    // ================================================

    // 1. Vanta Background
    // 1. Core Visuals (Cursor & Vanta)

    // Custom Cursor Logic
    const cursorDot = document.createElement('div');
    const cursorOutline = document.createElement('div');
    cursorDot.className = 'cursor-dot';
    cursorOutline.className = 'cursor-outline';
    document.body.appendChild(cursorDot);
    document.body.appendChild(cursorOutline);

    let mouseX = 0, mouseY = 0;
    let outlineX = 0, outlineY = 0;

    function animateCursor() {
        const dx = mouseX - outlineX;
        const dy = mouseY - outlineY;
        outlineX += dx * 0.15;
        outlineY += dy * 0.15;

        cursorDot.style.left = `${mouseX}px`;
        cursorDot.style.top = `${mouseY}px`;
        cursorOutline.style.left = `${outlineX}px`;
        cursorOutline.style.top = `${outlineY}px`;

        requestAnimationFrame(animateCursor);
    }

    document.addEventListener('mousemove', (e) => {
        mouseX = e.clientX;
        mouseY = e.clientY;
    });
    animateCursor();

    // Hover effects for cursor
    document.addEventListener('mouseover', (e) => {
        if (e.target.closest('a, button, input, textarea, .cursor-hover')) {
            cursorDot.classList.add('hover');
            cursorOutline.classList.add('hover');
        } else {
            cursorDot.classList.remove('hover');
            cursorOutline.classList.remove('hover');
        }
    });

    // Vanta Background with Advanced Effects
    function initVanta() {
        const vantaBg = document.getElementById('vanta-bg');
        if (!vantaBg || !window.VANTA) return;

        // Config matching landing page
        const vantaConfig = {
            baseSpeed: 1.5,
            baseZoom: 1.0,
            coolColor: 0x8899aa,
            warmColor: 0xd4a574
        };

        try {
            vantaEffect = window.VANTA.FOG({
                el: "#vanta-bg",
                mouseControls: true,
                touchControls: true,
                gyroControls: false,
                minHeight: 200.00,
                minWidth: 200.00,
                highlightColor: vantaConfig.warmColor, // Default to warm for app
                midtoneColor: 0x202020,
                lowlightColor: 0x0a0a0a,
                baseColor: 0x0a0a0a,
                blurFactor: 0.60,
                speed: vantaConfig.baseSpeed,
                zoom: vantaConfig.baseZoom
            });

            // Advanced Interactions
            let mouseDisturbance = 0;

            function updateVantaFrame() {
                if (!vantaEffect) return;
                // Decay
                mouseDisturbance *= 0.95;
                if (mouseDisturbance < 0.01) mouseDisturbance = 0;

                vantaEffect.options.speed = vantaConfig.baseSpeed + mouseDisturbance;
                requestAnimationFrame(updateVantaFrame);
            }
            updateVantaFrame();

            document.addEventListener('mousemove', () => {
                if (mouseDisturbance < 2.0) mouseDisturbance += 0.1;
            });

        } catch (e) {
            console.warn('Vanta initialization failed:', e);
        }
    }

    // 2. Custom Select (Model Selector)
    function initDashboard() {
        const customSelect = document.getElementById('mode-select');
        const hiddenInputModel = document.getElementById('model-value');
        const hiddenInputMode = document.getElementById('mode-value');

        if (customSelect) {
            const optionsList = customSelect.querySelector('.options-list');
            const selectedOption = customSelect.querySelector('.selected-option');
            const options = customSelect.querySelectorAll('.option');

            // Toggle dropdown
            customSelect.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                customSelect.classList.toggle('open');
            });

            // Handle Option Click
            options.forEach(option => {
                option.addEventListener('click', (e) => {
                    e.stopPropagation(); // Prevent bubbling to select

                    const val = option.dataset.value;
                    const text = option.textContent.trim();
                    const dotClass = option.querySelector('.status-dot').className;

                    // Visual update
                    options.forEach(opt => opt.classList.remove('active'));
                    option.classList.add('active');

                    // Update header
                    selectedOption.innerHTML = `<span class="${dotClass}"></span> ${text}`;

                    // Update hidden inputs for API usage
                    if (hiddenInputModel) hiddenInputModel.value = val;
                    if (hiddenInputMode) hiddenInputMode.value = option.dataset.type || 'chat';

                    // Persistence
                    localStorage.setItem('vanta_preferred_mode', val);

                    // Close
                    customSelect.classList.remove('open');
                });
            });

            // Load saved mode
            const savedMode = localStorage.getItem('vanta_preferred_mode');
            if (savedMode) {
                const targetOption = Array.from(options).find(opt => opt.dataset.value === savedMode);
                if (targetOption) {
                    targetOption.click(); // Trigger the click logic to update UI and hidden input
                }
            }

            // Close when clicking outside
            document.addEventListener('click', () => {
                customSelect.classList.remove('open');
            });
        }
    }

    // 3. Reasoning Accordion Toggle (Global delegation)
    document.addEventListener('click', function (e) {
        if (e.target.closest('.accordion-header')) {
            const header = e.target.closest('.accordion-header');
            header.parentElement.classList.toggle('open');
        }
    });

    // 4. Web Intelligence Toggle (None/Search/Research)
    function initSearchModeToggle() {
        const toggleContainer = document.getElementById('search-mode-toggle');
        const hiddenInput = document.getElementById('search-mode-value');

        if (!toggleContainer) return;

        const buttons = toggleContainer.querySelectorAll('.web-intel-btn');

        buttons.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();

                const mode = btn.dataset.mode;

                // Update active state
                buttons.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');

                // Update state
                currentSearchMode = mode;
                if (hiddenInput) hiddenInput.value = mode;

                // Persist preference
                localStorage.setItem('vanta_search_mode', mode);

                // Visual feedback
                console.log('Web intelligence mode changed to:', mode);
            });
        });

        // Load saved preference
        const savedMode = localStorage.getItem('vanta_search_mode');
        if (savedMode) {
            const targetBtn = toggleContainer.querySelector(`[data-mode="${savedMode}"]`);
            if (targetBtn) {
                targetBtn.click();
            }
        }
    }

    // Initialize UI
    initVanta();
    initDashboard();
    initSearchModeToggle();

    // Scroll-triggered reveal using IntersectionObserver
    const revealObserver = ('IntersectionObserver' in window) ? new IntersectionObserver((entries, obs) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate-in');
                obs.unobserve(entry.target);
            }
        });
    }, { root: null, rootMargin: '0px', threshold: 0.15 }) : null;
    // Respect users who prefer reduced motion
    const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reducedMotion) {
        document.querySelectorAll('[data-animate]').forEach((el, idx) => {
            el.style.animationDelay = '';
            el.classList.add('animate-in');
        });
    } else if (revealObserver) {
        document.querySelectorAll('[data-animate]').forEach((el, idx) => {
            // Staggered reveal delay for nicer animation on scroll
            el.style.animationDelay = (idx * 0.08) + 's';
            el.dataset.revealIndex = idx;
            revealObserver.observe(el);
        });
    } else {
        // Fallback for browsers without IntersectionObserver: reveal on first scroll
        const onScrollOnce = () => {
            document.querySelectorAll('[data-animate]').forEach((el, idx) => {
                el.style.animationDelay = (idx * 0.08) + 's';
                el.classList.add('animate-in');
            });
            window.removeEventListener('scroll', onScrollOnce);
        };
        window.addEventListener('scroll', onScrollOnce, { passive: true });
    }

    // ================================================
    // APP LOGIC (Migrated from original script.js)
    // ================================================

    // Load initial data
    if (document.getElementById('thread-list')) {
        loadThreadList(true);
    }

    // Event Listeners
    if (docToggleBtn) docToggleBtn.addEventListener('click', toggleDocumentPanel);
    if (documentInput) documentInput.addEventListener('change', handleDocumentUpload);

    // Auto-resize textarea
    userInput.addEventListener('input', function () {
        this.style.height = 'auto';
        this.style.height = (this.scrollHeight) + 'px';
        if (this.value === '') this.style.height = 'auto';
    });

    // Handle Enter (Submit) vs Shift+Enter (NewLine)
    userInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            // Reset height before sending
            userInput.style.height = 'auto';
            sendMessage();
        }
    });

    if (sendBtn) sendBtn.addEventListener('click', sendMessage);
    if (newChatBtn) newChatBtn.addEventListener('click', () => createNewThread());

    // =================================================================
    // DOCUMENT/ATTACHMENT HANDLING FUNCTIONS (Required for vision/doc upload)
    // =================================================================

    function removeDocument() {
        currentAttachmentData = null;
        currentAttachmentType = null;
        // Clear any attachment preview in UI
        const preview = document.querySelector('.attachment-preview');
        if (preview) preview.remove();
        // Reset file input if exists
        if (documentInput) documentInput.value = '';
    }

    function toggleDocumentPanel() {
        const panel = document.querySelector('.document-panel');
        if (panel) {
            panel.classList.toggle('open');
        }
        // Toggle button state
        if (docToggleBtn) {
            docToggleBtn.classList.toggle('active');
        }
    }

    function handleDocumentUpload(e) {
        const file = e.target.files[0];
        if (!file) return;

        // Check if it's an image
        if (file.type.startsWith('image/')) {
            currentAttachmentType = 'image';
            const reader = new FileReader();
            reader.onload = (event) => {
                currentAttachmentData = event.target.result; // Base64 with data URI
                showAttachmentPreview(file.name, 'image');
            };
            reader.readAsDataURL(file);
        } else if (file.type === 'application/pdf') {
            // For PDFs, we can't extract text client-side easily
            // Just mark as document and let backend handle it
            currentAttachmentType = 'document';
            showAttachmentPreview(file.name, 'document');
            // Note: actual text extraction would require pdf.js or backend processing
            showToast('PDF attached. Content will be analyzed by AI.');
        } else {
            // Text files
            currentAttachmentType = 'document';
            const reader = new FileReader();
            reader.onload = (event) => {
                currentAttachmentData = event.target.result;
                showAttachmentPreview(file.name, 'document');
            };
            reader.readAsText(file);
        }
    }

    function showAttachmentPreview(filename, type) {
        // Remove existing preview
        const existing = document.querySelector('.attachment-preview');
        if (existing) existing.remove();

        const preview = document.createElement('div');
        preview.className = 'attachment-preview';
        preview.innerHTML = `
            <span class="attachment-icon">${type === 'image' ? '📷' : '📄'}</span>
            <span class="attachment-name">${filename.length > 20 ? filename.substring(0, 20) + '...' : filename}</span>
            <button class="attachment-remove" type="button">×</button>
        `;

        // Add click handler for remove button
        preview.querySelector('.attachment-remove').addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            removeDocument();
        });

        const inputContainer = document.querySelector('.input-container') || userInput.parentElement;
        if (inputContainer) {
            inputContainer.insertBefore(preview, inputContainer.firstChild);
        }
    }

    // --- API Functions ---

    async function createNewThread() {
        try {
            const res = await fetch('threads_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'create' })
            });
            const data = await res.json();
            if (data.success) {
                currentThreadId = data.id;
                // Clear chat
                chatContainer.innerHTML = `
                    <div class="message ai-message">
                        <div class="ai-avatar-sm">V</div>
                        <div class="message-content">
                            <p>New conversation started.</p>
                        </div>
                    </div>`;
                loadThreadList();
            }
        } catch (e) { console.error(e); }
    }

    async function loadThreadList(autoSelect = false) {
        try {
            const res = await fetch('threads_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'list' })
            });
            const data = await res.json();

            threadListEl.innerHTML = '';

            if (data.threads && data.threads.length > 0) {
                if (autoSelect) {
                    loadThread(data.threads[0].id);
                }

                data.threads.forEach(thread => {
                    const li = document.createElement('li');
                    li.className = `history-item ${thread.id === currentThreadId ? 'active' : ''}`;
                    li.innerHTML = `
                        <span class="history-text">${thread.title}</span>
                        <button class="delete-btn" data-id="${thread.id}">×</button>
                    `;

                    // Load click
                    li.addEventListener('click', (e) => {
                        if (!e.target.classList.contains('delete-btn')) {
                            loadThread(thread.id);
                        }
                    });

                    // Delete click
                    li.querySelector('.delete-btn').addEventListener('click', async (e) => {
                        e.stopPropagation();
                        if (confirm('Delete this thread?')) {
                            await deleteThread(thread.id);
                        }
                    });

                    threadListEl.appendChild(li);
                });
            }
        } catch (e) { console.error(e); }
    }

    async function loadThread(id) {
        currentThreadId = id;
        loadThreadList(); // Refresh active state

        // Restore any trimmed messages when loading a new thread
        restoreTrimmedMessages();

        try {
            const res = await fetch('threads_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'get', id: id })
            });
            const data = await res.json();

            if (data.success && data.thread) {
                chatContainer.innerHTML = ''; // Clear current view

                if (data.thread.messages.length === 0) {
                    chatContainer.innerHTML = `
                        <div class="message ai-message">
                            <div class="ai-avatar-sm">V</div>
                            <div class="message-content">
                                <p>Thread loaded.</p>
                            </div>
                        </div>`;
                }

                data.thread.messages.forEach(msg => {
                    // Pass sources and images if available (for assistant messages)
                    const sources = msg.role === 'assistant' ? (msg.sources || []) : [];
                    const images = msg.role === 'assistant' ? (msg.images || []) : [];
                    appendMessage(msg.role === 'user' ? 'user' : 'vanta', msg.content, sources, images);
                });
                scrollToBottom(true);
            }
        } catch (e) { console.error(e); }
    }

    async function deleteThread(id) {
        try {
            await fetch('threads_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'delete', id: id })
            });
            if (id === currentThreadId) {
                createNewThread(); // If deleted current, make new
            } else {
                loadThreadList();
            }
        } catch (e) { console.error(e); }
    }

    async function sendMessage() {
        let text = userInput.value.trim();

        // NEW: Vision/Document Payload Preparation
        let imageData = null;
        let docText = null;

        if (currentAttachmentType === 'image') {
            imageData = currentAttachmentData; // Base64
            // Add reference to text if empty
            if (!text) text = "Analyze this image.";
        } else if (currentAttachmentType === 'document') {
            docText = currentAttachmentData; // Extracted Text
            // Add reference to text if empty
            if (!text) text = "Analyze this document.";
        }

        if (!text) return;
        if (!currentThreadId) await createNewThread();

        // UI Reset
        userInput.value = '';
        removeDocument(); // Clear attachment from UI and State after sending

        // Show User Message
        appendMessage('user', text);

        // Show Loading with search status
        const loadingId = appendLoading(currentSearchMode);
        scrollToBottom(true);

        // Get Model and Mode
        const modelValueRaw = document.getElementById('model-value').value || 'llama-3.1-8b-instant';
        const modeValueRaw = document.getElementById('mode-value').value || 'chat';

        let modeForServer = modeValueRaw;

        try {
            // Check if we should use streaming (disable for cached responses, images, docs, or search)
            const useStreaming = false; // Forced off to avoid issues as requested

            if (useStreaming) {
                // =================================================================
                // STREAMING RESPONSE
                // =================================================================
                await streamMessage(text, modelValueRaw, modeForServer, currentThreadId, loadingId);
            } else {
                // =================================================================
                // NON-STREAMING RESPONSE (Original behavior)
                // =================================================================
                const response = await fetch('vanta_api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        message: text,
                        model: modelValueRaw,
                        mode: modeForServer,
                        search_mode: currentSearchMode,
                        thread_id: currentThreadId,
                        // NEW: Vision/Doc Fields
                        image_data: imageData,
                        doc_text: docText,
                        stream: false
                    })
                });

                const data = await response.json();

                // Check if loading element still exists before removing
                const loadingEl = document.getElementById(loadingId);
                if (loadingEl) loadingEl.remove();

                if (data.error) {
                    appendMessage('vanta', `Error: ${data.error}`);
                } else {
                    // Pass sources and images to appendMessage if available
                    // Also pass cached flag and summary info
                    const options = {
                        sources: data.sources || [],
                        images: data.images || [],
                        cached: data.cached || false,
                        summaryInfo: data.summary_info || null
                    };
                    appendMessage('vanta', data.reply, options);
                    loadThreadList(); // Update titles

                    // Show toast if response was cached
                    if (data.cached) {
                        showToast('Response served from cache');
                    }
                }
            }

        } catch (err) {
            const loadingEl = document.getElementById(loadingId);
            if (loadingEl) loadingEl.remove();
            appendMessage('vanta', `Connection error.`);
            console.error(err);
        }

        scrollToBottom();
    }

    // =================================================================
    // STREAMING MESSAGE HANDLER
    // =================================================================

    let currentStreamAbortController = null;

    async function streamMessage(userMessage, model, mode, threadId, loadingId) {
        // Create abort controller for this stream
        currentStreamAbortController = new AbortController();
        const signal = currentStreamAbortController.signal;

        try {
            // Create message element for streaming
            const messageDiv = document.createElement('div');
            messageDiv.className = 'message ai-message streaming-message';
            messageDiv.id = 'streaming-' + Date.now();

            const avatarDiv = document.createElement('div');
            avatarDiv.className = 'ai-avatar-sm';
            avatarDiv.textContent = 'V';

            const contentDiv = document.createElement('div');
            contentDiv.className = 'message-content';

            // Create container for streaming text
            const textContainer = document.createElement('div');
            textContainer.className = 'streaming-text-container';
            contentDiv.appendChild(textContainer);

            // Create blinking cursor
            const cursor = document.createElement('span');
            cursor.className = 'streaming-cursor';
            contentDiv.appendChild(cursor);

            messageDiv.appendChild(avatarDiv);
            messageDiv.appendChild(contentDiv);

            // Remove loading and append streaming message
            const loadingEl = document.getElementById(loadingId);
            if (loadingEl) loadingEl.remove();

            chatContainer.appendChild(messageDiv);
            scrollToBottom();

            // Start streaming request
            const response = await fetch('vanta_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    message: userMessage,
                    model: model,
                    mode: mode,
                    search_mode: 'none',
                    thread_id: threadId,
                    stream: true
                }),
                signal: signal
            });

            if (!response.ok) {
                throw new Error('Stream request failed');
            }

            // Read the stream
            const reader = response.body.getReader();
            const decoder = new TextDecoder();
            let fullText = '';
            let buffer = '';

            // Process stream chunks
            while (true) {
                const { done, value } = await reader.read();

                if (done) break;

                // Check if aborted
                if (signal.aborted) {
                    reader.cancel();
                    break;
                }

                // Decode chunk
                buffer += decoder.decode(value, { stream: true });

                // Process complete SSE events
                const lines = buffer.split('\n');
                buffer = lines.pop(); // Keep incomplete line in buffer

                for (const line of lines) {
                    const trimmed = line.trim();
                    if (!trimmed || !trimmed.startsWith('data:')) continue;

                    const dataStr = trimmed.substring(5).trim();

                    if (dataStr === '[DONE]') {
                        // Stream complete
                        break;
                    }

                    try {
                        const data = JSON.parse(dataStr);

                        if (data.error) {
                            throw new Error(data.error);
                        }

                        if (data.chunk) {
                            fullText += data.chunk;

                            // Split into words and animate
                            const words = data.chunk.split(/(\s+)/);
                            words.forEach((word, index) => {
                                if (word) {
                                    const span = document.createElement('span');
                                    span.className = 'streaming-word';
                                    span.textContent = word;
                                    span.style.animationDelay = `${index * 0.02}s`;
                                    textContainer.appendChild(span);
                                }
                            });

                            scrollToBottom(true);
                        }
                    } catch (e) {
                        // Ignore parse errors for incomplete chunks
                    }
                }
            }

            // Remove cursor and finalize message
            cursor.remove();
            messageDiv.classList.remove('streaming-message');

            // Convert streaming text to regular markdown
            // textContainer.innerHTML = marked.parse(fullText); // OLD

            // NEW: Apply Blacksite/Thinking parsing logic to streamed content
            if (fullText.includes('<answer>')) {
                const answerRegex = /<answer>([\s\S]*?)<\/answer>/g;  // Added global flag
                const matches = [...fullText.matchAll(answerRegex)];

                if (matches.length > 0) {
                    // Extract all answer blocks
                    let finalAnswer = matches.map(m => m[1].trim()).join('\n\n');
                    finalAnswer = finalAnswer.replace(/\[Internal analysis:[\s\S]*?\]/gi, '').trim();

                    // Everything else is reasoning (remove ALL answer blocks)
                    let thoughtProcess = fullText;
                    matches.forEach(match => {
                        thoughtProcess = thoughtProcess.replace(match[0], '');
                    });
                    thoughtProcess = thoughtProcess.trim();

                    textContainer.innerHTML = ''; // Clear raw

                    // Only create accordion if there's actual reasoning content
                    if (thoughtProcess && thoughtProcess.length > 0) {
                        const accordion = document.createElement('div');
                        accordion.className = 'reasoning-accordion';
                        accordion.innerHTML = `
                            <div class="accordion-header">
                                <svg class="reasoning-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/>
                                </svg>
                                <span>REASONING CHAIN</span>
                                <span class="icon-chevron">▼</span>
                            </div>
                            <div class="accordion-content">
                                ${marked.parse(thoughtProcess)}
                            </div>
                        `;
                        textContainer.appendChild(accordion);
                    }

                    // Only show answer if there's content
                    if (finalAnswer && finalAnswer.length > 0) {
                        const answerP = document.createElement('div');
                        answerP.innerHTML = marked.parse(finalAnswer);
                        textContainer.appendChild(answerP);
                    }
                } else {
                    textContainer.innerHTML = marked.parse(fullText);
                }

            } else if (fullText.includes('<thinking>')) {
                const thinkRegex = /<thinking>([\s\S]*?)<\/thinking>/g;
                const matches = [...fullText.matchAll(thinkRegex)];

                if (matches.length > 0) {
                    let combinedThought = matches.map(m => m[1].trim()).join('\n\n---\n\n');

                    // Remove all thinking blocks to get the answer
                    let finalAnswer = fullText;
                    matches.forEach(match => {
                        finalAnswer = finalAnswer.replace(match[0], '');
                    });
                    finalAnswer = finalAnswer.trim();

                    textContainer.innerHTML = ''; // Clear raw

                    // Only create accordion if there's thinking content
                    if (combinedThought && combinedThought.length > 0) {
                        const accordion = document.createElement('div');
                        accordion.className = 'reasoning-accordion';
                        accordion.innerHTML = `
                            <div class="accordion-header">
                                <svg class="reasoning-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/>
                                </svg>
                                <span>REASONING CHAIN</span>
                                <span class="icon-chevron">▼</span>
                            </div>
                            <div class="accordion-content">
                                ${marked.parse(combinedThought)}
                            </div>
                        `;
                        textContainer.appendChild(accordion);
                    }

                    // Only show answer if there's content
                    if (finalAnswer && finalAnswer.length > 0) {
                        const answerP = document.createElement('div');
                        answerP.innerHTML = marked.parse(finalAnswer);
                        textContainer.appendChild(answerP);
                    }
                } else {
                    textContainer.innerHTML = marked.parse(fullText);
                }
            } else {
                textContainer.innerHTML = marked.parse(fullText);
            }

            // FALLBACK: If for any reason parsing failed and container is empty, show raw text
            if (fullText && !textContainer.innerHTML.trim()) {
                console.warn('Vanta: Parsing failed to produce output, falling back to raw markdown.');
                textContainer.innerHTML = marked.parse(fullText);
            }

            // Add TTS button
            const ttsBtn = document.createElement('button');
            ttsBtn.className = 'btn-tts';
            ttsBtn.innerHTML = '🔊';
            ttsBtn.title = 'Read aloud';
            ttsBtn.onclick = (e) => {
                e.stopPropagation();
                playTTS(fullText.replace(/<thinking>[\s\S]*?<\/thinking>/, '').trim(), ttsBtn);
            };
            contentDiv.appendChild(ttsBtn);

            // Reload thread list
            loadThreadList();

        } catch (err) {
            console.error('Streaming error:', err);

            // Remove streaming message if error
            const streamingMsg = document.querySelector('.streaming-message');
            if (streamingMsg) streamingMsg.remove();

            // Show error message
            if (err.name !== 'AbortError') {
                appendMessage('vanta', `Error: ${err.message || 'Streaming failed'}`);
            }
        } finally {
            currentStreamAbortController = null;
        }
    }

    // Function to abort current stream
    function abortCurrentStream() {
        if (currentStreamAbortController) {
            currentStreamAbortController.abort();
            currentStreamAbortController = null;
            return true;
        }
        return false;
    }

    // Add Escape key handler for aborting streams
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (abortCurrentStream()) {
                showToast('Response stream cancelled');
            }
        }
    });

    // --- Message Rendering (Updated for new UI) ---

    function appendMessage(role, text, options = {}) {
        // Handle both old signature (sources, images) and new signature (options object)
        let sources = [], images = [], cached = false, summaryInfo = null;

        if (Array.isArray(options)) {
            // Old signature: appendMessage(role, text, sources, images)
            sources = options;
            images = arguments[3] || [];
        } else {
            // New signature: appendMessage(role, text, { sources, images, cached, summaryInfo })
            sources = options.sources || [];
            images = options.images || [];
            cached = options.cached || false;
            summaryInfo = options.summaryInfo || null;
        }
        const div = document.createElement('div');
        // New UI classes: ai-message / user-message
        const typeClass = role === 'user' ? 'user-message' : 'ai-message';
        div.className = `message ${typeClass}`;

        // Avatars
        const avatarDiv = document.createElement('div');
        avatarDiv.className = role === 'user' ? 'user-avatar-sm' : 'ai-avatar-sm';
        avatarDiv.textContent = role === 'user' ? 'U' : 'V';

        // Content
        const contentDiv = document.createElement('div');
        contentDiv.className = 'message-content';

        // 1. Blacksite Logic (Inverse Tagging: Output in <answer>, rest is thinking)
        if (role === 'vanta' && text.includes('<answer>')) {
            const answerRegex = /<answer>([\s\S]*?)<\/answer>/g;  // Added global flag
            const matches = [...text.matchAll(answerRegex)];

            if (matches.length > 0) {
                // Extract all answer blocks
                let finalAnswer = matches.map(m => m[1].trim()).join('\n\n');

                // Cleanup: Remove any [Internal analysis] blocks that leaked in
                finalAnswer = finalAnswer.replace(/\[Internal analysis:[\s\S]*?\]/gi, '').trim();

                // Everything else is reasoning (remove ALL answer blocks)
                let thoughtProcess = text;
                matches.forEach(match => {
                    thoughtProcess = thoughtProcess.replace(match[0], '');
                });
                thoughtProcess = thoughtProcess.trim();

                // Only create accordion if there's actual reasoning content
                if (thoughtProcess && thoughtProcess.length > 0) {
                    const accordion = document.createElement('div');
                    accordion.className = 'reasoning-accordion';
                    accordion.innerHTML = `
                        <div class="accordion-header">
                            <svg class="reasoning-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/>
                            </svg>
                            <span>REASONING CHAIN</span>
                            <span class="icon-chevron">▼</span>
                        </div>
                        <div class="accordion-content">
                            ${marked.parse(thoughtProcess)}
                        </div>
                    `;
                    contentDiv.appendChild(accordion);
                }

                // Only show answer if there's content
                if (finalAnswer && finalAnswer.length > 0) {
                    const answerP = document.createElement('div');
                    answerP.innerHTML = marked.parse(finalAnswer);
                    contentDiv.appendChild(answerP);
                }
            } else {
                contentDiv.innerHTML = marked.parse(text);
            }

            // 2. Legacy/Deep Think Logic (Parse <thinking>)
        } else if (role === 'vanta' && text.includes('<thinking>')) {
            const thinkRegex = /<thinking>([\s\S]*?)<\/thinking>/g; // Global flag to catch all occurrences
            const matches = [...text.matchAll(thinkRegex)];

            if (matches.length > 0) {
                // Combine all thinking blocks
                let combinedThought = matches.map(m => m[1].trim()).join('\n\n---\n\n');

                // Remove all thinking blocks to get the answer
                let finalAnswer = text;
                matches.forEach(match => {
                    finalAnswer = finalAnswer.replace(match[0], '');
                });
                finalAnswer = finalAnswer.trim();

                // Only create accordion if there's thinking content
                if (combinedThought && combinedThought.length > 0) {
                    const accordion = document.createElement('div');
                    accordion.className = 'reasoning-accordion';
                    accordion.innerHTML = `
                        <div class="accordion-header">
                            <svg class="reasoning-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/>
                            </svg>
                            <span>REASONING CHAIN</span>
                            <span class="icon-chevron">▼</span>
                        </div>
                        <div class="accordion-content">
                            ${marked.parse(combinedThought)}
                        </div>
                    `;
                    contentDiv.appendChild(accordion);
                }

                // Only show answer if there's content
                if (finalAnswer && finalAnswer.length > 0) {
                    const answerP = document.createElement('div');
                    answerP.innerHTML = marked.parse(finalAnswer);
                    contentDiv.appendChild(answerP);
                }
            } else {
                contentDiv.innerHTML = marked.parse(text);
            }
        } else {
            // Normal message
            if (typeof marked !== 'undefined') {
                contentDiv.innerHTML = marked.parse(text);
            } else {
                contentDiv.innerHTML = text.replace(/\n/g, '<br>');
            }
        }

        // Add Images Section if available (from search results)
        if (role === 'vanta' && images && images.length > 0) {
            const imagesDiv = document.createElement('div');
            imagesDiv.className = 'search-images-container';
            imagesDiv.innerHTML = `
                <div class="search-images-header">
                    <svg class="search-images-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                        <circle cx="8.5" cy="8.5" r="1.5"/>
                        <polyline points="21 15 16 10 5 21"/>
                    </svg>
                    <span>Images from search</span>
                </div>
                <div class="search-images-grid">
                    ${images.map(img => `
                        <div class="search-image-item" title="${img.description || 'Search result image'}">
                            <img src="${img.url}" alt="${img.description || 'Search result'}" loading="lazy" 
                                 onerror="this.parentElement.style.display='none'"
                                 onclick="window.open('${img.url}', '_blank')">
                        </div>
                    `).join('')}
                </div>
            `;
            contentDiv.appendChild(imagesDiv);
        }

        // Add Sources Section if available
        if (role === 'vanta' && sources && sources.length > 0) {
            const sourcesDiv = document.createElement('div');
            sourcesDiv.className = 'sources-container';
            sourcesDiv.innerHTML = `
                <div class="sources-header">
                    <svg class="sources-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                    </svg>
                    <span>Sources</span>
                </div>
                <div class="sources-list">
                    ${sources.map(s => `
                        <a href="${s.url || '#'}" target="_blank" rel="noopener" class="source-card" title="${s.title || 'Source'}">
                            <svg class="source-link-icon" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/>
                                <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>
                            </svg>
                            <span class="source-card-title">${truncateText(s.title || 'Source', 25)}</span>
                        </a>
                    `).join('')}
                </div>
            `;
            contentDiv.appendChild(sourcesDiv);
        }

        // Add Cache Badge if response was cached
        if (role === 'vanta' && cached) {
            appendCacheBadge(contentDiv);
        }

        // Add Summary Accordion if messages were summarized
        if (role === 'vanta' && summaryInfo) {
            appendSummaryAccordion(contentDiv, summaryInfo);
        }

        // TTS Button (append to content or wrapper? New UI fits better in content maybe, or after it)
        if (role === 'vanta') {
            const ttsBtn = document.createElement('button');
            ttsBtn.className = 'btn-tts';
            ttsBtn.innerHTML = '🔊';
            ttsBtn.title = 'Read aloud';
            ttsBtn.onclick = (e) => {
                e.stopPropagation();
                playTTS(text.replace(/<thinking>[\s\S]*?<\/thinking>/, '').trim(), ttsBtn);
            };
            contentDiv.appendChild(ttsBtn);
        }

        if (role === 'user') {
            div.appendChild(contentDiv);
            div.appendChild(avatarDiv);
        } else {
            div.appendChild(avatarDiv);
            div.appendChild(contentDiv);
        }
        chatContainer.appendChild(div);
        // Attach code copy buttons for any code blocks in this message
        attachCodeCopyButtons(div);

        // Performance: Trim old messages if we have too many
        trimOldMessages();

        // Performance: Setup lazy rendering for this message
        setupLazyRendering(div);
    }

    // ================================================
    // PERFORMANCE OPTIMIZATION: Message Limit
    // ================================================
    const MAX_VISIBLE_MESSAGES = 100; // Keep last 100 messages in DOM

    function trimOldMessages() {
        // Skip in performance mode
        if (document.body && document.body.classList.contains('perf-mode')) return;

        const messages = chatContainer.querySelectorAll('.message');
        // Keep loading messages too
        const loadingMessages = chatContainer.querySelectorAll('[id^="loading-"]');
        const totalMessages = messages.length + loadingMessages.length;

        if (totalMessages > MAX_VISIBLE_MESSAGES) {
            // Remove oldest messages (first children that aren't loading)
            let toRemove = totalMessages - MAX_VISIBLE_MESSAGES;

            // Get all direct children
            const children = Array.from(chatContainer.children);

            for (const child of children) {
                if (toRemove <= 0) break;

                // Don't remove loading indicators
                if (child.id && child.id.startsWith('loading-')) continue;

                // Mark as hidden instead of removing (for potential restoration)
                if (child.classList.contains('message')) {
                    child.style.display = 'none';
                    child.classList.add('trimmed-message');
                    toRemove--;
                }
            }
        }
    }

    // Restore trimmed messages (called when loading a new thread)
    function restoreTrimmedMessages() {
        const trimmedMessages = chatContainer.querySelectorAll('.trimmed-message');
        trimmedMessages.forEach(msg => {
            msg.style.display = '';
            msg.classList.remove('trimmed-message');
        });
    }

    // ================================================
    // PERFORMANCE OPTIMIZATION: Lazy Rendering
    // ================================================
    let messageObserver = null;
    const LAZY_RENDER_THRESHOLD = 200; // pixels before coming into view

    function setupLazyRendering(messageDiv) {
        // Skip in performance mode or if IntersectionObserver not supported
        if (document.body && document.body.classList.contains('perf-mode')) return;
        if (!('IntersectionObserver' in window)) return;

        // Create observer if not exists
        if (!messageObserver) {
            messageObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        // Message is visible - ensure it's rendered
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'none';
                    } else if (!entry.target.classList.contains('trimmed-message')) {
                        // Message is not visible - could defer rendering
                        // For now, just ensure it's stable
                    }
                });
            }, {
                root: chatContainer,
                rootMargin: `${LAZY_RENDER_THRESHOLD}px`,
                threshold: 0
            });
        }

        // Mark message for lazy rendering with initial opacity transition
        messageDiv.style.opacity = '0';
        messageDiv.style.transform = 'translateY(10px)';
        messageDiv.style.transition = 'opacity 0.3s ease, transform 0.3s ease';

        // Observe the message
        messageObserver.observe(messageDiv);
    }

    // ================================================
    // PERFORMANCE OPTIMIZATION: Debounced Scroll Handler
    // ================================================
    let scrollTimeout = null;
    chatContainer.addEventListener('scroll', () => {
        if (scrollTimeout) clearTimeout(scrollTimeout);
        scrollTimeout = setTimeout(() => {
            // Hide trimmed messages indicator if user scrolled up
            checkForTrimmedMessages();
        }, 150);
    }, { passive: true });

    function checkForTrimmedMessages() {
        const trimmedMessages = chatContainer.querySelectorAll('.trimmed-message');
        if (trimmedMessages.length > 0) {
            // Could show a "Load more messages" button here
            // For now, just log
            console.log(`${trimmedMessages.length} older messages hidden`);
        }
    }

    // Helper to truncate text
    function truncateText(text, maxLen) {
        if (!text) return '';
        return text.length > maxLen ? text.substring(0, maxLen) + '...' : text;
    }

    function appendLoading(searchMode = 'none') {
        const id = 'loading-' + Date.now();
        const div = document.createElement('div');
        div.id = id;
        div.className = 'message ai-message';

        // Determine status message based on search mode with SVG icons
        let statusMsg = '';
        let statusClass = '';
        if (searchMode === 'search') {
            statusMsg = `<span class="typing-status search-active">
                <svg class="status-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/><path d="M11 8v6M8 11h6"/>
                </svg>
                Searching the web...
            </span>`;
            statusClass = 'search-active';
        } else if (searchMode === 'research') {
            statusMsg = `<span class="typing-status research-active">
                <svg class="status-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M9 3h6v2H9zM12 5v3"/><circle cx="12" cy="14" r="6"/><path d="M12 11v6M9 14h6"/><path d="M8 20l-2 2M16 20l2 2"/>
                </svg>
                Conducting deep research...
            </span>`;
            statusClass = 'research-active';
        }

        div.innerHTML = `
            <div class="ai-avatar-sm">V</div>
            <div class="message-content">
                ${statusMsg}
                <div class="typing">
                    <div class="dot"></div>
                    <div class="dot"></div>
                    <div class="dot"></div>
                </div>
            </div>
        `;
        chatContainer.appendChild(div);
        // Attach code copy buttons if any within the loading indicator (rare)
        attachCodeCopyButtons(div);
        return id;
    }

    // --- Helper Functions ---

    function scrollToBottom(force = false) {
        // Only auto-scroll if user is near bottom or force is true
        // This prevents scrolling when user is reading old messages
        const isNearBottom = chatContainer.scrollHeight - chatContainer.scrollTop - chatContainer.clientHeight < 300;

        if (force || isNearBottom) {
            // Use requestAnimationFrame for smoother scrolling
            requestAnimationFrame(() => {
                chatContainer.scrollTo({
                    top: chatContainer.scrollHeight,
                    behavior: isNearBottom ? 'auto' : 'smooth'
                });
            });
        }
    }

    // Code copy helper (adds a Copy button to each code block in a message)
    function attachCodeCopyButtons(container) {
        try {
            const blocks = container.querySelectorAll('pre > code');
            blocks.forEach(code => {
                const pre = code.parentNode;
                if (pre && !pre.classList.contains('code-processed')) {
                    pre.style.position = 'relative';
                    const btn = document.createElement('button');
                    btn.textContent = 'Copy';
                    btn.className = 'code-copy-btn';
                    btn.type = 'button';
                    btn.addEventListener('click', async () => {
                        try {
                            await navigator.clipboard.writeText(code.innerText);
                            btn.textContent = 'Copied';
                            setTimeout(() => btn.textContent = 'Copy', 1500);
                        } catch {
                            btn.textContent = 'Failed';
                            setTimeout(() => btn.textContent = 'Copy', 1500);
                        }
                    });
                    pre.appendChild(btn);
                    pre.classList.add('code-processed');
                }
            });
        } catch { /* ignore */ }
    }

    // TTS Provider with improved error handling and loading states
    let currentAudio = null;
    let currentActiveTTSButton = null;

    async function playTTS(text, buttonElement = null) {
        if (!text || text.trim() === '') return;

        // If clicking the same button that is already playing, stop it
        if (currentActiveTTSButton === buttonElement && (currentAudio || (window.speechSynthesis && window.speechSynthesis.speaking))) {
            stopAllAudio();
            return;
        }

        // Stop any currently playing audio and reset previous button
        stopAllAudio();

        // Show loading/playing state
        if (buttonElement) {
            currentActiveTTSButton = buttonElement;
            // Only save original content if we haven't already (prevents overwriting with stop icon)
            if (!buttonElement.classList.contains('playing')) {
                buttonElement.dataset.originalContent = buttonElement.innerHTML;
            }
            buttonElement.innerHTML = '⏹'; // Stop icon
            buttonElement.classList.add('playing');
        }

        try {
            const res = await fetch('tts_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ text: text })
            });

            const contentType = res.headers.get('content-type');

            if (contentType && contentType.includes('application/json')) {
                const data = await res.json();

                if (data.success && data.audio) {
                    const audioFormat = data.format || 'wav';
                    currentAudio = new Audio("data:audio/" + audioFormat + ";base64," + data.audio);
                    currentAudio.onended = () => {
                        resetTTSButton(buttonElement);
                        currentAudio = null;
                        currentActiveTTSButton = null;
                    };
                    currentAudio.onerror = () => {
                        showTTSFallback(text, buttonElement);
                    };
                    currentAudio.play();
                } else {
                    showTTSFallback(text, buttonElement);
                }
            } else {
                const blob = await res.blob();
                const audioUrl = URL.createObjectURL(blob);
                currentAudio = new Audio(audioUrl);
                currentAudio.onended = () => {
                    URL.revokeObjectURL(audioUrl);
                    resetTTSButton(buttonElement);
                    currentAudio = null;
                    currentActiveTTSButton = null;
                };
                currentAudio.onerror = () => {
                    URL.revokeObjectURL(audioUrl);
                    showTTSFallback(text, buttonElement);
                };
                currentAudio.play();
            }
        } catch (e) {
            console.error('TTS request error:', e);
            showTTSFallback(text, buttonElement);
        }
    }

    function stopAllAudio() {
        if (currentAudio) {
            currentAudio.pause();
            currentAudio = null;
        }
        if (currentActiveTTSButton) {
            resetTTSButton(currentActiveTTSButton);
            currentActiveTTSButton = null;
        }
        if (window.speechSynthesis) {
            window.speechSynthesis.cancel();
        }
    }

    function resetTTSButton(btn) {
        if (btn && btn.dataset.originalContent) {
            btn.innerHTML = btn.dataset.originalContent;
            btn.classList.remove('playing');
        }
    }

    // Fallback to browser's built-in TTS
    function showTTSFallback(text, buttonElement = null) {
        // Clear audio if any
        currentAudio = null;

        // Try browser's SpeechSynthesis as fallback
        if ('speechSynthesis' in window) {
            const utterance = new SpeechSynthesisUtterance(text);
            utterance.rate = 1.0;
            utterance.pitch = 1.0;
            utterance.volume = 1.0;

            utterance.onstart = () => {
                if (buttonElement) {
                    currentActiveTTSButton = buttonElement;
                    if (!buttonElement.classList.contains('playing')) {
                        buttonElement.dataset.originalContent = buttonElement.innerHTML;
                    }
                    buttonElement.innerHTML = '⏹';
                    buttonElement.classList.add('playing');
                }
            };

            utterance.onend = () => {
                resetTTSButton(buttonElement);
                currentActiveTTSButton = null;
            };

            utterance.onerror = () => {
                resetTTSButton(buttonElement);
                currentActiveTTSButton = null;
            };

            const voices = window.speechSynthesis.getVoices();
            const preferredVoice = voices.find(v =>
                v.lang.startsWith('en') && (v.name.includes('Male') || v.name.includes('Google US English'))
            ) || voices.find(v => v.lang.startsWith('en'));

            if (preferredVoice) {
                utterance.voice = preferredVoice;
            }

            window.speechSynthesis.speak(utterance);
        } else {
            resetTTSButton(buttonElement);
            console.warn('Browser TTS not supported');
        }
    }

    // Expose stop function globally
    window.stopSpeech = stopAllAudio;

    // --- Document Processing (Part 2: Client-side Extraction) ---

    // Toggle Document Panel (now just triggers file input for simplicity)
    function toggleDocumentPanel() {
        if (documentInput) documentInput.click();
    }

    async function handleDocumentUpload(e) {
        const file = e.target.files[0];
        if (!file) return;

        // Reset state
        currentAttachmentData = null;
        currentAttachmentType = null;

        const fileType = file.type;
        const fileName = file.name;

        // Show Preview immediately
        showPreview(fileName, "Processing...");

        try {
            if (fileType.includes('image')) {
                // Image Handling
                const base64 = await toBase64(file);
                currentAttachmentData = base64; // "data:image/png;base64,..."
                currentAttachmentType = 'image';
                updatePreviewStatus("Ready (Image)");

            } else if (fileType.includes('pdf')) {
                // PDF Handling
                updatePreviewStatus("Extracting text...");
                const text = await extractTextFromPDF(file);
                currentAttachmentData = text;
                currentAttachmentType = 'document';
                updatePreviewStatus("Ready (PDF Text)");

            } else {
                alert("Unsupported file type. Please upload Image or PDF.");
                removeDocument();
            }
        } catch (err) {
            console.error(err);
            updatePreviewStatus("Error");
            alert("Failed to process file: " + err.message);
            removeDocument();
        }

        // Reset input so same file can be selected again if needed
        e.target.value = '';
    }

    // --- Helpers for Vision ---

    function toBase64(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.readAsDataURL(file);
            reader.onload = () => resolve(reader.result);
            reader.onerror = error => reject(error);
        });
    }

    async function extractTextFromPDF(file) {
        if (!window.pdfjsLib) throw new Error("PDF.js library not loaded");

        const arrayBuffer = await file.arrayBuffer();
        const pdf = await pdfjsLib.getDocument({ data: arrayBuffer }).promise;
        let fullText = "";

        for (let i = 1; i <= pdf.numPages; i++) {
            const page = await pdf.getPage(i);
            const textContent = await page.getTextContent();
            const pageText = textContent.items.map(item => item.str).join(' ');
            fullText += `[Page ${i}]\n${pageText}\n\n`;
        }
        return fullText;
    }

    // --- preview UI helpers ---

    function showPreview(name, status) {
        const previewEl = document.getElementById('document-preview');
        const nameEl = document.getElementById('preview-name');

        if (previewEl && nameEl) {
            previewEl.style.display = 'flex';
            nameEl.textContent = `${name} (${status})`;
            nameEl.dataset.pureName = name; // Store name
        }
    }

    function updatePreviewStatus(status) {
        const nameEl = document.getElementById('preview-name');
        if (nameEl) {
            const name = nameEl.dataset.pureName || "File";
            nameEl.textContent = `${name} (${status})`;
        }
    }

    window.removeDocument = function () {
        const previewEl = document.getElementById('document-preview');
        const input = document.getElementById('document-input');

        if (previewEl) previewEl.style.display = 'none';
        if (input) input.value = ''; // Reset input

        currentAttachmentData = null;
        currentAttachmentType = null;

        // Also hide legacy panel if open
        const panel = document.getElementById('document-panel');
        if (panel) panel.style.display = 'none';
    };

    // Expose closeDocumentPanel for legacy UI compatibility
    window.closeDocumentPanel = function () {
        const panel = document.getElementById('document-panel');
        if (panel) panel.style.display = 'none';
    };

    // Cleanup
    window.addEventListener('beforeunload', () => {
        if (vantaEffect) vantaEffect.destroy();
    });

    // ================================================
    // KEYBOARD SHORTCUTS (Part 4 Enhancement)
    // ================================================

    // Helper: Check if user is typing in an input field
    function isTypingInInput() {
        const activeElement = document.activeElement;
        if (!activeElement) return false;

        const tagName = activeElement.tagName.toLowerCase();
        const isInputElement = tagName === 'input' || tagName === 'textarea' || tagName === 'select';
        const isContentEditable = activeElement.isContentEditable;

        return isInputElement || isContentEditable;
    }

    document.addEventListener('keydown', (e) => {
        const isModKey = e.ctrlKey || e.metaKey;

        // Escape: Close modals/cancel (always works, even when typing)
        if (e.key === 'Escape') {
            // Close export dropdown
            const exportDropdown = document.getElementById('export-dropdown');
            if (exportDropdown && exportDropdown.style.display !== 'none') {
                exportDropdown.style.display = 'none';
            }

            // Close search results
            const searchResults = document.getElementById('search-results');
            if (searchResults && searchResults.style.display !== 'none') {
                searchResults.style.display = 'none';
            }

            // Clear search input and blur
            const searchInput = document.getElementById('history-search-input');
            if (searchInput && document.activeElement === searchInput) {
                searchInput.blur();
            }

            return;
        }

        // All other shortcuts: Don't trigger while typing in inputs
        if (isTypingInInput()) {
            return;
        }

        // Cmd/Ctrl + Enter: Send message
        if (isModKey && e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
            return;
        }

        // Cmd/Ctrl + N: New conversation
        if (isModKey && e.key === 'n' && !e.shiftKey) {
            e.preventDefault();
            createNewThread();
            showToast('New conversation started');
            return;
        }

        // Cmd/Ctrl + K: Focus search
        if (isModKey && e.key === 'k' && !e.shiftKey) {
            e.preventDefault();
            const searchInput = document.getElementById('history-search-input');
            if (searchInput) {
                searchInput.focus();
            }
            return;
        }

        // Cmd/Ctrl + Shift + E: Export conversation
        if (isModKey && e.shiftKey && e.key === 'E') {
            e.preventDefault();
            toggleExportDropdown();
            return;
        }

        // Cmd/Ctrl + Up: Edit last message
        if (isModKey && e.key === 'ArrowUp' && !e.shiftKey) {
            e.preventDefault();
            // Find last user message
            const userMessages = document.querySelectorAll('.user-message .message-content');
            if (userMessages.length > 0) {
                const lastMessage = userMessages[userMessages.length - 1];
                const text = lastMessage.textContent.trim();
                userInput.value = text;
                userInput.focus();
                // Trigger input event to resize
                userInput.dispatchEvent(new Event('input'));
            }
            return;
        }

        // Cmd/Ctrl + Shift + Up/Down: Navigate threads
        if (isModKey && e.shiftKey && (e.key === 'ArrowUp' || e.key === 'ArrowDown')) {
            e.preventDefault();
            const threads = document.querySelectorAll('.history-item');
            if (threads.length === 0) return;

            const currentActive = document.querySelector('.history-item.active');
            let currentIndex = -1;
            if (currentActive) {
                threads.forEach((t, i) => {
                    if (t === currentActive) currentIndex = i;
                });
            }

            let newIndex;
            if (e.key === 'ArrowUp') {
                newIndex = currentIndex > 0 ? currentIndex - 1 : threads.length - 1;
            } else {
                newIndex = currentIndex < threads.length - 1 ? currentIndex + 1 : 0;
            }

            threads[newIndex].click();
            return;
        }
    });

    // ================================================
    // EXPORT FUNCTIONALITY (Part 5 Enhancement)
    // ================================================

    const exportBtn = document.getElementById('export-btn');
    const exportDropdown = document.getElementById('export-dropdown');

    if (exportBtn && exportDropdown) {
        exportBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            toggleExportDropdown();
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', () => {
            exportDropdown.style.display = 'none';
        });

        // Handle export options
        exportDropdown.querySelectorAll('.export-option').forEach(option => {
            option.addEventListener('click', async (e) => {
                e.stopPropagation();
                const format = option.dataset.format;
                await exportConversation(format);
                exportDropdown.style.display = 'none';
            });
        });
    }

    function toggleExportDropdown() {
        if (!exportDropdown) return;
        const isVisible = exportDropdown.style.display !== 'none';
        exportDropdown.style.display = isVisible ? 'none' : 'block';
    }

    async function exportConversation(format) {
        if (!currentThreadId) {
            showToast('No conversation to export');
            return;
        }

        try {
            const response = await fetch('export_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    thread_id: currentThreadId,
                    format: format
                })
            });

            if (!response.ok) {
                throw new Error('Export failed');
            }

            // Get filename from Content-Disposition header or generate one
            const contentDisposition = response.headers.get('Content-Disposition');
            let filename = 'vanta_conversation';
            if (contentDisposition) {
                const match = contentDisposition.match(/filename="(.+)"/);
                if (match) filename = match[1];
            }

            // Add appropriate extension (PDF exports as .pdf.html for print optimization)
            const extensions = { markdown: '.md', html: '.html', json: '.json', pdf: '.pdf.html' };
            if (!filename.endsWith(extensions[format] || '')) {
                filename += extensions[format] || '';
            }

            // Download the file
            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);

            showToast(`Exported as ${format.toUpperCase()}`);
        } catch (err) {
            console.error('Export error:', err);
            showToast('Export failed');
        }
    }

    // ================================================
    // HISTORY SEARCH (Part 6 Enhancement)
    // ================================================

    const historySearchInput = document.getElementById('history-search-input');
    const searchResults = document.getElementById('search-results');
    let searchDebounceTimer = null;

    if (historySearchInput && searchResults) {
        historySearchInput.addEventListener('input', (e) => {
            const query = e.target.value.trim();

            // Clear previous timer
            if (searchDebounceTimer) {
                clearTimeout(searchDebounceTimer);
            }

            // Hide results if query is empty
            if (query.length < 2) {
                searchResults.style.display = 'none';
                return;
            }

            // Debounce search
            searchDebounceTimer = setTimeout(() => {
                performSearch(query);
            }, 300);
        });

        // Close results when clicking outside
        document.addEventListener('click', (e) => {
            if (!e.target.closest('#history-search-container')) {
                searchResults.style.display = 'none';
            }
        });
    }

    async function performSearch(query) {
        try {
            const response = await fetch('search_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ query: query, limit: 10 })
            });

            const data = await response.json();

            if (data.error) {
                console.error('Search error:', data.error);
                return;
            }

            renderSearchResults(data.results || []);
        } catch (err) {
            console.error('Search request error:', err);
        }
    }

    function renderSearchResults(results) {
        if (!searchResults) return;

        if (results.length === 0) {
            searchResults.innerHTML = '<div class="search-result-item" style="color: var(--color-text-muted);">No results found</div>';
            searchResults.style.display = 'block';
            return;
        }

        searchResults.innerHTML = results.map(result => `
            <div class="search-result-item" data-thread-id="${result.thread_id}">
                <div style="font-weight: 500; margin-bottom: 4px;">${escapeHtml(result.thread_title)}</div>
                <div style="font-size: 12px; color: var(--color-text-muted);">
                    ${result.role === 'user' ? 'You' : 'Vanta'}: ${result.snippet}
                </div>
            </div>
        `).join('');

        // Add click handlers
        searchResults.querySelectorAll('.search-result-item').forEach(item => {
            item.addEventListener('click', () => {
                const threadId = item.dataset.threadId;
                if (threadId) {
                    loadThread(threadId);
                    searchResults.style.display = 'none';
                    if (historySearchInput) {
                        historySearchInput.value = '';
                    }
                }
            });
        });

        searchResults.style.display = 'block';
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // ================================================
    // TOAST NOTIFICATIONS
    // ================================================

    function showToast(message) {
        // Check if toast container exists
        let toastContainer = document.querySelector('.toast-container');
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.className = 'toast-container';
            document.body.appendChild(toastContainer);
        }

        const toast = document.createElement('div');
        toast.className = 'toast';
        toast.textContent = message;
        toastContainer.appendChild(toast);

        // Remove after delay
        setTimeout(() => {
            toast.classList.add('hiding');
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    // ================================================
    // CACHE BADGE DISPLAY
    // ================================================

    function appendCacheBadge(contentDiv) {
        const cacheBadge = document.createElement('span');
        cacheBadge.className = 'cache-badge';
        cacheBadge.innerHTML = `
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 2L2 7l10 5 10-5-10-5z"/>
                <path d="M2 17l10 5 10-5"/>
                <path d="M2 12l10 5 10-5"/>
            </svg>
            Cached
        `;
        contentDiv.appendChild(cacheBadge);
    }

    // ================================================
    // SUMMARY ACCORDION DISPLAY
    // ================================================

    function appendSummaryAccordion(contentDiv, summaryInfo) {
        if (!summaryInfo || !summaryInfo.summary) return;

        const accordion = document.createElement('div');
        accordion.className = 'summary-accordion';
        accordion.innerHTML = `
            <div class="summary-header" onclick="this.parentElement.classList.toggle('open')">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                    <line x1="16" y1="13" x2="8" y2="13"/>
                    <line x1="16" y1="17" x2="8" y2="17"/>
                    <polyline points="10 9 9 9 8 9"/>
                </svg>
                <span>${summaryInfo.count} messages summarized</span>
                <span style="margin-left: auto;">▼</span>
            </div>
            <div class="summary-content" style="display: none;">
                ${marked.parse(summaryInfo.summary)}
            </div>
        `;

        // Toggle content visibility
        accordion.querySelector('.summary-header').addEventListener('click', function () {
            const content = this.nextElementSibling;
            content.style.display = content.style.display === 'none' ? 'block' : 'none';
            const arrow = this.querySelector('span:last-child');
            arrow.textContent = content.style.display === 'none' ? '▼' : '▲';
        });

        contentDiv.insertBefore(accordion, contentDiv.firstChild);
    }

}); // End DOMContentLoaded
