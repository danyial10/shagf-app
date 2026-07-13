<?php
// ============================================================
// SHAGF ADMIN AI COPILOT - Standalone Edition (Merged)
// ============================================================

// ---- Load .env (same as first file) ----
if (file_exists(__DIR__ . '/../.env')) {
    $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            $value = trim($value, "\"'");
            putenv("$key=$value");
        }
    }
}

// ---- CONFIGURATION (from environment) ----
$apiKey = getenv('ANTHROPIC_API_KEY') ?: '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';
$dbHost = getenv('DB_HOST') ?: '172.31.10.19';
$dbName = getenv('DB_DATABASE') ?: 'shagfapp_prod';
$dbUser = getenv('DB_USERNAME') ?: 'shagfapp_prod';
$dbPass = getenv('DB_PASSWORD') ?: 'Q75CnXem&$b24W';
$agentPassword = getenv('AGENT_PASSWORD') ?: 'shagf@123';  // optional, set in .env

// ---- Export directory ----
$exportDir = __DIR__ . '/storage/shagf_exports';
if (!is_dir($exportDir)) {
    mkdir($exportDir, 0755, true);
}

// ---- Helper functions ----
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function sendFile($filepath, $filename) {
    if (!file_exists($filepath)) {
        http_response_code(404);
        echo 'File not found';
        exit;
    }
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($filepath));
    readfile($filepath);
    unlink($filepath);
    exit;
}

// ---- AUTH: Session-based login gate (from second file) ----
session_start();

// Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

// Handle login attempt
if (isset($_POST['agent_login'])) {
    if (hash_equals($agentPassword, $_POST['agent_password'] ?? '')) {
        $_SESSION['agent_authed'] = true;
        header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
        exit;
    } else {
        $loginError = 'Wrong password';
    }
}

$isAuthed = !empty($_SESSION['agent_authed']);

// Block API actions if not authed
if (!$isAuthed && isset($_POST['action'])) {
    jsonResponse(['error' => 'Not authenticated. Refresh the page and log in.'], 403);
}
if (!$isAuthed && isset($_GET['download'])) {
    http_response_code(403);
    exit('Not authenticated');
}

