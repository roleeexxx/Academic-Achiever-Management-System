<?php
require_once "includes/db_connect.php";
require_once "includes/mailer.php";

$msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if ($email === '') {
        $msg = "Please enter your email.";
    } else {
        $stmt = $conn->prepare("SELECT user_id, name FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->bind_result($user_id, $name);
        if ($stmt->fetch()) {
            $stmt->close();

            $token = bin2hex(random_bytes(32));
            $expires = date("Y-m-d H:i:s", strtotime("+1 hour"));

            $stmt = $conn->prepare("UPDATE users SET reset_token=?, reset_expires=? WHERE user_id=?");
            $stmt->bind_param("ssi", $token, $expires, $user_id);
            $stmt->execute();

            $resetLink = "http://localhost/capstone2/reset_password.php?token=" . urlencode($token);

            $subject = "Password Reset Request";
            $body = "
                Hello <b>" . htmlspecialchars($name) . "</b>,<br><br>
                We received a request to reset your password.<br>
                Click the link below (valid for 1 hour):<br><br>
                <a href='$resetLink'>$resetLink</a><br><br>
                If you didn’t request this, you can ignore this email.
            ";

            send_email($email, $subject, $body, $name);

            $msg = "If your email exists, you will receive a reset link.";
        } else {
            $msg = "If your email exists, you will receive a reset link.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Forgot Password</title>
  <style>
    body {
      font-family: 'Segoe UI', Arial, sans-serif;
      background: #f4f6f8;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      margin: 0;
    }
    .forgot-box {
      background: #fff;
      padding: 40px 30px;
      border-radius: 12px;
      box-shadow: 0 6px 18px rgba(0,0,0,0.12);
      width: 100%;
      max-width: 420px;
      text-align: center;
      border-top: 5px solid #d00000;
      position: relative;
      z-index: 1;
    }
    .forgot-box h2 { margin-bottom: 18px; font-weight: 700; color: #111; }
    .forgot-box input {
      width: 100%; padding: 12px; margin-bottom: 16px;
      border: 1px solid #ccc; border-radius: 6px;
      font-size: 1rem; outline: none;
    }
    .forgot-box input:focus {
      border-color: #d00000; box-shadow: 0 0 0 3px rgba(208,0,0,0.15);
    }
    .forgot-box button {
      width: 100%; padding: 12px; background: #d00000;
      border: none; border-radius: 6px; font-size: 1rem;
      font-weight: 600; color: #fff; cursor: pointer;
      transition: 0.3s;
    }
    .forgot-box button:hover {
      background: #a30000; transform: translateY(-2px);
      box-shadow: 0 6px 14px rgba(208,0,0,0.3);
    }
    .message { margin-top: 12px; color: #c62828; font-size: 0.95rem; }

    /* === LOADER OVERLAY === */
    #loadingOverlay {
      position: fixed;
      top: 0; left: 0;
      width: 100%; height: 100%;
      background: rgba(0,0,0,0.5);
      display: none; /* hidden by default */
      align-items: center;
      justify-content: center;
      flex-direction: column;
      z-index: 9999;
      color: #fff;
    }
    .loader {
      border: 6px solid #f3f3f3;
      border-top: 6px solid #d00000;
      border-radius: 50%;
      width: 50px; height: 50px;
      animation: spin 1s linear infinite;
      margin-bottom: 15px;
    }
    @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
  </style>
</head>
<body>
  <div class="forgot-box">
    <h2>Forgot Password</h2>
    <?php if ($msg): ?>
      <p class="message"><?= htmlspecialchars($msg) ?></p>
    <?php endif; ?>
    <form method="post" onsubmit="showLoader()">
      <input type="email" name="email" placeholder="Enter your email" required>
      <button type="submit">Send Reset Link</button>
    </form>
  </div>

  <!-- 🔹 Loading Overlay -->
  <div id="loadingOverlay">
    <div class="loader"></div>
    <p>Processing, please wait...</p>
  </div>

  <script>
    function showLoader() {
      document.getElementById("loadingOverlay").style.display = "flex";
    }
  </script>
</body>
</html>

