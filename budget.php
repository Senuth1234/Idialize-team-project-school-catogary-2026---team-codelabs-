<?php
include 'db.php';

$msg = "";

// Currency setup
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

// Category Icon helper function
function getCategoryIcon($catName) {
    $name = strtolower($catName);
    if (strpos($name, 'food') !== false || strpos($name, 'eat') !== false || strpos($name, 'restaurant') !== false) {
        return '<i class="fa-solid fa-burger"></i>';
    } elseif (strpos($name, 'grocer') !== false || strpos($name, 'market') !== false || strpos($name, 'supermarket') !== false) {
        return '<i class="fa-solid fa-basket-shopping"></i>';
    } elseif (strpos($name, 'coffee') !== false || strpos($name, 'cafe') !== false || strpos($name, 'tea') !== false) {
        return '<i class="fa-solid fa-mug-hot"></i>';
    } elseif (strpos($name, 'car') !== false || strpos($name, 'fuel') !== false || strpos($name, 'gas') !== false) {
        return '<i class="fa-solid fa-gas-pump"></i>';
    } elseif (strpos($name, 'bus') !== false || strpos($name, 'transit') !== false || strpos($name, 'train') !== false) {
        return '<i class="fa-solid fa-train-subway"></i>';
    } elseif (strpos($name, 'flight') !== false || strpos($name, 'travel') !== false || strpos($name, 'trip') !== false) {
        return '<i class="fa-solid fa-plane"></i>';
    } elseif (strpos($name, 'transport') !== false) {
        return '<i class="fa-solid fa-car-side"></i>';
    } elseif (strpos($name, 'cloth') !== false || strpos($name, 'wear') !== false || strpos($name, 'fashion') !== false) {
        return '<i class="fa-solid fa-shirt"></i>';
    } elseif (strpos($name, 'shoe') !== false) {
        return '<i class="fa-solid fa-shoe-prints"></i>';
    } elseif (strpos($name, 'shop') !== false || strpos($name, 'mall') !== false) {
        return '<i class="fa-solid fa-bag-shopping"></i>';
    } elseif (strpos($name, 'electric') !== false || strpos($name, 'power') !== false) {
        return '<i class="fa-solid fa-bolt"></i>';
    } elseif (strpos($name, 'water') !== false) {
        return '<i class="fa-solid fa-droplet"></i>';
    } elseif (strpos($name, 'wifi') !== false || strpos($name, 'internet') !== false || strpos($name, 'phone') !== false) {
        return '<i class="fa-solid fa-wifi"></i>';
    } elseif (strpos($name, 'bill') !== false || strpos($name, 'util') !== false) {
        return '<i class="fa-solid fa-file-invoice-dollar"></i>';
    } elseif (strpos($name, 'movie') !== false || strpos($name, 'cinema') !== false) {
        return '<i class="fa-solid fa-film"></i>';
    } elseif (strpos($name, 'game') !== false || strpos($name, 'gaming') !== false) {
        return '<i class="fa-solid fa-gamepad"></i>';
    } elseif (strpos($name, 'music') !== false || strpos($name, 'spotify') !== false) {
        return '<i class="fa-solid fa-headphones"></i>';
    } elseif (strpos($name, 'gym') !== false || strpos($name, 'fitness') !== false || strpos($name, 'sport') !== false) {
        return '<i class="fa-solid fa-dumbbell"></i>';
    } elseif (strpos($name, 'entertain') !== false) {
        return '<i class="fa-solid fa-masks-theater"></i>';
    } elseif (strpos($name, 'med') !== false || strpos($name, 'pharmacy') !== false || strpos($name, 'doctor') !== false) {
        return '<i class="fa-solid fa-pills"></i>';
    } elseif (strpos($name, 'health') !== false) {
        return '<i class="fa-solid fa-heart-pulse"></i>';
    } elseif (strpos($name, 'pet') !== false || strpos($name, 'dog') !== false || strpos($name, 'cat') !== false) {
        return '<i class="fa-solid fa-paw"></i>';
    } elseif (strpos($name, 'book') !== false || strpos($name, 'educat') !== false || strpos($name, 'course') !== false) {
        return '<i class="fa-solid fa-book-open"></i>';
    } elseif (strpos($name, 'tech') !== false || strpos($name, 'gadget') !== false || strpos($name, 'software') !== false) {
        return '<i class="fa-solid fa-laptop-code"></i>';
    } elseif (strpos($name, 'allowance') !== false || strpos($name, 'gift') !== false) {
        return '<i class="fa-solid fa-gift"></i>';
    } elseif (strpos($name, 'freelance') !== false || strpos($name, 'side') !== false) {
        return '<i class="fa-solid fa-briefcase"></i>';
    } else {
        return '<i class="fa-solid fa-receipt"></i>';
    }
}

