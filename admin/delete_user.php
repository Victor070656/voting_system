<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

$auth = new Auth();
if (!$auth->isAdminLoggedIn()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $userId = intval($_POST['user_id']);

    $database = new Database();
    $conn = $database->getConnection();

    // First, check if the user exists
    $checkStmt = $conn->prepare("SELECT full_name, matric_number FROM users WHERE id = ?");
    $checkStmt->bind_param("i", $userId);
    $checkStmt->execute();
    $result = $checkStmt->get_result();

    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit();
    }

    $user = $result->fetch_assoc();

    // Delete associated votes first (foreign key constraint)
    $deleteVotesStmt = $conn->prepare("DELETE FROM votes WHERE user_id = ?");
    $deleteVotesStmt->bind_param("i", $userId);
    $deleteVotesStmt->execute();
    $deleteVotesStmt->close();

    // Delete the user
    $deleteStmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $deleteStmt->bind_param("i", $userId);

    if ($deleteStmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'User "' . htmlspecialchars($user['full_name']) . '" (' . htmlspecialchars($user['matric_number']) . ') deleted successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to delete user: ' . $conn->error
        ]);
    }

    $deleteStmt->close();
    $checkStmt->close();
    $conn->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>
