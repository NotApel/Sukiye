<?php
require_once 'db_config.php';
requireLogin();

global $conn;
$user = currentUser();

$bookingId = (int)($_GET['id'] ?? 0);
if (!$bookingId) {
    setFlash('error', 'Invalid access tracking parameters.');
    header('Location: booking.php?action=view');
    exit;
}

if ($user['role'] === 'admin') {
    $stmt = $conn->prepare("SELECT * FROM bookings WHERE booking_id = ?");
    $stmt->bind_param("i", $bookingId);
} else {
    $stmt = $conn->prepare("SELECT * FROM bookings WHERE booking_id = ? AND user_id = ?");
    $userId = $user['user_id'];
    $stmt->bind_param("ii", $bookingId, $userId);
}

$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$booking) {
    setFlash('error', 'The requested reservation invoice could not be located.');
    header('Location: booking.php?action=view');
    exit;
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sukiye - Booking Invoice Summary</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            overflow-y: auto;
            display: block;
            padding: 50px 10px;
        }
        .wrapper {
            margin: 0 auto;
            width: 460px; 
        .invoice-card {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 14px;
            padding: 20px;
            margin: 20px 0;
        }
        .invoice-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            font-size: 14px;
        }
        .invoice-row:last-child {
            border-bottom: none;
        }
        .invoice-label {
            color: rgba(255, 255, 255, 0.5);
        }
        .invoice-value {
            color: #fff;
            font-weight: 500;
        }
        .price-breakdown {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.4);
            text-align: right;
            margin-top: 2px;
        }
        .payment-methods-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 12px;
            margin-top: 20px;
        }
        .method-btn {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 14px 20px;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
            transition: all 0.2s ease;
            width: 100%;
            text-align: left;
        }
        .method-btn:hover {
            background: rgba(52, 109, 89, 0.3);
            border-color: #00b3b3;
            transform: translateY(-2px);
        }
        .method-btn i {
            font-size: 20px;
            color: #00b3b3;
        }
    </style>
</head>
<body>

<div class="page-container" style="width: 460px; margin: 0 auto;">
    <div class="wrapper" style="width: 100%;">
        <h1>Reservation Summary</h1>
        <div class="subtitle">Verify your details and finalize your booking</div>

        <?php if ($flash): ?>
            <div style="padding: 12px; border-radius: 20px; font-size: 13px; margin-bottom: 20px; text-align: center; background: rgba(81,207,102,0.15); color: #51cf66; border: 1px solid rgba(81,207,102,0.3);">
                <i class="fa-solid fa-circle-check" style="margin-right: 6px;"></i><?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <div class="invoice-card">
            <div class="invoice-row">
                <span class="invoice-label">Booking Reference ID</span>
                <span class="invoice-value" style="color: #00b3b3; font-weight: 600;">#<?= e($booking['booking_id']) ?></span>
            </div>
            <div class="invoice-row">
                <span class="invoice-label">Guest Name</span>
                <span class="invoice-value"><?= e($booking['fullname']) ?></span>
            </div>
            <div class="invoice-row">
                <span class="invoice-label">Target Date</span>
                <span class="invoice-value"><i class="fa-regular fa-calendar" style="font-size:12px; margin-right:4px;"></i> <?= e($booking['date']) ?></span>
            </div>
            <div class="invoice-row">
                <span class="invoice-label">Dining Session</span>
                <span class="invoice-value" style="text-transform: capitalize; font-weight: 600; color: #ffc107;"><?= e($booking['session']) ?></span>
            </div>
            <div class="invoice-row">
                <span class="invoice-label">Adult Covers</span>
                <div>
                    <div class="invoice-value text-right"><?= e($booking['adults']) ?> Pax</div>
                    <div class="price-breakdown">@ RM <?= number_format($booking['adult_price'], 2) ?></div>
                </div>
            </div>
            <div class="invoice-row">
                <span class="invoice-label">Child Covers</span>
                <div>
                    <div class="invoice-value text-right"><?= e($booking['children']) ?> Pax</div>
                    <div class="price-breakdown">@ RM <?= number_format($booking['child_price'], 2) ?></div>
                </div>
            </div>
            
            <?php if (!empty($booking['special_req'])): ?>
                <div class="invoice-row" style="flex-direction: column; align-items: flex-start; gap: 4px;">
                    <span class="invoice-label">Special Requests Accommodations</span>
                    <span class="invoice-value" style="font-size: 13px; color: rgba(255,255,255,0.7); font-style: italic; background: rgba(0,0,0,0.15); padding: 8px 12px; border-radius: 8px; width: 100%; display: block;">
                        <?= e($booking['special_req']) ?>
                    </span>
                </div>
            <?php endif; ?>

            <div class="invoice-row" style="border-top: 1px dashed rgba(255,255,255,0.2); padding-top: 15px; margin-top: 10px;">
                <span class="invoice-label" style="font-size: 16px; font-weight: 600; color: #fff;">Total Charge Balance</span>
                <span class="invoice-value" style="font-size: 20px; color: #51cf66; font-weight: 700;">RM <?= number_format($booking['total_cost'], 2) ?></span>
            </div>
        </div>

        <h2 style="font-size: 16px; text-align: left; margin: 25px 0 10px 5px; color: rgba(255,255,255,0.8);"><i class="fa-solid fa-credit-card" style="color:#00b3b3; margin-right:6px;"></i> Select Settlement Method</h2>
        
        <form method="POST" action="payment.php" class="payment-methods-grid">
            <input type="hidden" name="action" value="pay">
            <input type="hidden" name="booking_id" value="<?= e($booking['booking_id']) ?>">

            <button type="submit" name="method" value="qr_banking" class="method-btn">
                <div>
                    <strong>DuitNow QR / Instant Online Transfer</strong>
                    <div style="font-size:11px; color:rgba(255,255,255,0.4); margin-top:2px;">Settle via banking application instantly</div>
                </div>
                <i class="fa-solid fa-qrcode"></i>
            </button>

            <button type="submit" name="method" value="card" class="method-btn">
                <div>
                    <strong>Credit / Debit Card Online Gateway</strong>
                    <div style="font-size:11px; color:rgba(255,255,255,0.4); margin-top:2px;">Supports Visa, Mastercard & MyDebit cards</div>
                </div>
                <i class="fa-solid fa-credit-card"></i>
            </button>

            <button type="submit" name="method" value="in_store" class="method-btn">
                <div>
                    <strong>Settle Counter In-Store (Cash / Physical Terminal)</strong>
                    <div style="font-size:11px; color:rgba(255,255,255,0.4); margin-top:2px;">Complete payment physically when you arrive</div>
                </div>
                <i class="fa-solid fa-shop"></i>
            </button>
        </form>

        <div class="bottom-link">
            <a href="Main_page.php"><i class="fa-solid fa-house" style="font-size: 11px; margin-right: 4px;"></i> Back to Dashboard</a>
        </div>
    </div>
</div>

</body>
</html>