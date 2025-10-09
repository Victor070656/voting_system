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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['candidate_id'])) {
    $candidateId = intval($_POST['candidate_id']);

    $database = new Database();
    $conn = $database->getConnection();

    // First, check if the candidate exists
    $checkStmt = $conn->prepare("SELECT full_name FROM candidates WHERE id = ?");
    $checkStmt->bind_param("i", $candidateId);
    $checkStmt->execute();
    $result = $checkStmt->get_result();

    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Candidate not found']);
        exit();
    }

    $candidate = $result->fetch_assoc();

    // Delete the candidate
    $deleteStmt = $conn->prepare("DELETE FROM candidates WHERE id = ?");
    $deleteStmt->bind_param("i", $candidateId);

    if ($deleteStmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Candidate "' . htmlspecialchars($candidate['full_name']) . '" deleted successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to delete candidate: ' . $conn->error
        ]);
    }

    $deleteStmt->close();
    $checkStmt->close();
    $conn->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>
