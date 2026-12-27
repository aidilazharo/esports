<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/invitation_candidates.php';

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('CREATE TABLE schools (
    id INTEGER PRIMARY KEY, school_code TEXT, school_name TEXT, state TEXT,
    contact_email TEXT, jpn INTEGER, suppress_school_email INTEGER,
    unsubscribed INTEGER, download_file INTEGER, invite_email INTEGER, invite_date TEXT
)');
$pdo->exec('CREATE TABLE students (id INTEGER PRIMARY KEY, school_id INTEGER, membership_status TEXT)');
$insert = $pdo->prepare('INSERT INTO schools VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
$fixtures = [
    [1, 'P1', 'Pahang', 'Pahang', 'one@example.test', 1, 0, 0, 0, 0, null],
    [2, 'S1', 'Selangor', 'Selangor', 'two@example.test', 1, 0, 0, 0, 0, null],
    [3, 'J1', 'Has student', 'Johor', 'three@example.test', 1, 0, 0, 0, 0, null],
    [4, 'J2', 'JPN disabled', 'Johor', 'four@example.test', 0, 0, 0, 0, 0, null],
    [5, 'J3', 'Suppressed', 'Johor', 'five@example.test', 1, 1, 0, 0, 0, null],
    [6, 'J4', 'Unsubscribed', 'Johor', 'six@example.test', 1, 0, 1, 0, 0, null],
    [7, 'J5', 'Downloaded', 'Johor', 'seven@example.test', 1, 0, 0, 1, 0, null],
    [8, 'J6', 'No email', 'Johor', '', 1, 0, 0, 0, 0, null],
    [9, 'J7', 'Recently sent', 'Johor', 'nine@example.test', 1, 0, 0, 0, 1, '2999-01-01'],
    [10, 'J8', 'Old invitation', 'Johor', 'ten@example.test', 1, 0, 0, 0, 1, '2000-01-01'],
];
foreach ($fixtures as $fixture) $insert->execute($fixture);
$pdo->exec("INSERT INTO students (id, school_id, membership_status) VALUES (1, 3, 'pending')");

// Translate only the MySQL-specific date expression; exercise the actual selector.
$mysqlDate = 'DATE_SUB(DATE(UTC_TIMESTAMP() + INTERVAL 8 HOUR), INTERVAL 14 DAY)';
$sqliteDate = "DATE('now', '+8 hours', '-14 days')";
$sql = invitationCandidateSql(' AND COALESCE(suppress_school_email, 0) = 0');
$sqliteSql = str_replace($mysqlDate, $sqliteDate, $sql, $replacements);
if ($replacements !== 1) throw new RuntimeException('Expected MySQL date expression not found');
$ids = array_map('intval', $pdo->query($sqliteSql)->fetchAll(PDO::FETCH_COLUMN));
if ($ids !== [1, 2, 10]) throw new RuntimeException('Unexpected candidate schools: ' . implode(',', $ids));
if (!invitationSchoolHasStudents($pdo, 3) || invitationSchoolHasStudents($pdo, 2)) {
    throw new RuntimeException('Student existence check is incorrect');
}
$pdo->exec("INSERT INTO students (id, school_id, membership_status) VALUES (2, 2, 'inactive')");
$ids = array_map('intval', $pdo->query($sqliteSql)->fetchAll(PDO::FETCH_COLUMN));
if ($ids !== [1, 10] || !invitationSchoolHasStudents($pdo, 2)) {
    throw new RuntimeException('A new registration did not remove the school from the queue');
}
$pdo->exec('CREATE TABLE addresses (id INTEGER PRIMARY KEY, contact_email TEXT)');
$address = $pdo->prepare('INSERT INTO addresses (id, contact_email) VALUES (?, ?)');
for ($i = 1; $i <= 101; $i++) $address->execute([$i, 'invalid-address']);
$address->execute([102, 'eligible@example.test']);
$candidate = invitationFirstValidCandidate($pdo->query('SELECT id, contact_email FROM addresses ORDER BY id'));
if (!$candidate || (int) $candidate['id'] !== 102) {
    throw new RuntimeException('Invalid addresses blocked a later eligible school');
}
echo "Invitation candidates respect zero students, all states and existing safeguards.\n";
