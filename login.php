<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Vanta AI</title>
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r134/three.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/vanta/0.5.24/vanta.fog.min.js"></script>
    <style>
        /* Specific adjustments for Login page if needed over general style.css */
        .loading {
            opacity: 0.7;
            pointer-events: none;
        }

        #error-msg {
            color: #ff4444;
            font-size: 0.85rem;
            margin-top: 1rem;
            text-align: center;
            display: none;
        }
    </style>
</head>

<body>

    <section class="login-section">
        <!-- Noise Overlay -->
        <div class="noise-overlay"></div>
        <div class="hero-bg" id="vanta-bg"></div>

        <div class="login-card">
            <div class="login-header">
                <a href="index.html" class="login-logo">VANTA</a>
                <p class="login-subtitle">Sign in to your intelligent workspace</p>
            </div>

            <form id="loginForm">
                <div class="form-group">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" id="username" class="form-input" placeholder="Enter your username" required
                        autocomplete="username">
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" id="password" class="form-input" placeholder="Enter your password" required
                        autocomplete="current-password">
                </div>

                <div class="form-actions">
                    <div class="form-check">
                        <!-- Optional: Remember Me checkbox if needed later -->
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-full">Sign In</button>
                <div id="error-msg">Invalid credentials. Please try again.</div>

                <div class="login-footer">
                    <p>Don't have an account? <a href="#" onclick="alert('Contact administrator for access.')">Contact
                            Admin</a>
                    </p>
                    <div style="margin-top: 1rem;">
                        <p class="hps-labs">Made by <span class="hps-brand">HPS Labs</span></p>
                    </div>
                </div>
            </form>
        </div>
    </section>

    <script src="script.js"></script>
    <script>
        // Init Vanta mainly for login page if script.js didn't catch it automatically
        // (script.js has DOMContentLoaded listener, so it should work if IDs match)

        // Login Logic
        document.getElementById('loginForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = document.querySelector('button[type="submit"]');
            const errorMsg = document.getElementById('error-msg');
            const username = document.getElementById('username').value;
            const password = document.getElementById('password').value;

            // Reset UI
            const originalText = btn.textContent;
            btn.textContent = 'Verifying...';
            btn.classList.add('loading');
            errorMsg.style.display = 'none';

            try {
                const res = await fetch('auth.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ username, password })
                });

                const data = await res.json();

                if (data.success) {
                    btn.textContent = 'Redirecting...';
                    window.location.href = 'index.php';
                } else {
                    errorMsg.textContent = 'Invalid credentials.';
                    errorMsg.style.display = 'block';
                    btn.textContent = originalText;
                    btn.classList.remove('loading');
                }
            } catch (err) {
                console.error(err);
                errorMsg.textContent = 'Connection Error.';
                errorMsg.style.display = 'block';
                btn.textContent = originalText;
                btn.classList.remove('loading');
            }
        });
    </script>
</body>

</html>