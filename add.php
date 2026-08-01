<?php
include 'db.php';
$message = "";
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
$cat_sql = "SELECT id, name FROM categories ORDER BY name ASC";
$cat_result = mysqli_query($conn, $cat_sql);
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
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = trim($_POST['title']);
    $amount = floatval($_POST['amount']);
    $type = $_POST['type'];
    $category_id = intval($_POST['category_id']);
    $date = $_POST['transaction_date'];
    if ($amount <= 0) {
        $message = "<div class='alert alert-error'>Amount must be greater than zero.</div>";
    } else {
        $warning_msg = "";
        if ($type === 'expense') {
            $cat_stmt = mysqli_prepare($conn, "SELECT name, budget_limit FROM categories WHERE id = ?");
            mysqli_stmt_bind_param($cat_stmt, "i", $category_id);
            mysqli_stmt_execute($cat_stmt);
            $cat_res = mysqli_stmt_get_result($cat_stmt);
            $cat_data = mysqli_fetch_assoc($cat_res);
            mysqli_stmt_close($cat_stmt);
            $cat_name = $cat_data['name'] ?? 'Category';
            $limit = floatval($cat_data['budget_limit'] ?? 0);
            if ($limit > 0) {
                $spent_stmt = mysqli_prepare($conn, "SELECT SUM(amount) AS total FROM transactions WHERE category_id = ? AND type = 'expense'");
                mysqli_stmt_bind_param($spent_stmt, "i", $category_id);
                mysqli_stmt_execute($spent_stmt);
                $spent_res = mysqli_stmt_get_result($spent_stmt);
                $spent_data = mysqli_fetch_assoc($spent_res);
                mysqli_stmt_close($spent_stmt);
                $current_spent = floatval($spent_data['total'] ?? 0);
                $new_total = $current_spent + $amount;
                if ($new_total > $limit) {
                    $over = $new_total - $limit;
                    $warning_msg = "<div class='alert alert-warning'>⚠️ <strong>OVER BUDGET WARNING!</strong><br>Total spent on '" . htmlspecialchars($cat_name) . "' will be " . $currSymbol . number_format($new_total * $currRate, 2) . " / " . $currSymbol . number_format($limit * $currRate, 2) . ". You went over by " . $currSymbol . number_format($over * $currRate, 2) . "!</div>";
                }
            }
        }
        $sql = "INSERT INTO transactions (title, amount, type, category_id, transaction_date) VALUES (?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "sdsis", $title, $amount, $type, $category_id, $date);
            if (mysqli_stmt_execute($stmt)) {
                $message = $warning_msg . "<div class='alert alert-success'>Transaction saved successfully!</div>";
            } else {
                $message = "<div class='alert alert-error'>Error saving: " . mysqli_stmt_error($stmt) . "</div>";
            }
            mysqli_stmt_close($stmt);
        } else {
            $message = "<div class='alert alert-error'>SQL Error: " . mysqli_error($conn) . "</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Transaction - Money Manager</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
:root {
    --bg-color: #fde68b;
    --text-color: #030200;
    --accent-green: #00d400;
    --accent-gold: #FFD700;
    --card-bg: #ffffff;
    --input-bg: #ffffff;
    --border-color: #ccc;
}
[data-theme="dark"] {
    --bg-color: #121212;
    --text-color: #ffffff;
    --accent-green: #00e639;
    --accent-gold: #fde047;
    --card-bg: #1e1e1e;
    --input-bg: #2a2a2a;
    --border-color: #333333;
}
body {
    background-color: var(--bg-color);
    color: var(--text-color);
    font-family: system-ui, -apple-system, sans-serif;
    margin: 0;
    padding: 20px;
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
}
.currency-select {
    outline: none;
}
.form-card {
    background: var(--card-bg);
    color: var(--text-color);
    max-width: 420px;
    margin: 0 auto;
    padding: 25px 30px;
    border-radius: 12px;
    border: 2px solid var(--accent-gold);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}
.btn-back {
    display: inline-block;
    margin-bottom: 15px;
    color: var(--text-color);
    text-decoration: none;
    font-weight: bold;
    font-size: 14px;
}
.btn-back:hover {
    text-decoration: underline;
}
h2 {
    margin-top: 0;
    margin-bottom: 20px;
    font-size: 22px;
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
input[type="text"], input[type="number"], input[type="date"], select {
    width: 100%;
    padding: 10px;
    box-sizing: border-box;
    border: 1px solid var(--border-color);
    border-radius: 6px;
    font-size: 15px;
    background-color: var(--input-bg);
    color: var(--text-color);
}
input[type="text"]:focus, input[type="number"]:focus, input[type="date"]:focus, select:focus {
    outline: none;
    border-color: var(--accent-gold);
    box-shadow: 0 0 0 2px rgba(255, 215, 0, 0.4);
}
.custom-select-wrapper {
    position: relative;
    user-select: none;
    width: 100%;
}
.custom-select {
    position: relative;
    display: flex;
    flex-direction: column;
}
.custom-select__trigger {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px;
    font-size: 15px;
    font-weight: 400;
    color: var(--text-color);
    background: var(--input-bg);
    border: 1px solid var(--border-color);
    border-radius: 6px;
    cursor: pointer;
    box-sizing: border-box;
}
.custom-select__trigger:hover {
    border-color: var(--accent-gold);
}
.custom-options {
    position: absolute;
    top: 105%;
    left: 0;
    right: 0;
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    border-radius: 6px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    transition: all 0.2s ease-in;
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
    z-index: 2;
    max-height: 220px;
    overflow-y: auto;
}
.custom-select.open .custom-options {
    opacity: 1;
    visibility: visible;
    pointer-events: auto;
}
.custom-option {
    position: relative;
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px;
    font-size: 15px;
    font-weight: 400;
    color: var(--text-color);
    cursor: pointer;
    transition: background 0.2s ease;
    border-bottom: 1px solid var(--border-color);
}
.custom-option:last-child {
    border-bottom: none;
}
.custom-option:hover {
    background-color: rgba(255, 215, 0, 0.15);
}
.custom-option.selected {
    background-color: rgba(255, 215, 0, 0.25);
    font-weight: bold;
}
.custom-option i {
    width: 20px;
    text-align: center;
    transform: none !important;
}
.custom-select__trigger span i {
    width: 20px;
    text-align: center;
    transform: none !important;
}
.arrow {
    position: relative;
    height: 10px;
    width: 10px;
}
.arrow::before, .arrow::after {
    content: "";
    position: absolute;
    bottom: 2px;
    width: 2px;
    height: 6px;
    background-color: var(--text-color);
    transition: all 0.2s;
}
.arrow::before {
    left: -3px;
    transform: rotate(45deg);
}
.arrow::after {
    left: 3px;
    transform: rotate(-45deg);
}
.custom-select.open .arrow::before {
    transform: rotate(-45deg);
}
.custom-select.open .arrow::after {
    transform: rotate(45deg);
}
.btn-submit {
    margin-top: 10px;
    width: 100%;
    padding: 12px;
    background-color: var(--accent-green);
    color: #000;
    font-weight: bold;
    border: 1px solid #000;
    border-radius: 6px;
    cursor: pointer;
    font-size: 16px;
    transition: opacity 0.2s;
}
.btn-submit:hover {
    opacity: 0.9;
}
.alert {
    padding: 12px 15px;
    border-radius: 6px;
    margin-bottom: 15px;
    font-size: 14px;
    line-height: 1.4;
}
.alert-warning {
    background-color: #ff4d4d;
    color: #ffffff;
    border-left: 5px solid #b30000;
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
<div class="form-card">
<a href="index.php" class="btn-back">← Back to Dashboard</a>
<h2>Add Transaction</h2>
<?php echo $message; ?>
<form action="add.php?currency=<?php echo $currentCurrency; ?>" method="post" id="transactionForm">
<div class="form-group">
<label for="title">Title / Description:</label>
<input type="text" id="title" name="title" required placeholder="e.g. Snacks, Books">
</div>
<div class="form-group">
<label for="amount">Amount (<span id="currencySymbolLabel"><?php echo $currSymbol; ?></span>):</label>
<input type="number" id="amount" name="amount" step="0.01" min="0.01" required placeholder="0.00">
</div>
<div class="form-group">
<label for="type">Type:</label>
<div class="custom-select-wrapper" id="typeWrapper">
<div class="custom-select" id="typeCustomSelect">
<div class="custom-select__trigger" id="typeTrigger">
<span>Expense</span>
<div class="arrow"></div>
</div>
<div class="custom-options">
<span class="custom-option selected" data-value="expense"><i class="fa-solid fa-arrow-down" style="color: #dc2626;"></i> Expense</span>
<span class="custom-option" data-value="income"><i class="fa-solid fa-arrow-up" style="color: #16a34a;"></i> Income</span>
</div>
</div>
<input type="hidden" name="type" id="type" value="expense" required>
</div>
</div>
<div class="form-group">
<label for="category_id">Category:</label>
<div class="custom-select-wrapper">
<div class="custom-select" id="customSelect">
<div class="custom-select__trigger">
<span>-- Select Category --</span>
<div class="arrow"></div>
</div>
<div class="custom-options">
<span class="custom-option selected" data-value="">-- Select Category --</span>
<?php
if ($cat_result && mysqli_num_rows($cat_result) > 0) {
    while ($cat = mysqli_fetch_assoc($cat_result)) {
        $icon = getCategoryIcon($cat['name']);
        echo '<span class="custom-option" data-value="' . $cat['id'] . '">' . $icon . ' ' . htmlspecialchars($cat['name']) . '</span>';
    }
}
?>
</div>
</div>
<input type="hidden" name="category_id" id="category_id" required>
</div>
</div>
<div class="form-group">
<label for="transaction_date">Date:</label>
<input type="date" id="transaction_date" name="transaction_date" required value="<?php echo date('Y-m-d'); ?>">
</div>
<input type="submit" id="submitBtn" value="Add Transaction" class="btn-submit">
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
function updateButtonColor() {
    const typeVal = document.getElementById('type').value;
    const submitBtn = document.getElementById('submitBtn');
    if (typeVal === 'expense') {
        submitBtn.style.backgroundColor = '#dc2626';
        submitBtn.style.color = '#ffffff';
    } else {
        submitBtn.style.backgroundColor = '#16a34a';
        submitBtn.style.color = '#ffffff';
    }
}

document.addEventListener('click', function(e) {
    const customSelect = document.getElementById('customSelect');
    if (!customSelect.contains(e.target)) {
        customSelect.classList.remove('open');
    }
    const typeCustomSelect = document.getElementById('typeCustomSelect');
    if (!typeCustomSelect.contains(e.target)) {
        typeCustomSelect.classList.remove('open');
    }
});

document.querySelectorAll('.custom-select__trigger').forEach(trigger => {
    trigger.addEventListener('click', function() {
        const parent = this.parentElement;
        document.querySelectorAll('.custom-select').forEach(sel => {
            if (sel !== parent) sel.classList.remove('open');
        });
        parent.classList.toggle('open');
    });
});

document.querySelectorAll('#typeCustomSelect .custom-option').forEach(option => {
    option.addEventListener('click', function() {
        document.querySelectorAll('#typeCustomSelect .custom-option').forEach(opt => opt.classList.remove('selected'));
        this.classList.add('selected');
        document.querySelector('#typeCustomSelect .custom-select__trigger span').innerHTML = this.innerHTML;
        document.getElementById('type').value = this.getAttribute('data-value');
        document.getElementById('typeCustomSelect').classList.remove('open');
        updateButtonColor();
    });
});

document.querySelectorAll('#customSelect .custom-option').forEach(option => {
    option.addEventListener('click', function() {
        document.querySelectorAll('#customSelect .custom-option').forEach(opt => opt.classList.remove('selected'));
        this.classList.add('selected');
        document.querySelector('#customSelect .custom-select__trigger span').innerHTML = this.innerHTML;
        document.getElementById('category_id').value = this.getAttribute('data-value');
        document.getElementById('customSelect').classList.remove('open');
    });
});

// Set default trigger for type
document.querySelector('#typeCustomSelect .custom-select__trigger span').innerHTML = '<i class="fa-solid fa-arrow-down" style="color: #dc2626;"></i> Expense';
updateButtonColor();
</script>
<?php include 'fisward-widget.php'; ?>
</body>
</html>