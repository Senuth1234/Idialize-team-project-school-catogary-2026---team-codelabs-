<?php
include 'db.php';
$msg = "";

$currencies = [
    'USD' => ['symbol' => '$', 'rate' => 1.0],
    'EUR' => ['symbol' => '€', 'rate' => 0.92],
    'GBP' => ['symbol' => '£', 'rate' => 0.79],
    'LKR' => ['symbol' => 'Rs ', 'rate' => 305.0]
];
$currentCurrency = $_GET['currency'] ?? $_COOKIE['preferred_currency'] ?? 'USD';
if (!array_key_exists($currentCurrency, $currencies)) {
    $currentCurrency = 'USD';
}
setcookie('preferred_currency', $currentCurrency, time() + (86400 * 30), "/");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $msg = "<div class='alert alert-error'>Please fill in all fields.</div>";
    } else {
        $check_stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ?");
        mysqli_stmt_bind_param($check_stmt, "s", $username);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);

        if (mysqli_stmt_num_rows($check_stmt) > 0) {
            $msg = "<div class='alert alert-error'>Username already taken. Choose another.</div>";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $insert_stmt = mysqli_prepare($conn, "INSERT INTO users (username, password) VALUES (?, ?)");
            mysqli_stmt_bind_param($insert_stmt, "ss", $username, $hashed_password);
            
            if (mysqli_stmt_execute($insert_stmt)) {
                $msg = "<div class='alert alert-success'>Account created successfully! <a href='login.php?currency=" . $currentCurrency . "' style='color:inherit; text-decoration:underline;'>Login here</a></div>";
            } else {
                $msg = "<div class='alert alert-error'>Error creating account.</div>";
            }
            mysqli_stmt_close($insert_stmt);
        }
        mysqli_stmt_close($check_stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - Money Manager</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-color: #fde68b;
            --text-color: #030200;
            --accent-gold: #FFD700;
            --accent-green: #00d400;
            --card-bg: #ffffff;
            --input-bg: #ffffff;
            --border-color: #ccc;
        }

        [data-theme="dark"] {
            --bg-color: #121212;
            --text-color: #ffffff;
            --accent-gold: #fde047;
            --accent-green: #00e639;
            --card-bg: #1e1e1e;
            --input-bg: #2a2a2a;
            --border-color: #333333;
        }

        body {
            background-color: var(--bg-color);
            color: var(--text-color);
            font-family: system-ui, -apple-system, sans-serif;
            padding: 20px;
            margin: 0;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .header-controls {
            max-width: 420px;
            margin: 0 auto 10px auto;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .theme-toggle-btn, .currency-select {
            background-color: var(--card-bg);
            color: var(--text-color);
            border: 1px solid var(--accent-gold);
            padding: 6px 12px;
            font-weight: bold;
            font-size: 13px;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            outline: none;
        }

        .box {
            background: var(--card-bg);
            color: var(--text-color);
            max-width: 420px;
            margin: 0 auto;
            padding: 25px 30px;
            border-radius: 12px;
            border: 2px solid var(--accent-gold);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 6px;
            font-weight: bold;
            font-size: 14px;
        }

        .input-icon-wrapper {
            position: relative;
        }

        .input-icon-wrapper i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #888;
        }

        .input-icon-wrapper input {
            width: 100%;
            padding: 10px 10px 10px 38px;
            box-sizing: border-box;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-size: 15px;
            background-color: var(--input-bg);
            color: var(--text-color);
        }

        input[type="text"]:focus, input[type="password"]:focus {
            outline: none;
            border-color: var(--accent-gold);
            box-shadow: 0 0 0 2px rgba(255, 215, 0, 0.4);
        }

        .btn {
            background: var(--accent-green);
            color: #000;
            border: 0;
            padding: 12px;
            font-weight: bold;
            border-radius: 6px;
            cursor: pointer;
            width: 100%;
            margin-top: 10px;
            font-size: 16px;
            transition: opacity 0.2s;
        }

        .btn:hover {
            opacity: 0.9;
        }

        h2 {
            margin-top: 0;
            margin-bottom: 20px;
            font-size: 22px;
        }

        p {
            font-size: 14px;
            margin-bottom: 0;
            text-align: center;
            margin-top: 15px;
        }

        a.link {
            color: var(--text-color);
            font-weight: bold;
            text-decoration: none;
        }

        a.link:hover {
            text-decoration: underline;
        }

        .alert {
            padding: 10px 12px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-size: 14px;
        }
        .alert-success {
            background-color: #e6ffed;
            color: #007a1b;
            border: 1px solid #b7ebc6;
            font-weight: bold;
        }
        .alert-error {
            background-color: #ffe6e6;
            color: #cc0000;
            border: 1px solid #ffb3b3;
            font-weight: bold;
        }
    </style>
</head>
<body>

<div class="header-controls">
    <select class="currency-select" id="currencySelector" onchange="changeCurrency(this.value)">
        <?php foreach ($currencies as $code => $data): ?>
            <option value="<?php echo $code; ?>" <?php echo ($currentCurrency === $code) ? 'selected' : ''; ?>><?php echo $code . ' (' . $data['symbol'] . ')'; ?></option>
        <?php endforeach; ?>
    </select>
    <button id="themeToggle" class="theme-toggle-btn" onclick="toggleTheme()"><i id="themeIcon" class="fa-solid fa-moon"></i> <span id="themeText">Dark</span></button>
</div>

<div class="box">
    <h2><i class="fa-solid fa-user-plus" style="color: var(--accent-gold);"></i> Create Account</h2>
    <?php echo $msg; ?>
    <form method="POST" action="signup.php?currency=<?php echo $currentCurrency; ?>">
        <div class="form-group">
            <label for="username">Username:</label>
            <div class="input-icon-wrapper">
                <i class="fa-solid fa-user"></i>
                <input type="text" id="username" name="username" required placeholder="Choose a username">
            </div>
        </div>
        <div class="form-group">
            <label for="password">Password:</label>
            <div class="input-icon-wrapper">
                <i class="fa-solid fa-lock"></i>
                <input type="password" id="password" name="password" required placeholder="Choose a password">
            </div>
        </div>
        <button type="submit" class="btn">Sign Up</button>
    </form>
    <p>Already have an account? <a href="login.php?currency=<?php echo $currentCurrency; ?>" class="link">Login</a></p>
</div>

<script>
function changeCurrency(currencyCode) {
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.set('currency', currencyCode);
    window.location.search = urlParams.toString();
}

function setTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem('theme', theme);
    const icon = document.getElementById('themeIcon');
    const text = document.getElementById('themeText');
    if (theme === 'dark') {
        icon.className = 'fa-solid fa-sun';
        text.textContent = 'Light';
    } else {
        icon.className = 'fa-solid fa-moon';
        text.textContent = 'Dark';
    }
}

function toggleTheme() {
    const currentTheme = document.documentElement.getAttribute('data-theme');
    if (currentTheme === 'dark') {
        setTheme('light');
    } else {
        setTheme('dark');
    }
}

const savedTheme = localStorage.getItem('theme') || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
setTheme(savedTheme);
</script>

<?php include 'fisward-widget.php'; ?>
</body>
</html>