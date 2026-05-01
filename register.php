<?php
/**
 * register.php — PESO-Balayan IMIS
 * Staff Registration Form
 * Direct personal information + manual password
 * Role = 'staff', is_active = 0 (pending admin approval)
 */

ini_set('display_errors', 1); // Remove this line in production
error_reporting(E_ALL);

session_start();
require_once 'config/database.php';
// require_once 'classes/Auth.php'; // Uncomment when Auth.php is ready

// if (Auth::isLoggedIn()) {
//     Auth::redirectToDashboard();
// }

$errors      = [];
$successData = null;

/* Handle form submission */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    /* Validation */
    if (strlen($name) < 3) {
        $errors[] = 'Full name must be at least 3 characters.';
    }
    if (empty($email)) {
        $errors[] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (empty($password)) {
        $errors[] = 'Password is required.';
    } elseif (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    /* Check duplicate email */
    if (empty($errors)) {
        $pdo = Database::getConnection();
        $chk = $pdo->prepare("SELECT id FROM users WHERE email = :e LIMIT 1");
        $chk->execute([':e' => $email]);
        if ($chk->fetch()) {
            $errors[] = 'An account with this email already exists.';
        }
    }

    /* Insert into database */
    if (empty($errors)) {
        $pdo = Database::getConnection();
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        $stmt = $pdo->prepare(
            "INSERT INTO users (name, email, password, role, is_active, created_at)
             VALUES (:name, :email, :password, 'staff', 0, NOW())"
        );

        $stmt->execute([
            ':name'     => $name,
            ':email'    => $email,
            ':password' => $hash
        ]);

        // Success data for redirect
        $_SESSION['reg_success'] = [
            'name'  => $name,
            'email' => $email
        ];

        header('Location: register.php?done=1');
        exit;
    }
}

/* Load success data */
if (isset($_GET['done']) && !empty($_SESSION['reg_success'])) {
    $successData = $_SESSION['reg_success'];
    unset($_SESSION['reg_success']);
}

/* Repopulate form on error */
$fName  = htmlspecialchars($_POST['name'] ?? '');
$fEmail = htmlspecialchars($_POST['email'] ?? '');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account — PESO Balayan IMIS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"/>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;600;700;800&family=Barlow:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
  
  <style>
        :root {
            --navy: #0d1b3e;
            --royal: #1a3a8f;
            --red: #c0392b;
            --green: #27ae60;
            --off: #f4f6fb;
            --white: #ffffff;
            --muted: #8594b8;
            --border: #d1d9ee;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Barlow', sans-serif;
            background: #eef1f8;
            color: var(--navy);
            min-height: 100vh;
        }
        .page { display: flex; min-height: 100vh; }

        /* Left Panel */
        .lp {
            width: 360px;
            background: linear-gradient(165deg, var(--navy) 0%, #122254 100%);
            color: white;
            padding: 3rem 2rem;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .lp-logo {
            width: 110px;
            height: 110px;
            border-radius: 50%;
            border: 5px solid rgba(255,255,255,0.2);
            margin-bottom: 1.5rem;
        }
        .lp-title { font-family: 'Barlow Condensed', sans-serif; font-size: 4.5rem; font-weight: 800; letter-spacing: 0.08em; }
        .lp-sub { font-family: 'Barlow Condensed', sans-serif; font-size: 0.95rem; font-weight: 600; letter-spacing: 0.18em; text-transform: uppercase; opacity: 0.9; margin-bottom: 2rem; }

        /* Right Panel */
        .rp {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            background: var(--off);
        }
        .card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(13,27,62,0.12);
            width: 100%;
            max-width: 460px;
            padding: 2.5rem;
        }

        .fhead { text-align: center; margin-bottom: 2rem; }
        .fhead h1 { font-family: 'Barlow Condensed', sans-serif; font-size: 2.3rem; font-weight: 800; letter-spacing: 0.06em; margin-bottom: 0.4rem; }
        .alert {
            padding: 0.9rem 1.1rem;
            border-radius: 8px;
            margin-bottom: 1.2rem;
            font-size: 0.9rem;
        }
        .a-err { background: #fdf0ef; border-left: 4px solid var(--red); color: #922b21; }

        .form-group { margin-bottom: 1.4rem; }
        label {
    font-family: 'Barlow', sans-serif;
    display: block;
    font-weight: 600;
    font-size: 0.82rem;
    ...
}
input {
    font-family: 'Barlow', sans-serif;
    width: 100%;
    padding: 0.85rem 1rem;
    ...
}
        input:focus {
            outline: none;
            border-color: var(--royal);
            box-shadow: 0 0 0 3px rgba(26,58,143,0.1);
        }

            .btn {
            font-family: 'Barlow Condensed', sans-serif;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, var(--royal), #2350c0);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.05rem;
            font-weight: 700;
            cursor: pointer;
            margin-top: 1rem;
        }
        .btn:hover { transform: translateY(-2px); }

        /* Success Screen */
        .success-card {
            text-align: center;
            padding: 2.5rem 2rem;
        }
        .success-icon {
            width: 70px;
            height: 70px;
            background: rgba(39,174,60,0.1);
            color: var(--green);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.2rem;
            margin: 0 auto 1.5rem;
        }
        .return-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--royal);
            color: white;
            padding: 0.9rem 2rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 700;
            margin-top: 1.5rem;
        }
    </style>
</head>
<body>
<div class="page">

    <!-- LEFT PANEL -->
    <div class="lp">
        <img src="assets/peso-logo.jpg" alt="PESO Balayan" class="lp-logo" onerror="this.src='https://via.placeholder.com/110?text=PESO';">
        <div class="lp-title">PESO</div>
        <div class="lp-sub">PUBLIC EMPLOYMENT SERVICE OFFICE</div>
        <div style="margin: 2rem 0; width: 60px; height: 4px; background: linear-gradient(to right, #e8b84b, #c0392b); border-radius: 2px;"></div>
        
        <div style="text-align:left; width:100%; max-width:260px;">
            <div style="margin-bottom:1.2rem; display:flex; gap:12px;">
                <span style="font-size:1.4rem;">⏳</span>
                <div>
                    <strong>Pending Activation</strong><br>
                    <small style="opacity:0.75;">New accounts require Super Admin approval.</small>
                </div>
            </div>
            <div style="margin-bottom:1.2rem; display:flex; gap:12px;">
                <span style="font-size:1.4rem;">👤</span>
                <div>
                    <strong>Staff Role Assigned</strong><br>
                    <small style="opacity:0.75;">Self-registered accounts start as Staff.</small>
                </div>
            </div>
        </div>
        
        <a href="login.php" style="margin-top:auto; color:rgba(255,255,255,0.7); text-decoration:none;">← Return to Sign-in</a>
    </div>

    <!-- RIGHT PANEL -->
    <div class="rp">
        <div class="card">

            <?php if ($successData !== null): ?>
                <!-- SUCCESS SCREEN -->
                <div class="success-card">
                    <div class="success-icon">✅</div>
                    <h2>Account Created!</h2>
                    <p style="margin:1rem 0 1.5rem; color:#555;">
                        Your staff account for <strong><?= htmlspecialchars($successData['name']) ?></strong><br>
                        has been submitted successfully.
                    </p>
                    
                    <div style="background:#f8f9fa; padding:1rem; border-radius:8px; margin:1.5rem 0; text-align:left;">
                        <small style="color:#666;">You will be able to sign in after the Super Administrator activates your account.</small>
                    </div>

                    <a href="login.php" class="return-btn">← Return to Sign-in</a>
                </div>

            <?php else: ?>
                <!-- REGISTRATION FORM -->
                <div class="fhead">
                    <h1>Create Account</h1>
                    <p>PESO Balayan Staff Registration</p>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert a-err">
                        <?php foreach ($errors as $error): ?>
                            • <?= htmlspecialchars($error) ?><br>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="register" value="1">

                    <div class="form-group">
                        <label>Full Name <span style="color:#c0392b;">*</span></label>
                        <input type="text" name="name" value="<?= $fName ?>" required autofocus>
                    </div>

                    <div class="form-group">
                        <label>Email Address <span style="color:#c0392b;">*</span></label>
                        <input type="email" name="email" value="<?= $fEmail ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Password <span style="color:#c0392b;">*</span></label>
                        <input type="password" name="password" required>
                    </div>

                    <div class="form-group">
                        <label>Confirm Password <span style="color:#c0392b;">*</span></label>
                        <input type="password" name="confirm_password" required>
                    </div>

                    <button type="submit" class="btn">Create Account</button>
                </form>

                <p style="text-align:center; margin-top:1.5rem; font-size:0.9rem; color:#666;">
                    Already have an account? <a href="login.php" style="color:var(--royal); font-weight:600;">Sign in here</a>
                </p>
            <?php endif; ?>

        </div>
    </div>
</div>
</body>
</html>