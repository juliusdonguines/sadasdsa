<?php 
session_start(); 
if (!isset($_SESSION['user_id'])) {     
    header("Location: login.php");     
    exit(); 
}  
$username = $_SESSION['username'] ?? 'Guest'; 

include 'db.php';

// Function to render stars
function renderStars($rating) {
    $stars = '';
    for ($i = 1; $i <= 5; $i++) {
        $stars .= ($i <= round($rating)) ? '★' : '☆';
    }
    return "<span class='rating-stars'>$stars</span>";
}

// Function to get resources by type
function getResourcesByType($conn, $type) {
    $stmt = $conn->prepare("
        SELECT 
            r.id, r.name, r.pax, r.images, r.is_available, r.price,
            COALESCE(AVG(rv.rating), 0) AS avg_rating,
            COUNT(rv.id) AS review_count
        FROM resources r
        LEFT JOIN bookings b ON b.resource_id = r.id
        LEFT JOIN reviews rv ON rv.booking_id = b.id
        WHERE r.type = ?
        GROUP BY r.id
        ORDER BY r.name
    ");
    $stmt->bind_param("s", $type);
    $stmt->execute();
    return $stmt->get_result();
}

// Function to render resource cards
function renderResourceCards($result, $type) {
    $output = '';
    $cardCount = 0;
    
    while ($row = $result->fetch_assoc()) {
        $cardCount++;
        $images = array_filter(explode(",", $row['images']));
        $resourceId = $row['id'];
        $avgRating = $row['avg_rating'];
        $reviewCount = $row['review_count'];
        $available = $row['is_available'];
        $price = $row['price'];
        
        $statusClass = $available ? 'available' : 'unavailable';
        
        $output .= '<div class="facility-card ' . $statusClass . '" data-card="' . $resourceId . '">';
        
        // Photo Gallery Section
        $output .= '<div class="card-image-gallery">';
        
        if (!empty($images)) {
            $output .= '<div class="gallery-container">';
            $output .= '<div class="gallery-main-image">';
            
            foreach ($images as $index => $image) {
                $imagePath = 'uploads/' . htmlspecialchars(trim($image));
                $activeClass = $index === 0 ? ' active' : '';
                $output .= '<img src="' . $imagePath . '" alt="' . htmlspecialchars($row['name']) . '" class="main-image' . $activeClass . '" data-index="' . $index . '" onclick="openPhotoModal(this.src)">';
            }
            
            if (!$available) {
                $output .= '<div class="unavailable-overlay">Currently Unavailable</div>';
            }
            
            // Navigation arrows (only show if more than 1 image)
            if (count($images) > 1) {
                $output .= '<button class="gallery-nav prev-btn" data-direction="prev">‹</button>';
                $output .= '<button class="gallery-nav next-btn" data-direction="next">›</button>';
            }
            
            $output .= '</div>';
            
            // Thumbnail strip (only show if more than 1 image)
            if (count($images) > 1) {
                $output .= '<div class="gallery-thumbnails">';
                foreach ($images as $index => $image) {
                    $imagePath = 'uploads/' . htmlspecialchars(trim($image));
                    $activeClass = $index === 0 ? ' active' : '';
                    $output .= '<img src="' . $imagePath . '" alt="Thumbnail" class="thumbnail' . $activeClass . '" data-index="' . $index . '">';
                }
                $output .= '</div>';
            }
            
            $output .= '</div>';
        } else {
            // Placeholder image
            $output .= '<div class="gallery-container">';
            $output .= '<div class="gallery-main-image">';
            $output .= '<img src="assets/placeholder.jpg" alt="' . htmlspecialchars($row['name']) . '" class="main-image active">';
            if (!$available) {
                $output .= '<div class="unavailable-overlay">Currently Unavailable</div>';
            }
            $output .= '</div>';
            $output .= '</div>';
        }
        
        // Photo count badge
        $output .= '<div class="photo-count-badge">' . count($images) . ' photos</div>';
        
        $output .= '</div>';
        
        // Card Content
        $output .= '<div class="card-content">';
        $output .= '<h3>' . htmlspecialchars($row['name']) . '</h3>';
        
        $output .= '<div class="facility-details">';
        $output .= '<span class="capacity">Up to ' . (int)$row['pax'] . ' guests</span>';
        $output .= '<span class="price">₱' . number_format($price, 0) . '</span>';
        $output .= '</div>';
        
        if ($reviewCount > 0) {
            $output .= '<div class="rating-section">';
            $output .= renderStars($avgRating);
            $output .= '<span class="rating-text">' . number_format($avgRating, 1) . ' (' . $reviewCount . ' reviews)</span>';
            $output .= '</div>';
        }
        
        $output .= '<div class="card-actions">';
        if ($available) {
            $output .= '<a href="reserve.php?resource_id=' . $row['id'] . '" class="btn-reserve">Reserve Now</a>';
            $output .= '<a href="book.php?resource_id=' . $row['id'] . '" class="btn-book">Book Instantly</a>';
        } else {
            $output .= '<button class="btn-unavailable" disabled>Unavailable</button>';
        }
        $output .= '</div>';
        
        $output .= '</div>';
        $output .= '</div>';
    }
    
    return $output;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bato Spring Resort - Your Gateway to Relaxation</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #f8fffe;
            color: #1e293b;
            line-height: 1.6;
        }

        /* Header - Keep original navigation */
        .header {
            background: #2d7c2f;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
        }

        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 80px;
        }

        .logo {
            font-size: 28px;
            font-weight: 700;
            color: #ffffff;
            text-decoration: none;
            letter-spacing: -0.5px;
        }

        .nav-menu {
            display: flex;
            gap: 35px;
            align-items: center;
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            padding: 8px 16px;
            border-radius: 6px;
            position: relative;
        }

        .nav-link:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.1);
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 50%;
            width: 0;
            height: 2px;
            background: #10b981;
            transition: all 0.3s ease;
            transform: translateX(-50%);
        }

        .nav-link:hover::after {
            width: 100%;
        }

        .resources-dropdown {
            position: relative;
        }

        .dropdown-toggle {
            cursor: pointer;
            color: rgba(255, 255, 255, 0.9);
            font-weight: 500;
            background: none;
            border: none;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 6px;
            transition: all 0.3s ease;
            position: relative;
        }

        .dropdown-toggle:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.1);
        }

        .dropdown-toggle::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 50%;
            width: 0;
            height: 2px;
            background: #10b981;
            transition: all 0.3s ease;
            transform: translateX(-50%);
        }

        .dropdown-toggle:hover::after {
            width: 100%;
        }

        .dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            min-width: 220px;
            border-radius: 12px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.1);
            padding: 12px 0;
            margin-top: 12px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-15px);
            transition: all 0.3s ease;
        }

        .resources-dropdown.active .dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .dropdown-menu a {
            display: block;
            padding: 14px 24px;
            color: #374151;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.2s ease;
            border-left: 3px solid transparent;
        }

        .dropdown-menu a:hover {
            background: linear-gradient(90deg, rgba(16, 185, 129, 0.05) 0%, transparent 100%);
            color: #065f46;
            border-left-color: #10b981;
        }

        /* Hero Section - Exact match to photo */
        .hero-section {
            height: 100vh;
            background-image: url('uploads/537419186_773917964995620_2817064688916384783_n.jpg');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            position: relative;
            margin-top: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.4);
            z-index: 1;
        }

        .hero-content {
            position: relative;
            z-index: 2;
            text-align: center;
            color: white;
        }

        .hero-title {
            font-size: 4.5rem;
            font-weight: 400;
            letter-spacing: 2px;
            background: rgba(0, 0, 0, 0.6);
            padding: 40px 80px;
            border-radius: 20px;
            backdrop-filter: blur(10px);
            text-transform: uppercase;
            font-style: italic;
        }

        /* Enhanced Responsive Design */
        @media (max-width: 768px) {
            .nav-container {
                flex-direction: column;
                height: auto;
                padding: 25px 20px;
                gap: 25px;
                color: #2e7d32;
            }

            .nav-menu {
                flex-wrap: wrap;
                gap: 20px;
                justify-content: center;
            }

            .hero-section {
                margin-top: 120px;
                background-attachment: scroll;
            }

            .hero-title {
                font-size: 2.5rem;
                padding: 25px 40px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="nav-container">
            <a href="#" class="logo">Bato Spring Resort</a>
            <nav class="nav-menu">
                <a href="logout.php" class="nav-link">Fees</a>
                <a href="see_bookings.php" class="nav-link">Bookings</a>
                <a href="my_reservations.php" class="nav-link">My Reservations</a>
                <a href="rates.php" class="nav-link">Rates</a>
                <a href="contact.php" class="nav-link">Contact</a>
                <a href="aboutus.php" class="nav-link">About Us</a>
                <div class="resources-dropdown">
                    <button class="dropdown-toggle">
                        Facilities
                        <span class="dropdown-arrow">▼</span>
                    </button>
                    <div class="dropdown-menu">
                        <a href="cottage.php">Cottages</a>
                        <a href="room.php">Rooms</a>
                        <a href="table.php">Tables</a>
                        <a href="familyroom.php">Family Rooms</a>
                        <a href="aircondition.php">AC Rooms</a>
                    </div>
                </div>
            </nav>
        </div>
    </header>

    <!-- Hero Section - Exact match to photo -->
    <section class="hero-section">
        <div class="hero-content">
            <h1 class="hero-title">Enjoy and Explore!</h1>
        </div>
    </section>

    <script>
        // Dropdown functionality
        document.addEventListener('DOMContentLoaded', function() {
            const dropdown = document.querySelector('.resources-dropdown');
            const toggle = document.querySelector('.dropdown-toggle');
            
            toggle.addEventListener('click', function(e) {
                e.stopPropagation();
                dropdown.classList.toggle('active');
            });
            
            document.addEventListener('click', function() {
                dropdown.classList.remove('active');
            });
            
            dropdown.addEventListener('click', function(e) {
                e.stopPropagation();
            });
        });
    </script>
</body>
</html>