// Show login page if not authed
if (!$isAuthed) {
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shagf AI Admin — Login</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap');
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #0d0f12;
            font-family: 'Inter', sans-serif;
        }
        .login-box {
            background: #161a20;
            border: 1px solid #252a32;
            border-radius: 16px;
            padding: 40px;
            width: 340px;
            text-align: center;
        }
        .login-logo {
            width: 48px; height: 48px;
            background: linear-gradient(135deg, #6c63ff, #a78bfa);
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px;
            margin: 0 auto 16px;
        }
        h1 { color: #e8eaf0; font-size: 18px; font-weight: 600; margin-bottom: 4px; }
        p  { color: #6b7280; font-size: 13px; margin-bottom: 24px; }
        input[type=password] {
            width: 100%;
            background: #0d0f12;
            border: 1px solid #252a32;
            border-radius: 10px;
            padding: 12px 14px;
            color: #e8eaf0;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            outline: none;
            margin-bottom: 12px;
            transition: border-color 0.15s;
        }
        input[type=password]:focus { border-color: #6c63ff; }
        button {
            width: 100%;
            background: #6c63ff;
            border: none;
            border-radius: 10px;
            padding: 12px;
            color: white;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.15s;
        }
        button:hover { background: #a78bfa; }
        .err { color: #ef4444; font-size: 12px; margin-bottom: 12px; }
    </style>
</head>
<body>
<div class="login-box">
    <div class="login-logo">⚡</div>
    <h1>Shagf AI Admin</h1>
    <p>Enter password to continue</p>
    <?php if (!empty($loginError)) echo '<div class="err">' . htmlspecialchars($loginError) . '</div>'; ?>
    <form method="POST">
        <input type="password" name="agent_password" placeholder="Password" autofocus>
        <button type="submit" name="agent_login" value="1">Unlock</button>
    </form>
</div>
</body>
</html>
<?php
exit;
}

// ---- CSV DOWNLOAD HANDLER ----
if (isset($_GET['download'])) {
    $filename = basename($_GET['download']);
    if (!preg_match('/^[a-z0-9_\-]+_\d{8}_\d{6}\.csv$/i', $filename)) {
        http_response_code(400);
        echo 'Invalid filename';
        exit;
    }
    $filepath = $exportDir . '/' . $filename;
    sendFile($filepath, $filename);
}

// ---- BACKEND: Handle AJAX requests ----
if (isset($_POST['action']) && $_POST['action'] === 'chat') {
    $question = trim($_POST['question'] ?? '');
    $history  = json_decode($_POST['history'] ?? '[]', true);

    if (!$question) {
        jsonResponse(['error' => 'Empty question'], 400);
    }

    if (empty($apiKey)) {
        jsonResponse(['error' => 'Anthropic API key is missing.'], 500);
    }

    // --- Connect to DB using PDO ---
    try {
        $pdo = new PDO(
            "mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4",
            $dbUser, $dbPass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    } catch (Exception $e) {
        jsonResponse(['error' => 'DB connection failed: ' . $e->getMessage()], 500);
    }

    // --- Tool definitions (full set, including new admin tools) ---
    $tools = [
        [
            'name' => 'get_bookings',
            'description' => 'Get booking data from Shagf. Can filter by date range, trainer, customer, or status.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'limit'      => ['type' => 'integer', 'description' => 'Max rows to return, default 20'],
                    'status'     => ['type' => 'string',  'description' => 'Filter by booking status e.g. confirmed, cancelled, pending'],
                    'date_from'  => ['type' => 'string',  'description' => 'Start date YYYY-MM-DD'],
                    'date_to'    => ['type' => 'string',  'description' => 'End date YYYY-MM-DD'],
                    'trainer_id' => ['type' => 'integer', 'description' => 'Filter by trainer ID'],
                ],
                'required' => []
            ]
        ],
        [
            'name' => 'get_trainers',
            'description' => 'Get trainer list. Can filter by active status, Nafath verification, or search by name.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'limit'            => ['type' => 'integer', 'description' => 'Max rows, default 20'],
                    'is_active'        => ['type' => 'boolean', 'description' => 'Filter active/inactive trainers'],
                    'is_nafath_verified' => ['type' => 'boolean', 'description' => 'Filter Nafath verified trainers'],
                    'search'           => ['type' => 'string',  'description' => 'Search trainer by name'],
                ],
                'required' => []
            ]
        ],
        [
            'name' => 'get_customers',
            'description' => 'Get customer/user list. Can search by name, phone, email, or filter by subscription.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'limit'             => ['type' => 'integer', 'description' => 'Max rows, default 20'],
                    'search'            => ['type' => 'string',  'description' => 'Search by name, email, or phone'],
                    'subscription_plan' => ['type' => 'string',  'description' => 'Filter by plan: monthly, quarterly, annual'],
                ],
                'required' => []
            ]
        ],
        [
            'name' => 'get_revenue',
            'description' => 'Get revenue/payment summary. Returns totals, breakdowns by plan or period.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'date_from' => ['type' => 'string', 'description' => 'Start date YYYY-MM-DD'],
                    'date_to'   => ['type' => 'string', 'description' => 'End date YYYY-MM-DD'],
                    'group_by'  => ['type' => 'string', 'description' => 'Group by: day, month, plan'],
                ],
                'required' => []
            ]
        ],
        [
            'name' => 'get_subscriptions',
            'description' => 'Get subscription stats: active counts, plan breakdown, churn, new signups.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'date_from' => ['type' => 'string', 'description' => 'Start date YYYY-MM-DD'],
                    'date_to'   => ['type' => 'string', 'description' => 'End date YYYY-MM-DD'],
                ],
                'required' => []
            ]
        ],
        [
            'name' => 'get_nafath_stats',
            'description' => 'Get Nafath verification statistics: total verified, pending, unverified trainers and customers.',
            'input_schema' => [
                'type' => 'object',
                'properties' => ['dummy' => ['type' => 'string', 'description' => 'Not used']],
                'required' => []
            ]
        ],
        [
            'name' => 'run_custom_query',
            'description' => 'Run a read-only SELECT query on the database for any data not covered by other tools. ONLY SELECT statements allowed. Use LIMIT for chat display. For full exports use export_to_csv instead.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'query' => ['type' => 'string', 'description' => 'A safe SELECT SQL query'],
                    'reason' => ['type' => 'string', 'description' => 'Why this custom query is needed'],
                ],
                'required' => ['query']
            ]
        ],
        [
            'name' => 'export_to_csv',
            'description' => 'Export ANY large dataset to a downloadable CSV file. Use this whenever the admin asks for all records, export, download, send me all X, or when results exceed 100 rows. Never dump large results into chat — always export to CSV instead.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'query'    => ['type' => 'string', 'description' => 'A safe SELECT SQL query — no LIMIT needed, all rows will be exported'],
                    'filename' => ['type' => 'string', 'description' => 'CSV filename without extension e.g. all_customers, bookings_june_2026'],
                ],
                'required' => ['query', 'filename']
            ]
        ],
        [
            'name' => 'change_admin_password',
            'description' => 'Change the password of an ADMIN account (users.type = 1), identified by mobile number. TWO-STEP: First call with confirmed=false to preview which admin will be affected. Only after the user explicitly types CONFIRM, call again with confirmed=true to actually apply the change.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'mobileno'     => ['type' => 'string',  'description' => 'Mobile number of the admin whose password to change'],
                    'new_password' => ['type' => 'string',  'description' => 'The new plaintext password (will be securely hashed)'],
                    'confirmed'    => ['type' => 'boolean', 'description' => 'false = preview only, true = execute. Only set true after user typed CONFIRM.'],
                ],
                'required' => ['mobileno', 'new_password', 'confirmed']
            ]
        ],
        [
            'name' => 'add_admin',
            'description' => 'Create a NEW admin account (users.type = 1) with the given mobile number and password. Email, status and country_code are auto-filled from an existing admin. TWO-STEP: First call with confirmed=false to preview. Only after the user explicitly types CONFIRM, call again with confirmed=true to create the account.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'mobileno'  => ['type' => 'string',  'description' => 'Mobile number for the new admin'],
                    'password'  => ['type' => 'string',  'description' => 'Plaintext password for the new admin (will be securely hashed)'],
                    'confirmed' => ['type' => 'boolean', 'description' => 'false = preview only, true = execute. Only set true after user typed CONFIRM.'],
                ],
                'required' => ['mobileno', 'password', 'confirmed']
            ]
        ]
    ];

    // --- Tool executor (with new admin cases) ---
    function executeTool($name, $input, $pdo) {
        global $exportDir;
        try {
            switch ($name) {

                case 'get_bookings': {
                    $where = [];
                    $params = [];
                    $limit = intval($input['limit'] ?? 20);

                    if (!empty($input['status'])) {
                        $where[] = 'status = :status';
                        $params[':status'] = $input['status'];
                    }
                    if (!empty($input['date_from'])) {
                        $where[] = 'DATE(created_at) >= :date_from';
                        $params[':date_from'] = $input['date_from'];
                    }
                    if (!empty($input['date_to'])) {
                        $where[] = 'DATE(created_at) <= :date_to';
                        $params[':date_to'] = $input['date_to'];
                    }
                    if (!empty($input['trainer_id'])) {
                        $where[] = 'trainer_id = :trainer_id';
                        $params[':trainer_id'] = intval($input['trainer_id']);
                    }

                    $sql = 'SELECT * FROM bookings';
                    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
                    $sql .= ' ORDER BY created_at DESC LIMIT ' . $limit;

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    return $stmt->fetchAll(PDO::FETCH_ASSOC);
                }

                case 'get_trainers': {
                    $where = [];
                    $params = [];
                    $limit = intval($input['limit'] ?? 20);

                    if (isset($input['is_active'])) {
                        $where[] = 'is_active = :is_active';
                        $params[':is_active'] = $input['is_active'] ? 1 : 0;
                    }
                    if (isset($input['is_nafath_verified'])) {
                        $where[] = 'is_nafath_verified = :nafath';
                        $params[':nafath'] = $input['is_nafath_verified'] ? 1 : 0;
                    }
                    if (!empty($input['search'])) {
                        $where[] = '(name LIKE :search OR email LIKE :search)';
                        $params[':search'] = '%' . $input['search'] . '%';
                    }

                    $sql = 'SELECT * FROM trainers';
                    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
                    $sql .= ' ORDER BY created_at DESC LIMIT ' . $limit;

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    return $stmt->fetchAll(PDO::FETCH_ASSOC);
                }

                case 'get_customers': {
                    $where = [];
                    $params = [];
                    $limit = intval($input['limit'] ?? 20);

                    if (!empty($input['search'])) {
                        $where[] = '(name LIKE :search OR email LIKE :search OR phone LIKE :search)';
                        $params[':search'] = '%' . $input['search'] . '%';
                    }
                    if (!empty($input['subscription_plan'])) {
                        $where[] = 'subscription_plan = :plan';
                        $params[':plan'] = $input['subscription_plan'];
                    }

                    $sql = 'SELECT * FROM users';
                    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
                    $sql .= ' ORDER BY created_at DESC LIMIT ' . $limit;

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    return $stmt->fetchAll(PDO::FETCH_ASSOC);
                }

                case 'get_revenue': {
                    $where = [];
                    $params = [];

                    if (!empty($input['date_from'])) {
                        $where[] = 'DATE(created_at) >= :date_from';
                        $params[':date_from'] = $input['date_from'];
                    }
                    if (!empty($input['date_to'])) {
                        $where[] = 'DATE(created_at) <= :date_to';
                        $params[':date_to'] = $input['date_to'];
                    }

                    $groupBy = $input['group_by'] ?? 'month';
                    switch ($groupBy) {
                        case 'day':
                            $groupExpr = 'DATE(created_at)';
                            break;
                        case 'plan':
                            $groupExpr = 'plan';
                            break;
                        default:
                            $groupExpr = 'DATE_FORMAT(created_at, "%Y-%m")';
                            break;
                    }

                    $sql = 'SELECT ' . $groupExpr . ' as period, SUM(amount) as total, COUNT(*) as count FROM payments';
                    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
                    $sql .= ' GROUP BY ' . $groupExpr . ' ORDER BY period DESC';

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    return $stmt->fetchAll(PDO::FETCH_ASSOC);
                }

                case 'get_subscriptions': {
                    $where = [];
                    $params = [];

                    if (!empty($input['date_from'])) {
                        $where[] = 'DATE(created_at) >= :date_from';
                        $params[':date_from'] = $input['date_from'];
                    }
                    if (!empty($input['date_to'])) {
                        $where[] = 'DATE(created_at) <= :date_to';
                        $params[':date_to'] = $input['date_to'];
                    }

                    $whereStr = $where ? 'WHERE ' . implode(' AND ', $where) : '';

                    $stmt = $pdo->prepare("SELECT plan, status, COUNT(*) as count FROM subscriptions $whereStr GROUP BY plan, status ORDER BY plan");
                    $stmt->execute($params);
                    return $stmt->fetchAll(PDO::FETCH_ASSOC);
                }

                case 'get_nafath_stats': {
                    $trainers = $pdo->query("SELECT is_nafath_verified, COUNT(*) as count FROM trainers GROUP BY is_nafath_verified")->fetchAll(PDO::FETCH_ASSOC);
                    $customers = $pdo->query("SELECT is_nafath_verified, COUNT(*) as count FROM users GROUP BY is_nafath_verified")->fetchAll(PDO::FETCH_ASSOC);
                    return ['trainers' => $trainers, 'customers' => $customers];
                }

                case 'run_custom_query': {
                    $query = trim($input['query'] ?? '');
                    if (!preg_match('/^SELECT\s/i', $query)) {
                        return ['error' => 'Only SELECT queries are allowed'];
                    }
                    $stmt = $pdo->prepare($query);
                    $stmt->execute();
                    return $stmt->fetchAll(PDO::FETCH_ASSOC);
                }

                case 'export_to_csv': {
                    $query = trim($input['query'] ?? '');
                    $filename = preg_replace('/[^a-z0-9_\-]/i', '_', $input['filename'] ?? 'export');
                    $filename = $filename . '_' . date('Ymd_His') . '.csv';

                    if (!preg_match('/^SELECT\s/i', $query)) {
                        return ['error' => 'Only SELECT queries are allowed for export'];
                    }

                    $filepath = $exportDir . '/' . $filename;
                    $handle = fopen($filepath, 'w');
                    if (!$handle) {
                        return ['error' => 'Could not create export file'];
                    }

                    $stmt = $pdo->prepare($query);
                    $stmt->execute();

                    $rowCount = 0;
                    $headersWritten = false;
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        if (!$headersWritten) {
                            fputcsv($handle, array_keys($row));
                            $headersWritten = true;
                        }
                        fputcsv($handle, $row);
                        $rowCount++;
                    }
                    fclose($handle);

                    return [
                        'success'    => true,
                        'rows'       => $rowCount,
                        'filename'   => $filename,
                        'download_url' => '?download=' . urlencode($filename),
                    ];
                }

                case 'change_admin_password': {
                    $mobile = trim($input['mobileno'] ?? '');
                    $newPass = $input['new_password'] ?? '';
                    $confirmed = !empty($input['confirmed']);

                    if ($mobile === '' || $newPass === '') {
                        return ['error' => 'mobileno and new_password are required'];
                    }

                    $stmt = $pdo->prepare("SELECT id, mobileno, email, status FROM users WHERE type = 1 AND mobileno = :m AND deleted_at IS NULL LIMIT 1");
                    $stmt->execute([':m' => $mobile]);
                    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$admin) {
                        return ['error' => 'No admin account (type=1) found with mobile number ' . $mobile];
                    }

                    if (!$confirmed) {
                        return [
                            'preview' => true,
                            'action'  => 'CHANGE ADMIN PASSWORD',
                            'target'  => ['id' => $admin['id'], 'mobileno' => $admin['mobileno'], 'email' => $admin['email']],
                            'message' => 'This will change the password for the admin above. Ask the user to type CONFIRM to proceed.'
                        ];
                    }

                    $hash = password_hash($newPass, PASSWORD_BCRYPT);
                    $upd = $pdo->prepare("UPDATE users SET password = :p, updated_at = NOW() WHERE id = :id AND type = 1");
                    $upd->execute([':p' => $hash, ':id' => $admin['id']]);

                    return [
                        'success' => true,
                        'action'  => 'password_changed',
                        'admin_id' => $admin['id'],
                        'mobileno' => $admin['mobileno'],
                        'rows_affected' => $upd->rowCount()
                    ];
                }

                case 'add_admin': {
                    $mobile = trim($input['mobileno'] ?? '');
                    $pass   = $input['password'] ?? '';
                    $confirmed = !empty($input['confirmed']);

                    if ($mobile === '' || $pass === '') {
                        return ['error' => 'mobileno and password are required'];
                    }

                    $chk = $pdo->prepare("SELECT id FROM users WHERE mobileno = :m AND deleted_at IS NULL LIMIT 1");
                    $chk->execute([':m' => $mobile]);
                    if ($chk->fetch()) {
                        return ['error' => 'A user already exists with mobile number ' . $mobile];
                    }

                    $status = 'active';
                    $countryCodeId = 0;
                    $email = $mobile . '@admin.shagfapp.com';

                    if (!$confirmed) {
                        return [
                            'preview' => true,
                            'action'  => 'ADD NEW ADMIN',
                            'new_account' => [
                                'mobileno'        => $mobile,
                                'email'           => $email,
                                'type'            => 1,
                                'status'          => $status,
                                'country_code_id' => $countryCodeId,
                            ],
                            'message' => 'This will create a new admin account as shown. Ask the user to type CONFIRM to proceed.'
                        ];
                    }

                    $hash = password_hash($pass, PASSWORD_BCRYPT);
                    $ins = $pdo->prepare("INSERT INTO users (mobileno, email, password, type, status, country_code_id, role, created_at, updated_at)
                                          VALUES (:mob, :em, :pw, 1, :st, :cc, 'admin', NOW(), NOW())");
                    $ins->execute([
                        ':mob' => $mobile,
                        ':em'  => $email,
                        ':pw'  => $hash,
                        ':st'  => $status,
                        ':cc'  => $countryCodeId,
                    ]);

                    return [
                        'success'  => true,
                        'action'   => 'admin_created',
                        'new_admin_id' => $pdo->lastInsertId(),
                        'mobileno' => $mobile,
                        'email'    => $email
                    ];
                }

                default:
                    return ['error' => 'Unknown tool: ' . $name];
            }
        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    // --- Auto-fetch DB schema ---
    function fetchSchema($pdo) {
        try {
            $tables = $pdo->query("
                SELECT table_name
                FROM information_schema.tables
                WHERE table_schema = DATABASE()
                ORDER BY table_name
            ")->fetchAll(PDO::FETCH_COLUMN);

            if (empty($tables)) return "No tables found in database.";

            $schema = [];
            foreach ($tables as $table) {
                $columns = $pdo->query("
                    SELECT column_name, column_type, is_nullable, column_key, column_default
                    FROM information_schema.columns
                    WHERE table_schema = DATABASE() AND table_name = " . $pdo->quote($table) . "
                    ORDER BY ordinal_position
                ")->fetchAll(PDO::FETCH_ASSOC);

                $cols = array_map(function($c) {
                    $def = $c['column_name'] . ' ' . $c['column_type'];
                    if ($c['column_key'] === 'PRI') $def .= ' PK';
                    if ($c['is_nullable'] === 'NO') $def .= ' NOT NULL';
                    return $def;
                }, $columns);

                $schema[] = $table . ":\n  " . implode("\n  ", $cols);
            }

            return implode("\n\n", $schema);
        } catch (Exception $e) {
            return "Schema fetch failed: " . $e->getMessage();
        }
    }

    $dbSchema = fetchSchema($pdo);

    // --- Build messages ---
    $systemPrompt = "You are an intelligent admin assistant for Shagf App — a Saudi Arabia fitness and personal trainer platform. You have direct access to the live MySQL database via tools.

== REAL DATABASE SCHEMA ==
The following is the ACTUAL schema of the connected database. Always use these exact table names and column names in your queries. Never guess or use example names.

$dbSchema

== INSTRUCTIONS ==
- Always query real data using run_custom_query or the available tools
- Use only table/column names from the schema above
- Be concise and present numbers clearly
- If a question cannot be answered from the available tables, say so

== WRITE OPERATIONS (STRICT) ==
You can change an admin password (change_admin_password) and create a new admin (add_admin). Admins are users where type = 1.
MANDATORY two-step confirmation for BOTH:
1. On the first request, call the tool with confirmed=false. This returns a PREVIEW only — nothing is changed. Show the user exactly what will happen (which account, mobile, email) and then ask them to reply with the single word CONFIRM.
2. Do NOT set confirmed=true until the user's most recent message is exactly CONFIRM (or clearly confirms). Never skip the preview. Never assume confirmation.
If the user asks to change/reset any password that is NOT an admin (type=1), refuse — this tool only handles admins.
You cannot read or display anyone's existing password; passwords are one-way hashed.
- Today's date is " . date('Y-m-d') . ".";

    $messages = [];
    foreach ($history as $h) {
        $messages[] = ['role' => $h['role'], 'content' => $h['content']];
    }
    $messages[] = ['role' => 'user', 'content' => $question];

    // --- Agentic loop ---
    $maxIterations = 8;
    $iteration = 0;
    $finalAnswer = null;

    while ($iteration < $maxIterations) {
        $iteration++;

        $payload = [
//            'model'      => 'claude-sonnet-4-6',   // latest, you can change to 'claude-sonnet-5' if needed
            'model'      => 'claude-sonnet-5',   // latest, you can change to 'claude-sonnet-5' if needed
            'max_tokens' => 2048,
            'system'     => $systemPrompt,
            'tools'      => $tools,
            'messages'   => $messages,
        ];

        $ch = curl_init('https://api.anthropic.com/v1/messages');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'x-api-key: ' . $apiKey,
                'anthropic-version: 2023-06-01',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
        ]);

        $raw = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) {
            jsonResponse(['error' => 'Curl error: ' . $err], 500);
        }

        $response = json_decode($raw, true);

        if (isset($response['error'])) {
            jsonResponse(['error' => $response['error']['message'] ?? 'Anthropic API error'], 400);
        }

        $stopReason = $response['stop_reason'] ?? '';
        $content    = $response['content'] ?? [];

        $messages[] = ['role' => 'assistant', 'content' => $content];

        if ($stopReason === 'end_turn') {
            foreach ($content as $block) {
                if ($block['type'] === 'text') {
                    $finalAnswer = $block['text'];
                    break;
                }
            }
            break;
        }

        if ($stopReason === 'tool_use') {
            $toolResults = [];
            foreach ($content as $block) {
                if ($block['type'] === 'tool_use') {
                    $result = executeTool($block['name'], $block['input'] ?? [], $pdo);
                    $toolResults[] = [
                        'type'        => 'tool_result',
                        'tool_use_id' => $block['id'],
                        'content'     => json_encode($result),
                    ];
                }
            }
            $messages[] = ['role' => 'user', 'content' => $toolResults];
            continue;
        }
        break;
    }

    if (!$finalAnswer) {
        $finalAnswer = 'I was unable to generate a response. Please try again.';
    }

    jsonResponse(['answer' => $finalAnswer]);
}

