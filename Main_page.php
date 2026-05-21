<?php
require_once 'db_config.php';
requireLogin();

global $conn;
$user = currentUser();
$userId = $user['user_id'];

// Fetch real-time statistics for this customer to make the dashboard dynamic
$stats = [
    'total'     => 0,
    'confirmed' => 0,
    'pending'   => 0
];

if ($stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM bookings WHERE user_id = ? GROUP BY status")) {
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $stats['total'] += $row['count'];
        if ($row['status'] === 'confirmed') $stats['confirmed'] = $row['count'];
        if ($row['status'] === 'pending')   $stats['pending']   = $row['count'];
    }
    $stmt->close();
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sukiye - Customer Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Contextual grid extensions optimized for the main navigation flow */
        .dash-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        .dash-card {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 30px 25px;
            color: #fff;
            text-decoration: none;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .dash-card:hover {
            background: rgba(52, 109, 89, 0.25);
            border-color: rgba(0, 179, 179, 0.4);
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }
        .dash-card i {
            font-size: 36px;
            color: #00b3b3;
            margin-bottom: 20px;
        }
        .dash-card h3 {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        .dash-card p {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.6);
            line-height: 1.5;
        }
        .stats-strip {
            display: flex;
            gap: 20px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        .stat-badge {
            background: rgba(255,255,255,0.06);
            padding: 6px 14px;
            border-radius: 30px;
            font-size: 13px;
            border: 1px solid rgba(255,255,255,0.05);
        }
        .logout-form-btn {
            background: none;
            border: none;
            color: inherit;
            font: inherit;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 0;
        }
    </style>
</head>
<body style="overflow-y: auto; display: block;">

<div class="dashboard active" style="min-height: 100vh;">
    <div class="dash-navbar">
        <div class="dash-logo">
            <i class="fa-solid fa-utensils"></i> Sukiye Restaurant
        </div>
        <div class="dash-user-info">
            <div class="dash-avatar"><?= strtoupper(substr($user['username'], 0, 1)) ?></div>
            <span style="font-weight: 500;"><?= e($user['fullname']) ?></span>
            
            <form method="POST" action="auth.php" style="display: inline;">
                <input type="hidden" name="action" value="logout">
                <button type="submit" class="dash-logout-btn">
                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                </button>
            </form>
        </div>
    </div>

    <div class="dash-body">
        
        <?php if ($flash): ?>
            <div style="padding: 12px 20px; border-radius: 20px; font-size: 14px; margin-bottom: 30px; text-align: center; background: <?= $flash['type'] === 'error' ? 'rgba(255,107,107,0.15)' : 'rgba(81,207,102,0.15)' ?>; color: <?= $flash['type'] === 'error' ? '#ff6b6b' : '#51cf66' ?>; border: 1px solid <?= $flash['type'] === 'error' ? 'rgba(255,107,107,0.3)' : 'rgba(81,207,102,0.3)' ?>;">
                <i class="fa-solid <?= $flash['type'] === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check' ?>" style="margin-right: 8px;"></i>
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <div class="dash-welcome-card">
            <div class="dash-welcome-text">
                <h2>Hello, <?= e(explode(' ', $user['fullname'])[0]) ?>!</h2>
                <p>Welcome to your Sukiye dining dashboard. Reserve tables, manage your bookings, and view receipt transactions seamlessly.</p>
                
                <div class="stats-strip">
                    <div class="stat-badge">Total Bookings: <strong><?= $stats['total'] ?></strong></div>
                    <div class="stat-badge" style="color: #51cf66;">Confirmed: <strong><?= $stats['confirmed'] ?></strong></div>
                    <div class="stat-badge" style="color: #ffc107;">Pending: <strong><?= $stats['pending'] ?></strong></div>
                </div>
            </div>
            <div class="dash-welcome-icon">
                <i class="fa-solid fa-plate-wheat"></i>
            </div>
        </div>

        <div class="dash-cards">
            
            <a href="booking_form.php" class="dash-card">
                <div>
                    <i class="fa-solid fa-calendar-plus"></i>
                    <h3>Book a Table</h3>
                    <p>Schedule a new lunch or dinner buffet session. Customize guest counts and pass along special dietary accommodations.</p>
                </div>
                <span style="color: #00b3b3; font-weight: 500; font-size: 13px; margin-top: 20px; display: inline-block;">
                    New Reservation <i class="fa-solid fa-arrow-right" style="font-size: 11px; margin-left: 4px; color: inherit;"></i>
                </span>
            </a>

            <a href="booking.php?action=view" class="dash-card">
                <div>
                    <i class="fa-solid fa-receipt"></i>
                    <h3>My Bookings & Payments</h3>
                    <p>Track live reservation confirmations, check out total cost estimates, and settle balances safely using our integrated payment routes.</p>
                </div>
                <span style="color: #00b3b3; font-weight: 500; font-size: 13px; margin-top: 20px; display: inline-block;">
                    View History <i class="fa-solid fa-arrow-right" style="font-size: 11px; margin-left: 4px; color: inherit;"></i>
                </span>
            </a>

            <div class="dash-card" style="cursor: default;">
                <div>
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    <h3>Restaurant Hours</h3>
                    <p><strong>Lunch Buffet:</strong> 11:30 AM - 4:00 PM <br><strong>Dinner Buffet:</strong> 5:00 PM - 10:00 PM</p>
                    <p style="margin-top: 10px; font-size: 12px; color: rgba(255,255,255,0.4);">* Note: Table allocations are strictly preserved for up to 15 minutes past your chosen window.</p>
                </div>
            </div>

        </div>
    </div>
</div>

</body>
</html>