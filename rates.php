<?php 
session_start(); 
if (!isset($_SESSION['user_id'])) {     
    header("Location: login.php");     
    exit(); 
} 
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Rates - Bato Spring</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
      font-family: 'Inter', sans-serif;
      background: url('waterfall.jpg') no-repeat center center fixed;
      background-size: cover;
      min-height: 100vh;
    }

    /* Topbar */
    .topbar {
      background: #2d7c2f;
      color: white;
      padding: 15px 30px;
      font-size: 34px;
      font-weight: 700;
      font-family: 'Playfair Display', serif;
      letter-spacing: 1px;
    }
   
    .topbar span {
      font-style: italic;
      font-weight: 400;
    }

    /* Container */
    .container {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: calc(100vh - 80px);
  padding: 20px;
  background: url('uploads/537419186_773917964995620_2817064688916384783_n.jpg') no-repeat center center;
  background-size: cover;
}


    /* Center box */
    .center-box {
      background: rgba(255, 255, 255, 0.85);
      border-radius: 25px;
      padding: 40px;
      max-width: 800px;
      width: 100%;
      text-align: center;
    }

    .center-box h1 {
      font-family: 'Playfair Display', serif;
      font-size: 36px;
      font-weight: 700;
      margin-bottom: 30px;
      text-transform: uppercase;
    }

    /* Fee section */
    .fee-row {
      display: flex;
      justify-content: space-between;
      border-top: 2px solid black;
      border-bottom: 2px solid black;
      padding: 20px 0;
      margin-bottom: 20px;
    }

    .fee-col {
      flex: 1;
      text-align: center;
      font-weight: bold;
      font-size: 22px;
    }

    .fee-price {
      display: block;
      font-size: 32px;
      font-weight: bold;
      margin-top: 8px;
    }

    .fee-description {
      font-size: 16px;
      line-height: 1.5;
    }
    .fee-description strong {
      font-weight: bold;
    }
  </style>
</head>
<body>
  <div class="topbar">
    BatoSpring<span></span>
  </div>

  <div class="container">
    <div class="center-box">
      <h1>Entrance Fee</h1>

      <div class="fee-row">
        <div class="fee-col">
          Day Tour
          <span class="fee-price">P200</span>
        </div>
        <div class="fee-col">
          Overnight
          <span class="fee-price">P300</span>
        </div>
      </div>

      <div class="fee-description">
        Individual entry per person for <strong>adults</strong> and <strong>children</strong> over three years old
      </div>
    </div>
  </div>
</body>
</html>
