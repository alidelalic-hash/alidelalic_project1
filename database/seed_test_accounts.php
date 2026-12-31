<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "CLI only.\n";
    exit(1);
}

// Passwords come from the arguments, or else from test_accounts.txt (ignored by Git).
if ($argc === 3) {
    $adminPassword = (string) $argv[1];
    $memberPassword = (string) $argv[2];
} else {
    $file = __DIR__ . '/test_accounts.txt';
    $text = is_file($file) ? file_get_contents($file) : '';
    if (!preg_match('/^admin_password=(\S+)/m', $text, $admin)
        || !preg_match('/^member_password=(\S+)/m', $text, $member)) {
        echo "Add database\\test_accounts.txt or pass: <admin_password> <member_password>\n";
        exit(1);
    }
    $adminPassword = $admin[1];
    $memberPassword = $member[1];
}

$validatePassword = function ($password) {
    if (strlen($password) < 8 || strlen($password) > 128
        || !preg_match('/[A-Za-z]/', $password)
        || !preg_match('/\d/', $password)) {
        return false;
    }
    return true;
};
if (!$validatePassword($adminPassword) || !$validatePassword($memberPassword)) {
    echo "Passwords must contain 8 to 128 characters, a letter, and a number.\n";
    exit(1);
}

require_once dirname(__DIR__) . '/backend/rest/dao/Database.php';
$connection = Database::getConnection();

$accounts = [
    [
        'name' => 'Test Admin',
        'role' => 'admin',
        'username' => 'test_admin',
        'email' => 'test.admin@example.com',
        'phone' => '+38760000001',
        'password' => 123
    ],
    [
        'name' => 'Test Member',
        'role' => 'member',
        'username' => 'test_member',
        'email' => 'test.member@example.com',
        'phone' => '+38760000002',
        'password' => 1234
    ]
];

// Never take over an account that someone else registered with these usernames.
$check = $connection->prepare('SELECT `email` FROM `users` WHERE `username` = :username LIMIT 1');
foreach ($accounts as $account) {
    $check->execute(['username' => $account['username']]);
    $email = $check->fetchColumn();
    if ($email !== false && strtolower($email) !== $account['email']) {
        echo "Stopped: username {$account['username']} belongs to another account. Nothing was changed.\n";
        exit(1);
    }
}

foreach ($accounts as $account) {
    $statement = $connection->prepare(
        'INSERT INTO `users`
            (`name`, `role`, `username`, `email`, `phone`, `password_hash`, `created_at`, `is_banned`)
         VALUES
            (:name, :role, :username, :email, :phone, :password_hash, :created_at, 0)
         ON DUPLICATE KEY UPDATE
            `name` = VALUES(`name`),
            `role` = VALUES(`role`),
            `phone` = VALUES(`phone`),
            `password_hash` = VALUES(`password_hash`),
            `is_banned` = 0'
    );
    $statement->execute([
        'name' => $account['name'],
        'role' => $account['role'],
        'username' => $account['username'],
        'email' => $account['email'],
        'phone' => $account['phone'],
        'password_hash' => password_hash($account['password'], PASSWORD_DEFAULT),
        'created_at' => date('Y-m-d')
    ]);
}

echo "Test accounts seeded safely.\n";
