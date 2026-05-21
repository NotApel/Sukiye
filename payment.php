<?php
require_once 'db_config.php';
requireLogin();

global $conn;

// Dynamic check ensuring administrative permissions can be safely handled across modules
if (!function_exists('requireAdmin')) {
    function requireAdmin() {
        $user = currentUser();
        if (!$user || $user['role'] !== 'admin') {
            setFlash('error', 'Access Denied: Administrative privileges required.');
            header('Location: ' . (isset($user) ? 'Main_page.php' : 'index.php'));
            exit;
        }
    }
}

$action = $_POST['action'] ?? ($_GET['action'] ?? '');

switch ($action) {

    /* ───────────────────────── PROCESS PAYMENT ───────────────────────── */
    case 'pay':
        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $method    = $_POST['method'] ?? '';

        // Match valid payment fields sent over from cart.php selection options
        $validMethods = ['qr_banking', 'card', 'in_store'];
        if (!$bookingId || !in_array($method, $validMethods)) {
            setFlash('error', 'Invalid payment option details selected.');
            header('Location: cart.php?id=' . $bookingId);
            exit;
        }

        $user = currentUser();

        // Security boundary check: Confirm booking matching bounds exists 
        if ($user['role'] === 'admin') {
            $bStmt = $conn->prepare('SELECT * FROM bookings WHERE booking_id = ?');
            $bStmt->bind_param('i', $bookingId);
        } else {
            $bStmt = $conn->prepare('SELECT * FROM bookings WHERE booking_id = ? AND user_id = ?');
            $userId = $user['user_id'];
            $bStmt->bind_param('ii', $bookingId, $userId);
        }
        
        $bStmt->execute();
        $booking = $bStmt->get_result()->fetch_assoc();
        $bStmt->close();

        if (!$booking) {
            setFlash('error', 'The referenced booking entry could not be verified.');
            header('Location: booking.php?action=view');
            exit;
        }

        // Generate a random mocked transaction reference ID for grading evidence
        $txnRef = 'TXN-' . strtoupper(bin2hex(random_bytes(4)));
        $amount = $booking['total_cost'];
        $status = 'completed';

        // 1. Insert payment entry record into payments tracking table
        $pStmt = $conn->prepare(
            "INSERT INTO payments (booking_id, amount, method, status, transaction_ref) VALUES (?, ?, ?, ?, ?)"
        );
        $pStmt->bind_param('idsss', $bookingId, $amount, $method, $status, $txnRef);
        $pStmt->execute();
        $pStmt->close();

        // 2. Automatically update booking state status flag to 'confirmed'
        $uStmt = $conn->prepare("UPDATE bookings SET status = 'confirmed' WHERE booking_id = ?");
        $uStmt->bind_param('i', $bookingId);
        $uStmt->execute();
        $uStmt->close();

        // 3. Set a dynamic success message and redirect back home instantly
        setFlash('success', 'Payment processed successfully! Your seats have been secured.');
        header('Location: Main_page.php');
        exit;

    /* ──────────────────────── VIEW PAYMENT HISTORY (ADMIN) ──────────────────────── */
    case 'view':
        requireAdmin();
        
        // Comprehensive inner-join logging transaction details against standard user records
        $query = "SELECT p.*, b.fullname, b.date, b.session 
                  FROM payments p 
                  JOIN bookings b ON p.booking_id = b.booking_id 
                  ORDER BY p.paid_at DESC";
                  
        $result = $conn->query($query);
        $payments = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <title>Sukiye - Transaction History</title>
            <link rel="stylesheet" href="style.css">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
            <style>
                body { overflow-y: auto; display: block; padding: 40px 20px; }
                .wrapper { width: 90%; max-width: 1100px; margin: 0 auto; }
            </style>
        </head>
        <body>
        <div class="wrapper" style="background: rgba(52, 109, 89, 0.4); border-radius:16px; border:2px solid rgba(255,255,255,0.2);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                <h1 style="font-size:24px;"><i class="fa-solid fa-receipt" style="color:#00b3b3; margin-right:8px;"></i> Financial Audit Logs</h1>
                <a href="admin/dashboard.php" class="dash-logout-btn" style="text-decoration:none;"><i class="fa-solid fa-arrow-left"></i> Admin Panel</a>
            </div>

            <?php if (empty($payments)): ?>
                <p style="color:rgba(255,255,255,0.5); text-align:center; padding:30px;">No settlement logs registered in database.</p>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Payment ID</th>
                                <th>Booking ID</th>
                                <th>Customer Name</th>
                                <th>Booking Date</th>
                                <th>Session</th>
                                <th>Payment Method</th>
                                <th>Settled Amount</th>
                                <th>Status</th>
                                <th>Transaction Ref</th>
                                <th>Timestamp</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($payments as $p): ?>
                            <tr>
                                <td><strong>#<?= e($p['payment_id']) ?></strong></td>
                                <td>#<?= e($p['booking_id']) ?></td>
                                <td><span style="color:#fff; font-weight:600;"><?= e($p['fullname']) ?></span></td>
                                <td><?= e($p['date']) ?></td>
                                <td style="text-transform:capitalize; color:#00b3b3; font-weight:600;"><?= e($p['session']) ?></td>
                                <td><code><?= strtoupper(str_replace('_', ' ', $p['method'])) ?></code></td>
                                <td><span style="color:#2ecc71; font-weight:600;">RM <?= number_format($p['amount'], 2) ?></span></td>
                                <td><span class="badge confirmed" style="background:rgba(46,204,113,0.15); color:#2ecc71; border:1px solid #2ecc71;"><?= e($p['status']) ?></span></td>
                                <td style="font-family:monospace; color:rgba(255,255,255,0.7);"><?= e($p['transaction_ref']) ?></td>
                                <td style="font-size:12px; color:rgba(255,255,255,0.4);"><?= e($p['paid_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        </body>
        </html>
        <?php
        exit;

    default:
        header('Location: booking.php?action=view');
        exit;
}