<?php
require_once '../db_config.php';
requireAdmin();

global $conn;
$user = currentUser();

$stats = ['total' => 0, 'pending' => 0, 'confirmed' => 0, 'cancelled' => 0, 'revenue' => 0.00];

$statsQuery = $conn->query("SELECT status, COUNT(*) as count, SUM(total_cost) as total_val FROM bookings GROUP BY status");
if ($statsQuery) {
    while ($row = $statsQuery->fetch_assoc()) {
        $stats['total'] += $row['count'];
        if ($row['status'] === 'pending')   $stats['pending']   = $row['count'];
        if ($row['status'] === 'confirmed') {
            $stats['confirmed'] = $row['count'];
            $stats['revenue']  += $row['total_val'];
        }
        if ($row['status'] === 'cancelled') $stats['cancelled'] = $row['count'];
    }
}

$searchActive = false;
$searchKeyword = trim($_GET['q'] ?? '');
$searchDate = $_GET['date'] ?? '';
$bookings = [];

if ($searchKeyword !== '' || $searchDate !== '') {
    $searchActive = true;
    $likeKeyword = '%' . $searchKeyword . '%';
    
    if ($searchDate !== '') {
        $stmt = $conn->prepare("SELECT b.*, u.email AS user_email FROM bookings b LEFT JOIN users u ON b.user_id = u.user_id WHERE (b.fullname LIKE ? OR b.phone LIKE ?) AND b.date = ? ORDER BY b.date DESC");
        $stmt->bind_param('sss', $likeKeyword, $likeKeyword, $searchDate);
    } else {
        $stmt = $conn->prepare("SELECT b.*, u.email AS user_email FROM bookings b LEFT JOIN users u ON b.user_id = u.user_id WHERE b.fullname LIKE ? OR b.phone LIKE ? OR b.status LIKE ? ORDER BY b.created_at DESC");
        $stmt->bind_param('sss', $likeKeyword, $likeKeyword, $likeKeyword);
    }
    $stmt->execute();
    $bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $result = $conn->query("SELECT b.*, u.email AS user_email FROM bookings b LEFT JOIN users u ON b.user_id = u.user_id ORDER BY b.created_at DESC");
    if ($result) {
        $bookings = $result->fetch_all(MYSQLI_ASSOC);
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sukiye - Admin Panel</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .admin-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 20px;
            text-align: center;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }
        .stat-card h3 { font-size: 13px; color: rgba(255,255,255,0.6); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 5px; }
        .stat-card .value { font-size: 24px; font-weight: 700; color: #fff; }
        
        .search-container {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 30px;
        }
        .search-form {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }
        .search-input-group {
            flex: 1;
            min-width: 200px;
            position: relative;
        }
        .search-input-group i {
            position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: rgba(255,255,255,0.4);
        }
        .search-input-group input {
            width: 100%; padding: 12px 15px 12px 40px; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.15); border-radius: 30px; color: #fff; outline: none; font-size: 14px;
        }
        .search-input-group input:focus { border-color: #00b3b3; }
        
        .admin-btn {
            padding: 12px 24px; background: #008080; border: none; border-radius: 30px; color: white; font-weight: 500; cursor: pointer; transition: all 0.2s ease; font-size: 14px;
        }
        .admin-btn:hover { background: #00b3b3; transform: translateY(-1px); }
        .inline-action-btn { background: none; border: none; font-size: 13px; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; padding: 0; }
    </style>
</head>
<body style="overflow-y: auto; display: block;">

<div class="dashboard active">
    <div class="dash-navbar">
        <div class="dash-logo">
            <i class="fa-solid fa-screwdriver-wrench"></i> Sukiye Management Console
        </div>
        <div class="dash-user-info">
            <div class="dash-avatar" style="background: #e67e22;"><i class="fa-solid fa-user-shield" style="font-size:13px;"></i></div>
            <span style="font-weight: 600; color: #e67e22;">Admin: <?= e($user['username']) ?></span>
            
            <form method="POST" action="../auth.php" style="display: inline;">
                <input type="hidden" name="action" value="logout">
                <button type="submit" class="dash-logout-btn">
                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                </button>
            </form>
        </div>
    </div>

    <div class="dash-body">
        
        <?php if ($flash): ?>
            <div style="padding: 12px 20px; border-radius: 20px; font-size: 14px; margin-bottom: 20px; text-align: center; background: <?= $flash['type'] === 'error' ? 'rgba(255,107,107,0.15)' : 'rgba(81,207,102,0.15)' ?>; color: <?= $flash['type'] === 'error' ? '#ff6b6b' : '#51cf66' ?>; border: 1px solid <?= $flash['type'] === 'error' ? 'rgba(255,107,107,0.3)' : 'rgba(81,207,102,0.3)' ?>;">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <div class="admin-stats-grid">
            <div class="stat-card" style="border-left: 4px solid #3498db;">
                <h3>Total Bookings</h3>
                <div class="value"><?= $stats['total'] ?></div>
            </div>
            <div class="stat-card" style="border-left: 4px solid #f1c40f;">
                <h3>Pending</h3>
                <div class="value" style="color: #ffc107;"><?= $stats['pending'] ?></div>
            </div>
            <div class="stat-card" style="border-left: 4px solid #2ecc71;">
                <h3>Confirmed</h3>
                <div class="value" style="color: #51cf66;"><?= $stats['confirmed'] ?></div>
            </div>
            <div class="stat-card" style="border-left: 4px solid #e74c3c;">
                <h3>Gross Revenue</h3>
                <div class="value" style="color: #2ecc71;">RM <?= number_format($stats['revenue'], 2) ?></div>
            </div>
        </div>

        <div class="search-container">
            <form method="GET" action="dashboard.php" class="search-form">
                <div class="search-input-group">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" name="q" value="<?= e($searchKeyword) ?>" placeholder="Search Customer Name, Phone, or Status...">
                </div>
                <div class="search-input-group" style="max-width: 220px;">
                    <i class="fa-solid fa-calendar-days"></i>
                    <input type="date" name="date" value="<?= e($searchDate) ?>">
                </div>
                <button type="submit" class="admin-btn"><i class="fa-solid fa-filter"></i> Filter</button>
                <?php if ($searchActive): ?>
                    <a href="dashboard.php" class="dash-logout-btn" style="text-decoration: none;"><i class="fa-solid fa-xmark"></i> Clear Filter</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="dash-welcome-card" style="margin-bottom: 20px; padding: 20px 25px;">
            <div class="dash-welcome-text">
                <h2 style="font-size: 20px;"><i class="fa-solid fa-list-check" style="color:#00b3b3; margin-right:8px;"></i> <?= $searchActive ? 'Filtered Search Results' : 'Global Reservation Logs' ?></h2>
                <p>Real-time transaction entries inside the database.</p>
            </div>
        </div>

        <?php if (empty($bookings)): ?>
            <div style="text-align: center; padding: 40px; color: rgba(255,255,255,0.4); background: rgba(255,255,255,0.02); border-radius: 16px; border: 1px dashed rgba(255,255,255,0.1);">
                <i class="fa-solid fa-folder-open" style="font-size: 40px; margin-bottom: 10px; color: rgba(255,255,255,0.2);"></i>
                <p>No reservation records found matching those query filters.</p>
            </div>
        <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer Name</th>
                            <th>Contact Info</th>
                            <th>Booking Details</th>
                            <th>Covers</th>
                            <th>Total Cost</th>
                            <th>Status</th>
                            <th>Actions Interface</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $b): ?>
                            <tr>
                                <td><strong>#<?= e($b['booking_id']) ?></strong></td>
                                <td>
                                    <div style="font-weight: 600; color: #fff;"><?= e($b['fullname']) ?></div>
                                    <div style="font-size: 11px; color: rgba(255,255,255,0.4);"><?= e($b['user_email'] ?? 'No Registered Account') ?></div>
                                </td>
                                <td><i class="fa-solid fa-phone" style="font-size:11px; color:rgba(255,255,255,0.4);"></i> <?= e($b['phone']) ?></td>
                                <td>
                                    <div><?= e($b['date']) ?></div>
                                    <div style="font-size:11px; text-transform: uppercase; font-weight: 600; color: #00b3b3;"><?= e($b['session']) ?> Session</div>
                                </td>
                                <td>
                                    <span title="Adults"><i class="fa-solid fa-user" style="font-size:11px; color:rgba(255,255,255,0.5);"></i> <?= e($b['adults']) ?>A</span> | 
                                    <span title="Children"><i class="fa-solid fa-child" style="font-size:11px; color:rgba(255,255,255,0.5);"></i> <?= e($b['children']) ?>C</span>
                                </td>
                                <td><span style="color: #2ecc71; font-weight: 600;">RM <?= number_format($b['total_cost'], 2) ?></span></td>
                                <td><span class="badge <?= e($b['status']) ?>"><?= e($b['status']) ?></span></td>
                                <td>
                                    <div style="display: flex; gap: 12px; align-items: center;">
                                        <a href="../edit_booking.php?id=<?= e($b['booking_id']) ?>" style="color: #51cf66; text-decoration: none;" class="inline-action-btn">
                                            <i class="fa-solid fa-pen-to-square"></i> Edit
                                        </a>
                                        
                                        <form method="POST" action="../booking.php" style="display: inline;" onsubmit="return confirm('Are you sure you want to completely purge this reservation entry?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="booking_id" value="<?= e($b['booking_id']) ?>">
                                            <button type="submit" style="color: #ff6b6b;" class="inline-action-btn">
                                                <i class="fa-solid fa-trash-can"></i> Delete
                                            </button>
                                        </form>
                                    </div>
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