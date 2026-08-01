<?php
// Currency setup for the preview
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
$currSymbol = $currencies[$currentCurrency]['symbol'];
$currRate = $currencies[$currentCurrency]['rate'];

// Dummy budget data for preview
$dummyBudgets = [
    ['name' => 'Food & Dining', 'icon' => 'fa-burger', 'budget_limit' => 300.00, 'spent' => 245.50],
    ['name' => 'Groceries', 'icon' => 'fa-basket-shopping', 'budget_limit' => 400.00, 'spent' => 380.00],
    ['name' => 'Transport', 'icon' => 'fa-car-side', 'budget_limit' => 150.00, 'spent' => 90.00],
    ['name' => 'Utilities', 'icon' => 'fa-bolt', 'budget_limit' => 200.00, 'spent' => 175.00],
    ['name' => 'Entertainment', 'icon' => 'fa-gamepad', 'budget_limit' => 100.00, 'spent' => 60.00]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome - Money Manager</title>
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
            max-width: 600px;
            margin: 0 auto 15px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .auth-buttons {
            display: flex;
            gap: 8px;
        }

        .auth-btn {
            background-color: var(--card-bg);
            color: var(--text-color);
            border: 1px solid var(--accent-gold);
            padding: 6px 14px;
            font-weight: bold;
            font-size: 13px;
            border-radius: 6px;
            text-decoration: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: opacity 0.2s;
        }

        .auth-btn.primary {
            background-color: var(--accent-green);
            color: #000;
            border: none;
        }

        .auth-btn:hover {
            opacity: 0.85;
        }

        .right-controls {
            display: flex;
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
            max-width: 600px;
            margin: 0 auto;
            padding: 30px;
            border-radius: 12px;
            border: 2px solid var(--accent-gold);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .hero-banner {
            text-align: center;
            margin-bottom: 25px;
        }

        .hero-banner h1 {
            margin: 0 0 10px 0;
            font-size: 26px;
        }

        .hero-banner p {
            margin: 0;
            font-size: 14px;
            opacity: 0.8;
        }

        .row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border-color);
        }

        .category-info {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        }

        .category-info i {
            width: 24text-align: center;
            color: var(--accent-gold);
        }

        .preview-values {
            font-size: 14px;
            font-weight: bold;
        }

        .badge-preview {
            display: block;
            text-align: center;
            background: rgba(255, 215, 0, 0.15);
            border: 1px dashed var(--accent-gold);
            padding: 10px;
            border-radius: 6px;
            font-size: 13px;
            margin-top: 20px;
            font-weight: 500;
        }

        .cta-box {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid var(--border-color);
        }

        .cta-box p {
            margin-bottom: 12px;
            font-size: 15px;
            font-weight: bold;
        }

        .cta-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
        }

        .cta-btn {
            padding: 10px 20px;
            font-size: 15px;
            font-weight: bold;
            border-radius: 6px;
            text-decoration: none;
            display: inline-block;
        }

        .cta-btn.login {
            background: var(--card-bg);
            color: var(--text-color);
            border: 1px solid var(--accent-gold);
        }

        .cta-btn.signup {
            background: var(--accent-green);
            color: #000;
        }
    </style>
</head>
<body>

<div class="header-controls">
    <div class="auth-buttons">
        <a href="login.php?currency=<?php echo $currentCurrency; ?>" class="auth-btn"><i class="fa-solid fa-right-to-bracket"></i> Login</a>
        <a href="signup.php?currency=<?php echo $currentCurrency; ?>" class="auth-btn primary"><i class="fa-solid fa-user-plus"></i> Sign Up</a>
    </div>
    <div class="right-controls">
        <select class="currency-select" id="currencySelector" onchange="changeCurrency(this.value)">
            <?php foreach ($currencies as $code => $data): ?>
                <option value="<?php echo $code; ?>" <?php echo ($currentCurrency === $code) ? 'selected' : ''; ?>><?php echo $code . ' (' . $data['symbol'] . ')'; ?></option>
            <?php endforeach; ?>
        </select>
        <button id="themeToggle" class="theme-toggle-btn" onclick="toggleTheme()"><i id="themeIcon" class="fa-solid fa-moon"></i> <span id="themeText">Dark</span></button>
    </div>
</div>

<div class="box">
    <div class="hero-banner">
        <h1><i class="fa-solid fa-wallet" style="color: var(--accent-gold);"></i> Money Manager</h1>
        <p>Take control of your finances, set budgets, and track expenses effortlessly.</p>
    </div>

    <div class="badge-preview">
        <i class="fa-solid fa-eye"></i> Live Preview Mode (Read-Only Sample Data)
    </div>

    <h3 style="margin-bottom: 15px; font-size: 16px; border-bottom: 2px solid var(--accent-gold); padding-bottom: 5px;">Sample Expense Budgets</h3>

    <?php foreach ($dummyBudgets as $item): 
        $convertedLimit = $item['budget_limit'] * $currRate;
        $convertedSpent = $item['spent'] * $currRate;
    ?>
        <div class="row">
            <div class="category-info">
                <i class="fa-solid <?php echo $item['icon']; ?>"></i>
                <span><?php echo $item['name']; ?></span>
            </div>
            <div class="preview-values">
                <span style="opacity: 0.6; font-size: 13px;">Limit:</span> <?php echo $currSymbol . number_format($convertedLimit, 2); ?>
            </div>
        </div>
    <?php endforeach; ?>

    <div class="cta-box">
        <p>Want to track your own budgets and unlock full features?</p>
        <div class="cta-buttons">
            <a href="login.php?currency=<?php echo $currentCurrency; ?>" class="cta-btn login">Login</a>
            <a href="signup.php?currency=<?php echo $currentCurrency; ?>" class="cta-btn signup">Get Started</a>
        </div>
    </div>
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