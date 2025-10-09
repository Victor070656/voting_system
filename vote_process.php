<?php
require_once 'includes/auth.php';
require_once 'config/database.php';
ini_set('display_errors', 1);
error_reporting(E_ALL);

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $election_type = isset($_POST['election_type']) ? $_POST['election_type'] : '';
    $election_type_id = isset($_POST['election_type_id']) ? intval($_POST['election_type_id']) : 0;

    if (!in_array($election_type, ['sug', 'departmental']) || $election_type_id <= 0) {
        header('Location: election_dashboard.php?error=invalid_election');
        exit();
    }

    // Check if user can vote in this election
    if (!$auth->canVoteIn($election_type)) {
        header('Location: results.php?type=' . $election_type . '&error=already_voted');
        exit();
    }

    $database = new Database();
    $conn = $database->getConnection();

    try {
        // Start transaction
        $conn->autocommit(false);

        $user_id = $_SESSION['user_id'];
        $votes_cast = 0;

        // Get positions for this election type and department (if departmental)
        if ($election_type === 'sug') {
            $positionQuery = "SELECT DISTINCT position FROM candidates WHERE election_type_id = ? ORDER BY position";
            $positionStmt = $conn->prepare($positionQuery);
            $positionStmt->bind_param('i', $election_type_id);
        } else {
            $positionQuery = "SELECT DISTINCT position FROM candidates WHERE election_type_id = ? AND department = ? ORDER BY position";
            $positionStmt = $conn->prepare($positionQuery);
            $positionStmt->bind_param('is', $election_type_id, $_SESSION['department']);
        }

        $positionStmt->execute();
        $result = $positionStmt->get_result();
        $positions = [];
        while ($row = $result->fetch_array(MYSQLI_NUM)) {
            $positions[] = $row[0];
        }

        // Process votes for each position
        foreach ($positions as $position) {
            $vote_field = 'vote_' . strtolower(str_replace([' ', '/'], '_', $position));

            if (isset($_POST[$vote_field]) && !empty($_POST[$vote_field])) {
                $candidate_id = intval($_POST[$vote_field]);

                // Verify candidate exists and belongs to this position and election type
                if ($election_type === 'sug') {
                    $candidateQuery = "SELECT id FROM candidates WHERE id = ? AND position = ? AND election_type_id = ?";
                    $candidateStmt = $conn->prepare($candidateQuery);
                    $candidateStmt->bind_param('isi', $candidate_id, $position, $election_type_id);
                } else {
                    $candidateQuery = "SELECT id FROM candidates WHERE id = ? AND position = ? AND election_type_id = ? AND department = ?";
                    $candidateStmt = $conn->prepare($candidateQuery);
                    $candidateStmt->bind_param('isis', $candidate_id, $position, $election_type_id, $_SESSION['department']);
                }

                $candidateStmt->execute();
                $candidateResult = $candidateStmt->get_result();

                if ($candidateResult->num_rows > 0) {
                    // Insert vote
                    $voteQuery = "INSERT INTO votes (user_id, candidate_id, position, election_type_id) VALUES (?, ?, ?, ?)";
                    $voteStmt = $conn->prepare($voteQuery);
                    $voteStmt->bind_param('iisi', $user_id, $candidate_id, $position, $election_type_id);
                    $voteStmt->execute();

                    // Update candidate vote count
                    $updateQuery = "UPDATE candidates SET vote_count = vote_count + 1 WHERE id = ?";
                    $updateStmt = $conn->prepare($updateQuery);
                    $updateStmt->bind_param('i', $candidate_id);
                    $updateStmt->execute();

                    $votes_cast++;
                }
            }
        }

        if ($votes_cast > 0) {
            // Mark user as voted for this election type
            if ($election_type === 'sug') {
                $userUpdateQuery = "UPDATE users SET has_voted_sug = TRUE WHERE id = ?";
                $_SESSION['has_voted_sug'] = true;
            } else {
                $userUpdateQuery = "UPDATE users SET has_voted_departmental = TRUE WHERE id = ?";
                $_SESSION['has_voted_departmental'] = true;
            }

            $userUpdateStmt = $conn->prepare($userUpdateQuery);
            $userUpdateStmt->bind_param('i', $user_id);
            $userUpdateStmt->execute();

            // Commit transaction
            $conn->commit();
            $conn->autocommit(true);

            header('Location: results.php?type=' . $election_type . '&success=voted');
            exit();
        } else {
            // Rollback transaction
            $conn->rollback();
            $conn->autocommit(true);
            header('Location: voting.php?type=' . $election_type . '&error=no_votes');
            exit();
        }

    } catch (Exception $e) {
        // Rollback transaction
        $conn->rollback();
        $conn->autocommit(true);
        header('Location: voting.php?type=' . $election_type . '&error=system');
        exit();
    }
} else {
    header('Location: election_dashboard.php');
    exit();
}
?>