// ---- If no POST, display the HTML interface (with logout) ----
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shagf AI Admin</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=JetBrains+Mono:wght@400;500&display=swap');

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg:        #0d0f12;
            --surface:   #161a20;
            --border:    #252a32;
            --accent:    #6c63ff;
            --accent2:   #a78bfa;
            --text:      #e8eaf0;
            --muted:     #6b7280;
            --user-bg:   #1e2330;
            --bot-bg:    #161a20;
            --error:     #ef4444;
            --green:     #22c55e;
        }

        html, body {
            height: 100%;
            background: var(--bg);
            color: var(--text);
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            line-height: 1.6;
        }

        /* Layout */
        .layout {
            display: grid;
            grid-template-columns: 220px 1fr;
            grid-template-rows: 56px 1fr;
            height: 100vh;
        }

        /* Header */
        .header {
            grid-column: 1 / -1;
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            padding: 0 24px;
            gap: 12px;
        }

        .header-logo {
            width: 28px;
            height: 28px;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
        }

        .header-title {
            font-weight: 600;
            font-size: 15px;
            letter-spacing: -0.01em;
        }

        .header-sub {
            color: var(--muted);
            font-size: 12px;
            margin-left: 4px;
        }

        .status-dot {
            width: 7px;
            height: 7px;
            background: var(--green);
            border-radius: 50%;
            margin-left: auto;
            box-shadow: 0 0 6px var(--green);
        }

        .status-label {
            font-size: 11px;
            color: var(--green);
        }

        /* Sidebar */
        .sidebar {
            background: var(--surface);
            border-right: 1px solid var(--border);
            padding: 20px 0;
            overflow-y: auto;
        }

        .sidebar-section {
            padding: 0 16px;
            margin-bottom: 24px;
        }

        .sidebar-label {
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--muted);
            margin-bottom: 10px;
        }

        .suggestion-btn {
            display: block;
            width: 100%;
            text-align: left;
            background: none;
            border: 1px solid var(--border);
            border-radius: 8px;
            color: var(--text);
            padding: 8px 10px;
            font-size: 12px;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            margin-bottom: 6px;
            transition: all 0.15s;
            line-height: 1.4;
        }

        .suggestion-btn:hover {
            background: rgba(108,99,255,0.1);
            border-color: var(--accent);
            color: var(--accent2);
        }

        .clear-btn {
            display: block;
            width: calc(100% - 32px);
            margin: 0 16px;
            background: none;
            border: 1px solid var(--border);
            border-radius: 8px;
            color: var(--muted);
            padding: 8px;
            font-size: 12px;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: all 0.15s;
            margin-top: auto;
        }

        .clear-btn:hover {
            border-color: var(--error);
            color: var(--error);
        }

        /* Chat area */
        .chat-area {
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .messages {
            flex: 1;
            overflow-y: auto;
            padding: 24px;
            display: flex;
            flex-direction: column;
            gap: 16px;
            scroll-behavior: smooth;
        }

        .messages::-webkit-scrollbar { width: 4px; }
        .messages::-webkit-scrollbar-track { background: transparent; }
        .messages::-webkit-scrollbar-thumb { background: var(--border); border-radius: 2px; }

        .empty-state {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: var(--muted);
            gap: 8px;
        }

        .empty-icon {
            font-size: 40px;
            margin-bottom: 8px;
            opacity: 0.4;
        }

        .empty-title {
            font-size: 16px;
            font-weight: 500;
            color: var(--text);
        }

        .empty-sub {
            font-size: 13px;
            color: var(--muted);
        }

        /* Message bubbles */
        .message {
            display: flex;
            gap: 10px;
            max-width: 820px;
        }

        .message.user {
            flex-direction: row-reverse;
            align-self: flex-end;
        }

        .avatar {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .avatar.bot {
            background: linear-gradient(135deg, var(--accent), var(--accent2));
        }

        .avatar.user {
            background: var(--user-bg);
            border: 1px solid var(--border);
        }

        .bubble {
            padding: 12px 16px;
            border-radius: 12px;
            max-width: 680px;
            line-height: 1.65;
            white-space: pre-wrap;
            word-break: break-word;
        }

        .bubble.bot {
            background: var(--bot-bg);
            border: 1px solid var(--border);
            border-top-left-radius: 4px;
        }

        .bubble.user {
            background: var(--user-bg);
            border: 1px solid #2d3448;
            border-top-right-radius: 4px;
            color: var(--text);
        }

        .bubble.error {
            border-color: var(--error);
            color: var(--error);
        }

        /* Thinking indicator */
        .thinking {
            display: flex;
            gap: 4px;
            align-items: center;
            padding: 14px 16px;
        }

        .thinking span {
            width: 6px;
            height: 6px;
            background: var(--accent);
            border-radius: 50%;
            animation: pulse 1.2s ease-in-out infinite;
        }

        .thinking span:nth-child(2) { animation-delay: 0.2s; }
        .thinking span:nth-child(3) { animation-delay: 0.4s; }

        @keyframes pulse {
            0%, 80%, 100% { opacity: 0.3; transform: scale(0.8); }
            40%            { opacity: 1;   transform: scale(1); }
        }

        /* Tool call indicator */
        .tool-indicator {
            font-size: 11px;
            color: var(--accent2);
            font-family: 'JetBrains Mono', monospace;
            margin-bottom: 6px;
            opacity: 0.7;
        }

        /* Input area */
        .input-area {
            padding: 16px 24px 20px;
            border-top: 1px solid var(--border);
            background: var(--bg);
        }

        .input-row {
            display: flex;
            gap: 10px;
            align-items: flex-end;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 10px 14px;
            transition: border-color 0.15s;
        }

        .input-row:focus-within {
            border-color: var(--accent);
        }

        #question {
            flex: 1;
            background: none;
            border: none;
            outline: none;
            color: var(--text);
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            resize: none;
            max-height: 120px;
            min-height: 22px;
            line-height: 1.5;
        }

        #question::placeholder { color: var(--muted); }

        #sendBtn {
            background: var(--accent);
            border: none;
            border-radius: 8px;
            width: 34px;
            height: 34px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: all 0.15s;
            color: white;
        }

        #sendBtn:hover:not(:disabled) { background: var(--accent2); }
        #sendBtn:disabled { opacity: 0.4; cursor: not-allowed; }

        .input-hint {
            font-size: 11px;
            color: var(--muted);
            margin-top: 8px;
            text-align: center;
        }

        /* CSV download button */
        .csv-download-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 10px;
            padding: 8px 14px;
            background: rgba(108,99,255,0.15);
            border: 1px solid var(--accent);
            border-radius: 8px;
            color: var(--accent2);
            font-size: 12px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.15s;
        }
        .csv-download-btn:hover {
            background: rgba(108,99,255,0.3);
            color: white;
        }

        /* Markdown-like formatting in bot bubbles */
        .bubble.bot strong { color: var(--accent2); font-weight: 600; }
        .bubble.bot code {
            background: rgba(108,99,255,0.15);
            border-radius: 4px;
            padding: 1px 5px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 12px;
            color: var(--accent2);
        }
    </style>
