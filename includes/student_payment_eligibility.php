<?php
declare(strict_types=1);

const STUDENT_PAYMENT_MINIMUM_REGISTRATIONS=30;

/** The enrolment threshold concerns registered students, not active memberships. */
function studentPaymentEligibilityFromCount(int $count,bool $previousMembership=false): array
{
    $count=max(0,$count);
    return ['registered'=>$count,'required'=>STUDENT_PAYMENT_MINIMUM_REGISTRATIONS,
        'remaining'=>max(0,STUDENT_PAYMENT_MINIMUM_REGISTRATIONS-$count),
        'renewal'=>$previousMembership,'allowed'=>$previousMembership||$count>=STUDENT_PAYMENT_MINIMUM_REGISTRATIONS];
}

/** Always evaluate current database values; never authorize payment using JSON snapshots. */
function studentPaymentEligibility(PDO $pdo,int $studentId): array
{
    $stmt=$pdo->prepare("SELECT st.school_id,st.membership_activation_paid_at,st.membership_next_due_at,
        EXISTS(SELECT 1 FROM payments p WHERE p.student_id=st.id AND p.payment_type='annual_membership' AND p.status='paid') AS has_paid,
        (SELECT COUNT(*) FROM students s WHERE s.school_id=st.school_id) AS registered_count
        FROM students st WHERE st.id=? LIMIT 1");
    $stmt->execute([$studentId]);
    $row=$stmt->fetch(PDO::FETCH_ASSOC);
    if(!$row||(int)$row['school_id']<=0)throw new RuntimeException('Unable to confirm school registration eligibility.');
    $previous=!empty($row['membership_activation_paid_at'])||!empty($row['membership_next_due_at'])||!empty($row['has_paid']);
    return studentPaymentEligibilityFromCount((int)$row['registered_count'],$previous);
}
