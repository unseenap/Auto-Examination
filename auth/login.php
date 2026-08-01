<?php
require_once '../config/config.php';
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        require_once '../classes/User.php';
        $user = new User();
        $result = $user->login($username, $password);

        if ($result['success']) {
            $_SESSION['user_id']  = $result['user']['id'];
            $_SESSION['username'] = $result['user']['username'];
            $_SESSION['role']     = $result['user']['role'];
            $_SESSION['name']     = $result['user']['name'];
            header('Location: ../index.php');
            exit();
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login &mdash; <?php echo APP_NAME; ?></title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --primary: #4f46e5;
            --primary-dark: #3730a3;
            --accent: #06b6d4;
            --danger: #ef4444;
            --text: #1e293b;
            --muted: #64748b;
            --border: #e2e8f0;
            --white: #ffffff;
            --radius: 14px;
        }

        body {
            min-height: 100vh;
            display: flex;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #0f172a;
            overflow: hidden;
        }

        /* ── Animated background ── */
        .bg {
            position: fixed;
            inset: 0;
            z-index: 0;
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 50%, #0f172a 100%);
            overflow: hidden;
        }

        .bg-orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.35;
            animation: float 8s ease-in-out infinite;
        }

        .bg-orb:nth-child(1) {
            width: 500px; height: 500px;
            background: radial-gradient(circle, #4f46e5, transparent);
            top: -150px; left: -100px;
            animation-delay: 0s;
        }

        .bg-orb:nth-child(2) {
            width: 400px; height: 400px;
            background: radial-gradient(circle, #06b6d4, transparent);
            bottom: -100px; right: -80px;
            animation-delay: -3s;
        }

        .bg-orb:nth-child(3) {
            width: 300px; height: 300px;
            background: radial-gradient(circle, #7c3aed, transparent);
            top: 40%; left: 60%;
            animation-delay: -5s;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0) scale(1); }
            50%       { transform: translateY(-30px) scale(1.05); }
        }

        /* Grid dots overlay */
        .bg::after {
            content: '';
            position: absolute;
            inset: 0;
            background-image: radial-gradient(rgba(255,255,255,0.06) 1px, transparent 1px);
            background-size: 40px 40px;
        }

        /* ── Split layout ── */
        .page {
            position: relative;
            z-index: 1;
            display: flex;
            width: 100%;
            min-height: 100vh;
        }

        /* Left panel — branding */
        .panel-left {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 4rem 5rem;
            color: white;
        }

        .brand-icon {
            width: 64px; height: 64px;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            border-radius: 18px;
            display: flex; align-items: center; justify-content: center;
            font-size: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 8px 32px rgba(79,70,229,0.4);
        }

        .panel-left h1 {
            font-size: clamp(2rem, 3.5vw, 3rem);
            font-weight: 800;
            line-height: 1.15;
            margin-bottom: 1.25rem;
            letter-spacing: -0.5px;
        }

        .panel-left h1 span {
            background: linear-gradient(90deg, #818cf8, #06b6d4);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .panel-left p {
            font-size: 1.05rem;
            color: rgba(255,255,255,0.65);
            max-width: 420px;
            line-height: 1.7;
            margin-bottom: 2.5rem;
        }

        .feature-list {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
        }

        .feature-list li {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: rgba(255,255,255,0.75);
            font-size: 0.95rem;
        }

        .feature-list li::before {
            content: '';
            width: 8px; height: 8px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            flex-shrink: 0;
        }

        /* Right panel — form */
        .panel-right {
            width: 480px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }

        .login-card {
            width: 100%;
            background: rgba(255,255,255,0.04);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 24px;
            padding: 2.75rem 2.5rem;
            box-shadow: 0 32px 64px rgba(0,0,0,0.4);
            animation: slideUp 0.5s cubic-bezier(0.16,1,0.3,1) both;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(24px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .card-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .card-header .avatar {
            width: 56px; height: 56px;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            border-radius: 16px;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1.25rem;
            box-shadow: 0 8px 24px rgba(79,70,229,0.35);
        }

        .card-header h2 {
            color: white;
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 0.35rem;
        }

        .card-header p {
            color: rgba(255,255,255,0.5);
            font-size: 0.9rem;
        }

        /* Error */
        .error-box {
            background: rgba(239,68,68,0.12);
            border: 1px solid rgba(239,68,68,0.35);
            border-radius: 10px;
            padding: 0.85rem 1rem;
            color: #fca5a5;
            font-size: 0.875rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        /* Form */
        .form-group {
            margin-bottom: 1.25rem;
        }

        .form-group label {
            display: block;
            color: rgba(255,255,255,0.7);
            font-size: 0.85rem;
            font-weight: 500;
            margin-bottom: 0.5rem;
            letter-spacing: 0.3px;
        }

        .input-wrap {
            position: relative;
        }

        .input-wrap .icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255,255,255,0.35);
            font-size: 1rem;
            pointer-events: none;
        }

        .input-wrap input {
            width: 100%;
            background: rgba(255,255,255,0.07);
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 10px;
            padding: 0.8rem 1rem 0.8rem 2.75rem;
            color: white;
            font-size: 0.95rem;
            outline: none;
            transition: border-color 0.2s, background 0.2s, box-shadow 0.2s;
        }

        .input-wrap input::placeholder { color: rgba(255,255,255,0.25); }

        .input-wrap input:focus {
            border-color: var(--primary);
            background: rgba(79,70,229,0.1);
            box-shadow: 0 0 0 3px rgba(79,70,229,0.2);
        }

        /* Toggle password */
        .toggle-pw {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: rgba(255,255,255,0.35);
            font-size: 0.9rem;
            padding: 2px;
            transition: color 0.2s;
        }

        .toggle-pw:hover { color: rgba(255,255,255,0.7); }

        /* Submit button */
        .btn-login {
            width: 100%;
            padding: 0.9rem;
            background: linear-gradient(135deg, var(--primary), #6366f1);
            border: none;
            border-radius: 10px;
            color: white;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s, opacity 0.2s;
            box-shadow: 0 4px 20px rgba(79,70,229,0.4);
            margin-top: 0.5rem;
            letter-spacing: 0.3px;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 28px rgba(79,70,229,0.55);
        }

        .btn-login:active { transform: translateY(0); }

        .btn-login:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        /* Hint */
        .hint {
            text-align: center;
            margin-top: 1.5rem;
            color: rgba(255,255,255,0.3);
            font-size: 0.8rem;
        }

        .hint code {
            background: rgba(255,255,255,0.08);
            padding: 2px 7px;
            border-radius: 5px;
            color: rgba(255,255,255,0.55);
            font-family: monospace;
        }

        /* Responsive */
        @media (max-width: 900px) {
            .panel-left { display: none; }
            .panel-right { width: 100%; padding: 1.5rem; }
        }

        @media (max-width: 480px) {
            .login-card { padding: 2rem 1.5rem; border-radius: 18px; }
        }
    </style>
</head>
<body>
<div class="bg">
    <div class="bg-orb"></div>
    <div class="bg-orb"></div>
    <div class="bg-orb"></div>
</div>

<div class="page">
    <!-- Left branding panel -->
    <div class="panel-left">
        <div class="brand-icon">🎓</div>
        <h1>Exam <span>Management</span><br>System</h1>
        <p>A powerful platform to manage exams, seating allocations, invigilation duties, and attendance — all in one place.</p>
        <ul class="feature-list">
            <li>Visual seat allocation with grid layout</li>
            <li>Automated invigilation scheduling</li>
            <li>Real-time attendance tracking</li>
            <li>Comprehensive reports & analytics</li>
            <li>Role-based access control</li>
        </ul>
    </div>

    <!-- Right form panel -->
    <div class="panel-right">
        <div class="login-card">
            <div class="card-header">
                <div class="avatar">🔐</div>
                <h2>Welcome back</h2>
                <p>Sign in to your account to continue</p>
            </div>

            <?php if ($error): ?>
                <div class="error-box">
                    <span>⚠</span>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="login-form">
                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-wrap">
                        <span class="icon">👤</span>
                        <input type="text" id="username" name="username"
                               placeholder="Enter your username"
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                               required autofocus autocomplete="username">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrap">
                        <span class="icon">🔑</span>
                        <input type="password" id="password" name="password"
                               placeholder="Enter your password"
                               required autocomplete="current-password">
                        <button type="button" class="toggle-pw" id="toggle-pw" title="Show/hide password">👁</button>
                    </div>
                </div>

                <button type="submit" class="btn-login" id="submit-btn">
                    Sign In
                </button>
            </form>

            <div class="hint">
                Contact your administrator for login credentials.
            </div>
        </div>
    </div>
</div>

<script>
// Toggle password visibility
document.getElementById('toggle-pw').addEventListener('click', function () {
    var pw = document.getElementById('password');
    pw.type = pw.type === 'password' ? 'text' : 'password';
    this.textContent = pw.type === 'password' ? '👁' : '🙈';
});

// Loading state on submit
document.getElementById('login-form').addEventListener('submit', function () {
    var btn = document.getElementById('submit-btn');
    btn.disabled = true;
    btn.textContent = 'Signing in…';
});
</script>
</body>
</html>
