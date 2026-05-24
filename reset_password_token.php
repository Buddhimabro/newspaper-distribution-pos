<?php
include "connection.php";
include "Main/settings_helper.php";
Database::setUpConnection();

$token = $_GET['token'] ?? '';

if (empty($token)) {
    header('Location: index.php');
    exit;
}

// Validate token
$reset = Database::search("SELECT user_id, expires_at FROM password_resets WHERE token = '" . Database::$connection->real_escape_string($token) . "' AND expires_at > NOW()");

if ($reset->num_rows === 0) {
    $tokenValid = false;
    $errorMsg = 'Invalid or expired reset link. Please request a new one.';
} else {
    $tokenValid = true;
    $resetData = $reset->fetch_assoc();
    $userId = $resetData['user_id'];
}

$biz = getBusinessSettings();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | PBK POS</title>
    <link rel="stylesheet" href="bootstrap.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .login-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 40px;
            width: 100%;
            max-width: 400px;
        }
        .login-logo {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-logo h1 {
            font-size: 28px;
            color: #667eea;
            margin: 0;
            font-weight: 700;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 14px;
        }
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        .submit-btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        .submit-btn:hover {
            transform: translateY(-2px);
        }
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        .back-link a {
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
        }
        .back-link a:hover {
            text-decoration: underline;
        }
        .error-msg {
            background: #fee;
            color: #c33;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            text-align: center;
        }
        .help-text {
            color: #666;
            font-size: 13px;
            margin-top: 8px;
            line-height: 1.5;
        }
        .password-strength {
            font-size: 12px;
            margin-top: 4px;
            padding: 6px;
            border-radius: 4px;
            display: none;
        }
        .strength-weak { background: #ffe0e0; color: #c33; }
        .strength-medium { background: #fff8e0; color: #c80; }
        .strength-strong { background: #e0ffe0; color: #3c3; }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-logo">
            <h1>🔑 Reset Password</h1>
        </div>

        <?php if (!$tokenValid): ?>
            <div class="error-msg">
                <strong>❌ Error</strong><br>
                <?= htmlspecialchars($errorMsg) ?>
            </div>
            <div class="back-link">
                <a href="index.php">← Back to Login</a>
            </div>
        <?php else: ?>
            <form id="resetForm" onsubmit="handleReset(event)">
                <input type="hidden" id="token" value="<?= htmlspecialchars($token) ?>" />

                <div class="form-group">
                    <label for="password">New Password</label>
                    <input type="password" id="password" name="password" required placeholder="Min 6 characters" minlength="6" />
                    <div class="password-strength" id="strengthIndicator"></div>
                    <div class="help-text">Use at least 6 characters. Mix of uppercase, lowercase, and numbers recommended.</div>
                </div>

                <div class="form-group">
                    <label for="confirmPassword">Confirm Password</label>
                    <input type="password" id="confirmPassword" name="confirmPassword" required placeholder="Re-enter password" minlength="6" />
                </div>

                <button type="submit" class="submit-btn">Reset Password</button>
            </form>

            <div class="back-link">
                <a href="index.php">← Back to Login</a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Password strength indicator
        document.getElementById('password')?.addEventListener('input', function() {
            const pwd = this.value;
            const indicator = document.getElementById('strengthIndicator');
            
            if (pwd.length === 0) {
                indicator.style.display = 'none';
                return;
            }

            let strength = 0;
            if (pwd.length >= 6) strength++;
            if (pwd.length >= 10) strength++;
            if (/[a-z]/.test(pwd) && /[A-Z]/.test(pwd)) strength++;
            if (/[0-9]/.test(pwd)) strength++;
            if (/[^a-zA-Z0-9]/.test(pwd)) strength++;

            indicator.style.display = 'block';
            if (strength <= 2) {
                indicator.textContent = '⚠️ Weak';
                indicator.className = 'password-strength strength-weak';
            } else if (strength <= 3) {
                indicator.textContent = '✓ Medium';
                indicator.className = 'password-strength strength-medium';
            } else {
                indicator.textContent = '✓✓ Strong';
                indicator.className = 'password-strength strength-strong';
            }
        });

        function handleReset(e) {
            e.preventDefault();
            const token = document.getElementById('token').value;
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;

            if (password !== confirmPassword) {
                alert('Passwords do not match');
                return;
            }

            if (password.length < 6) {
                alert('Password must be at least 6 characters');
                return;
            }

            const submitBtn = document.querySelector('.submit-btn');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Resetting...';

            fetch('Main/reset_password_confirm.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    token: token,
                    password: password
                })
            })
            .then(r => r.json())
            .then(d => {
                if (d.success) {
                    alert('✅ Password reset successfully! You can now login.');
                    window.location.href = 'index.php';
                } else {
                    alert('❌ ' + (d.message || 'Error resetting password'));
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Reset Password';
                }
            })
            .catch(err => {
                alert('Network error. Please try again.');
                submitBtn.disabled = false;
                submitBtn.textContent = 'Reset Password';
            });
        }
    </script>
</body>
</html>
