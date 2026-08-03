<?php
include 'db.php';

// Currency conversion configuration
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

$summaryQuery = "
    SELECT 
        SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) AS total_income,
        SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) AS total_expense
    FROM transactions
";
$summaryResult = mysqli_query($conn, $summaryQuery);
$summaryData = mysqli_fetch_assoc($summaryResult);

$totalIncome  = floatval($summaryData['total_income'] ?? 0) * $currRate;
$totalExpense = floatval($summaryData['total_expense'] ?? 0) * $currRate;
$netBalance   = $totalIncome - $totalExpense;

$budgetQuery = "
    SELECT 
        c.id,
        c.name, 
        c.budget_limit, 
        COALESCE(SUM(CASE WHEN DATE(t.transaction_date) = CURDATE() THEN t.amount ELSE 0 END), 0) AS total_spent 
    FROM categories c 
    LEFT JOIN transactions t ON c.id = t.category_id AND t.type = 'expense'
    WHERE c.type = 'expense' AND c.budget_limit > 0
    GROUP BY c.id, c.name, c.budget_limit
    ORDER BY c.name ASC
";
$budgetResult = mysqli_query($conn, $budgetQuery);

$chartFilter = $_GET['filter'] ?? 'month';
$dateFilterSql = "";

switch ($chartFilter) {
    case 'day':
        $dateFilterSql = "AND DATE(t.transaction_date) = CURDATE()";
        break;
    case 'week':
        $dateFilterSql = "AND YEARWEEK(t.transaction_date, 1) = YEARWEEK(CURDATE(), 1)";
        break;
    case 'year':
        $dateFilterSql = "AND YEAR(t.transaction_date) = YEAR(CURDATE())";
        break;
    case 'month':
    default:
        $dateFilterSql = "AND MONTH(t.transaction_date) = MONTH(CURDATE()) AND YEAR(t.transaction_date) = YEAR(CURDATE())";
        break;
}

$chartQuery = "
    SELECT c.name, SUM(t.amount) AS total 
    FROM transactions t
    JOIN categories c ON t.category_id = c.id
    WHERE t.type = 'expense' $dateFilterSql
    GROUP BY c.id, c.name
";
$chartResult = mysqli_query($conn, $chartQuery);

$chartLabels = [];
$chartValues = [];
while ($row = mysqli_fetch_assoc($chartResult)) {
    $chartLabels[] = $row['name'];
    $chartValues[] = floatval($row['total']) * $currRate;
}

// Report Filter for Transactions
$reportFilter = $_GET['report_filter'] ?? 'all';
$reportDateSql = "";
$reportTitleText = "All Transactions Report";

switch ($reportFilter) {
    case 'day':
        $reportDateSql = "WHERE DATE(t.transaction_date) = CURDATE()";
        $reportTitleText = "Daily Report (Today)";
        break;
    case 'week':
        $reportDateSql = "WHERE YEARWEEK(t.transaction_date, 1) = YEARWEEK(CURDATE(), 1)";
        $reportTitleText = "Weekly Report (This Week)";
        break;
    case 'month':
        $reportDateSql = "WHERE MONTH(t.transaction_date) = MONTH(CURDATE()) AND YEAR(t.transaction_date) = YEAR(CURDATE())";
        $reportTitleText = "Monthly Report (This Month)";
        break;
    case 'year':
        $reportDateSql = "WHERE YEAR(t.transaction_date) = YEAR(CURDATE())";
        $reportTitleText = "Yearly Report (This Year)";
        break;
    case 'all':
    default:
        $reportDateSql = "";
        $reportTitleText = "All-Time Transactions Report";
        break;
}

$reportQuery = "
    SELECT t.id, t.title, t.amount, t.type, t.transaction_date, c.name AS category_name 
    FROM transactions t 
    LEFT JOIN categories c ON t.category_id = c.id 
    $reportDateSql 
    ORDER BY t.transaction_date DESC, t.id DESC
";
$reportResult = mysqli_query($conn, $reportQuery);

// Calculate totals for the selected report period
$repIncome = 0;
$repExpense = 0;
$allReportRows = [];
if ($reportResult) {
    while ($rRow = mysqli_fetch_assoc($reportResult)) {
        $convertedAmount = floatval($rRow['amount']) * $currRate;
        if ($rRow['type'] === 'income') {
            $repIncome += $convertedAmount;
        } else {
            $repExpense += $convertedAmount;
        }
        $rRow['converted_amount'] = $convertedAmount;
        $allReportRows[] = $rRow;
    }
}
$repBalance = $repIncome - $repExpense;