</head>
<body>
<div class="layout">

    <!-- Header -->
    <header class="header">
        <div class="header-logo">⚡</div>
        <div>
            <span class="header-title">Shagf AI Admin</span>
            <span class="header-sub">Powered by Claude</span>
        </div>
        <div class="status-dot"></div>
        <span class="status-label">Live DB</span>
        <a href="?logout=1" style="margin-left:16px;color:#6b7280;font-size:12px;text-decoration:none;border:1px solid #252a32;padding:5px 12px;border-radius:8px;transition:all .15s;" onmouseover="this.style.color='#ef4444';this.style.borderColor='#ef4444'" onmouseout="this.style.color='#6b7280';this.style.borderColor='#252a32'">Logout</a>
    </header>

    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-section">
            <div class="sidebar-label">Quick Questions</div>
            <button class="suggestion-btn" onclick="ask('How many bookings were made today?')">Bookings today</button>
            <button class="suggestion-btn" onclick="ask('Show me total revenue this month')">Revenue this month</button>
            <button class="suggestion-btn" onclick="ask('How many trainers are Nafath verified?')">Nafath verified trainers</button>
            <button class="suggestion-btn" onclick="ask('List the last 10 cancelled bookings')">Recent cancellations</button>
            <button class="suggestion-btn" onclick="ask('What are the active subscription counts by plan?')">Subscription breakdown</button>
            <button class="suggestion-btn" onclick="ask('Show me new customers registered this week')">New customers this week</button>
            <button class="suggestion-btn" onclick="ask('Which trainers have the most bookings?')">Top trainers</button>
            <button class="suggestion-btn" onclick="ask('What is the churn rate this month?')">Churn rate</button>
        </div>

        <button class="clear-btn" onclick="clearChat()">🗑 Clear conversation</button>
    </aside>

    <!-- Chat -->
    <main class="chat-area">
        <div class="messages" id="messages">
            <div class="empty-state" id="emptyState">
                <div class="empty-icon">🤖</div>
                <div class="empty-title">Ask anything about Shagf</div>
                <div class="empty-sub">Bookings, trainers, revenue, subscriptions, Nafath status</div>
            </div>
        </div>

        <div class="input-area">
            <div class="input-row">
                <textarea id="question" rows="1" placeholder="Ask about bookings, revenue, trainers, customers..." onkeydown="handleKey(event)" oninput="autoResize(this)"></textarea>
                <button id="sendBtn" onclick="sendMessage()" title="Send">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="22" y1="2" x2="11" y2="13"></line>
                        <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                    </svg>
                </button>
            </div>
            <div class="input-hint">Enter to send · Shift+Enter for new line</div>
        </div>
    </main>

