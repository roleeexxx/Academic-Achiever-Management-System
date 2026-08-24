<?php
require_once "includes/db_connect.php";

$msg = "";
$token = $_GET['token'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['token'] ?? '';
    $new   = $_POST['new_password'] ?? '';

    if ($token && $new) {
        $stmt = $conn->prepare("SELECT user_id, reset_expires FROM users WHERE reset_token=?");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $stmt->bind_result($user_id, $expires);
        if ($stmt->fetch() && strtotime($expires) > time()) {
            $stmt->close();

            $newHash = password_hash($new, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("UPDATE users SET password=?, reset_token=NULL, reset_expires=NULL WHERE user_id=?");
            $stmt->bind_param("si", $newHash, $user_id);
            $stmt->execute();

            $msg = "Password updated successfully. <a href='index.php'>Login</a>";
        } else {
            $msg = "Invalid or expired token.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Reset Password</title>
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
    .reset-box {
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
    .reset-box h2 { margin-bottom: 18px; font-weight: 700; color: #111; }
    .reset-box input {
      width: 100%; padding: 12px; margin-bottom: 16px;
      border: 1px solid #ccc; border-radius: 6px;
      font-size: 1rem; outline: none;
    }
    .reset-box input:focus {
      border-color: #d00000; box-shadow: 0 0 0 3px rgba(208,0,0,0.15);
    }
    .reset-box button {
      width: 100%; padding: 12px; background: #d00000;
      border: none; border-radius: 6px; font-size: 1rem;
      font-weight: 600; color: #fff; cursor: pointer;
      transition: 0.3s;
    }
    .reset-box button:hover {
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
      display: none;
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
  <div class="reset-box">
    <h2>Reset Password</h2>
    <?php if ($msg): ?>
      <p class="message"><?= $msg ?></p>
    <?php endif; ?>
    <?php if ($token && !$msg): ?>
      <form method="post" onsubmit="showLoader()">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
        <input type="password" name="new_password" placeholder="New Password" required>
        <button type="submit">Update Password</button>
      </form>
    <?php endif; ?>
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
