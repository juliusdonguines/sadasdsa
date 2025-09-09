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
  <title>About Us - Bato Spring</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
      font-family: 'Inter', sans-serif;
      background: url('uploads/537419186_773917964995620_2817064688916384783_n.jpg') no-repeat center center fixed;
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
    }

    /* Center box */
    .center-box {
      background: rgba(255, 255, 255, 0.75); /* semi-transparent white */
      backdrop-filter: blur(12px); /* glass effect */
      -webkit-backdrop-filter: blur(12px);
      border-radius: 25px;
      padding: 40px;
      max-width: 900px;
      width: 100%;
      text-align: center;
      box-shadow: 0 8px 32px rgba(0,0,0,0.25);
    }

    .center-box h1 {
      font-family: 'Playfair Display', serif;
      font-size: 36px;
      font-weight: 700;
      margin-bottom: 25px;
      text-transform: uppercase;
    }

    .about-text {
      font-size: 18px;
      line-height: 1.6;
      color: #000;
      text-align: justify;
    }

    .about-text p {
      margin-bottom: 18px;
    }
  </style>
</head>
<body>
  <div class="topbar">
    BatoSpring<span></span>
  </div>

  <div class="container">
    <div class="center-box">
      <h1>About Us</h1>
      <div class="about-text">
        <p>
          Bato Spring is a nature-themed resort in San Pablo City, Laguna, offering a cool escape with its refreshing spring water and surrounding greenery. 
          It features a variety of amenities, including cottages, pools, and waterfalls, making it a popular destination for day trips and overnight stays.
        </p>
        <p>
          The resort is known for its clean facilities, including the bathrooms, and the opportunity to swim in naturally flowing, cold water.
        </p>
        <p>
          Let’s Chill at Bato Spring!
        </p>
      </div>
    </div>
  </div>
</body>
</html>
