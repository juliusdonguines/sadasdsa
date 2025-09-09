<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['username'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// BOOKING DATA - Only show accepted bookings
$sql = "SELECT 
            b.*, r.name AS resource_name, r.type, u.username 
        FROM 
            bookings b
        JOIN 
            resources r ON b.resource_id = r.id
        JOIN 
            users u ON b.user_id = u.id
        WHERE 
            b.status = 'accepted'
        ORDER BY 
            b.start_date ASC";
$result = $conn->query($sql);

$bookings_by_date = [];
while ($row = $result->fetch_assoc()) {
    $period = new DatePeriod(
        new DateTime($row['start_date']),
        new DateInterval('P1D'),
        (new DateTime($row['end_date']))->modify('+1 day')
    );
    foreach ($period as $date) {
        $day = $date->format('Y-m-d');
        $bookings_by_date[$day][] = ['type' => 'booking', 'data' => $row];
    }
}

// RESERVATION DATA - Only show accepted reservations
$sql2 = "SELECT 
            res.*, r.name AS resource_name, r.type, u.username 
        FROM 
            reservations res
        JOIN 
            resources r ON res.resource_id = r.id
        JOIN 
            users u ON res.user_id = u.id
        WHERE 
            res.status = 'accepted'
        ORDER BY 
            res.reserve_start ASC";
$result2 = $conn->query($sql2);

while ($row = $result2->fetch_assoc()) {
    $start = new DateTime($row['reserve_start']);
    $end = new DateTime($row['reserve_end']);
    $period = new DatePeriod($start, new DateInterval('P1D'), $end->modify('+1 day'));
    foreach ($period as $date) {
        $day = $date->format('Y-m-d');
        $bookings_by_date[$day][] = ['type' => 'reservation', 'data' => $row];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Booking Calendar - Bato Spring</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            background-attachment: fixed;
            min-height: 100vh;
            color: #333;
        }

        /* Navigation Bar */
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            padding: 15px 30px;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .nav-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1400px;
            margin: 0 auto;
        }

        .nav-logo {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .nav-logo-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .nav-logo-text {
            font-size: 1.5rem;
            font-weight: bold;
            color: #2c3e50;
        }

        .nav-menu {
            display: flex;
            list-style: none;
            gap: 20px;
        }

        .nav-menu a {
            text-decoration: none;
            color: #555;
            font-weight: 500;
            padding: 10px 20px;
            border-radius: 25px;
            transition: all 0.3s ease;
        }

        .nav-menu a:hover,
        .nav-menu a.active {
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            color: white;
        }

        .nav-user {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }

        /* Background Change Button */
        .bg-change-btn {
            position: fixed;
            top: 100px;
            right: 30px;
            background: linear-gradient(135deg, #8e44ad 0%, #9b59b6 100%);
            color: white;
            border: none;
            padding: 12px;
            border-radius: 50%;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            z-index: 50;
        }

        .bg-options {
            position: fixed;
            top: 150px;
            right: 30px;
            background: white;
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            z-index: 50;
            display: none;
        }

        .bg-option {
            width: 40px;
            height: 40px;
            border-radius: 5px;
            margin-bottom: 10px;
            cursor: pointer;
            border: 2px solid transparent;
        }

        .bg-option:hover {
            border-color: #27ae60;
        }

        .bg1 { background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%); }
        .bg2 { background: linear-gradient(135deg, #2e8b57 0%, #3cb371 100%); }
        .bg3 { background: linear-gradient(135deg, #ff7f50 0%, #ff6347 100%); }
        .bg4 { background: linear-gradient(135deg, #8e44ad 0%, #9b59b6 100%); }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            padding: 20px;
            box-shadow: 2px 0 20px rgba(0, 0, 0, 0.1);
            position: relative;
        }

        .logo {
            text-align: center;
            margin-bottom: 40px;
            padding: 20px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .logo-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            border-radius: 50%;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
            position: relative;
        }

        .logo-icon::before {
            content: "🌿";
            position: absolute;
        }

        .logo-text {
            font-size: 1.5rem;
            font-weight: bold;
            color: #27ae60;
            margin: 0;
        }

        .logo-subtext {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin: 5px 0 0 0;
        }

        .nav-menu-sidebar {
            list-style: none;
        }

        .nav-item {
            margin-bottom: 10px;
        }

        .nav-link {
            display: block;
            padding: 15px 20px;
            color: #555;
            text-decoration: none;
            border-radius: 25px;
            transition: all 0.3s ease;
            font-weight: 500;
            position: relative;
        }

        .nav-link:hover {
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            color: white;
            transform: translateX(5px);
        }

        .nav-link.active {
            background: linear-gradient(135deg, #34495e 0%, #2c3e50 100%);
            color: white;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            padding: 30px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            margin: 20px;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
        }

        .header-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #ecf0f1;
        }

        .header-title {
            font-size: 2.5rem;
            font-weight: bold;
            color: #2c3e50;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .notification-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            position: relative;
            cursor: pointer;
        }

        .notification-icon::after {
            content: "1";
            position: absolute;
            top: -5px;
            right: -5px;
            background: #e74c3c;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Calendar Section */
        .calendar-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        .calendar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .schedule-title {
            font-size: 1.8rem;
            font-weight: 600;
            color: #2c3e50;
        }

        .month-nav {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .nav-btn {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: #7f8c8d;
            cursor: pointer;
            padding: 10px;
            border-radius: 50%;
            transition: all 0.3s ease;
        }

        .nav-btn:hover {
            background: #ecf0f1;
            color: #2c3e50;
        }

        .current-month {
            font-size: 1.3rem;
            font-weight: 600;
            color: #2c3e50;
            min-width: 150px;
            text-align: center;
        }

        .month-display {
            text-align: center;
            margin-bottom: 30px;
        }

        .month-year {
            font-size: 3rem;
            font-weight: bold;
            color: #34495e;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        /* Calendar Grid */
        .calendar-container {
            display: flex;
            gap: 30px;
        }

        .calendar-left {
            flex: 1;
        }

        .mini-calendar {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .mini-calendar-header {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 5px;
            margin-bottom: 10px;
        }

        .mini-day-header {
            text-align: center;
            font-weight: 600;
            font-size: 0.8rem;
            color: #7f8c8d;
            padding: 8px 4px;
        }

        .mini-calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 5px;
        }

        .mini-day {
            aspect-ratio: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .mini-day:hover {
            background: #e9ecef;
        }

        .mini-day.today {
            background: #e74c3c;
            color: white;
            font-weight: bold;
        }

        .legend {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
        }

        .legend-title {
            font-weight: 600;
            margin-bottom: 15px;
            color: #2c3e50;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }

        .legend-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
        }

        .available { background-color: #27ae60; }
        .occupied { background-color: #e74c3c; }
        .full { background-color: #f39c12; }

        /* Main Calendar */
        .main-calendar {
            flex: 2;
        }

        .calendar-days-header {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 1px;
            margin-bottom: 10px;
            background: #bdc3c7;
            border-radius: 8px;
            overflow: hidden;
        }

        .day-header {
            background: white;
            padding: 15px;
            text-align: center;
            font-weight: 600;
            font-size: 0.9rem;
            color: #2c3e50;
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 1px;
            background: #bdc3c7;
            border-radius: 8px;
            overflow: hidden;
        }

        .calendar-day {
            background: white;
            min-height: 100px;
            padding: 8px;
            position: relative;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .calendar-day:hover {
            background: #f8f9fa;
        }

        .day-number {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .day-available { background-color: #d5f4e6; }
        .day-occupied { background-color: #fadbd8; }
        .day-full { background-color: #fdebd0; }

        .day-today {
            background-color: #e74c3c !important;
            color: white;
        }

        .day-today .day-number {
            color: white;
        }

        .day-today .booking-indicator {
            background: rgba(255, 255, 255, 0.3);
            color: white;
        }

        .booking-indicator {
            position: absolute;
            bottom: 5px;
            right: 5px;
            font-size: 0.7rem;
            background: rgba(0, 0, 0, 0.1);
            padding: 2px 6px;
            border-radius: 10px;
            color: #2c3e50;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .calendar-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 200px;
            }
        }

        @media (max-width: 768px) {
            .dashboard-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                height: auto;
            }
            
            .main-content {
                margin: 10px;
                padding: 20px;
            }
            
            .calendar-grid {
                grid-template-columns: 1fr;
            }
            
            .calendar-days-header {
                display: none;
            }
        }
    </style>
</head>
<body id="mainBody">
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">
                <div class="nav-logo-icon">🌿</div>
                <span class="nav-logo-text">Bato Spring</span>
            </div>
          
            <div class="nav-user">
            </div>
        </div>
    </nav>

    <!-- Background Change Button -->
    <button class="bg-change-btn" onclick="toggleBg()">🎨</button>
    <div class="bg-options" id="bgOptions">
        <div class="bg-option bg1" onclick="changeBg(1)"></div>
        <div class="bg-option bg2" onclick="changeBg(2)"></div>
        <div class="bg-option bg3" onclick="changeBg(3)"></div>
        <div class="bg-option bg4" onclick="changeBg(4)"></div>
    </div>

    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo">
                <div class="logo-icon"></div>
                <h2 class="logo-text">Bato Spring</h2>
                <p class="logo-subtext">Resort Management</p>
            </div>

            <ul class="nav-menu-sidebar">
                <li class="nav-item">
                    <a href="admin_dashboard.php" class="nav-link">Resources</a>
                </li>
                <li class="nav-item">
                    <a href="admin_calendar.php" class="nav-link active">Calendar</a>
                </li>
                <li class="nav-item">
                    <a href="admin_review.php" class="nav-link">Review</a>
                </li>
                <li class="nav-item">
                    <a href="admin_tasks.php" class="nav-link">Tasks</a>
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header-bar">
                <h1 class="header-title">Dashboard</h1>
                <div class="user-info">
                    <div class="notification-icon">✉</div>
                    <div class="notification-icon">🔔</div>
                    <div class="user-avatar">A</div>
                </div>
            </div>

            <div class="calendar-section">
                <div class="calendar-header">
                    <h2 class="schedule-title">Schedule</h2>
                    <div class="month-nav">
                        <?php
                        $currentMonth = $_GET['month'] ?? date('Y-m');
                        $timestamp = strtotime($currentMonth . "-01");
                        $prev = date("Y-m", strtotime("-1 month", $timestamp));
                        $next = date("Y-m", strtotime("+1 month", $timestamp));
                        ?>
                        <a href="?month=<?php echo $prev; ?>" class="nav-btn"><<</a>
                        <span class="current-month"><?php echo date("F Y", $timestamp); ?></span>
                        <a href="?month=<?php echo $next; ?>" class="nav-btn">>></a>
                    </div>
                </div>

                <div class="month-display">
                    <div class="month-year"><?php echo strtoupper(date("F", $timestamp)); ?></div>
                </div>

                <div class="calendar-container">
                    <!-- Left Side - Mini Calendar and Legend -->
                    <div class="calendar-left">
                        <div class="mini-calendar">
                            <div class="mini-calendar-header">
                                <div class="mini-day-header">MON</div>
                                <div class="mini-day-header">TUE</div>
                                <div class="mini-day-header">WED</div>
                                <div class="mini-day-header">THU</div>
                                <div class="mini-day-header">FRI</div>
                                <div class="mini-day-header">SAT</div>
                                <div class="mini-day-header">SUN</div>
                            </div>
                            <div class="mini-calendar-grid">
                                <?php
                                $first_day = date('N', $timestamp);
                                $days_in_month = date('t', $timestamp);
                                $month_year = date('Y-m', $timestamp);
                                $today = date('Y-m-d');

                                // Empty cells for days before the first day
                                for ($i = 1; $i < $first_day; $i++) {
                                    echo "<div class='mini-day'></div>";
                                }

                                // Days of the month
                                for ($day = 1; $day <= $days_in_month; $day++) {
                                    $date_key = $month_year . '-' . str_pad($day, 2, '0', STR_PAD_LEFT);
                                    $isToday = ($date_key === $today) ? ' today' : '';
                                    echo "<div class='mini-day$isToday'>$day</div>";
                                }
                                ?>
                            </div>
                        </div>

                        <div class="legend">
                            <div class="legend-title">Category</div>
                            <div class="legend-item">
                                <div class="legend-dot available"></div>
                                <span>Available</span>
                            </div>
                            <div class="legend-item">
                                <div class="legend-dot occupied"></div>
                                <span>Occupied</span>
                            </div>
                            <div class="legend-item">
                                <div class="legend-dot full"></div>
                                <span>Full</span>
                            </div>
                        </div>
                    </div>

                    <!-- Right Side - Main Calendar -->
                    <div class="main-calendar">
                        <div class="calendar-days-header">
                            <div class="day-header">SUN</div>
                            <div class="day-header">MON</div>
                            <div class="day-header">TUE</div>
                            <div class="day-header">WED</div>
                            <div class="day-header">THU</div>
                            <div class="day-header">FRI</div>
                            <div class="day-header">SAT</div>
                        </div>

                        <div class="calendar-grid">
                            <?php
                            $first_day_of_week = date('w', $timestamp); // 0 (Sun) to 6 (Sat)
                            $today = date('Y-m-d');
                            
                            // Empty cells for days before the first day of the month
                            for ($i = 0; $i < $first_day_of_week; $i++) {
                                echo "<div class='calendar-day'></div>";
                            }

                            // Days of the month
                            for ($day = 1; $day <= $days_in_month; $day++) {
                                $date_key = $month_year . '-' . str_pad($day, 2, '0', STR_PAD_LEFT);
                                $entries = $bookings_by_date[$date_key] ?? [];
                                
                                // Determine day status based on bookings
                                $dayClass = 'calendar-day';
                                $statusText = '';
                                
                                // Check if it's today first
                                if ($date_key === $today) {
                                    $dayClass .= ' day-today';
                                } elseif (!empty($entries)) {
                                    $bookingCount = 0;
                                    $reservationCount = 0;
                                    
                                    foreach ($entries as $entry) {
                                        if ($entry['type'] === 'booking') {
                                            $bookingCount++;
                                        } else {
                                            $reservationCount++;
                                        }
                                    }
                                    
                                    $totalCount = $bookingCount + $reservationCount;
                                    
                                    if ($totalCount >= 5) {
                                        $dayClass .= ' day-occupied';
                                        $statusText = $totalCount;
                                    } elseif ($totalCount >= 3) {
                                        $dayClass .= ' day-full';
                                        $statusText = $totalCount;
                                    } else {
                                        $dayClass .= ' day-available';
                                        $statusText = $totalCount;
                                    }
                                } else {
                                    $dayClass .= ' day-available';
                                }

                                // Show booking count for today as well
                                if ($date_key === $today && !empty($entries)) {
                                    $statusText = count($entries);
                                }

                                echo "<div class='$dayClass'>";
                                echo "<div class='day-number'>$day</div>";
                                if ($statusText) {
                                    echo "<div class='booking-indicator'>$statusText</div>";
                                }
                                echo "</div>";
                            }

                            // Fill remaining cells
                            $total_cells = $first_day_of_week + $days_in_month;
                            $remaining_cells = 42 - $total_cells; // 6 rows × 7 days = 42 cells
                            for ($i = 0; $i < $remaining_cells; $i++) {
                                echo "<div class='calendar-day'></div>";
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleBg() {
            const bgOptions = document.getElementById('bgOptions');
            bgOptions.style.display = bgOptions.style.display === 'block' ? 'none' : 'block';
        }

        function changeBg(type) {
            const body = document.getElementById('mainBody');
            
            switch(type) {
                case 1:
                    body.style.background = 'linear-gradient(135deg, #1e3c72 0%, #2a5298 100%)';
                    break;
                case 2:
                    body.style.background = 'linear-gradient(135deg, #2e8b57 0%, #3cb371 100%)';
                    break;
                case 3:
                    body.style.background = 'linear-gradient(135deg, #ff7f50 0%, #ff6347 100%)';
                    break;
                case 4:
                    body.style.background = 'linear-gradient(135deg, #8e44ad 0%, #9b59b6 100%)';
                    break;
            }
            
            body.style.backgroundAttachment = 'fixed';
            document.getElementById('bgOptions').style.display = 'none';
        }

        // Close background options when clicking outside
        document.addEventListener('click', function(event) {
            const bgOptions = document.getElementById('bgOptions');
            const bgButton = document.querySelector('.bg-change-btn');
            
            if (!bgOptions.contains(event.target) && !bgButton.contains(event.target)) {
                bgOptions.style.display = 'none';
            }
        });
    </script>
</body>
</html>