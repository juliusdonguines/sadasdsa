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
  <title>BatoSpring Contact</title>
  <style>
    body {
      margin: 0;
      font-family: Arial, sans-serif;
      background: url('uploads/537419186_773917964995620_2817064688916384783_n.jpg') no-repeat center center fixed;
      background-size: cover;
    }

    /* Header */
    .header {
      background-color: #2e7d32; /* Green bar */
      color: white;
      padding: 15px;
      font-size: 28px;
      font-weight: bold;
      letter-spacing: 1px;
    }

    .header span {
      font-size: 36px;
    }

    /* Transparent glass effect box */
    .contact-box {
  background: rgba(255, 255, 255, 0.3); /* transparent white (30%) */
  backdrop-filter: blur(15px); /* blur behind content */
  -webkit-backdrop-filter: blur(15px); /* Safari support */
  border-radius: 25px;
  padding: 40px;
  max-width: 800px;
  width: 90%;
  margin: 60px auto;
  text-align: center;
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2); /* soft shadow for depth */
}


    .contact-box h2 {
      font-size: 28px;
      margin-bottom: 25px;
    }

    .contact-item {
      margin: 20px 0;
      font-size: 20px;
    }

    .label {
      display: block;
      font-size: 14px;
      margin-top: 5px;
    }
  </style>
</head>
<body>

  <!-- Header -->
  <div class="header">
    Bato<span>S</span>pring
  </div>

  <!-- Contact Box -->
  <div class="contact-box">
    <h2>Contact us!</h2>

    <div class="contact-item">
      <span style="font-size: 26px;">📞</span>
      <strong>+63 926-582-2822</strong>
      <div class="label">Mobile</div>
    </div>

    <div class="contact-item">
      <span style="font-size: 26px;">✉️</span>
      <strong>batospringsresort@gmail.com</strong>
      <div class="label">Email</div>
    </div>
  </div>

</body>
</html>
