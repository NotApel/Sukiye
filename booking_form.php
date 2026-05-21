<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sukiye - Make a Booking</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Contextual overrides for dropdown/date native styling within glass inputs */
        .input-box select, .input-box input[type="date"] {
            width: 100%; height: 100%; border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 40px; background: transparent; color: white; padding: 0 45px 0 20px; outline: none; font-size: 15px; cursor: pointer;
        }
        .input-box select option { background: #1e3c2f; color: white; text-align: left; padding: 100px; }
        .input-box textarea {
            width: 100%; border: 2px solid rgba(255, 255, 255, 0.2); border-radius: 15px;
            background: transparent; color: white; padding: 12px 20px; outline: none; font-size: 15px; resize: none;
        }
    </style>
</head>
<body style="overflow-y: auto;">

<div class="dashboard active" style="position: relative; min-height: 100vh; overflow-y: auto;">
    <?php
    require_once 'db_config.php';
    requireLogin();
    $user  = currentUser();
    $flash = getFlash();
    ?>

    <div class="dash-navbar">
        <div class="dash-logo"><i class="fa-solid fa-utensils"></i> Sukiye Restaurant</div>
        <div class="dash-user-info">
            <div class="dash-avatar"><?= strtoupper(substr($user['username'], 0, 1)) ?></div>
            <span><?= e($user['fullname']) ?></span>
            <a href="booking.php?action=view" class="dash-logout-btn" style="text-decoration:none; background: rgba(0,128,128,0.3); color: white;"><i class="fa-solid fa-list"></i> My Bookings</a>
        </div>
    </div>

    <div class="dash-body" style="max-width: 550px; padding: 20px 16px;">
        <div class="wrapper" style="width: 100%;">
            <h1>Book a Table</h1>
            
            <div class="dash-card-note" style="background: rgba(255,255,255,0.05); padding: 12px; border-radius: 8px; margin: 15px 0; border-left: 3px solid teal; color: rgba(255,255,255,0.8) !important;">
                <i class="fa-solid fa-circle-info" style="font-size:14px; display:inline; color:teal; margin-right:5px;"></i>
                Lunch: <strong>RM 35.90</strong> | Dinner: <strong>RM 48.80</strong> | Kids: <strong>50% Off</strong>
            </div>

            <?php if ($flash): ?>
                <div style="padding: 10px 15px; border-radius: 20px; font-size: 13px; margin-bottom: 20px; text-align: center; background: <?= $flash['type'] === 'error' ? 'rgba(255,107,107,0.2)' : 'rgba(81,207,102,0.2)' ?>; color: <?= $flash['type'] === 'error' ? '#ff6b6b' : '#51cf66' ?>; border: 1px solid <?= $flash['type'] === 'error' ? '#ff6b6b' : '#51cf66' ?>;">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="booking.php">
                <input type="hidden" name="action" value="submit">

                <div class="input-box">
                    <input type="text" name="fullname" value="<?= e($user['fullname']) ?>" placeholder="Full Name" required>
                    <i class="fa-solid fa-user"></i>
                </div>

                <div class="input-box">
                    <input type="tel" name="phone" placeholder="Phone Number" required>
                    <i class="fa-solid fa-phone"></i>
                </div>

                <div class="input-box">
                    <input type="email" name="email" value="<?= e($user['email']) ?>" placeholder="Email Address (Optional)">
                    <i class="fa-solid fa-envelope"></i>
                </div>

                <div class="input-box">
                    <input type="date" name="date" min="<?= date('Y-m-d') ?>" required>
                    <i class="fa-solid fa-calendar-days"></i>
                </div>

                <div class="input-box">
                    <select name="session" required>
                        <option value="">-- Select Session --</option>
                        <option value="lunch">Lunch Session</option>
                        <option value="dinner">Dinner Session</option>
                    </select>
                    <i class="fa-solid fa-clock"></i>
                </div>

                <div class="input-box">
                    <input type="number" name="adults" min="1" value="1" placeholder="Adults" required>
                    <i class="fa-solid fa-user-group"></i>
                </div>

                <div class="input-box">
                    <input type="number" name="children" min="0" value="0" placeholder="Children">
                    <i class="fa-solid fa-child"></i>
                </div>

                <div style="margin-top: 22px;">
                    <textarea name="special_req" rows="3" placeholder="Special Requests (Optional)"></textarea>
                </div>

                <button type="submit" class="btn">Submit Booking</button>
            </form>
        </div>
    </div>
</div>

</body>
</html>