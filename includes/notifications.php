<?php
function getNotificationCount($conn, $user_id, $hours = 1) {
    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM audit_log WHERE timestamp >= NOW() - INTERVAL ? HOUR");
    $stmt->bind_param("i", $hours);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $result['cnt'];
}

function logAction($conn, $user_id, $action) {
    $stmt = $conn->prepare("INSERT INTO audit_log (user_id, action, timestamp) VALUES (?, ?, NOW())");
    $stmt->bind_param("is", $user_id, $action);
    $stmt->execute();
    $stmt->close();
}

function getRecentNotifications($conn, $limit = 5) {
    $stmt = $conn->prepare("
        SELECT al.id, u.name, al.action, al.timestamp 
        FROM audit_log al 
        JOIN users u ON al.user_id = u.id 
        ORDER BY al.timestamp DESC 
        LIMIT ?
    ");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    return $result;
}
?>
