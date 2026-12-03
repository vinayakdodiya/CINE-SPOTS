<?php
/**
 * Seeds default CineSpots accounts into the MySQL users table if they do not exist.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

$pdo = getDBConnection();

$defaultUsers = [
    [
        'first_name' => 'Rahul',
        'last_name'  => 'Sharma',
        'full_name'  => 'Rahul Sharma',
        'email'      => 'user@gmail.com',
        'phone'      => '9876543210',
        'address'    => 'Mumbai, Maharashtra',
        'password'   => 'user@123',
        'role'       => 'user',
    ],
    [
        'first_name' => 'Marcus',
        'last_name'  => 'Vance',
        'full_name'  => 'Marcus Vance',
        'email'      => 'provider@gmail.com',
        'phone'      => '9820123456',
        'address'    => 'Lower Parel, Mumbai',
        'password'   => 'provider@123',
        'role'       => 'provider',
    ],
    [
        'first_name' => 'Sarah',
        'last_name'  => 'Jenkins',
        'full_name'  => 'Sarah Jenkins',
        'email'      => 'admin@gmail.com',
        'phone'      => '9810045678',
        'address'    => 'CineSpots HQ, Mumbai',
        'password'   => 'admin@123',
        'role'       => 'admin',
    ],
];

$checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
$insertStmt = $pdo->prepare(
    'INSERT INTO users (first_name, last_name, full_name, email, phone, address, password_hash, role, status)
     VALUES (:first_name, :last_name, :full_name, :email, :phone, :address, :password_hash, :role, :status)'
);

$inserted = 0;
foreach ($defaultUsers as $account) {
    $checkStmt->execute(['email' => $account['email']]);
    if ($checkStmt->fetch()) {
        continue;
    }

    $insertStmt->execute([
        'first_name'    => $account['first_name'],
        'last_name'     => $account['last_name'],
        'full_name'     => $account['full_name'],
        'email'         => $account['email'],
        'phone'         => $account['phone'],
        'address'       => $account['address'],
        'password_hash' => password_hash($account['password'], PASSWORD_DEFAULT),
        'role'          => $account['role'],
        'status'        => 'active',
    ]);
    $inserted++;
}

if (PHP_SAPI === 'cli') {
    echo "Seed complete. Inserted {$inserted} account(s).\n";
}
