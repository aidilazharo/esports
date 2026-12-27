<?php
declare(strict_types=1);

/** Return the existing invitation queue across states for schools with no students. */
function invitationCandidateSql(string $schoolEmailGate): string
{
    return 'SELECT s.id, s.school_code, s.school_name, s.contact_email, s.state,
                   s.download_file, s.invite_email, s.invite_date, s.unsubscribed,
                   COALESCE(s.jpn, 0) AS jpn
            FROM schools s
            WHERE COALESCE(s.jpn, 0) = 1
            ' . $schoolEmailGate . '
              AND NOT EXISTS (SELECT 1 FROM students st WHERE st.school_id = s.id)
              AND COALESCE(s.unsubscribed, 0) = 0
              AND COALESCE(s.download_file, 0) = 0
              AND (
                   COALESCE(s.invite_email, 0) = 0
                   OR s.invite_date IS NULL
                   OR DATE(s.invite_date) < DATE_SUB(DATE(UTC_TIMESTAMP() + INTERVAL 8 HOUR), INTERVAL 14 DAY)
              )
              AND s.contact_email IS NOT NULL
              AND TRIM(s.contact_email) <> \'\'
            ORDER BY CASE
                         WHEN COALESCE(s.invite_email, 0) = 0 OR s.invite_date IS NULL THEN 0
                         ELSE 1
                     END,
                     s.invite_date ASC,
                     s.id ASC';
}

/** Skip invalid addresses without letting a fixed candidate limit block the queue. */
function invitationFirstValidCandidate(PDOStatement $stmt): ?array
{
    while ($candidate = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $email = trim((string) ($candidate['contact_email'] ?? ''));
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $candidate;
        }
    }
    return null;
}

/** Count every registered student, irrespective of status or year. */
function invitationSchoolHasStudents(PDO $pdo, int $schoolId): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM students WHERE school_id = ? LIMIT 1');
    $stmt->execute([$schoolId]);
    return $stmt->fetchColumn() !== false;
}
