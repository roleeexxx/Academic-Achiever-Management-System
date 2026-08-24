<?php
require_once 'includes/auth.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_no = $_POST['student_no'] ?? '';
    $password = $_POST['password'] ?? '';
    if (login($student_no, $password)) {
        // Redirect based on role
        $role = $_SESSION['role'];
        if ($role === 'admin') header("Location: admin/dashboard.php");
        elseif ($role === 'faculty') header("Location: faculty/dashboard.php");
        else header("Location: student/dashboard.php");
        exit();
    } else {
        $error = "Invalid student number or password.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login - Trimex Colleges</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<style>
    body {
        background: #f4f6f8;
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
    }
    .login-card {
        background: #fff;
        padding: 40px 35px;
        border-radius: 12px;
        box-shadow: 0 6px 18px rgba(0,0,0,0.12);
        width: 100%;
        max-width: 480px;   /* slightly wider */
        text-align: center;
    }
    .login-card img {
        max-height: 70px;
        margin-bottom: 18px;
    }
    .login-card h2 {
        font-weight: 600;
        margin-bottom: 25px;
        color: #111;
    }

    /* Unified height for inputs and button */
    .form-control,
    .btn-login {
        height: 54px;       
        font-size: 1rem;
        border-radius: 8px;
    }

    /* Sign In Button */
    .btn-login {
        background: #d00000;   /* red background */
        color: #fff;           /* white text */
        border: none;
        font-weight: 600;
        font-size: 1rem;
        margin-top: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;              /* space between icon and text */
        transition: all 0.25s ease;
    }

    .btn-login i {
        color: #fff;           /* white lock icon */
    }

    .btn-login:hover {
        background: #a30000;   /* darker red on hover */
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(208,0,0,0.25);
    }

    /* Forgot password link */
    .forgot-link {
        display: block;
        margin-top: 8px;
        font-size: 0.9rem;
        color: #d00000;
        text-decoration: none;
        text-align: right;
    }
    .forgot-link:hover {
        text-decoration: underline;
    }

    /* Responsive */
    @media (max-width: 600px) {
        .login-card {
            max-width: 95%;
            padding: 25px;
        }
        .login-card img {
            max-height: 55px;
        }
    }
</style>




</head>
<body>
    <div class="login-card">
        <img src="assets/images/trimex_logo.png" alt="Trimex Colleges">
        <h2>Welcome Back</h2>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><?= $error ?></div>
        <?php endif; ?>

        <form method="post">
            <!-- Student Number -->
            <div class="mb-3 text-start">
                <label class="form-label">Trimex Email</label>
                <input type="text" name="student_no" class="form-control" placeholder="juandelacruz@trimexcolleges.edu.ph" required>
            </div>

            <!-- Password -->
            <div class="mb-2 text-start">
                <label class="form-label">Enter Password</label>
                <div class="input-group">
                    <input type="password" name="password" id="password" class="form-control" placeholder="********" required>
                    <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                        <i class="bi bi-eye-slash"></i>
                    </button>
                </div>
            </div>

            <a href="forgot_password.php" class="forgot-link">Forgot Password ?</a>

            <!-- Login Button -->
            <button type="submit" class="btn btn-login w-100">
                <i class="bi bi-lock-fill me-1"></i> Sign In
            </button>
        </form>
    </div>

    <script>
        const togglePassword = document.querySelector('#togglePassword');
        const password = document.querySelector('#password');
        togglePassword.addEventListener('click', function () {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            this.innerHTML = type === 'password' ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
        });
    </script>
</body>
</html>
