<?php
include "connection.php";
include "Main/settings_helper.php";
$biz = getBusinessSettings();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LOG IN | <?= htmlspecialchars($biz['business_name']) ?></title>
    <link rel="stylesheet" href="bootstrap.css">
    <link rel="stylesheet" href="style.css">
</head>

<body class="bg-log">

    <!-- start of log in box -->
    <div class="box container-fluid">
        <div class="card-m d-flex ">

            <!-- start side logo part -->
            <div class="logo d-flex justify-content-center align-items-center flex-grow-1">
                <img src="<?= htmlspecialchars($biz['business_logo']) ?>" alt="Logo" style="width: 200px;" class="">
            </div>
            <!-- end side logo part -->

            <!-- start of login part -->
            <div class="card p-4 flex-grow-1 signupbox" id="signUpBox">
                <h2 class="text-center mb-4 font"><?= htmlspecialchars($biz['business_name']) ?></h2>
                <form id="loginForm">
                    <div class="mb-3">
                        <label class="form-label" for="username">Username</label>
                        <input class="form-control" name="username" id="username" required />
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <input class="form-control" type="password" name="password" id="password" required />
                    </div>
                    <p id="loginError" style="color:#f43f5e;font-size:13px;display:none;margin-bottom:8px;"></p>
                    <button type="submit" class="mt-3 btn btn-primary text-center w-100">Log in</button>
                </form>
                <div style="text-align: center; margin-top: 15px;">
                    <a href="forgot_password.php" style="color: #667eea; text-decoration: none; font-size: 13px;">Forgot Password?</a>
                </div>
            </div>
            <!-- end of login part -->

        </div>
    </div>
    <!-- end of log in box -->

    <!-- footer -->
    <footer class="login-footer">
        <p>&copy; 2026 Buddhima Janitha. All Rights Reserved.</p>
    </footer>
    <!-- footer-end-->
    <script src="bootstrap.js"></script>
    <script>
    document.getElementById('loginForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const errEl = document.getElementById('loginError');
        errEl.style.display = 'none';

        const formData = new FormData(this);
        fetch('Main/login.php', { method: 'POST', body: formData })
            .then(r => r.json())
            .then(d => {
                if (d.success) {
                    window.location.href = 'home.php';
                } else {
                    errEl.textContent = d.message || 'Invalid username or password';
                    errEl.style.display = 'block';
                }
            })
            .catch(() => {
                errEl.textContent = 'Connection error. Please try again.';
                errEl.style.display = 'block';
            });
    });
    </script>
</body>

</html>