$todayObj = new DateTime();
$dayNum = (int)$todayObj->format('j');
$monthNum = (int)$todayObj->format('n');
$yearNum = (int)$todayObj->format('Y');

if ($dayNum <= 25) {
    $salaryDateObj = new DateTime("$yearNum-$monthNum-25");
} else {
    $monthNum++;
    if ($monthNum > 12) {
        $monthNum = 1;
        $yearNum++;
    }
    $salaryDateObj = new DateTime("$yearNum-$monthNum-25");
}

$dateInterval = $todayObj->diff($salaryDateObj);
$daysLeftToSalary = $dateInterval->days;

function getCategoryIcon($catName) {
    $name = strtolower($catName);
    
    if (strpos($name, 'food') !== false || strpos($name, 'eat') !== false || strpos($name, 'restaurant') !== false) {
        return 'fa-burger';
    } elseif (strpos($name, 'grocer') !== false || strpos($name, 'market') !== false || strpos($name, 'supermarket') !== false) {
        return 'fa-basket-shopping';
    } elseif (strpos($name, 'coffee') !== false || strpos($name, 'cafe') !== false || strpos($name, 'tea') !== false) {
        return 'fa-mug-hot';
    }
    elseif (strpos($name, 'car') !== false || strpos($name, 'fuel') !== false || strpos($name, 'gas') !== false) {
        return 'fa-gas-pump';
    } elseif (strpos($name, 'bus') !== false || strpos($name, 'transit') !== false || strpos($name, 'train') !== false) {
        return 'fa-train-subway';
    } elseif (strpos($name, 'flight') !== false || strpos($name, 'travel') !== false || strpos($name, 'trip') !== false) {
        return 'fa-plane';
    } elseif (strpos($name, 'transport') !== false) {
        return 'fa-car-side';
    }
    elseif (strpos($name, 'cloth') !== false || strpos($name, 'wear') !== false || strpos($name, 'fashion') !== false) {
        return 'fa-shirt';
    } elseif (strpos($name, 'shoe') !== false) {
        return 'fa-shoe-prints';
    } elseif (strpos($name, 'shop') !== false || strpos($name, 'mall') !== false) {
        return 'fa-bag-shopping';
    }
    elseif (strpos($name, 'electric') !== false || strpos($name, 'power') !== false) {
        return 'fa-bolt';
    } elseif (strpos($name, 'water') !== false) {
        return 'fa-droplet';
    } elseif (strpos($name, 'wifi') !== false || strpos($name, 'internet') !== false || strpos($name, 'phone') !== false) {
        return 'fa-wifi';
    } elseif (strpos($name, 'bill') !== false || strpos($name, 'util') !== false) {
        return 'fa-file-invoice-dollar';
    }
    elseif (strpos($name, 'movie') !== false || strpos($name, 'cinema') !== false) {
        return 'fa-film';
    } elseif (strpos($name, 'game') !== false || strpos($name, 'gaming') !== false) {
        return 'fa-gamepad';
    } elseif (strpos($name, 'music') !== false || strpos($name, 'spotify') !== false) {
        return 'fa-headphones';
    } elseif (strpos($name, 'gym') !== false || strpos($name, 'fitness') !== false || strpos($name, 'sport') !== false) {
        return 'fa-dumbbell';
    } elseif (strpos($name, 'entertain') !== false) {
        return 'fa-masks-theater';
    }
    elseif (strpos($name, 'med') !== false || strpos($name, 'pharmacy') !== false || strpos($name, 'doctor') !== false) {
        return 'fa-pills';
    } elseif (strpos($name, 'health') !== false) {
        return 'fa-heart-pulse';
    } elseif (strpos($name, 'pet') !== false || strpos($name, 'dog') !== false || strpos($name, 'cat') !== false) {
        return 'fa-paw';
    }
    elseif (strpos($name, 'book') !== false || strpos($name, 'educat') !== false || strpos($name, 'course') !== false) {
        return 'fa-book-open';
    } elseif (strpos($name, 'tech') !== false || strpos($name, 'gadget') !== false || strpos($name, 'software') !== false) {
        return 'fa-laptop-code';
    }
    else {
        return 'fa-receipt';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Money Manager - Dashboard & Reports</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --bg-yellow: #fde047;
            --main-dark: #000000;
            --neon-green: #00e639;
            --pure-white: #ffffff;
            --card-bg: #ffffff;
            --text-color: #000000;
            --subtext-color: #666666;
            --table-header-bg: #f9fafb;
            --table-border: #e5e7eb;
            --bar-shell-bg: #f3f4f6;
        }

        [data-theme="dark"] {
            --bg-yellow: #121212;
            --main-dark: #fde047;
            --neon-green: #00e639;
            --pure-white: #1e1e1e;
            --card-bg: #1e1e1e;
            --text-color: #ffffff;
            --subtext-color: #aaaaaa;
            --table-header-bg: #2a2a2a;
            --table-border: #333333;
            --bar-shell-bg: #2a2a2a;
        }

        body {
            background-color: var(--bg-yellow);
            color: var(--text-color);
            font-family: Arial, Helvetica, sans-serif;
            margin: 0;
            padding: 15px;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

            .wrap {
               position: relative; 
               max-width: 800px;
               margin: 0 auto;
               padding-top: 60px;
            }

            /* --- Friends Pane Styles --- */
            .friends-pane {
                position: absolute;
                left: -280px; 
                top: 60px;
                width: 250px;
                z-index: 100;
            }

            .friends-header {
                background-color: var(--pure-white);
                color: var(--text-color);
                border: 3px solid var(--main-dark);
                border-radius: 12px; 
                padding: 15px;
                text-align: center;
                font-size: 24px;
                font-weight: bold;
                cursor: pointer;
                user-select: none;
                position: relative;
                z-index: 2;
                transition: opacity 0.2s;
            }

            .friends-header:hover {
                opacity: 0.9;
            }

            .friends-pane.expanded .friends-header {
                border-bottom-left-radius: 0;
                border-bottom-right-radius: 0;
                border-bottom: none; 
            }

            .friends-content {
                display: none; 
                background-color: var(--pure-white);
                border: 3px solid var(--main-dark);
                border-top: none; 
                border-bottom-left-radius: 24px;
                border-bottom-right-radius: 24px;
                padding: 15px;
                position: relative;
                z-index: 1;
            }

            .friends-pane.expanded .friends-content {
                display: block;
            }

            .friend-item {
                background-color: var(--pure-white);
                color: var(--text-color);
                border: 2px solid var(--main-dark);
                border-radius: 10px;
                padding: 12px;
                margin-bottom: 12px;
                font-weight: bold;
                font-size: 16px;
            }

            .friend-item:last-child {
                margin-bottom: 0;
            }

            @media (max-width: 1400px) {
                .friends-pane {
                    position: relative;
                    left: 0;
                    top: 0;
                    width: 100%;
                    margin-bottom: 20px;
                }
            }
            /* --------------------------- */

            .profile-card {
              position: absolute;
              top: 0;
              right: 0;
              display: flex;
              align-items: center;
              gap: 12px;
              background-color: var(--pure-white);
              border: 2px solid var(--main-dark);
              border-radius: 16px;
              padding: 6px 16px 6px 10px;
              text-decoration: none;
              color: var(--text-color);
              transition: transform 0.1s ease;
              z-index: 10;
            }

            .profile-card:hover {
              opacity: 0.9;
            }
            .streak-circle {
              background-color: #22c55e;
              color: #ffffff;
              width: 38px;
              height: 38px;
              border-radius: 50%;
              display: flex;
              align-items: center;
              justify-content: center;
              font-size: 18px;
              font-weight: bold;
            }

            .profile-info {
              display: flex;
              flex-direction: column;
              align-items: center;
              line-height: 1.2;
            }
            .profile-name {
              font-size: 13px;
              font-weight: bold;
            }

            .profile-level {
              font-size: 12px;
              color: #0ea5e9;
              font-weight: 600;
            }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 0;
            border-bottom: none;
            flex-wrap: wrap;
            gap: 10px;
        }

        .top-bar h1 {
            margin: 0;
            font-size: 28px;
            font-weight: bold;
            color: var(--text-color);
        }

        .btn-group {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }

        .my-btn {
            background-color: var(--neon-green);
            color: #000;
            padding: 10px 16px;
            text-decoration: none;
            font-weight: bold;
            font-size: 14px;
            border: 1px solid var(--main-dark);
            border-radius: 6px; 
            box-shadow: none;
        }

        .my-btn-alt {
            background-color: var(--pure-white);
            color: var(--text-color);
            border: 1px solid var(--main-dark);
            box-shadow: none;
            border-radius: 6px;
        }

        .theme-toggle-btn, .currency-select {
            background-color: var(--pure-white);
            color: var(--text-color);
            border: 1px solid var(--main-dark);
            padding: 10px 14px;
            font-weight: bold;
            font-size: 14px;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .currency-select {
            outline: none;
        }

        .my-btn:hover, .theme-toggle-btn:hover, .currency-select:hover {
            opacity: 0.85;
        }

        .salary-box {
            background: var(--card-bg);
            color: var(--text-color);
            padding: 14px 18px;
            border: 1px solid var(--main-dark);
            border-radius: 8px;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: bold;
            font-size: 14px;
            box-shadow: none;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: var(--card-bg);
            color: var(--text-color);
            padding: 20px 15px;
            border: 1px solid var(--main-dark);
            border-radius: 8px;
            text-align: center;
            box-shadow: none;
        }

        .stat-card h3 {
            margin: 0 0 8px 0;
            font-size: 13px;
            text-transform: uppercase;
            color: var(--subtext-color);
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .stat-card .val {
            font-size: 24px;
            font-weight: bold;
        }

        .val.inc { color: #16a34a; }
        .val.exp { color: #dc2626; }

        .section-box {
            background: var(--card-bg);
            color: var(--text-color);
            padding: 20px;
            border: 1px solid var(--main-dark);
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: none;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .section-header h3 {
            margin: 0;
            font-size: 18px;
            color: var(--text-color);
        }

        .filter-tags {
            display: flex;
            gap: 4px;
        }

        .f-tag {
            padding: 4px 8px;
            font-size: 11px;
            font-weight: bold;
            border: 1px solid var(--main-dark);
            background: var(--pure-white);
            color: var(--text-color);
            text-decoration: none;
            border-radius: 0px;
        }

        .f-tag.active {
            background: var(--main-dark);
            color: var(--bg-yellow);
        }

        .budget-row {
            margin-bottom: 16px;
        }
        .budget-row:last-child {
            margin-bottom: 0;
        }

        .b-details {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 6px;
        }

        .b-title-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .bar-shell {
            background: var(--bar-shell-bg);
            height: 12px;
            width: 100%;
            border: 1px solid var(--main-dark);
            border-radius: 6px;
            overflow: hidden;
        }

        .bar-inner {
            height: 100%;
            border-radius: 0px;
        }

        .c-green { background-color: #22c55e; }
        .c-yellow { background-color: #facc15; }
        .c-red { background-color: #ef4444; }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            text-align: left;
            padding: 10px 8px;
            border-bottom: 1px solid var(--table-border);
            font-size: 13px;
            color: var(--text-color);
        }

        th {
            background-color: var(--table-header-bg);
            font-weight: bold;
            border-bottom: 1px solid var(--main-dark);
        }

        .badge {
            padding: 4px 8px;
            font-size: 12px;
            font-weight: bold;
            border: 1px solid var(--main-dark);
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 24px;
            height: 24px;
        }
        .b-inc { background: #dcfce7; color: #15803d; }
        .b-exp { background: #fee2e2; color: #b91c1c; }

        .cat-cell {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Printable Report Styles Header */
        .print-only-header {
            display: none;
        }

        /* Speech bubble container for Fisward widget */
        .fisward-bubble-container {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
        }

        .speech-bubble {
            background: var(--card-bg);
            color: var(--text-color);
            padding: 10px 14px;
            border: 1px solid var(--main-dark);
            border-radius: 8px;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            position: relative;
            animation: fadeInOut 4s ease forwards;
            white-space: nowrap;
        }

        .speech-bubble::after {
            content: '';
            position: absolute;
            top: 100%;
            right: 24px;
            width: 10px;
            height: 10px;
            background: var(--card-bg);
            border-right: 1px solid var(--main-dark);
            border-bottom: 1px solid var(--main-dark);
            transform: rotate(45deg);
            margin-top: -5px;
        }

        @keyframes fadeInOut {
            0% { opacity: 0; transform: translateY(10px); }
            15% { opacity: 1; transform: translateY(0); }
            85% { opacity: 1; transform: translateY(0); }
            100% { opacity: 0; transform: translateY(-5px); pointer-events: none; }
        }
        @media print {
            body {
                background: none !important;
                color: #000 !important;
                padding: 0;
            }
            .top-bar .btn-group,
            .filter-tags,
            .fisward-bubble-container,
            .section-header a,
            .hide-on-print,
            .friends-pane {
                display: none !important;
            }
            .section-box, .stat-card, .salary-box {
                border: 1px solid #000 !important;
                box-shadow: none !important;
                background: #fff !important;
                color: #000 !important;
                margin-bottom: 15px;
            }
            th, td {
                color: #000 !important;
                border-bottom: 1px solid #000 !important;
            }
            th {
                background-color: #eee !important;
            }
            .print-only-header {
                display: block;
                margin-bottom: 20px;
                text-align: center;
            }
            .print-only-header h2 {
                margin: 0 0 5px 0;
            }
        }
    </style>
</head>
<body>

<div class="wrap">
    <div class="friends-pane hide-on-print" id="friendsPane">
        <div class="friends-header" onclick="toggleFriends()">Friends</div>
        <div class="friends-content">
            <div class="friend-item">Michael carter</div>
            <div class="friend-item">Eric Storm</div>
            <div class="friend-item">Connor Davenport</div>
            <div class="friend-item">Edward Briggs</div>
        </div>
    </div>

    <a href="Profile.html" class="profile-card hide-on-print">
        <div class="streak-circle">4</div>
        <div class="profile-info">
            <span class="profile-name">Liam Carter</span>
            <span class="profile-level">Level<br>10</span>
        </div>
    </a>
    <div class="top-bar">
        <h1>Money Manager</h1>
        <div class="btn-group">
            <select class="currency-select" id="currencySelector" onchange="changeCurrency(this.value)">
                <?php foreach ($currencies as $code => $data): ?>
                    <option value="<?php echo $code; ?>" <?php echo ($currentCurrency === $code) ? 'selected' : ''; ?>>
                        <?php echo $code . ' (' . $data['symbol'] . ')'; ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button class="my-btn" onclick="window.print()" style="cursor: pointer;">
                <i class="fa-solid fa-print" style="margin-right: 5px;"></i> Print Report
            </button>
            <button id="themeToggle" class="theme-toggle-btn" onclick="toggleTheme()">
                <i id="themeIcon" class="fa-solid fa-moon"></i> <span id="themeText">Dark</span>
            </button>
            <a href="budget.php" class="my-btn my-btn-alt"><i class="fa-solid fa-gear" style="margin-right: 5px;"></i> Set Budgets</a>
            <a href="add.php" class="my-btn hide-on-print">+ Add Transaction</a>
        </div>
    </div>

    <div class="salary-box">
        <div>
            <i class="fa-solid fa-calendar-days" style="margin-right: 6px; color: #16a34a;"></i>
            <span>Next Salary (25th):</span>
        </div>
        <span><?php echo $daysLeftToSalary; ?> days left</span>
    </div>

    <div class="stats-grid hide-on-print">
        <div class="stat-card">
            <h3>
                Income 
                <i class="fa-solid fa-arrow-up" style="color: #16a34a; font-size: 12px;"></i>
            </h3>
            <div class="val inc"><?php echo $currSymbol . number_format($totalIncome, 2); ?></div>
        </div>
        <div class="stat-card">
            <h3>
                Expenses 
                <i class="fa-solid fa-arrow-down" style="color: #dc2626; font-size: 12px;"></i>
            </h3>
            <div class="val exp"><?php echo $currSymbol . number_format($totalExpense, 2); ?></div>
        </div>
        <div class="stat-card">
            <h3>
                Balance 
                <i class="fa-solid fa-scale-balanced" style="color: var(--text-color); font-size: 12px;"></i>
            </h3>
            <div class="val <?php echo ($netBalance < 0) ? 'exp' : ''; ?>">
                <?php echo $currSymbol . number_format($netBalance, 2); ?>
            </div>
        </div>
    </div>

    <div class="section-box hide-on-print">
        <div class="section-header">
            <h3>Expense Breakdown Chart</h3>
            <div class="filter-tags">
                <?php 
                    $reportFilterParam = isset($_GET['report_filter']) ? '&report_filter=' . $_GET['report_filter'] : '';
                ?>
                <a href="?filter=day<?php echo $reportFilterParam; ?>&currency=<?php echo $currentCurrency; ?>" class="f-tag <?php echo ($chartFilter === 'day') ? 'active' : ''; ?>">Day</a>
                <a href="?filter=week<?php echo $reportFilterParam; ?>&currency=<?php echo $currentCurrency; ?>" class="f-tag <?php echo ($chartFilter === 'week') ? 'active' : ''; ?>">Week</a>
                <a href="?filter=month<?php echo $reportFilterParam; ?>&currency=<?php echo $currentCurrency; ?>" class="f-tag <?php echo ($chartFilter === 'month') ? 'active' : ''; ?>">Month</a>
                <a href="?filter=year<?php echo $reportFilterParam; ?>&currency=<?php echo $currentCurrency; ?>" class="f-tag <?php echo ($chartFilter === 'year') ? 'active' : ''; ?>">Year</a>
            </div>
        </div>
        <div style="max-width: 300px; margin: 0 auto;">
            <canvas id="expenseChart"></canvas>
        </div>
    </div>

    <div class="section-box hide-on-print">
        <div class="section-header">
            <h3>Monthly Budget Progress</h3>
            <a href="budget.php" style="font-size: 13px; color: var(--text-color); font-weight: bold; text-decoration: none;">Edit Limits →</a>
        </div>

        <?php if ($budgetResult && mysqli_num_rows($budgetResult) > 0): ?>
            <?php while ($bRow = mysqli_fetch_assoc($budgetResult)): 
                $spentToday = floatval($bRow['total_spent']) * $currRate;
                $limit = floatval($bRow['budget_limit']) * $currRate;
                $pct   = ($limit > 0) ? ($spentToday / $limit) * 100 : 0;
                $width = min($pct, 100); 

                if ($pct >= 100) {
                    $barColor = "c-red";
                } elseif ($pct >= 80) {
                    $barColor = "c-yellow";
                } else {
                    $barColor = "c-green";
                }

                $iconClass = getCategoryIcon($bRow['name']);
            ?>
                <div class="budget-row">
                    <div class="b-details">
                        <div class="b-title-wrap">
                            <i class="fa-solid <?php echo $iconClass; ?>" style="width: 18px; text-align: center; color: var(--text-color);"></i>
                            <span><?php echo htmlspecialchars($bRow['name']); ?></span>
                        </div>
                        <span><?php echo $currSymbol . number_format($spentToday, 2); ?> / <?php echo $currSymbol . number_format($limit, 2); ?> (<?php echo round($pct); ?>%)</span>
                    </div>
                    <div class="bar-shell">
                        <div class="bar-inner <?php echo $barColor; ?>" style="width: <?php echo $width; ?>%;"></div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="margin: 0; font-size: 13px; color: var(--subtext-color);">No budget categories found.</p>
        <?php endif; ?>
    </div>

    <!-- Reports Section -->
    <div class="section-box">
        <div class="print-only-header">
            <h2>Money Manager - Financial Report</h2>
            <p style="margin: 0; font-size: 14px;"><?php echo $reportTitleText; ?> | Generated on: <?php echo date('Y-m-d H:i'); ?></p>
        </div>

        <div class="section-header">
            <h3><?php echo $reportTitleText; ?></h3>
            <div class="filter-tags hide-on-print">
                <?php $chartFilterParam = isset($_GET['filter']) ? '&filter=' . $_GET['filter'] : ''; ?>
                <a href="?report_filter=day<?php echo $chartFilterParam; ?>&currency=<?php echo $currentCurrency; ?>" class="f-tag <?php echo ($reportFilter === 'day') ? 'active' : ''; ?>">Daily</a>
                <a href="?report_filter=week<?php echo $chartFilterParam; ?>&currency=<?php echo $currentCurrency; ?>" class="f-tag <?php echo ($reportFilter === 'week') ? 'active' : ''; ?>">Weekly</a>
                <a href="?report_filter=month<?php echo $chartFilterParam; ?>&currency=<?php echo $currentCurrency; ?>" class="f-tag <?php echo ($reportFilter === 'month') ? 'active' : ''; ?>">Monthly</a>
                <a href="?report_filter=year<?php echo $chartFilterParam; ?>&currency=<?php echo $currentCurrency; ?>" class="f-tag <?php echo ($reportFilter === 'year') ? 'active' : ''; ?>">Yearly</a>
                <a href="?report_filter=all<?php echo $chartFilterParam; ?>&currency=<?php echo $currentCurrency; ?>" class="f-tag <?php echo ($reportFilter === 'all') ? 'active' : ''; ?>">All</a>
            </div>
        </div>

        <!-- Period Summary Box (Earned vs Spent) -->
        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 15px; text-align: center;">
            <div style="background: var(--bar-shell-bg); border: 1px solid var(--main-dark); padding: 10px; border-radius: 6px;">
                <div style="font-size: 11px; text-transform: uppercase; color: var(--subtext-color); font-weight: bold;">Earned</div>
                <div style="font-size: 16px; font-weight: bold; color: #16a34a;"><?php echo $currSymbol . number_format($repIncome, 2); ?></div>
            </div>
            <div style="background: var(--bar-shell-bg); border: 1px solid var(--main-dark); padding: 10px; border-radius: 6px;">
                <div style="font-size: 11px; text-transform: uppercase; color: var(--subtext-color); font-weight: bold;">Spent</div>
                <div style="font-size: 16px; font-weight: bold; color: #dc2626;"><?php echo $currSymbol . number_format($repExpense, 2); ?></div>
            </div>
            <div style="background: var(--bar-shell-bg); border: 1px solid var(--main-dark); padding: 10px; border-radius: 6px;">
                <div style="font-size: 11px; text-transform: uppercase; color: var(--subtext-color); font-weight: bold;">Net</div>
                <div style="font-size: 16px; font-weight: bold;" class="<?php echo ($repBalance < 0) ? 'exp' : ''; ?>">
                    <?php echo $currSymbol . number_format($repBalance, 2); ?>
                </div>
            </div>
        </div>

        <?php if (!empty($allReportRows)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Type</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allReportRows as $tRow): 
                        $catName = $tRow['category_name'] ?? 'General';
                        $rowIcon = getCategoryIcon($catName);
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($tRow['transaction_date']); ?></td>
                            <td><?php echo htmlspecialchars($tRow['title']); ?></td>
                            <td>
                                <div class="cat-cell">
                                    <i class="fa-solid <?php echo $rowIcon; ?>" style="width: 18px; text-align: center; color: var(--text-color);"></i>
                                    <span><?php echo htmlspecialchars($catName); ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="badge <?php echo $tRow['type'] === 'income' ? 'b-inc' : 'b-exp'; ?>">
                                    <?php if ($tRow['type'] === 'income'): ?>
                                        <i class="fa-solid fa-arrow-up"></i>
                                    <?php else: ?>
                                        <i class="fa-solid fa-arrow-down"></i>
                                    <?php endif; ?>
                                </span>
                            </td>
                            <td><strong><?php echo $currSymbol . number_format($tRow['converted_amount'], 2); ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="margin: 0; font-size: 13px; color: var(--subtext-color);">No records found for this period.</p>
        <?php endif; ?>
    </div>

</div>

<script>
    function toggleFriends() {
        const pane = document.getElementById('friendsPane');
        pane.classList.toggle('expanded');
    }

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
    const ctx = document.getElementById('expenseChart').getContext('2d');
    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: <?php echo json_encode($chartLabels); ?>,
            datasets: [{
                data: <?php echo json_encode($chartValues); ?>,
                backgroundColor: [
                    '#22c55e', '#3b82f6', '#a855f7', '#facc15', '#14b8a6', '#6366f1', '#f97316'
                ],
                borderWidth: 1,
                borderColor: '#000000'
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 12,
                        font: { size: 11 }
                    }
                }
            }
        }
    });
    const initDate = new Date().toDateString();
    setInterval(() => {
        if (new Date().toDateString() !== initDate) {
            location.reload();
        }
    }, 60000);
</script>
<div class="fisward-bubble-container hide-on-print">
    <div class="speech-bubble">Try our AI agent Fisward</div>
    <?php include 'fisward-widget.php'; ?>
</div>
</body>
</html>
