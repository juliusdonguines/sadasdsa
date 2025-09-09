<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$type = 'Aircondition';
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
");
$stmt->bind_param("s", $type);
$stmt->execute();
$result = $stmt->get_result();

function renderStars($rating) {
    $stars = '';
    for ($i = 1; $i <= 5; $i++) {
        $stars .= ($i <= round($rating)) ? '★' : '☆';
    }
    return "<span class='stars'>$stars</span>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Air Conditioned Rooms</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f8fffe 0%, #e8f5e8 100%);
            min-height: 100vh;
            padding-top: 80px;
        }

        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: linear-gradient(135deg, #2e7d32 0%, #388e3c 100%);
            box-shadow: 0 4px 20px rgba(46, 125, 50, 0.3);
            z-index: 999;
            padding: 0 20px;
        }

        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 70px;
        }

        .nav-logo {
            color: white;
            font-size: 1.5rem;
            font-weight: 700;
            text-decoration: none;
        }

        .nav-menu {
            display: flex;
            list-style: none;
            gap: 10px;
        }

        .nav-link {
            color: white;
            text-decoration: none;
            padding: 12px 20px;
            border-radius: 25px;
            font-weight: 500;
        }

        .nav-link:hover,
        .nav-link.active {
            background: rgba(255, 255, 255, 0.2);
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
            padding: 20px 0;
        }

        .header h1 {
            font-size: 2.5rem;
            color: #2e7d32;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .header p {
            color: #558b2f;
            font-size: 1.1rem;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 30px;
            padding: 0 20px;
        }

        .room-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 8px 30px rgba(46, 125, 50, 0.1);
            overflow: hidden;
            position: relative;
        }

        .room-card.unavailable {
            opacity: 0.7;
            filter: grayscale(30%);
        }

        .room-card.unavailable::before {
            content: "UNAVAILABLE";
            position: absolute;
            top: 20px;
            right: 20px;
            background: #f44336;
            color: white;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
            z-index: 10;
        }

        .ac-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: linear-gradient(45deg, #2196f3, #03a9f4);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            z-index: 5;
            display: flex;
            align-items: center;
            gap: 5px;
            box-shadow: 0 2px 10px rgba(33, 150, 243, 0.3);
        }

        .image-showcase {
            position: relative;
            background: #f5f5f5;
            border-radius: 15px 15px 0 0;
            overflow: hidden;
        }

        .image-grid {
            display: grid;
            gap: 4px;
            padding: 8px;
        }

        .single-image {
            grid-template-columns: 1fr;
        }

        .two-images {
            grid-template-columns: 1fr 1fr;
        }

        .three-images {
            grid-template-columns: 2fr 1fr;
            grid-template-rows: 1fr 1fr;
        }

        .four-images {
            grid-template-columns: 2fr 1fr 1fr;
            grid-template-rows: 1fr 1fr;
        }

        .grid-image {
            width: 100%;
            height: 180px;
            object-fit: cover;
            border-radius: 8px;
        }

        .single-image .grid-image {
            height: 220px;
        }

        .three-images .grid-image:first-child,
        .four-images .grid-image:first-child {
            grid-row: span 2;
            height: 364px;
        }

        .image-counter {
            position: absolute;
            bottom: 12px;
            right: 12px;
            background: rgba(0, 0, 0, 0.7);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .no-images {
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e8f5e9;
            color: #4caf50;
            font-size: 1.1rem;
            font-weight: 500;
            height: 220px;
        }

        .card-content {
            padding: 25px;
        }

        .room-name {
            font-size: 1.4rem;
            font-weight: 600;
            color: #2e7d32;
            margin-bottom: 12px;
            text-align: center;
        }

        .room-details {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding: 12px 20px;
            background: #f1f8e9;
            border-radius: 12px;
            border-left: 4px solid #4caf50;
        }

        .detail-item {
            text-align: center;
        }

        .detail-label {
            font-size: 0.85rem;
            color: #558b2f;
            font-weight: 500;
            text-transform: uppercase;
        }

        .detail-value {
            font-size: 1.1rem;
            font-weight: 700;
            color: #2e7d32;
            margin-top: 2px;
        }

        .price-value {
            font-size: 1.3rem;
            color: #1b5e20;
        }

        .rating-section {
            text-align: center;
            margin: 20px 0;
            padding: 15px;
            background: linear-gradient(45deg, #e8f5e9, #f1f8e9);
            border-radius: 12px;
        }

        .stars {
            color: #ffa726;
            font-size: 20px;
            margin-bottom: 5px;
        }

        .rating-text {
            font-size: 0.9rem;
            color: #558b2f;
            font-weight: 500;
        }

        .action-buttons {
            display: flex;
            gap: 12px;
            margin-top: 20px;
        }

        .btn {
            flex: 1;
            padding: 14px 20px;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1rem;
            text-decoration: none;
            text-align: center;
            cursor: pointer;
            text-transform: uppercase;
        }

        .btn-book {
            background: linear-gradient(45deg, #4caf50, #66bb6a);
            color: white;
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);
        }

        .btn-reserve {
            background: linear-gradient(45deg, #2e7d32, #388e3c);
            color: white;
            box-shadow: 0 4px 15px rgba(46, 125, 50, 0.3);
        }

        .btn.disabled {
            background: #bdbdbd;
            color: #757575;
            cursor: not-allowed;
            box-shadow: none;
            pointer-events: none;
        }

        @media (max-width: 768px) {
            .container {
                grid-template-columns: 1fr;
                padding: 0 10px;
            }
            
            .header h1 {
                font-size: 2rem;
            }
            
            .room-details {
                flex-direction: column;
                gap: 15px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="home.php" class="nav-logo">🏡 Resort Booking</a>
            
            <ul class="nav-menu">
                <li><a href="cottage.php" class="nav-link">Cottages</a></li>
                <li><a href="room.php" class="nav-link">Rooms</a></li>
                <li><a href="table.php" class="nav-link">Tables</a></li>
                <li><a href="familyroom.php" class="nav-link">Family Rooms</a></li>
                <li><a href="aircondition.php" class="nav-link active">AC Rooms</a></li>
            </ul>
        </div>
    </nav>

    <div class="header">
        <h1>Air Conditioned Rooms</h1>
        <p>Cool and comfortable rooms with premium air conditioning</p>
    </div>

    <div class="container">
        <?php while ($row = $result->fetch_assoc()): ?>
            <?php
                $images = array_filter(explode(",", $row['images']));
                $imageCount = count($images);
                $avgRating = $row['avg_rating'];
                $reviewCount = $row['review_count'];
                $available = $row['is_available'];
                $price = $row['price'];
            ?>
            <div class="room-card <?php echo !$available ? 'unavailable' : ''; ?>">
                <div class="ac-badge">
                    ❄️ Air Conditioned
                </div>
                
                <div class="image-showcase">
                    <?php if (!empty($images)): ?>
                        <?php 
                            $gridClass = '';
                            if ($imageCount == 1) $gridClass = 'single-image';
                            elseif ($imageCount == 2) $gridClass = 'two-images';
                            elseif ($imageCount == 3) $gridClass = 'three-images';
                            else $gridClass = 'four-images';
                        ?>
                        <div class="image-grid <?php echo $gridClass; ?>">
                            <?php 
                                $displayImages = array_slice($images, 0, ($imageCount >= 4 ? 5 : $imageCount));
                                foreach ($displayImages as $img): 
                            ?>
                                <img src="uploads/<?php echo htmlspecialchars(trim($img)); ?>" 
                                     alt="<?php echo htmlspecialchars($row['name']); ?>" 
                                     class="grid-image">
                            <?php endforeach; ?>
                        </div>
                        
                        <?php if ($imageCount > 1): ?>
                            <div class="image-counter">
                                <?php echo $imageCount; ?> photo<?php echo $imageCount > 1 ? 's' : ''; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="no-images">
                            <p>📷 No images available</p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="card-content">
                    <h3 class="room-name"><?php echo htmlspecialchars($row['name']); ?></h3>
                    
                    <div class="room-details">
                        <div class="detail-item">
                            <div class="detail-label">Max Pax</div>
                            <div class="detail-value"><?php echo (int)$row['pax']; ?> people</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Price</div>
                            <div class="detail-value price-value">₱<?php echo number_format($price, 2); ?></div>
                        </div>
                    </div>

                    <div class="rating-section">
                        <?php echo renderStars($avgRating); ?>
                        <div class="rating-text">
                            <?php echo number_format($avgRating, 1); ?>/5.0 • <?php echo $reviewCount; ?> review<?php echo $reviewCount !== 1 ? 's' : ''; ?>
                        </div>
                    </div>

                    <div class="action-buttons">
                        <?php if ($available): ?>
                            <a href="book.php?resource_id=<?php echo $row['id']; ?>" class="btn btn-book">Book Now</a>
                            <a href="reserve.php?resource_id=<?php echo $row['id']; ?>" class="btn btn-reserve">Reserve</a>
                        <?php else: ?>
                            <button class="btn disabled">Book Now</button>
                            <button class="btn disabled">Reserve</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</body>
</html>