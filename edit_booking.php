<?php
require_once 'db_config.php';
requireAdmin();

global $conn;

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    setFlash('error', 'Invalid or missing booking identification reference.');
    header('Location: booking.php?action=view');
    exit;
}

$stmt = $conn->prepare("SELECT * FROM bookings WHERE booking_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$booking) {
    setFlash('error', 'The requested reservation entry could not be located inside the ledger.');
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
    <title>Sukiye - Modify Booking #<?= e($id) ?></title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            overflow-y: auto;
            display: block;
            padding: 40px 10px;
        }
        .wrapper {
            margin: 0 auto;
        }
        .input-box label {
            display: block;
            font-size: 12px;
            color: rgba(255, 255, 255, 0.6);
            margin-bottom: 5px;
            padding-left: 5px;
        }
        .input-box i {
            top: 72%; 
        }
        .grid-inputs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
    </style>
</head>
<body>

<div class="page-container">
    <div class="wrapper">
        <h1>Modify Entry</h1>
        <div class="subtitle" style="margin-bottom: 20px;">Updating Reservation Log Record #<?= e($id) ?></div>

        <?php if ($flash): ?>
            <div style="padding: 10px; border-radius: 20px; font-size: 13px; margin-bottom: 20px; text-align: center; background: rgba(255,107,107,0.2); color: #ff6b6b; border: 1px solid #ff6b6b;">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="booking.php">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="booking_id" value="<?= e($id) ?>">

            <div class="input-box" style="height: auto; margin-bottom: 15px;">
                <label>Customer Full Name</label>
                <div style="position: relative; height: 50px;">
                    <input type="text" name="fullname" value="<?= e($booking['fullname']) ?>" required>
                    <i class="fa-solid fa-user" style="top:50%;"></i>
                </div>
            </div>

            <div class="input-box" style="height: auto; margin-bottom: 15px;">
                <label>Contact Phone Number</label>
                <div style="position: relative; height: 50px;">
                    <input type="tel" name="phone" value="<?= e($booking['phone']) ?>" required>
                    <i class="fa-solid fa-phone" style="top:50%;"></i>
                </div>
            </div>

            <div class="input-box" style="height: auto; margin-bottom: 15px;">
                <label>Reservation Date Target</label>
                <div style="position: relative; height: 50px;">
                    <input type="date" name="date" value="<?= e($booking['date']) ?>" required>
                    <i class="fa-solid fa-calendar-days" style="top:50%;"></i>
                </div>
            </div>

            <div class="input-box" style="height: auto; margin-bottom: 15px;">
                <label>Selected Dining Session</label>
                <div style="position: relative; height: 50px;">
                    <select name="session" required>
                        <option value="lunch" <?= $booking['session'] === 'lunch' ? 'selected' : '' ?>>Lunch Buffet (RM 35.90)</option>
                        <option value="dinner" <?= $booking['session'] === 'dinner' ? 'selected' : '' ?>>Dinner Buffet (RM 48.80)</option>
                    </select>
                    <i class="fa-solid fa-utensils" style="top:50%;"></i>
                </div>
            </div>

            <div class="grid-inputs">
                <div class="input-box" style="height: auto; margin-bottom: 15px;">
                    <label>Adult Headcount</label>
                    <div style="position: relative; height: 50px;">
                        <input type="number" name="adults" min="1" value="<?= e($booking['adults']) ?>" required>
                        <i class="fa-solid fa-users" style="top:50%;"></i>
                    </div>
                </div>
                <div class="input-box" style="height: auto; margin-bottom: 15px;">
                    <label>Child Headcount</label>
                    <div style="position: relative; height: 50px;">
                        <input type="number" name="children" min="0" value="<?= e($booking['children']) ?>" required>
                        <i class="fa-solid fa-child" style="top:50%;"></i>
                    </div>
                </div>
            </div>

            <div class="input-box" style="height: auto; margin-bottom: 15px;">
                <label>System Processing Status Flag</label>
                <div style="position: relative; height: 50px;">
                    <select name="status" style="border-color: rgba(0, 179, 179, 0.4); background: rgba(0, 128, 128, 0.1);" required>
                        <option value="pending" <?= $booking['status'] === 'pending' ? 'selected' : '' ?>>⏳ Pending Verification</option>
                        <option value="confirmed" <?= $booking['status'] === 'confirmed' ? 'selected' : '' ?>>✅ Confirmed / Settled</option>
                        <option value="cancelled" <?= $booking['status'] === 'cancelled' ? 'selected' : '' ?>>❌ Cancelled Order</option>
                    </select>
                    <i class="fa-solid fa-bell" style="top:50%; color: #00b3b3;"></i>
                </div>
            </div>

            <div style="margin-bottom: 20px;">
                <label style="display:block; font-size:12px; color:rgba(255,255,255,0.6); margin-bottom:5px; padding-left:5px;">Special Dietary Accommodations</label>
                <textarea name="special_req" rows="3" placeholder="No special requests provided..."><?= e($booking['special_req'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn">Save & Re-calculate</button>
            
            <div class="bottom-link">
                <a href="admin/dashboard.php"><i class="fa-solid fa-arrow-left" style="font-size: 11px;"></i> Cancel and Return</a>
            </div>
        </form>
    </div>
</div>

</body>
</html>