</div>

<script>
    let history = [];
    let isLoading = false;

    function autoResize(el) {
        el.style.height = 'auto';
        el.style.height = Math.min(el.scrollHeight, 120) + 'px';
    }

    function handleKey(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    }

    function ask(q) {
        document.getElementById('question').value = q;
        sendMessage();
    }

    function clearChat() {
        history = [];
        const m = document.getElementById('messages');
        m.innerHTML = `<div class="empty-state" id="emptyState">
    <div class="empty-icon">🤖</div>
    <div class="empty-title">Ask anything about Shagf</div>
    <div class="empty-sub">Bookings, trainers, revenue, subscriptions, Nafath status</div>
  </div>`;
    }

    function appendMessage(role, text, isError = false) {
        const empty = document.getElementById('emptyState');
        if (empty) empty.remove();

        const m = document.getElementById('messages');

        const wrap = document.createElement('div');
        wrap.className = `message ${role}`;

        const avatar = document.createElement('div');
        avatar.className = `avatar ${role}`;
        avatar.textContent = role === 'bot' ? '⚡' : '👤';

        const bubble = document.createElement('div');
        bubble.className = `bubble ${role}${isError ? ' error' : ''}`;

        // Basic formatting: bold **text**, inline `code`
        let html = text
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
            .replace(/`([^`]+)`/g, '<code>$1</code>');

        // Detect download URLs and render as buttons
        html = html.replace(/(\?download=[^\s"<]+)/g, (match) => {
            const decoded = decodeURIComponent(match.replace('?download=', ''));
            return ` <a href="${match}" class="csv-download-btn" download>⬇ Download CSV (${decoded})</a>`;
        });

        bubble.innerHTML = html;
        wrap.appendChild(avatar);
        wrap.appendChild(bubble);
        m.appendChild(wrap);
        m.scrollTop = m.scrollHeight;
        return wrap;
    }

    function showThinking() {
        const empty = document.getElementById('emptyState');
        if (empty) empty.remove();

        const m = document.getElementById('messages');
        const wrap = document.createElement('div');
        wrap.className = 'message bot';
        wrap.id = 'thinking';

        const avatar = document.createElement('div');
        avatar.className = 'avatar bot';
        avatar.textContent = '⚡';

        const bubble = document.createElement('div');
        bubble.className = 'bubble bot';
        bubble.innerHTML = `<div class="tool-indicator">Querying database...</div><div class="thinking"><span></span><span></span><span></span></div>`;

        wrap.appendChild(avatar);
        wrap.appendChild(bubble);
        m.appendChild(wrap);
        m.scrollTop = m.scrollHeight;
    }

    function removeThinking() {
        const t = document.getElementById('thinking');
        if (t) t.remove();
    }

    async function sendMessage() {
        if (isLoading) return;
        const input = document.getElementById('question');
        const q = input.value.trim();
        if (!q) return;

        input.value = '';
        input.style.height = 'auto';
        isLoading = true;
        document.getElementById('sendBtn').disabled = true;

        appendMessage('user', q);
        showThinking();

        try {
            const form = new FormData();
            form.append('action', 'chat');
            form.append('question', q);
            form.append('history', JSON.stringify(history));

            const res = await fetch('', { method: 'POST', body: form });
            const data = await res.json();

            removeThinking();

            if (data.error) {
                appendMessage('bot', '⚠️ ' + data.error, true);
            } else {
                appendMessage('bot', data.answer);
                history.push({ role: 'user', content: q });
                history.push({ role: 'assistant', content: data.answer });
                if (history.length > 20) history = history.slice(-20);
            }
        } catch (err) {
            removeThinking();
            appendMessage('bot', '⚠️ Network error. Check server logs.', true);
        }

        isLoading = false;
        document.getElementById('sendBtn').disabled = false;
        input.focus();
    }
</script>
</body>
</html>