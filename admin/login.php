<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/auth.php';

start_secure_session();
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');

// if Already logged in Go to the dashboard.
if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

const MAX_ATTEMPTS = 4;     // wrong passwords allowed
const LOCK_SECONDS = 300;   // then locked for 5 minutes

$error = '';
$info  = '';
if (isset($_GET['expired'])) {
    $info = 'Your session expired. Please log in again.';
} elseif (isset($_GET['logout'])) {
    $info = 'You have been logged out.';
}
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailValue = trim((string) ($_POST['email'] ?? ''));

    //  reset the counter when lock is over
    if (isset($_SESSION['lock_until']) && $_SESSION['lock_until'] <= time()) {
        unset($_SESSION['lock_until'], $_SESSION['attempts']);
    }

    if (($_SESSION['lock_until'] ?? 0) > time()) {
        $error = 'Too many failed attempts. Please wait 5 minutes and try again.';

    } elseif (!csrf_check($_POST['csrf'] ?? null)) {
        $error = 'The form has expired. Please try again.';

    } else {
        $password = (string) ($_POST['password'] ?? '');
        $admin = false;

        if (filter_var($emailValue, FILTER_VALIDATE_EMAIL) && $password !== '' && strlen($password) <= 200) {
            $stmt = $pdo->prepare("SELECT id, nom, mot_de_passe FROM organisateurs WHERE email = ?");
            $stmt->execute([$emailValue]);
            $admin = $stmt->fetch();
        }

        // Always run password_verify
        $hash = $admin ? $admin['mot_de_passe'] : password_hash('not-a-real-password', PASSWORD_DEFAULT);

        if ($admin && password_verify($password, $hash)) {
            session_regenerate_id(true);                            // new session id after login
            unset($_SESSION['attempts'], $_SESSION['lock_until']);
            $_SESSION['admin_id']      = (int) $admin['id'];
            $_SESSION['admin_name']    = $admin['nom'];
            $_SESSION['last_activity'] = time();

            $pdo->prepare("UPDATE organisateurs SET derniere_connexion = NOW() WHERE id = ?")
                ->execute([$admin['id']]);

            header('Location: dashboard.php');
            exit;
        }

        //  same message for wrong email and pass & count the attempts
        $_SESSION['attempts'] = (int) ($_SESSION['attempts'] ?? 0) + 1;
        if ($_SESSION['attempts'] >= MAX_ATTEMPTS) {
            $_SESSION['lock_until'] = time() + LOCK_SECONDS;
            $_SESSION['attempts'] = 0;
        }
        usleep(400000); // small delay to slow down guessing
        $error = 'Incorrect email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>CyberMind Admin Login</title>
    <link rel="stylesheet" href="login.css">
</head>
<body>

<div class="login-container">

    <div class="brand-side">
        <img src="../images/logo-cybermind.png" alt="CyberMind Logo">
        <h1>CyberMind <span>2027</span></h1>
        <p>Robotics &amp; Deep Learning</p>
        <h3>Towards Intelligent<br>and Autonomous Systems.</h3>
    </div>

    <div class="form-side">
        <div class="login-form">

            <h2>Welcome <span>Back</span></h2>
            <p>Sign in to access the conference dashboard</p>

            <form id="loginForm" method="post" action="login.php" autocomplete="off">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">

                <div class="input-group">
                    <input type="email" id="email" name="email" placeholder="Email Address"
                           maxlength="150" required value="<?= h($emailValue) ?>">
                </div>

                <div class="input-group">
                    <input type="password" id="password" name="password" placeholder="Password"
                           maxlength="200" required>
                </div>

                <button type="submit">Log In →</button>

                <?php if ($error): ?>
                    <p class="login-error" role="alert"><?= h($error) ?></p>
                <?php elseif ($info): ?>
                    <p class="login-info" role="status"><?= h($info) ?></p>
                <?php endif; ?>
            </form>

            <a href="../index.php" class="back-home">← Back to Home</a>

        </div>
    </div>

</div>

</body>
</html>
