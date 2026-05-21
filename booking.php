<?php
require_once 'db_config.php';
requireLogin();

global $conn;

$action = $_POST['action'] ?? ($_GET['action'] ?? '');

const LUNCH_ADULT  = 35.90;
const DINNER_ADULT = 48.80;
const CHILD_RATIO  = 0.5;

function calcTotal(string $session, int $adults, int $children): array {
    $adultPrice = $session === 'dinner' ? DINNER_ADULT : LUNCH_ADULT;
    $childPrice = $adultPrice * CHILD_RATIO;
    $total      = ($adults * $adultPrice) + ($children * $childPrice);
    return ['adult_price' => $adultPrice, 'child_price' => $childPrice, 'total' => $total];
}

switch ($action) {

    /* ───────────────────────── SUBMIT ───────────────────────── */
    case 'submit':
        $user     = currentUser();
        $fullname = trim($_POST['fullname']    ?? '');
        $phone    = trim($_POST['phone']       ?? '');
        $email    = trim($_POST['email']       ?? '') ?: null;
        $date     = $_POST['date']             ?? '';
        $session  = $_POST['session']          ?? '';
        $adults   = (int)($_POST['adults']     ?? 0);
        $children = (int)($_POST['children']   ?? 0);
        $special  = trim($_POST['special_req'] ?? '') ?: null;

        if (!$fullname || !$phone || !$date || !$session) {
            setFlash('error', 'Please fill in all required fields.');
            header('Location: booking_form.php');
            exit;
        }
        if (!in_array($session, ['lunch', 'dinner'])) {
            setFlash('error', 'Invalid session selected.');
            header('Location: booking_form.php');
            exit;
        }
        if ($adults < 1) {
            setFlash('error', 'At least 1 adult is required.');
            header('Location: booking_form.php');
            exit;
        }
        if ($children < 0) {
            setFlash('error', 'Children count cannot be negative.');
            header('Location: booking_form.php');
            exit;
        }
        if (!preg_match('/^\+?[0-9]{7,15}$/', preg_replace('/[^\d+]/', '', $phone))) {
            setFlash('error', 'Invalid phone number.');
            header('Location: booking_form.php');
            exit;
        }
        if (strtotime($date) < strtotime('today')) {
            setFlash('error', 'Please select a future date.');
            header('Location: booking_form.php');
            exit;
        }

        $calc   = calcTotal($session, $adults, $children);
        $userId = $user['user_id'];
        $status = 'pending';

        $stmt = $conn->prepare(
            'INSERT INTO bookings
             (user_id, fullname, phone, email, date, session, adults, children,
              adult_price, child_price, total_cost, special_req, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param(
            'isssssiiiddss',
            $userId, $fullname, $phone, $email,
            $date, $session, $adults, $children,
            $calc['adult_price'], $calc['child_price'], $calc['total'],
            $special, $status
        );
        $stmt->execute();
        $bookingId = $conn->insert_id;
        $stmt->close();

        setFlash('success', 'Booking submitted successfully!');
        header('Location: cart.php?id=' . $bookingId);
        exit;

    /* ───────────────────────── VIEW ─────────────────────────── */
    case 'view':
        $user = currentUser();

        if ($user['role'] === 'admin') {
            $result = $conn->query(
                'SELECT b.*, u.email AS user_email
                 FROM bookings b
                 LEFT JOIN users u ON b.user_id = u.user_id
                 ORDER BY b.created_at DESC'
            );
        } else {
            $userId = $user['user_id'];
            $stmt   = $conn->prepare(
                'SELECT * FROM bookings WHERE user_id = ? ORDER BY created_at DESC'
            );
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();
        }

        $bookings = $result->fetch_all(MYSQLI_ASSOC);
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <title>Sukiye - Dashboard</title>
            <link rel="stylesheet" href="style.css">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
            <style>
                .badge { padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 500; }
                .badge.pending { background: rgba(255,193,7,0.2); color: #ffc107; }
                .badge.confirmed { background: rgba(81,207,102,0.2); color: #51cf66; }
                .badge.cancelled { background: rgba(255,107,107,0.2); color: #ff6b6b; }
                .action-link { color: #fff; text-decoration: none; background: teal; padding: 5px 12px; border-radius: 40px; font-size: 13px; }
                .action-link:hover { background: #00b3b3; }
            </style>
        </head>
        <body style="display: block; overflow-y: auto;">
        <div class="dashboard active">
            <div class="dash-navbar">
                <div class="dash-logo"><i class="fa-solid fa-utensils"></i> Sukiye Management</div>
                <div class="dash-user-info">
                    <a href="booking_form.php" class="dash-logout-btn" style="text-decoration:none; color:white; background:rgba(255,255,255,0.1);"><i class="fa-solid fa-plus"></i> New Booking</a>
                    <a href="Main_page.php" class="dash-logout-btn" style="text-decoration:none; color:white;"><i class="fa-solid fa-house"></i> Home</a>
                </div>
            </div>

            <div class="dash-body">
                <div class="dash-welcome-card">
                    <div class="dash-welcome-text">
                        <h2>Reservation Portal</h2>
                        <p>Manage and track table bookings records seamlessly.</p>
                    </div>
                    <div class="dash-welcome-icon"><i class="fa-solid fa-book-open"></i></div>
                </div>

                <?php $flash = getFlash(); if ($flash): ?>
                    <div style="padding: 10px 15px; border-radius: 20px; font-size: 13px; margin-bottom: 20px; text-align: center; background: <?= $flash['type'] === 'error' ? 'rgba(255,107,107,0.2)' : 'rgba(81,207,102,0.2)' ?>; color: <?= $flash['type'] === 'error' ? '#ff6b6b' : '#51cf66' ?>; border: 1px solid <?= $flash['type'] === 'error' ? '#ff6b6b' : '#51cf66' ?>;">
                        <?= e($flash['message']) ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($bookings)): ?>
                    <p style="color: rgba(255,255,255,0.5);">No bookings found.</p>
                <?php else: ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th><th>Name</th><th>Date</th><th>Session</th><th>Adults</th><th>Children</th><th>Total (RM)</th><th>Status</th><th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($bookings as $b): ?>
                                <tr>
                                    <td><?= e($b['booking_id']) ?></td>
                                    <td><?= e($b['fullname']) ?></td>
                                    <td><?= e($b['date']) ?></td>
                                    <td><span style="text-transform: capitalize;"><?= e($b['session']) ?></span></td>
                                    <td><?= e($b['adults']) ?></td>
                                    <td><?= e($b['children']) ?></td>
                                    <td><strong><?= number_format($b['total_cost'], 2) ?></strong></td>
                                    <td><span class="badge <?= e($b['status']) ?>"><?= e($b['status']) ?></span></td>
                                    <td>
                                        <a class="action-link" href="cart.php?id=<?= e($b['booking_id']) ?>">Pay</a>
                                        <?php if (currentUser()['role'] === 'admin'): ?>
                                            | <a href="edit_booking.php?id=<?= e($b['booking_id']) ?>" style="color: #51cf66; text-decoration:none;"><i class="fa-solid fa-pen"></i> Edit</a>
                                            | <form method="POST" action="booking.php" style="display:inline;" onsubmit="return confirm('Delete this booking?');">
                                                  <input type="hidden" name="action" value="delete">
                                                  <input type="hidden" name="booking_id" value="<?= e($b['booking_id']) ?>">
                                                  <button type="submit" style="background:none; border:none; color:#ff6b6b; cursor:pointer;"><i class="fa-solid fa-trash"></i> Delete</button>
                                              </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        </body>
        </html>
        <?php
        exit;

    /* ───────────────────────── SEARCH ───────────────────────── */
    case 'search':
        requireAdmin();
        $keyword    = '%' . trim($_GET['q'] ?? '') . '%';
        $dateFilter = $_GET['date'] ?? '';

        if ($dateFilter) {
            $stmt = $conn->prepare(
                'SELECT * FROM bookings
                 WHERE (fullname LIKE ? OR phone LIKE ?) AND date = ?
                 ORDER BY date DESC'
            );
            $stmt->bind_param('sss', $keyword, $keyword, $dateFilter);
        } else {
            $stmt = $conn->prepare(
                'SELECT * FROM bookings
                 WHERE fullname LIKE ? OR phone LIKE ? OR status LIKE ?
                 ORDER BY created_at DESC'
            );
            $stmt->bind_param('sss', $keyword, $keyword, $keyword);
        }

        $stmt->execute();
        $bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <title>Search Results</title>
            <link rel="stylesheet" href="style.css">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
            <style>
                .search-box { display: flex; gap: 10px; margin-bottom: 25px; }
                .search-box input { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.2); padding: 10px 16px; border-radius: 20px; color: white; outline: none; }
            </style>
        </head>
        <body style="display: block; overflow-y: auto;">
        <div class="dashboard active">
            <div class="dash-body">
                <h2>Search Bookings</h2><br>
                <form method="GET" action="booking.php" class="search-box">
                    <input type="hidden" name="action" value="search">
                    <input type="text" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Name / Phone / Status">
                    <input type="date" name="date" value="<?= e($_GET['date'] ?? '') ?>">
                    <button type="submit" class="dash-logout-btn" style="background: teal; color: white; border: none;">Search</button>
                </form>

                <?php if (empty($bookings)): ?>
                    <p style="color: rgba(255,255,255,0.5);">No results found.</p>
                <?php else: ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th><th>Name</th><th>Date</th><th>Session</th><th>Adults</th><th>Children</th><th>Total (RM)</th><th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($bookings as $b): ?>
                                <tr>
                                    <td><?= e($b['booking_id']) ?></td>
                                    <td><?= e($b['fullname']) ?></td>
                                    <td><?= e($b['date']) ?></td>
                                    <td><?= e($b['session']) ?></td>
                                    <td><?= e($b['adults']) ?></td>
                                    <td><?= e($b['children']) ?></td>
                                    <td>RM <?= number_format($b['total_cost'], 2) ?></td>
                                    <td><?= e($b['status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        </body>
        </html>
        <?php
        exit;

    /* ───────────────────────── EDIT ─────────────────────────── */
    case 'edit':
        requireAdmin();
        $id       = (int)($_POST['booking_id'] ?? 0);
        $fullname = trim($_POST['fullname']     ?? '');
        $phone    = trim($_POST['phone']        ?? '');
        $date     = $_POST['date']              ?? '';
        $session  = $_POST['session']           ?? '';
        $adults   = (int)($_POST['adults']      ?? 0);
        $children = (int)($_POST['children']    ?? 0);
        $special  = trim($_POST['special_req']  ?? '') ?: null;
        $status   = $_POST['status']            ?? 'pending';

        if (!$id || !$fullname || !$phone || !$date || !$session) {
            setFlash('error', 'Missing required fields.');
            header('Location: edit_booking.php?id=' . $id);
            exit;
        }
        if (!in_array($session, ['lunch', 'dinner'])) {
            setFlash('error', 'Invalid session.');
            header('Location: edit_booking.php?id=' . $id);
            exit;
        }
        if (!in_array($status, ['pending', 'confirmed', 'cancelled'])) {
            setFlash('error', 'Invalid status.');
            header('Location: edit_booking.php?id=' . $id);
            exit;
        }

     $calc = calcTotal($session, $adults, $children);

        $stmt = $conn->prepare(
            'UPDATE bookings
             SET fullname=?, phone=?, date=?, session=?, adults=?, children=?,
                 adult_price=?, child_price=?, total_cost=?, special_req=?, status=?
             WHERE booking_id=?'
        );
        
        $stmt->bind_param(
            'ssssiidddssi',
            $fullname, $phone, $date, $session, $adults, $children,
            $calc['adult_price'], $calc['child_price'], $calc['total'],
            $special, $status, $id
        );
        $stmt->execute();
        $stmt->close();

        setFlash('success', 'Booking updated successfully!');
        header('Location: booking.php?action=view');
        exit;

    /* ───────────────────────── DELETE ───────────────────────── */
    case 'delete':
        requireAdmin();
        $id = (int)($_POST['booking_id'] ?? 0);
        if (!$id) {
            setFlash('error', 'Invalid booking ID.');
            header('Location: booking.php?action=view');
            exit;
        }

        $stmt = $conn->prepare('DELETE FROM bookings WHERE booking_id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();

        if ($stmt->affected_rows === 0) {
            setFlash('error', 'Booking not found.');
        } else {
            setFlash('success', 'Booking deleted.');
        }
        $stmt->close();

        header('Location: booking.php?action=view');
        exit;

    default:
        header('Location: booking_form.php');
        exit;
}
?>