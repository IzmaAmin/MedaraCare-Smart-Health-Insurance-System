<?php

function calculateFraudScore($conn, $policy_number, $amount, $treatment)
{
    $score = 0;

    // 1. Check policy exists
    $stmt = $conn->prepare("SELECT * FROM policies WHERE policy_number=?");
    $stmt->bind_param("s", $policy_number);
    $stmt->execute();
    $policy = $stmt->get_result();
    
    if ($policy->num_rows == 0) {
        $score += 40;
        $stmt->close();
        return $score;
    }

    $policyData = $policy->fetch_assoc();
    $stmt->close();

    // 2. Check policy active
    if ($policyData['status'] != 'active') {
        $score += 30;
    }

    // 3. Coverage check
    if ($amount > $policyData['coverage_amount']) {
        $score += 40;
    }

    // 4. Duplicate claim check
    $stmt = $conn->prepare("SELECT * FROM claims WHERE policy_number=? AND treatment=?");
    $stmt->bind_param("ss", $policy_number, $treatment);
    $stmt->execute();
    $duplicate = $stmt->get_result();

    if ($duplicate->num_rows > 0) {
        $score += 30;
    }
    $stmt->close();

    // 5. Frequent claims (last 30 days)
    $stmt = $conn->prepare("SELECT * FROM claims WHERE policy_number=? AND date_created >= NOW() - INTERVAL 30 DAY");
    $stmt->bind_param("s", $policy_number);
    $stmt->execute();
    $freq = $stmt->get_result();

    if ($freq->num_rows > 3) {
        $score += 25;
    }
    $stmt->close();

    return $score;
}
?>