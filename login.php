<?php 
session_start(); 
$is_logged_in = isset($_SESSION['user_id']);
$username = $_SESSION['username'] ?? null;

include 'db.php';

// Admin check - redirect admin users to admin dashboard
if ($is_logged_in) {
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT gmail FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($user = $result->fetch_assoc()) {
        if ($user['gmail'] === 'admin@gmail.com') {
            header("Location: admin_dashboard.php");
            exit();
        }
    }
    $stmt->close();
}

// Handle login form submission
if ($_POST && isset($_POST['login'])) {
    $username_input = trim($_POST['username']);
    $password = $_POST['password'];
    
    if (!empty($username_input) && !empty($password)) {
        // Check both username or gmail (same as your login.php logic)
        $stmt = $conn->prepare("SELECT id, username, gmail, password FROM users WHERE username = ? OR gmail = ?");
        $stmt->bind_param("ss", $username_input, $username_input);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($user = $result->fetch_assoc()) {
            // Check if password is hashed or plain text (same as your login.php logic)
            if (password_verify($password, $user['password'])) {
                // Password is hashed - use password_verify
                $password_match = true;
            } elseif ($password === trim($user['password'])) {
                // Password is plain text - direct comparison
                $password_match = true;
            } else {
                $password_match = false;
            }
            
            if ($password_match) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                
                // Admin check using Gmail (same as your login.php logic)
                if ($user['gmail'] === 'admin@gmail.com') {
                    header("Location: admin_dashboard.php");
                } else {
                    header("Location: home.php");
                }
                exit();
            } else {
                $login_error = "Incorrect password.";
            }
        } else {
            $login_error = "Account not found.";
        }
        $stmt->close();
    } else {
        $login_error = "Please fill in all fields.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BatoSpring</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            height: 100vh;
            overflow: hidden;
            position: relative;
            background-image: url('uploads/537419186_773917964995620_2817064688916384783_n.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }

        /* Simulated aerial background */
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, 
                rgba(45, 80, 45, 0.3) 0%,
                rgba(60, 120, 60, 0.4) 25%,
                rgba(40, 140, 180, 0.3) 50%,
                rgba(45, 100, 45, 0.4) 75%,
                rgba(35, 70, 35, 0.3) 100%);
            z-index: 1;
        }

        /* Aerial pool and landscape pattern */
        body::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                radial-gradient(ellipse 200px 100px at 60% 40%, rgba(0, 150, 255, 0.6) 0%, transparent 50%),
                radial-gradient(ellipse 150px 75px at 45% 60%, rgba(0, 180, 255, 0.4) 0%, transparent 50%),
                radial-gradient(circle 300px at 20% 20%, rgba(100, 150, 50, 0.3) 0%, transparent 40%),
                radial-gradient(circle 250px at 80% 80%, rgba(80, 130, 40, 0.3) 0%, transparent 40%),
                radial-gradient(circle 200px at 70% 20%, rgba(90, 140, 45, 0.2) 0%, transparent 30%);
            z-index: 2;
        }

        .header {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 60px;
            background: linear-gradient(135deg, #008000 0%, #008000 100%);
            z-index: 10;
            display: flex;
            align-items: center;
            padding: 0 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        .logo {
            font-size: 24px;
            font-weight: 600;
            color: #ffffff;
        }

        .login-container {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 10;
        }

        .login-form {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 40px 50px;
            width: 400px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            background: #f8f9fa;
            transition: all 0.3s ease;
            color: #666;
        }

        .form-input:focus {
            outline: none;
            border-color: #4CAF50;
            background: #ffffff;
        }

        .form-input::placeholder {
            color: #999;
            font-weight: 400;
        }

        .forgot-password {
            text-align: right;
            margin: 15px 0 25px 0;
        }

        .forgot-password a {
            color: #666;
            text-decoration: underline;
            font-size: 14px;
        }

        .login-btn {
            width: 100%;
            background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
            color: white;
            border: none;
            padding: 16px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .login-btn:hover {
            background: linear-gradient(135deg, #45a049 0%, #3d8b40 100%);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(76, 175, 80, 0.3);
        }

        .create-account {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
        }

        .create-account a {
            color: #666;
            text-decoration: underline;
            font-size: 14px;
        }

        .error-message {
            background: #ffebee;
            color: #c62828;
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
            border: 1px solid #ffcdd2;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">BatoSpring</div>
    </div>

    <div class="login-container">
        <form class="login-form" method="POST">
            <?php if (isset($login_error)): ?>
                <div class="error-message"><?php echo htmlspecialchars($login_error); ?></div>
            <?php endif; ?>

            <div class="form-group">
                <input type="text" name="username" class="form-input" placeholder="Username" required 
                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
            </div>

            <div class="form-group">
                <input type="password" name="password" class="form-input" placeholder="Password" required>
            </div>

            

            <button type="submit" name="login" class="login-btn">LOGIN</button>

            <div class="create-account">
                <a href="register.php">Create Account</a>
            </div>
        </form>
    </div>
</body>
</html>