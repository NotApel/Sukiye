<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sukiye - Register</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<div class="page-container" style="margin-top: 40px; margin-bottom: 40px;">
    <div class="wrapper">
        <h1>Create Account</h1>
        <p class="subtitle">Join us for a wonderful dining experience</p>

        <?php
        require_once 'db_config.php';
        $flash = getFlash();
        if ($flash): ?>
            <div style="padding: 10px 15px; border-radius: 20px; font-size: 13px; margin-top: 15px; text-align: center; background: <?= $flash['type'] === 'error' ? 'rgba(255,107,107,0.2)' : 'rgba(81,207,102,0.2)' ?>; color: <?= $flash['type'] === 'error' ? '#ff6b6b' : '#51cf66' ?>; border: 1px solid <?= $flash['type'] === 'error' ? '#ff6b6b' : '#51cf66' ?>;">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="auth.php">
            <input type="hidden" name="action" value="register">

            <div class="input-box">
                <input type="text" name="fullname" placeholder="Full Name" required>
                <i class="fa-solid fa-id-card"></i>
            </div>

            <div class="input-box">
                <input type="email" name="email" placeholder="Email Address" required>
                <i class="fa-solid fa-envelope"></i>
            </div>

            <div class="input-box">
                <input type="text" name="username" minlength="3" placeholder="Username" required>
                <i class="fa-solid fa-user"></i>
            </div>

            <div class="input-box">
                <input type="password" name="password" placeholder="Password" required>
                <i class="fa-solid fa-lock"></i>
            </div>

            <div class="input-box">
                <input type="password" name="confirm" placeholder="Confirm Password" required>
                <i class="fa-solid fa-shield-check"></i>
            </div>

            <button type="submit" class="btn">Register</button>
        </form>

        <div class="bottom-link">
            Already have an account? <a href="index.php">Login here</a>
        </div>
    </div>
</div>

</body>
</html>