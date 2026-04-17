<?php
/**
 * 로그인 페이지
 */
$csrfToken = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="ko" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>로그인 - 텐트깔끄미</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@picocss/pico@2/css/pico.min.css">
    <style>
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            background: #f8f9fa;
        }
        .login-container {
            width: 100%;
            max-width: 400px;
            padding: 1rem;
        }
        .login-card {
            background: #fff;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .login-header h1 {
            font-size: 1.4rem;
            margin-bottom: 0.25rem;
        }
        .login-header p {
            color: #6c757d;
            font-size: 0.9rem;
            margin: 0;
        }
        .error-message {
            background: #fee2e2;
            color: #dc2626;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            font-size: 0.875rem;
            margin-bottom: 1rem;
            display: none;
        }
        .error-message.visible {
            display: block;
        }
        button[type="submit"] {
            width: 100%;
            margin-top: 0.5rem;
        }
        button[type="submit"]:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        input {
            font-size: 1rem !important;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h1>텐트깔끄미</h1>
                <p>AI 마케팅 협업 시스템</p>
            </div>

            <div id="errorMsg" class="error-message"></div>

            <form id="loginForm" method="post" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

                <label for="username">
                    아이디
                    <input type="text" id="username" name="username"
                           placeholder="아이디를 입력하세요"
                           autocomplete="username"
                           required autofocus>
                </label>

                <label for="password">
                    비밀번호
                    <input type="password" id="password" name="password"
                           placeholder="비밀번호를 입력하세요"
                           autocomplete="current-password"
                           required>
                </label>

                <button type="submit" id="submitBtn">로그인</button>
            </form>
        </div>
    </div>

    <script>
    document.getElementById('loginForm').addEventListener('submit', async function(e) {
        e.preventDefault();

        const btn = document.getElementById('submitBtn');
        const errorMsg = document.getElementById('errorMsg');
        const username = document.getElementById('username').value.trim();
        const password = document.getElementById('password').value;

        // 클라이언트 기본 검증
        if (!username || !password) {
            errorMsg.textContent = '아이디와 비밀번호를 입력해주세요.';
            errorMsg.classList.add('visible');
            return;
        }

        btn.disabled = true;
        btn.setAttribute('aria-busy', 'true');
        btn.textContent = '로그인 중...';
        errorMsg.classList.remove('visible');

        try {
            const formData = new FormData(this);
            const data = Object.fromEntries(formData.entries());

            const res = await fetch('/tentme/api/auth.php?action=login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data),
            });

            const result = await res.json();

            if (result.success) {
                window.location.href = result.redirect;
            } else {
                errorMsg.textContent = result.error;
                errorMsg.classList.add('visible');
                btn.disabled = false;
                btn.setAttribute('aria-busy', 'false');
                btn.textContent = '로그인';
            }
        } catch (err) {
            errorMsg.textContent = '서버 연결에 실패했습니다. 다시 시도해주세요.';
            errorMsg.classList.add('visible');
            btn.disabled = false;
            btn.setAttribute('aria-busy', 'false');
            btn.textContent = '로그인';
        }
    });
    </script>
</body>
</html>
