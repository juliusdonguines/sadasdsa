<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['username'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Handle reschedule action
if (
    isset($_GET['reschedule']) && 
    isset($_GET['type']) && 
    isset($_GET['id']) && 
    isset($_GET['start_date']) && 
    isset($_GET['end_date'])
) {
    $type = $_GET['type'];
    $id = intval($_GET['id']);
    $new_start = $_GET['start_date'];
    $new_end = $_GET['end_date'];
    $note = isset($_GET['note']) ? trim($_GET['note']) : '';

    // Validate dates
    if (strtotime($new_start) > strtotime($new_end)) {
        echo "<script>alert('Start date must be before end date'); window.history.back();</script>";
        exit();
    }

    // Update the appropriate table
    if ($type === 'reservation') {
        $stmt = $conn->prepare("UPDATE reservations SET reserve_start = ?, reserve_end = ?, admin_note = ? WHERE id = ?");
        $stmt->bind_param("sssi", $new_start, $new_end, $note, $id);
    } else if ($type === 'booking') {
        $stmt = $conn->prepare("UPDATE bookings SET start_date = ?, end_date = ?, admin_note = ? WHERE id = ?");
        $stmt->bind_param("sssi", $new_start, $new_end, $note, $id);
    }

    if ($stmt->execute()) {
        echo "<script>alert('Booking rescheduled successfully with note!'); window.location.href='" . $_SERVER['PHP_SELF'] . "';</script>";
    } else {
        echo "<script>alert('Error rescheduling booking'); window.history.back();</script>";
    }
    exit();
}

// FETCH RESERVATIONS
$reservations = $conn->query("
    SELECT 
        'reservation' AS type_entry,
        res.id AS id,
        res.resource_id,
        res.status,
        u.full_name,
        r.name AS resource_name, r.type, r.pax, r.images,
        res.reserve_start AS start_date, res.reserve_end AS end_date,
        res.time_in, res.time_out,
        res.admin_note
    FROM reservations res
    JOIN resources r ON r.id = res.resource_id
    JOIN users u ON u.id = res.user_id
");

// FETCH BOOKINGS
$bookings = $conn->query("
    SELECT 
        'booking' AS type_entry,
        b.id AS id,
        b.resource_id,
        b.status,
        u.full_name,
        r.name AS resource_name, r.type, r.pax, r.images,
        b.start_date, b.end_date,
        b.check_in AS time_in, b.check_out AS time_out,
        b.admin_note
    FROM bookings b
    JOIN resources r ON r.id = b.resource_id
    JOIN users u ON u.id = b.user_id
");

// MERGE & SORT
$entries = [];
while ($row = $reservations->fetch_assoc()) $entries[] = $row;
while ($row = $bookings->fetch_assoc()) $entries[] = $row;

usort($entries, function($a, $b) {
    return strtotime($b['start_date']) - strtotime($a['start_date']);
});
?>

<!DOCTYPE html>
<html>
<head>
    <title>All Reservations & Bookings (Admin)</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; 
            background: #f8f9fa; 
            color: #333;
        }

        /* Header */
        .header {
            background: #2d7c2f;
            height: 60px;
            display: flex;
            align-items: center;
            padding: 0 20px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .menu-btn {
            background: none;
            border: 2px solid white;
            color: white;
            padding: 8px 12px;
            margin-right: 15px;
            cursor: pointer;
            border-radius: 4px;
        }
        .dashboard-title {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 8px 16px;
            border-radius: 4px;
            font-size: 18px;
            font-weight: 600;
        }
        .header-right {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .search-box {
            background: white;
            border: none;
            padding: 8px 15px;
            border-radius: 20px;
            width: 300px;
            outline: none;
        }
        .notification-icon, .profile-icon {
            width: 32px;
            height: 32px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        /* Sidebar */
        .sidebar {
            position: fixed;
            left: 0;
            top: 60px;
            width: 250px;
            height: calc(100vh - 60px);
            background: white;
            padding: 30px 0;
            box-shadow: 2px 0 4px rgba(0,0,0,0.1);
        }
        .logo {
            text-align: center;
            margin-bottom: 40px;
            padding: 0 20px;
        }
        .logo-icon {
            width: 60px;
            height: 60px;
            background: #2d7c2f;
            border-radius: 50%;
            margin: 0 auto 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
        }
        .logo-text {
            font-size: 20px;
            font-weight: bold;
            color: #2d7c2f;
        }
        .nav-menu {
            list-style: none;
        }
        .nav-item {
            padding: 12px 30px;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 14px;
        }
        .nav-item:hover {
            background: #f0f8f0;
            border-right: 3px solid #2d7c2f;
        }
        .nav-item.active {
            background: #c8e6c9;
            color: #2d7c2f;
            font-weight: 600;
            border-radius: 15px;
            margin: 0 15px;
        }

        /* Main Content */
        .main-content {
            margin-left: 250px;
            margin-top: 60px;
            padding: 30px;
            background: white;
            min-height: calc(100vh - 60px);
        }

        /* Tabs */
        .tabs-container {
            margin-bottom: 30px;
            border-bottom: 2px solid #e0e0e0;
        }
        .tabs {
            display: flex;
            gap: 0;
        }
        .tab {
            padding: 15px 25px;
            background: none;
            border: none;
            border-bottom: 3px solid transparent;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
            color: #666;
            transition: all 0.2s;
        }
        .tab.active {
            color: #333;
            border-bottom-color: #2d7c2f;
            font-weight: 600;
        }
        .tab:hover {
            color: #2d7c2f;
        }

        /* Controls */
        .controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        .date-picker {
            background: #2d7c2f;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
        }
        .sort-dropdown {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .sort-select {
            border: 1px solid #ddd;
            padding: 8px 15px;
            border-radius: 20px;
            outline: none;
            font-size: 14px;
            background: white;
        }

        /* Table */
        .bookings-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .bookings-table thead {
            background: #f8f9fa;
        }
        .bookings-table th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #555;
            border-bottom: 1px solid #e0e0e0;
            font-size: 14px;
        }
        .bookings-table td {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
            font-size: 14px;
            vertical-align: middle;
        }
        .bookings-table tr:hover {
            background: #fafafa;
        }

        /* Guest Info */
        .guest-info {
            display: flex;
            flex-direction: column;
        }
        .guest-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 3px;
        }
        .booking-id {
            font-size: 12px;
            color: #666;
        }

        /* Date Info */
        .date-info {
            font-size: 13px;
            line-height: 1.4;
        }

        /* Status Badges */
        .status-badge {
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
            text-align: center;
            min-width: 80px;
            display: inline-block;
        }
        .status-booked {
            background: #2d7c2f;
            color: white;
        }
        .status-pending {
            background: #ff9800;
            color: white;
        }
        .status-accepted {
            background: #2d7c2f;
            color: white;
        }
        .status-rejected {
            background: #f44336;
            color: white;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            transition: all 0.2s;
        }
        .btn-notes {
            background: #9e9e9e;
            color: white;
        }
        .btn-accept {
            background: #2d7c2f;
            color: white;
        }
        .btn-reject {
            background: #f44336;
            color: white;
        }
        .btn:hover {
            opacity: 0.8;
        }

        /* Reschedule Section */
        .reschedule-section {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-top: 10px;
            border: 1px solid #e0e0e0;
        }
        .reschedule-title {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 10px;
            color: #333;
        }
        .date-inputs {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
            flex-wrap: wrap;
        }
        .date-inputs input, .date-inputs textarea {
            padding: 6px 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 12px;
            outline: none;
        }
        .date-inputs textarea {
            flex: 1;
            min-width: 200px;
            resize: vertical;
            height: 60px;
        }
        .reschedule-btn {
            background: #2d7c2f;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            margin-top: 5px;
        }
        .current-dates {
            font-size: 11px;
            color: #666;
            margin-top: 5px;
        }

        .checkbox-cell {
            width: 40px;
            text-align: center;
        }
        .checkbox-cell input[type="checkbox"] {
            transform: scale(1.2);
        }
    </style>
</head>
<body>

<!-- Header -->
<div class="header">
    <button class="menu-btn">☰</button>
    <div class="dashboard-title">Dashboard</div>
    <div class="header-right">
        <input type="text" class="search-box" placeholder="Search">
        <div class="notification-icon">🔔</div>
        <div class="profile-icon">👤</div>
    </div>
</div>

<!-- Sidebar -->
<div class="sidebar">
    <div class="logo">
        <div class="logo-icon">🌿</div>
        <div class="logo-text">Bato Spring</div>
    </div>
    <ul class="nav-menu">
        <li class="nav-item active">Guest Details</li>
        <li class="nav-item">Guest List</li>
        <li class="nav-item">Room List</li>
        <li class="nav-item">Review</li>
        <li class="nav-item">Tasks</li>
    </ul>
</div>

<!-- Main Content -->
<div class="main-content">
    <!-- Tabs -->
    <div class="tabs-container">
        <div class="tabs">
            <button class="tab active">All Guest</button>
            <button class="tab">Pending</button>
            <button class="tab">Booked</button>
            <button class="tab">Canceled</button>
            <button class="tab">Refund</button>
        </div>
    </div>

    <!-- Controls -->
    <div class="controls">
        <button class="date-picker">04/21/2025</button>
        <div class="sort-dropdown">
            <span>Newest</span>
            <select class="sort-select">
                <option>Newest</option>
                <option>Oldest</option>
                <option>Name A-Z</option>
                <option>Name Z-A</option>
            </select>
        </div>
    </div>

    <!-- Table -->
    <table class="bookings-table">
        <thead>
            <tr>
                <th class="checkbox-cell"><input type="checkbox"></th>
                <th>Guest</th>
                <th>Date Order</th>
                <th>Check In</th>
                <th>Check Out</th>
                <th>Special Request</th>
                <th>Room Type</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($entries)): ?>
                <?php foreach ($entries as $row): 
                    $status = strtolower($row['status']); 
                    $isReservation = $row['type_entry'] === 'reservation';
                ?>
                    <tr>
                        <td class="checkbox-cell"><input type="checkbox"></td>
                        <td>
                            <div class="guest-info">
                                <div class="guest-name"><?php echo htmlspecialchars($row['full_name']); ?></div>
                                <div class="booking-id">BKG<?php echo str_pad($row['id'], 3, '0', STR_PAD_LEFT); ?></div>
                            </div>
                        </td>
                        <td>
                            <div class="date-info">
                                <?php echo date('F j, Y', strtotime($row['start_date'])); ?><br>
                                <small><?php echo htmlspecialchars($row['time_in']); ?></small>
                            </div>
                        </td>
                        <td>
                            <div class="date-info">
                                <?php echo date('F j, Y', strtotime($row['start_date'])); ?><br>
                                <small><?php echo htmlspecialchars($row['time_in']); ?></small>
                            </div>
                        </td>
                        <td>
                            <div class="date-info">
                                <?php echo date('F j, Y', strtotime($row['end_date'])); ?><br>
                                <small><?php echo htmlspecialchars($row['time_out'] ?? 'TBA'); ?></small>
                            </div>
                        </td>
                        <td>
                            <button class="btn btn-notes">View Notes</button>
                        </td>
                        <td><?php echo htmlspecialchars($row['type']); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $status; ?>">
                                <?php echo ucfirst($status); ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="8">
                            <div class="reschedule-section">
                                <div class="reschedule-title">📅 Reschedule This <?php echo $isReservation ? 'Reservation' : 'Booking'; ?></div>
                                <div class="date-inputs">
                                    <input type="date" id="reschedule-start-<?php echo $row['id']; ?>" min="<?php echo date('Y-m-d'); ?>">
                                    <input type="date" id="reschedule-end-<?php echo $row['id']; ?>" min="<?php echo date('Y-m-d'); ?>">
                                    <textarea id="reschedule-note-<?php echo $row['id']; ?>" placeholder="Enter reschedule note..."><?php echo htmlspecialchars($row['admin_note'] ?? ''); ?></textarea>
                                </div>
                                <button class="reschedule-btn" onclick="rescheduleBooking('<?php echo $row['type_entry']; ?>', <?php echo $row['id']; ?>, <?php echo $row['resource_id']; ?>)">🔄 Reschedule</button>
                                <div class="current-dates">
                                    Current: <?php echo date('m/d/Y', strtotime($row['start_date'])); ?> to <?php echo date('m/d/Y', strtotime($row['end_date'])); ?>
                                </div>
                                <?php if ($status === 'pending'): ?>
                                    <div class="action-buttons" style="margin-top: 10px;">
                                        <a href="update_reservation_status.php?id=<?php echo $row['id']; ?>&type=<?php echo $row['type_entry']; ?>&action=accepted" class="btn btn-accept">✅ Accept</a>
                                        <a href="update_reservation_status.php?id=<?php echo $row['id']; ?>&type=<?php echo $row['type_entry']; ?>&action=rejected" class="btn btn-reject">❌ Reject</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" style="text-align:center; padding: 40px;">❌ No reservations or bookings found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
function rescheduleBooking(type, id, resourceId) {
    const startInput = document.getElementById('reschedule-start-' + id);
    const endInput = document.getElementById('reschedule-end-' + id);
    const noteInput = document.getElementById('reschedule-note-' + id);
    const newStartDate = startInput.value;
    const newEndDate = endInput.value;
    const note = encodeURIComponent(noteInput.value);

    if (!newStartDate || !newEndDate) {
        alert('Please select both new start and end dates');
        return;
    }
    if (newStartDate > newEndDate) {
        alert('Start date must be before end date');
        return;
    }

    const typeLabel = type === 'reservation' ? 'reservation' : 'booking';
    if (confirm('Are you sure you want to reschedule this ' + typeLabel + ' to ' + newStartDate + ' - ' + newEndDate + '?')) {
        window.location.href = '?reschedule=1&type=' + type + '&id=' + id + '&start_date=' + newStartDate + '&end_date=' + newEndDate + '&note=' + note;
    }
}

// Tab functionality
document.querySelectorAll('.tab').forEach(tab => {
    tab.addEventListener('click', function() {
        document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
        this.classList.add('active');
    });
});
</script>

</body>
</html>