// 1. Process Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['limits'])) {
    foreach ($_POST['limits'] as $cat_id => $limit) {
        $limit = max(0, floatval($limit));
        // If stored in base currency (USD), convert back if needed, or save directly. Here assuming standard direct mapping:
        $cat_id = intval($cat_id);

        $stmt = mysqli_prepare($conn, "UPDATE categories SET budget_limit = ? WHERE id = ?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "di", $limit, $cat_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
    $msg = "<div class='alert alert-success'>Budget limits updated successfully!</div>";
}

// 2. Query Expense Categories to Loop Over in Your Form
$result = mysqli_query($conn, "SELECT id, name, budget_limit FROM categories WHERE type = 'expense' ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set Budgets - Money Manager</title>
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
            max-width: 500px;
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
            max-width: 500px;
            margin: 0 auto;
            padding: 25px;
            border-radius: 10px;
            border: 2px solid var(--accent-gold);
            box-shadow: 0 4px 8px rgba(0,0,0,0.08);
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 1px solid var(--border-color);
        }

        label {
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        label i {
            width: 20px;
            text-align: center;
        }

        input[type="number"] {
            width: 130px;
            padding: 8px;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            font-size: 15px;
            background-color: var(--input-bg);
            color: var(--text-color);
        }

        input[type="number"]:focus {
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
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
            margin-top: 15px;
            font-size: 16px;
            transition: opacity 0.2s;
        }

        .btn:hover {
            opacity: 0.9;
        }

        a {
            text-decoration: none;
            color: var(--text-color);
            font-weight: bold;
            display: inline-block;
            margin-bottom: 15px;
            font-size: 14px;
        }

        a:hover {
            text-decoration: underline;
        }

        h2 {
            margin-top: 0;
            margin-bottom: 20px;
        }

        .alert-success {
            background-color: #e6ffed;
            color: #007a1b;
            border: 1px solid #b7ebc6;
            font-weight: bold;
            padding: 10px 12px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-size: 14px;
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
    <a href="index.php">← Back to Dashboard</a>
    <h2>Set Expense Budgets</h2>

    <?php echo $msg; ?>

    <form method="post" action="budget.php?currency=<?php echo $currentCurrency; ?>">
        <?php if ($result && mysqli_num_rows($result) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($result)): 
                $icon = getCategoryIcon($row['name']);
            ?>
                <div class="row">
                    <label for="limit_<?php echo $row['id']; ?>">
                        <?php echo $icon . ' ' . htmlspecialchars($row['name']); ?> (<span class="currency-symbol"><?php echo $currSymbol; ?></span>):
                    </label>
                    <input 
                        type="number" 
                        step="0.01" 
                        min="0" 
                        id="limit_<?php echo $row['id']; ?>"
                        name="limits[<?php echo $row['id']; ?>]" 
                        value="<?php echo htmlspecialchars($row['budget_limit']); ?>"
                        placeholder="0.00"
                    >
                </div>
            <?php endwhile; ?>
            <input type="submit" value="Save Budget Limits" class="btn">
        <?php else: ?>
            <p>No expense categories found. Add some in your database first!</p>
        <?php endif; ?>
    </form>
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