<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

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
        $conn->beginTransaction();

        $user_id = $_SESSION['user_id'];
        $votes_cast = 0;

        // Get positions for this election type and department (if departmental)
        if ($election_type === 'sug') {
            $positionQuery = "SELECT DISTINCT position FROM candidates WHERE election_type_id = :election_type_id ORDER BY position";
            $positionStmt = $conn->prepare($positionQuery);
            $positionStmt->bindParam(':election_type_id', $election_type_id);
        } else {
            $positionQuery = "SELECT DISTINCT position FROM candidates WHERE election_type_id = :election_type_id AND department = :department ORDER BY position";
            $positionStmt = $conn->prepare($positionQuery);
            $positionStmt->bindParam(':election_type_id', $election_type_id);
            $positionStmt->bindParam(':department', $_SESSION['department']);
        }

        $positionStmt->execute();
        $positions = $positionStmt->fetchAll(PDO::FETCH_COLUMN);

        // Process votes for each position
        foreach ($positions as $position) {
            $vote_field = 'vote_' . strtolower(str_replace([' ', '/'], '_', $position));

            if (isset($_POST[$vote_field]) && !empty($_POST[$vote_field])) {
                $candidate_id = intval($_POST[$vote_field]);

                // Verify candidate exists and belongs to this position and election type
                if ($election_type === 'sug') {
                    $candidateQuery = "SELECT id FROM candidates WHERE id = :candidate_id AND position = :position AND election_type_id = :election_type_id";
                    $candidateStmt = $conn->prepare($candidateQuery);
                    $candidateStmt->bindParam(':candidate_id', $candidate_id);
                    $candidateStmt->bindParam(':position', $position);
                    $candidateStmt->bindParam(':election_type_id', $election_type_id);
                } else {
                    $candidateQuery = "SELECT id FROM candidates WHERE id = :candidate_id AND position = :position AND election_type_id = :election_type_id AND department = :department";
                    $candidateStmt = $conn->prepare($candidateQuery);
                    $candidateStmt->bindParam(':candidate_id', $candidate_id);
                    $candidateStmt->bindParam(':position', $position);
                    $candidateStmt->bindParam(':election_type_id', $election_type_id);
                    $candidateStmt->bindParam(':department', $_SESSION['department']);
                }

                $candidateStmt->execute();

                if ($candidateStmt->rowCount() > 0) {
                    // Insert vote
                    $voteQuery = "INSERT INTO votes (user_id, candidate_id, position, election_type_id) VALUES (:user_id, :candidate_id, :position, :election_type_id)";
                    $voteStmt = $conn->prepare($voteQuery);
                    $voteStmt->bindParam(':user_id', $user_id);
                    $voteStmt->bindParam(':candidate_id', $candidate_id);
                    $voteStmt->bindParam(':position', $position);
                    $voteStmt->bindParam(':election_type_id', $election_type_id);
                    $voteStmt->execute();

                    // Update candidate vote count
                    $updateQuery = "UPDATE candidates SET vote_count = vote_count + 1 WHERE id = :candidate_id";
                    $updateStmt = $conn->prepare($updateQuery);
                    $updateStmt->bindParam(':candidate_id', $candidate_id);
                    $updateStmt->execute();

                    $votes_cast++;
                }
            }
        }

        if ($votes_cast > 0) {
            // Mark user as voted for this election type
            if ($election_type === 'sug') {
                $userUpdateQuery = "UPDATE users SET has_voted_sug = TRUE WHERE id = :user_id";
                $_SESSION['has_voted_sug'] = true;
            } else {
                $userUpdateQuery = "UPDATE users SET has_voted_departmental = TRUE WHERE id = :user_id";
                $_SESSION['has_voted_departmental'] = true;
            }

            $userUpdateStmt = $conn->prepare($userUpdateQuery);
            $userUpdateStmt->bindParam(':user_id', $user_id);
            $userUpdateStmt->execute();

            // Commit transaction
            $conn->commit();

            header('Location: results.php?type=' . $election_type . '&success=voted');
            exit();
        } else {
            // Rollback transaction
            $conn->rollback();
            header('Location: voting.php?type=' . $election_type . '&error=no_votes');
            exit();
        }

    } catch (Exception $e) {
        // Rollback transaction
        $conn->rollback();
        header('Location: voting.php?type=' . $election_type . '&error=system');
        exit();
    }
} else {
    header('Location: election_dashboard.php');
    exit();
}
?>