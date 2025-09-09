<?php 
include 'db.php'; // Make sure this file is in the same folder as register.php

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $gmail = trim($_POST['gmail'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $age = intval($_POST['age'] ?? 0);
    $birthdate = $_POST['birthdate'] ?? '';

    // Basic validation
    if (empty($full_name) || empty($gmail) || empty($username) || empty($password) || empty($age) || empty($birthdate)) {
        $error = "Please fill in all fields.";
    } else {
        // Check if username or email already exists
        $check = $conn->prepare("SELECT id FROM users WHERE username = ? OR gmail = ?");
        $check->bind_param("ss", $username, $gmail);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = "Username or Gmail already taken.";
        } else {
            // Hash the password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert new user
            $stmt = $conn->prepare("INSERT INTO users (full_name, gmail, username, password, age, birthdate) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssis", $full_name, $gmail, $username, $hashed_password, $age, $birthdate);

            if ($stmt->execute()) {
                $success = "Registration successful. You can now <a href='login.php'>Login</a>.";
            } else {
                $error = "Registration failed. Please try again.";
            }
            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BatoSpring - Register</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            height: 100vh;
            background-image: url('uploads/537419186_773917964995620_2817064688916384783_n.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            display: flex;
            flex-direction: column;
            position: relative;
        }
        
        /* Exact green header bar from photo */
        .header {
            background: linear-gradient(to right, #008000, #008000);
            padding: 20px 40px;
            width: 100%;
            position: relative;
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }
        
        .logo {
            color: white;
            font-size: 36px;
            font-weight: bold;
            letter-spacing: 3px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        
        /* Main content area */
        .main-content {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            position: relative;
        }
        
        /* Exact form container as shown in photo */
        .form-container {
            background: rgba(255, 255, 255, 0.75);
            backdrop-filter: blur(15px);
            border-radius: 25px;
            padding: 45px 40px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.25);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .form-group {
            margin-bottom: 18px;
        }
        
        /* Exact input styling from photo */
        .form-input {
            width: 100%;
            padding: 16px 24px;
            border: none;
            border-radius: 30px;
            background: rgba(255, 255, 255, 0.95);
            font-size: 16px;
            outline: none;
            box-shadow: inset 0 3px 8px rgba(0, 0, 0, 0.15);
            color: #666;
            font-family: Arial, sans-serif;
        }
        
        .form-input::placeholder {
            color: #888;
            font-size: 16px;
            font-weight: normal;
        }
        
        /* Two input row exactly as shown in photo */
        .form-row {
            display: flex;
            gap: 12px;
        }
        
        .form-row .form-input {
            flex: 1;
        }
        
        /* Date input styling to match "mm/dd/yy" appearance */
        .form-input[type="date"] {
            color: #888;
            font-family: Arial, sans-serif;
        }
        
        .form-input[type="date"]::-webkit-calendar-picker-indicator {
            opacity: 0.6;
        }
        
        /* Exact green sign up button from photo */
        .signup-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(to right, #008000, #008000);
            color: white;
            border: none;
            border-radius: 30px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 25px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(74, 124, 58, 0.4);
            letter-spacing: 1px;
        }
        
        .signup-btn:hover {
            background: linear-gradient(to right, #3d6530, #4a7c3a);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(74, 124, 58, 0.6);
        }
        
        /* Error and success message styling */
        .error {
            color: #d32f2f;
            background: rgba(255, 235, 238, 0.9);
            padding: 12px 20px;
            border-radius: 20px;
            margin-bottom: 20px;
            text-align: center;
            border-left: 4px solid #d32f2f;
        }
        
        .success {
            color: #2e7d32;
            background: rgba(232, 245, 233, 0.9);
            padding: 12px 20px;
            border-radius: 20px;
            margin-bottom: 20px;
            text-align: center;
            border-left: 4px solid #2e7d32;
        }
        
        .success a {
            color: #2e7d32;
            font-weight: bold;
        }
        
        .login-link {
            text-align: center;
            margin-top: 25px;
            color: #4a7c3a;
            text-decoration: none;
            font-weight: bold;
            transition: color 0.3s ease;
        }
        
        .login-link:hover {
            color: #3d6530;
            text-decoration: underline;
        }
        
        /* Responsive adjustments */
        @media (max-width: 480px) {
            .form-container {
                margin: 20px;
                padding: 35px 25px;
            }
            
            .header {
                padding: 15px 20px;
            }
            
            .logo {
                font-size: 28px;
            }
        }
    </style>
</head>
<body>
    <!-- Exact green header with BATOSPRING logo -->
    <div class="header">
        <div class="logo">BATOSPRING</div>
    </div>
    
    <!-- Main content area with waterfall background -->
    <div class="main-content">
        <div class="form-container">
            <form method="POST" action="">
                <!-- PHP Error/Success Messages -->
                <?php if (isset($error)): ?>
                    <div class="error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if (isset($success)): ?>
                    <div class="success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <!-- Name field -->
                <div class="form-group">
                    <input type="text" name="full_name" class="form-input" placeholder="Name" required value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
                </div>
                
                <!-- Gmail field -->
                <div class="form-group">
                    <input type="email" name="gmail" class="form-input" placeholder="Gmail" required value="<?php echo isset($_POST['gmail']) ? htmlspecialchars($_POST['gmail']) : ''; ?>">
                </div>
                
                <!-- Username field -->
                <div class="form-group">
                    <input type="text" name="username" class="form-input" placeholder="Username" required value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                </div>
                
                <!-- Password field -->
                <div class="form-group">
                    <input type="password" name="password" class="form-input" placeholder="Password" required>
                </div>
                
                <!-- Age and Date row - exactly as shown in photo -->
                <div class="form-group">
                    <div class="form-row">
                        <input type="number" name="age" class="form-input" placeholder="Age" min="1" max="120" required value="<?php echo isset($_POST['age']) ? htmlspecialchars($_POST['age']) : ''; ?>">
                        <input type="date" name="birthdate" class="form-input" required value="<?php echo isset($_POST['birthdate']) ? htmlspecialchars($_POST['birthdate']) : ''; ?>">
                    </div>
                </div>
                
                <!-- SIGN UP button - exact styling from photo -->
                <button type="submit" class="signup-btn">SIGN UP</button>
                
                <!-- Login link -->
               
            </form>
        </div>
    </div>
</body>
</html>