<?php
header('Content-Type: application/json');
include 'db.php';

// Read JSON input from frontend widget
$input = json_decode(file_get_contents('php://input'), true);
$userMessage = trim($input['message'] ?? '');

if (empty($userMessage)) {
    echo json_encode(['reply' => "I didn't catch that! Try typing a message or command."]);
    exit;
}

// --------------------------------------------------------
// API Configuration
// Replace with your actual Gemini API Key!
// --------------------------------------------------------
$apiKey = 'AQ.Ab8RN6J8BR0O3mF3V2qZ3fC_6Fsvyh4RTsj65AOmxkMYFAH5uQ';
$apiUrl = "https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent?key=" . $apiKey;

// --------------------------------------------------------
// System Prompt (FISWaRd Personality & Guidelines)
// --------------------------------------------------------
$systemInstruction = [
    'parts' => [
        ['text' => "You are FISWaRd, a smart, friendly, and practical AI agent inside Money Manager.

        Your guidelines:
        1. If the user asks for financial tips, budgeting advice, or general questions, THINK carefully and give concise, practical, high-impact suggestions.
        2. If the user asks to log an expense/income or check their balance, use your tool functions (`add_transaction`, `get_summary`).
        3. Keep your tone direct, friendly, and informal. Never sound robotic or boring!"]
    ]
];

// --------------------------------------------------------
// Tool Definitions (Function Calling capabilities)
// --------------------------------------------------------
$tools = [
    [
        'function_declarations' => [
            [
                'name' => 'add_transaction',
                'description' => 'Add a new income or expense transaction to the database.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'title' => ['type' => 'STRING', 'description' => 'Description or name of transaction.'],
                        'amount' => ['type' => 'NUMBER', 'description' => 'Transaction amount.'],
                        'type' => ['type' => 'STRING', 'enum' => ['income', 'expense'], 'description' => 'Transaction type.'],
                        'category_name' => ['type' => 'STRING', 'description' => 'Category name e.g., Food & Snacks, Books & Stationery.']
                    ],
                    'required' => ['title', 'amount', 'type']
                ]
            ],
            [
                'name' => 'get_summary',
                'description' => 'Fetch total income, total expense, and net balance from the database.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => new stdClass()
                ]
            ]
        ]
    ]
];

// Construct request payload
$payload = [
    'system_instruction' => $systemInstruction,
    'contents' => [
        [
            'role' => 'user',
            'parts' => [['text' => $userMessage]]
        ]
    ],
    'tools' => $tools
];

// Send request to Gemini API
$responseRaw = callGeminiAPI($apiUrl, $payload);

if (!$responseRaw) {
    echo json_encode(['reply' => "cURL Error: Failed to reach API server. Check your network or local server settings."]);
    exit;
}

$response = json_decode($responseRaw, true);

// Check if Gemini returned an API level error
if (isset($response['error'])) {
    $apiError = $response['error']['message'] ?? json_encode($response['error']);
    echo json_encode(['reply' => "API Error: " . $apiError]);
    exit;
}

// Extract response candidate
$candidate = $response['candidates'][0]['content']['parts'][0] ?? null;

if (!$candidate) {
    echo json_encode(['reply' => "API Error: Received empty response from model. Raw output: " . substr($responseRaw, 0, 150)]);
    exit;
}

// Check if FISWaRd invoked a tool function (Function Call)
if (isset($candidate['functionCall'])) {
    $functionCall = $candidate['functionCall'];
    $functionName = $functionCall['name'];
    $args = $functionCall['args'] ?? [];

    $actionResult = executeTool($conn, $functionName, $args);
    
    // Return action confirmation
    echo json_encode(['reply' => $actionResult]);
    exit;
}

// Standard thinking response (advice, general questions, budgeting tips)
$replyText = $candidate['text'] ?? "I'm not sure how to answer that yet!";
echo json_encode(['reply' => $replyText]);

// --------------------------------------------------------
// Backend Tool Execution Functions
// --------------------------------------------------------
function executeTool($conn, $name, $args) {
    if ($name === 'add_transaction') {
        $title = $args['title'] ?? 'Unspecified';
        $amount = floatval($args['amount'] ?? 0);
        $type = strtolower($args['type'] ?? 'expense');
        $catName = $args['category_name'] ?? null;
        $date = date('Y-m-d');

        $categoryId = null;
        if ($catName) {
            $catStmt = mysqli_prepare($conn, "SELECT id FROM categories WHERE name LIKE ? LIMIT 1");
            $likeCat = "%" . $catName . "%";
            mysqli_stmt_bind_param($catStmt, "s", $likeCat);
            mysqli_stmt_execute($catStmt);
            $res = mysqli_stmt_get_result($catStmt);
            if ($row = mysqli_fetch_assoc($res)) {
                $categoryId = $row['id'];
            }
        }

        $stmt = mysqli_prepare($conn, "INSERT INTO transactions (title, amount, type, category_id, transaction_date) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sdsis", $title, $amount, $type, $categoryId, $date);

        if (mysqli_stmt_execute($stmt)) {
            $formattedAmount = number_format($amount, 2);
            return "✅ Got it! Added {$type} of **\${$formattedAmount}** for '{$title}'.";
        } else {
            return "❌ Couldn't save that to the database. Something went wrong.";
        }
    }

    if ($name === 'get_summary') {
        $res = mysqli_query($conn, "SELECT 
            SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) AS total_income,
            SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) AS total_expense
            FROM transactions");
        $data = mysqli_fetch_assoc($res);
        $income = floatval($data['total_income'] ?? 0);
        $expense = floatval($data['total_expense'] ?? 0);
        $balance = $income - $expense;

        return "📊 **Here's your current balance breakdown:**\n" .
               "• **Total Income:** \$" . number_format($income, 2) . "\n" .
               "• **Total Expenses:** \$" . number_format($expense, 2) . "\n" .
               "• **Net Balance:** \$" . number_format($balance, 2);
    }

    return "Executed action {$name}.";
}

// --------------------------------------------------------
// cURL Request Helper with SSL Fix
// --------------------------------------------------------
function callGeminiAPI($url, $payload) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    
    // Disable SSL checks to avoid XAMPP/WAMP local certificate errors
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $result = curl_exec($ch);
    curl_close($ch);
    return $result;
}