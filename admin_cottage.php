<?php 
session_start(); 
include 'db.php';  
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }  
$type = 'Cottage';
$stmt = $conn->prepare("SELECT id, name, pax, images, price FROM resources WHERE type = ?"); 
$stmt->bind_param("s", $type); 
$stmt->execute(); 
$result = $stmt->get_result(); 
?>  
<!DOCTYPE html> 
<html lang="en"> 
<head>     
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cottages - Bato Spring</title>     
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, sans-serif; background: linear-gradient(135deg, #2d5016, #4a7c59); min-height: 100vh; }
        
        .header { background: #2d5016; padding: 1rem 2rem; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .header-left { display: flex; align-items: center; gap: 2rem; }
        .hamburger { background: none; border: none; color: white; font-size: 1.2rem; cursor: pointer; }
        .header-title { color: white; font-size: 1.3rem; font-weight: 600; }
        .search-container { position: relative; width: 400px; }
        .search-input { width: 100%; padding: 8px 40px 8px 15px; border: none; border-radius: 20px; }
        .search-icon { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: #666; }
        .header-right { display: flex; align-items: center; gap: 1rem; }
        .icon-btn { background: none; border: none; color: white; font-size: 1.1rem; padding: 8px; cursor: pointer; }
        .avatar { width: 35px; height: 35px; background: #ff6b6b; border-radius: 50%; }
        
        .container { display: flex; }
        .sidebar { width: 250px; background: rgba(255,255,255,0.95); height: calc(100vh - 70px); padding: 2rem 0; }
        .logo { display: flex; align-items: center; gap: 1rem; padding: 0 1.5rem; margin-bottom: 2rem; }
        .logo-icon { width: 45px; height: 45px; background: linear-gradient(45deg, #2d5016, #4a7c59); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; }
        .logo-text { font-size: 1.4rem; font-weight: 700; color: #2d5016; }
        .nav-item { display: block; width: 90%; margin: 0 auto 8px; padding: 12px 20px; background: none; border: none; text-align: left; border-radius: 25px; color: #666; font-size: 15px; cursor: pointer; text-decoration: none; transition: all 0.3s ease; }
        .nav-item:hover { background: #f0f0f0; }
        .nav-item.active { background: #6b7280; color: white; }
        
        .content { flex: 1; padding: 2rem; }
        .page-title { color: white; font-size: 2rem; font-weight: 700; margin-bottom: 2rem; }
        .rooms-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; }
        
        .room-card { background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .room-image { width: 100%; height: 160px; object-fit: cover; }
        .placeholder { width: 100%; height: 160px; background: #f0f0f0; display: flex; align-items: center; justify-content: center; color: #ccc; font-size: 2rem; }
        .status { position: absolute; top: 10px; right: 10px; padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: 600; text-transform: uppercase; }
        .status.available { background: #10b981; color: white; }
        .status.occupied { background: #ef4444; color: white; }
        .status.reserved { background: #f59e0b; color: white; }
        .room-info { position: relative; }
        .room-name { padding: 15px 15px 5px; font-size: 16px; font-weight: 600; }
        .room-details { padding: 0 15px 15px; font-size: 14px; color: #666; }
        .detail { margin-bottom: 3px; }
        .edit-btn { width: calc(100% - 30px); margin: 0 15px 15px; padding: 8px; background: #4f46e5; color: white; border: none; border-radius: 6px; cursor: pointer; }
        
        .edit-form { display: none; padding: 15px; background: #f8f9fa; }
        .edit-form.active { display: block; }
        .form-group { margin-bottom: 15px; }
        .form-label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 14px; }
        .form-input { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .form-actions { display: flex; gap: 8px; }
        .btn { flex: 1; padding: 8px; border: none; border-radius: 4px; cursor: pointer; }
        .btn-save { background: #10b981; color: white; }
        .btn-cancel { background: #6b7280; color: white; }
        .current-images { display: flex; gap: 8px; margin-top: 8px; }
        .img-preview { width: 50px; height: 50px; position: relative; }
        .img-preview img { width: 100%; height: 100%; object-fit: cover; border-radius: 4px; }
        .remove-img { position: absolute; top: -5px; right: -5px; width: 18px; height: 18px; background: #ef4444; color: white; border: none; border-radius: 50%; font-size: 10px; cursor: pointer; }
    </style>
</head> 
<body>  
    <div class="header">
        <div class="header-left">
            <button class="hamburger"><i class="fas fa-bars"></i></button>
            <div class="header-title">Dashboard</div>
        </div>
        <div class="search-container">
            <input type="text" class="search-input" placeholder="Search">
            <i class="fas fa-search search-icon"></i>
        </div>
        <div class="header-right">
            <button class="icon-btn"><i class="far fa-envelope"></i></button>
            <button class="icon-btn"><i class="far fa-bell"></i></button>
            <div class="avatar"></div>
        </div>
    </div>

    <div class="container">
        <div class="sidebar">
            <div class="logo">
                <div class="logo-icon"><i class="fas fa-leaf"></i></div>
                <div class="logo-text">Bato Spring</div>
            </div>
            <div>
                <a href="admin_dashboard.php" class="nav-item">Resources</a>
                <a href="admin_rooms.php" class="nav-item">Rooms</a>
                <a href="admin_cottage.php" class="nav-item active">Cottages</a>
                <a href="admin_table.php" class="nav-item">Tables</a>
                <a href="calendar.php" class="nav-item">Calendar</a>
                <a href="admin_guest.php" class="nav-item">Guest</a>
                <a href="review.php" class="nav-item">Review</a>
            </div>
        </div>

        <div class="content">
            <h1 class="page-title">Cottages</h1>
            <div class="rooms-grid">
                <?php if ($result->num_rows > 0): 
                    $statusOptions = ['Available', 'Occupied', 'Reserved'];
                    $statusIndex = 0;
                    while ($row = $result->fetch_assoc()): 
                        $images = array_filter(explode(',', $row['images']));
                        $firstImage = !empty($images) ? trim($images[0]) : '';
                        $currentStatus = $statusOptions[$statusIndex++ % 3];
                ?>
                    <div class="room-card">
                        <div class="room-info">
                            <?php if (!empty($firstImage)): ?>
                                <img src="uploads/<?php echo htmlspecialchars($firstImage); ?>" class="room-image">
                            <?php else: ?>
                                <div class="placeholder"><i class="fas fa-image"></i></div>
                            <?php endif; ?>
                            <div class="status <?php echo strtolower($currentStatus); ?>"><?php echo $currentStatus; ?></div>
                        </div>
                        
                        <div class="room-view" id="view-<?php echo $row['id']; ?>">
                            <div class="room-name" id="name-<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['name']); ?></div>
                            <div class="room-details">
                                <?php if (isset($row['price'])): ?>
                                <div class="detail" id="price-<?php echo $row['id']; ?>">₱<?php echo number_format((float)$row['price'], 2); ?></div>
                                <?php endif; ?>
                                <div class="detail" id="pax-<?php echo $row['id']; ?>"><?php echo (int)$row['pax']; ?> Pax</div>
                                <div class="detail"><?php echo count($images); ?> Images</div>
                            </div>
                            <button class="edit-btn" onclick="toggleEdit(<?php echo $row['id']; ?>)">Edit</button>
                        </div>

                        <div class="edit-form" id="edit-<?php echo $row['id']; ?>">
                            <form onsubmit="saveRoom(event, <?php echo $row['id']; ?>)">
                                <div class="form-group">
                                    <label class="form-label">Name</label>
                                    <input type="text" class="form-input" id="name-input-<?php echo $row['id']; ?>" value="<?php echo htmlspecialchars($row['name']); ?>">
                                </div>
                                <?php if (isset($row['price'])): ?>
                                <div class="form-group">
                                    <label class="form-label">Price</label>
                                    <input type="number" class="form-input" id="price-input-<?php echo $row['id']; ?>" value="<?php echo (float)$row['price']; ?>">
                                </div>
                                <?php endif; ?>
                                <div class="form-group">
                                    <label class="form-label">Pax</label>
                                    <input type="number" class="form-input" id="pax-input-<?php echo $row['id']; ?>" value="<?php echo (int)$row['pax']; ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Images</label>
                                    <input type="file" multiple accept="image/*" onchange="handleFiles(<?php echo $row['id']; ?>, this)">
                                    <div class="current-images" id="images-<?php echo $row['id']; ?>">
                                        <?php foreach($images as $img): if(trim($img)): ?>
                                            <div class="img-preview">
                                                <img src="uploads/<?php echo htmlspecialchars(trim($img)); ?>">
                                                <button type="button" class="remove-img" onclick="removeImg(this)">×</button>
                                            </div>
                                        <?php endif; endforeach; ?>
                                    </div>
                                </div>
                                <div class="form-actions">
                                    <button type="submit" class="btn btn-save">Save</button>
                                    <button type="button" class="btn btn-cancel" onclick="cancelEdit(<?php echo $row['id']; ?>)">Cancel</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function toggleEdit(id) {
            document.getElementById(`view-${id}`).style.display = 'none';
            document.getElementById(`edit-${id}`).classList.add('active');
        }
        function cancelEdit(id) {
            document.getElementById(`view-${id}`).style.display = 'block';
            document.getElementById(`edit-${id}`).classList.remove('active');
        }
        async function saveRoom(e, id) {
            e.preventDefault();
            await new Promise(r => setTimeout(r, 500));
            const name = document.getElementById(`name-input-${id}`).value;
            const pax = document.getElementById(`pax-input-${id}`).value;
            document.getElementById(`name-${id}`).textContent = name;
            document.getElementById(`pax-${id}`).textContent = `${pax} Pax`;
            
            // Only update price if the field exists
            const priceInput = document.getElementById(`price-input-${id}`);
            const priceDisplay = document.getElementById(`price-${id}`);
            if (priceInput && priceDisplay) {
                const price = priceInput.value;
                priceDisplay.textContent = `₱${parseFloat(price).toFixed(2)}`;
            }
            
            cancelEdit(id);
            alert('Updated successfully!');
        }
        function handleFiles(id, input) {
            const container = document.getElementById(`images-${id}`);
            Array.from(input.files).forEach(file => {
                const reader = new FileReader();
                reader.onload = e => {
                    const div = document.createElement('div');
                    div.className = 'img-preview';
                    div.innerHTML = `<img src="${e.target.result}"><button type="button" class="remove-img" onclick="removeImg(this)">×</button>`;
                    container.appendChild(div);
                };
                reader.readAsDataURL(file);
            });
        }
        function removeImg(btn) { btn.closest('.img-preview').remove(); }
    </script>
</body> 
</html>