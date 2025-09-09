<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['username'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'], $_POST['checkin_id']) && $_POST['action'] === 'checkin') {
        $stmt = $conn->prepare("UPDATE bookings SET status = 'checked_in' WHERE id = ? AND status = 'accepted'");
        $stmt->bind_param("i", intval($_POST['checkin_id']));
        $stmt->execute();
    } elseif (isset($_POST['action'], $_POST['checkout_id']) && $_POST['action'] === 'checkout') {
        $stmt = $conn->prepare("UPDATE bookings SET status = 'checked_out' WHERE id = ? AND status IN ('accepted', 'checked_in')");
        $stmt->bind_param("i", intval($_POST['checkout_id']));
        $stmt->execute();
    } elseif (isset($_POST['delete_id'])) {
        $delete_id = intval($_POST['delete_id']);
        $resource_info = $conn->query("SELECT images FROM resources WHERE id = $delete_id")->fetch_assoc();
        if ($resource_info && !empty($resource_info['images'])) {
            foreach (explode(",", $resource_info['images']) as $image) {
                $image_path = 'uploads/' . trim($image);
                if (file_exists($image_path)) unlink($image_path);
            }
        }
        $conn->query("DELETE FROM resources WHERE id = $delete_id");
    } elseif (isset($_POST['toggle_id'])) {
        $resource_id = intval($_POST['toggle_id']);
        $new_status = intval($_POST['new_status']);
        $conn->query("UPDATE resources SET is_available = $new_status WHERE id = $resource_id");
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Get stats
$stats = $conn->query("
    SELECT 
        SUM(CASE WHEN type='Room' AND is_available=1 THEN 1 ELSE 0 END) as cottages,
        SUM(CASE WHEN type='Cottage' AND is_available=1 THEN 1 ELSE 0 END) as rooms,
        SUM(CASE WHEN type='Table' AND is_available=1 THEN 1 ELSE 0 END) as tables,
        SUM(CASE WHEN type='Family Room' AND is_available=1 THEN 1 ELSE 0 END) as camps
    FROM resources
")->fetch_assoc();

// Monthly data for chart
$monthly_data = [];
for($i = 1; $i <= 12; $i++) {
    $count = $conn->query("
        SELECT COUNT(*) as bookings 
        FROM bookings 
        WHERE MONTH(created_at) = $i AND YEAR(created_at) = YEAR(CURDATE())
    ")->fetch_assoc()['bookings'];
    $monthly_data[] = $count;
}

$resources = $conn->query("SELECT * FROM resources ORDER BY type, name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(rgba(0,0,0,0.3), rgba(0,0,0,0.3)), url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 800"><defs><linearGradient id="bg" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" style="stop-color:%2315803d"/><stop offset="100%" style="stop-color:%232e7d32"/></linearGradient></defs><rect width="100%" height="100%" fill="url(%23bg)"/></svg>') center/cover;
            height: 100vh;
            width: 100vw;
            overflow: hidden;
            color: #333;
            margin: 0;
            padding: 0;
        }
        
        .header {
            background: #2e7d32;
            padding: 12px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            height: 60px;
            width: 100vw;
            box-sizing: border-box;
        }
        
        .header-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .menu-icon {
            color: white;
            font-size: 24px;
            cursor: pointer;
        }
        
        .header h1 { 
            color: white; 
            font-size: 28px; 
            font-weight: 600;
            margin: 0;
        }
        
        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(45deg, #4caf50, #66bb6a);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }
        
        .container {
            display: flex;
            height: 100vh;
            width: 100vw;
            padding-top: 60px;
            box-sizing: border-box;
        }
        
        .sidebar {
            width: 320px;
            min-width: 320px;
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(10px);
            padding: 15px 0;
            overflow-y: auto;
            height: calc(100vh - 60px);
            box-sizing: border-box;
        }
        
        .logo {
            text-align: center;
            padding: 20px;
            border-bottom: 1px solid #e0e0e0;
            margin-bottom: 20px;
        }
        
        .logo-image {
            width: 80px;
            height: 80px;
            border-radius: 10px;
            object-fit: contain;
            margin-bottom: 10px;
            background: #f5f5f5;
            border: 2px dashed #ccc;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #999;
            font-size: 12px;
            text-align: center;
            margin: 0 auto 10px auto;
        }
        
        .logo h2 {
            color: #2e7d32;
            font-size: 20px;
            margin-bottom: 5px;
        }
        
        .logo p {
            color: #666;
            font-size: 12px;
        }
        
        .nav-item {
            display: block;
            padding: 15px 30px;
            color: #666;
            text-decoration: none;
            border-radius: 0 25px 25px 0;
            margin: 2px 20px 2px 0;
            transition: all 0.3s;
        }
        
        .nav-item:hover, .nav-item.active {
            background: #f0f8f0;
            color: #2e7d32;
        }
        
        .main-content {
            flex: 1;
            padding: 40px;
            background: linear-gradient(rgba(255, 255, 255, 0.2), rgba(255, 255, 255, 0.2)), 
                        url('uploads/537419186_773917964995620_2817064688916384783_n.jpg') center/cover;
            overflow-y: auto;
            height: calc(100vh - 60px);
            width: calc(100vw - 320px);
            box-sizing: border-box;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 35px;
            margin-bottom: 40px;
            width: 100%;
        }
        
        .stat-card {
            background: rgba(255,255,255,0.95);
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.3);
            min-height: 150px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            box-sizing: border-box;
        }
        
        .stat-icon {
            font-size: 55px;
            margin-bottom: 20px;
            display: block;
        }
        
        .stat-number {
            font-size: 48px;
            font-weight: bold;
            color: #2e7d32;
            margin-bottom: 12px;
        }
        
        .stat-label {
            color: #666;
            font-size: 18px;
            font-weight: 500;
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 500px;
            gap: 35px;
            margin-bottom: 40px;
            width: 100%;
        }
        
        .calendar-card {
            background: rgba(255,255,255,0.95);
            border-radius: 20px;
            padding: 40px;
            backdrop-filter: blur(10px);
            box-sizing: border-box;
        }
        
        .calendar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        
        .calendar-nav {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: #2e7d32;
            padding: 8px 12px;
            border-radius: 5px;
            transition: background 0.2s;
        }
        
        .calendar-nav:hover {
            background: #f0f8f0;
        }
        
        .calendar-title {
            font-size: 20px;
            font-weight: 600;
            color: #2e7d32;
        }
        
        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 8px;
            text-align: center;
        }
        
        .calendar-day-header {
            padding: 16px 10px;
            font-size: 15px;
            font-weight: 600;
            color: #666;
            text-transform: uppercase;
        }
        
        .calendar-day {
            padding: 16px 10px;
            font-size: 16px;
            color: #333;
            cursor: pointer;
            border-radius: 10px;
            transition: all 0.2s;
            min-height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .calendar-day:hover {
            background: #e8f5e8;
        }
        
        .calendar-day.selected {
            background: #2e7d32;
            color: white;
        }
        
        .calendar-day.selected:hover {
            background: #1b5e20;
        }
        
        .chart-card {
            background: rgba(255,255,255,0.95);
            border-radius: 20px;
            padding: 40px;
            backdrop-filter: blur(10px);
            box-sizing: border-box;
        }
        
        .chart-container {
            height: 400px;
            display: flex;
            align-items: end;
            justify-content: space-between;
            padding: 30px 20px;
            border-bottom: 2px solid #e0e0e0;
            position: relative;
        }
        
        .chart-bar {
            width: 30px;
            background: #4caf50;
            border-radius: 6px 6px 0 0;
            transition: all 0.3s;
            cursor: pointer;
        }
        
        .chart-bar:hover {
            background: #388e3c;
        }
        
        .chart-labels {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
            font-size: 14px;
            color: #666;
            font-weight: 500;
        }
        
        .chart-y-axis {
            position: absolute;
            left: -30px;
            top: 0;
            height: 100%;
            display: flex;
            flex-direction: column-reverse;
            justify-content: space-between;
            font-size: 14px;
            color: #666;
            font-weight: 500;
        }
        
        .resources-table {
            background: rgba(255,255,255,0.95);
            border-radius: 15px;
            padding: 30px;
            backdrop-filter: blur(10px);
        }
        
        .resources-table h3 {
            color: #2e7d32;
            margin-bottom: 25px;
            font-size: 22px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 15px 12px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        
        th {
            background: #f5f5f5;
            font-weight: 600;
            color: #2e7d32;
            font-size: 14px;
        }
        
        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            margin: 2px;
            transition: all 0.3s;
            font-weight: 500;
        }
        
        .btn-enable { background: #4caf50; color: white; }
        .btn-disable { background: #ff9800; color: white; }
        .btn-delete { background: #f44336; color: white; }
        .btn-view { background: #2196f3; color: white; }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
            text-transform: uppercase;
        }
        
        .status-available { background: #e8f5e8; color: #2e7d32; }
        .status-occupied { background: #ffebee; color: #d32f2f; }
        
        @media (max-width: 1400px) {
            .dashboard-grid { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }
        
        @media (max-width: 768px) {
            .container { flex-direction: column; }
            .sidebar { 
                width: 100vw; 
                height: auto; 
                min-width: 100vw;
            }
            .main-content { 
                height: auto; 
                width: 100vw;
                padding: 20px;
            }
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 20px; }
            .header { position: relative; }
            .container { padding-top: 0; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Dashboard</h1>
        <div class="search-container">
            
        </div>
        <div class="user-menu">
            <div style="font-size: 20px;">📧</div>
            <div style="font-size: 20px;">🔔</div>
            <div class="user-avatar">A</div>
        </div>
    </div>

    <div class="container">
        <div class="sidebar">
            <div class="logo">
                <img src="uploads/539691260_773641775023673_6559154206197380646_n.png" alt="Bato Spring Logo" class="logo-image" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                <!-- Placeholder shown when image fails to load -->
                <div class="logo-image" style="display: none;">
                    Logo Image<br>Placeholder
                </div>
                <h2>Bato Spring Resort</h2>
                <p>Management System</p>
            </div>
            
            <a href="#" class="nav-item active">📊 Dashboard</a>
            <a href="admin_guest_bookings.php" class="nav-item">🏠 Resources</a>
            <a href="calendar.php" class="nav-item">📅 Calendar</a>
            <a href="admin_guest.php" class="nav-item">👤 Guest</a>
            <a href="admin_review.php" class="nav-item">⭐ Review</a>
            <a href="" class="nav-item">📋 Tasks</a>
            <a href="logout.php" class="nav-item"> LOG OUT</a>
            
            <div style="margin-top: 30px; padding: 0 20px;">
                <h4 style="color: #2e7d32; margin-bottom: 15px; font-size: 14px;">Manage Resources</h4>
                <a href="create.php" class="nav-item" style="margin: 2px 0; font-size: 13px;">+ Create New</a>
                <a href="admin_rooms.php" class="nav-item" style="margin: 2px 0; font-size: 13px;">🛏️ Rooms</a>
                <a href="admin_cottage.php" class="nav-item" style="margin: 2px 0; font-size: 13px;">🏡 Cottages</a>
                <a href="admin_table.php" class="nav-item" style="margin: 2px 0; font-size: 13px;">🪑 Tables</a>
                <a href="admin_aircondition.php" class="nav-item" style="margin: 2px 0; font-size: 13px;">❄️ Air Conditioned</a>
                <a href="admin_familyroom.php" class="nav-item" style="margin: 2px 0; font-size: 13px;">👨‍👩‍👧‍👦 Family Rooms</a>
            </div>
        </div>

        <div class="main-content">
            <div class="stats-grid">
                <div class="stat-card">
                    <span class="stat-icon">🏠</span>
                    <div class="stat-number"><?= $stats['cottages'] ?></div>
                    <div class="stat-label">Available</div>
                </div>
                <div class="stat-card">
                    <span class="stat-icon">🛏️</span>
                    <div class="stat-number"><?= $stats['rooms'] ?></div>
                    <div class="stat-label">Available</div>
                </div>
                <div class="stat-card">
                    <span class="stat-icon">🪑</span>
                    <div class="stat-number"><?= $stats['tables'] ?></div>
                    <div class="stat-label">Available</div>
                </div>
                <div class="stat-card">
                    <span class="stat-icon">🏕️</span>
                    <div class="stat-number"><?= $stats['camps'] ?></div>
                    <div class="stat-label">Available</div>
                </div>
            </div>

            <div class="dashboard-grid">
                <div class="calendar-card">
                    <div class="calendar-header">
                        <button class="calendar-nav" onclick="changeMonth(-1)">&lt;&lt;</button>
                        <div class="calendar-title" id="calendar-title">April 2025</div>
                        <button class="calendar-nav" onclick="changeMonth(1)">&gt;&gt;</button>
                    </div>
                    
                    <div class="calendar-grid" id="calendar-grid">
                        <div class="calendar-day-header">MON</div>
                        <div class="calendar-day-header">TUE</div>
                        <div class="calendar-day-header">WED</div>
                        <div class="calendar-day-header">THU</div>
                        <div class="calendar-day-header">FRI</div>
                        <div class="calendar-day-header">SAT</div>
                        <div class="calendar-day-header">SUN</div>
                        
                        <div class="calendar-day"></div>
                        <div class="calendar-day" onclick="selectDate(this)">1</div>
                        <div class="calendar-day" onclick="selectDate(this)">2</div>
                        <div class="calendar-day" onclick="selectDate(this)">3</div>
                        <div class="calendar-day" onclick="selectDate(this)">4</div>
                        <div class="calendar-day" onclick="selectDate(this)">5</div>
                        <div class="calendar-day" onclick="selectDate(this)">6</div>
                        <div class="calendar-day" onclick="selectDate(this)">7</div>
                        <div class="calendar-day" onclick="selectDate(this)">8</div>
                        <div class="calendar-day" onclick="selectDate(this)">9</div>
                        <div class="calendar-day" onclick="selectDate(this)">10</div>
                        <div class="calendar-day" onclick="selectDate(this)">11</div>
                        <div class="calendar-day" onclick="selectDate(this)">12</div>
                        <div class="calendar-day" onclick="selectDate(this)">13</div>
                        <div class="calendar-day" onclick="selectDate(this)">14</div>
                        <div class="calendar-day selected" onclick="selectDate(this)">15</div>
                        <div class="calendar-day" onclick="selectDate(this)">16</div>
                        <div class="calendar-day" onclick="selectDate(this)">17</div>
                        <div class="calendar-day" onclick="selectDate(this)">18</div>
                        <div class="calendar-day" onclick="selectDate(this)">19</div>
                        <div class="calendar-day" onclick="selectDate(this)">20</div>
                        <div class="calendar-day" onclick="selectDate(this)">21</div>
                        <div class="calendar-day" onclick="selectDate(this)">22</div>
                        <div class="calendar-day" onclick="selectDate(this)">23</div>
                        <div class="calendar-day" onclick="selectDate(this)">24</div>
                        <div class="calendar-day" onclick="selectDate(this)">25</div>
                        <div class="calendar-day" onclick="selectDate(this)">26</div>
                        <div class="calendar-day" onclick="selectDate(this)">27</div>
                        <div class="calendar-day" onclick="selectDate(this)">28</div>
                        <div class="calendar-day" onclick="selectDate(this)">29</div>
                        <div class="calendar-day" onclick="selectDate(this)">30</div>
                    </div>
                </div>

                <div class="chart-card">
                    <div class="chart-y-axis">
                        <div>5</div>
                        <div>10</div>
                        <div>20</div>
                        <div>30</div>
                        <div>40</div>
                        <div>50</div>
                        <div>60</div>
                        <div>70</div>
                        <div>80</div>
                        <div>90</div>
                        <div>100</div>
                    </div>
                    <div class="chart-container">
                        <?php foreach($monthly_data as $data): ?>
                        <div class="chart-bar" style="height: <?= max(10, ($data/max(1,max($monthly_data)))*280) ?>px;"></div>
                        <?php endforeach; ?>
                    </div>
                    <div class="chart-labels">
                        <div>Jan</div><div>Feb</div><div>Mar</div><div>Apr</div>
                        <div>May</div><div>Jun</div><div>Jul</div><div>Aug</div>
                        <div>Sep</div><div>Oct</div><div>Nov</div><div>Dec</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const today = new Date();
        let currentMonth = today.getMonth();
        let currentYear = today.getFullYear();
        const currentDay = today.getDate();
        
        const months = ['January', 'February', 'March', 'April', 'May', 'June', 
                       'July', 'August', 'September', 'October', 'November', 'December'];
        
        function changeMonth(direction) {
            currentMonth += direction;
            
            if (currentMonth > 11) {
                currentMonth = 0;
                currentYear++;
            } else if (currentMonth < 0) {
                currentMonth = 11;
                currentYear--;
            }
            
            updateCalendar();
        }
        
        function updateCalendar() {
            document.getElementById('calendar-title').textContent = months[currentMonth] + ' ' + currentYear;
            
            // Generate calendar days for the new month
            const firstDay = new Date(currentYear, currentMonth, 1).getDay();
            const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();
            
            const calendarGrid = document.getElementById('calendar-grid');
            
            // Clear existing days (keep headers)
            const headers = calendarGrid.querySelectorAll('.calendar-day-header');
            calendarGrid.innerHTML = '';
            headers.forEach(header => calendarGrid.appendChild(header));
            
            // Add empty cells for days before first day of month
            const startDay = firstDay === 0 ? 6 : firstDay - 1; // Convert Sunday=0 to Monday=0
            for (let i = 0; i < startDay; i++) {
                const emptyDay = document.createElement('div');
                emptyDay.className = 'calendar-day';
                calendarGrid.appendChild(emptyDay);
            }
            
            // Add days of month
            for (let day = 1; day <= daysInMonth; day++) {
                const dayElement = document.createElement('div');
                dayElement.className = 'calendar-day';
                dayElement.textContent = day;
                dayElement.onclick = function() { selectDate(this); };
                
                // Highlight today's date if we're viewing current month/year
                if (day === currentDay && 
                    currentMonth === today.getMonth() && 
                    currentYear === today.getFullYear()) {
                    dayElement.classList.add('selected');
                }
                
                calendarGrid.appendChild(dayElement);
            }
        }
        
        // Initialize calendar with current date
        window.onload = function() {
            updateCalendar();
        }
        
        function selectDate(element) {
            // Remove selected class from all days
            document.querySelectorAll('.calendar-day').forEach(day => {
                day.classList.remove('selected');
            });
            
            // Add selected class to clicked day
            if (element.textContent) {
                element.classList.add('selected');
            }
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>