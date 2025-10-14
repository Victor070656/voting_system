<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

$auth = new Auth();
if (!$auth->isAdminLoggedIn()) {
    header('Location: index.php');
    exit();
}

$database = new Database();
$conn = $database->getConnection();

// Get export type from URL parameter
$exportType = isset($_GET['type']) ? $_GET['type'] : '';
if (!in_array($exportType, ['sug', 'departmental'])) {
    header('Location: results.php');
    exit();
}

// Set headers for CSV download
$filename = 'election_results_' . $exportType . '_' . date('Y-m-d_H-i-s') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Create output stream
$output = fopen('php://output', 'w');

// Add BOM for proper UTF-8 encoding in Excel
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

if ($exportType === 'sug') {
    // Export SUG results

    // Write header
    fputcsv($output, ['SUG ELECTION RESULTS']);
    fputcsv($output, ['Generated on: ' . date('Y-m-d H:i:s')]);
    fputcsv($output, []); // Empty line

    // Get SUG statistics
    $sugStatsQuery = "SELECT
                         COUNT(*) as total_voters,
                         SUM(CASE WHEN has_voted_sug = 1 THEN 1 ELSE 0 END) as voted_count
                     FROM users";
    $sugStatsStmt = $conn->prepare($sugStatsQuery);
    $sugStatsStmt->execute();
    $result = $sugStatsStmt->get_result();
    $sugStats = $result->fetch_assoc();
    $sugTurnout = $sugStats['total_voters'] > 0 ? round(($sugStats['voted_count'] / $sugStats['total_voters']) * 100, 1) : 0;

    // Write statistics
    fputcsv($output, ['OVERALL STATISTICS']);
    fputcsv($output, ['Total Eligible Voters', $sugStats['total_voters']]);
    fputcsv($output, ['Total Votes Cast', $sugStats['voted_count']]);
    fputcsv($output, ['Turnout Percentage', $sugTurnout . '%']);
    fputcsv($output, []); // Empty line

    // Get SUG candidates grouped by position
    $sugQuery = "SELECT c.*,
                 (SELECT COUNT(*) FROM votes v WHERE v.candidate_id = c.id) as actual_votes
                 FROM candidates c
                 WHERE c.election_type_id = 1
                 ORDER BY c.position, c.vote_count DESC, c.full_name";
    $sugStmt = $conn->prepare($sugQuery);
    $sugStmt->execute();
    $result = $sugStmt->get_result();
    $sugCandidates = $result->fetch_all(MYSQLI_ASSOC);

    // Group by position
    $candidatesByPosition = [];
    $totalVotesByPosition = [];
    foreach ($sugCandidates as $candidate) {
        $position = $candidate['position'];
        if (!isset($totalVotesByPosition[$position])) {
            $totalVotesByPosition[$position] = 0;
        }
        $totalVotesByPosition[$position] += $candidate['vote_count'];
        $candidatesByPosition[$position][] = $candidate;
    }

    // Write results by position
    fputcsv($output, ['RESULTS BY POSITION']);
    fputcsv($output, []); // Empty line

    foreach ($candidatesByPosition as $position => $candidates) {
        fputcsv($output, ['POSITION: ' . $position]);
        fputcsv($output, ['Rank', 'Candidate Name', 'Votes', 'Percentage', 'Status']);

        foreach ($candidates as $index => $candidate) {
            $percentage = $totalVotesByPosition[$position] > 0
                ? round(($candidate['vote_count'] / $totalVotesByPosition[$position]) * 100, 1)
                : 0;
            $status = ($index === 0 && $candidate['vote_count'] > 0) ? 'Leading' : 'Trailing';

            fputcsv($output, [
                '#' . ($index + 1),
                $candidate['full_name'],
                $candidate['vote_count'],
                $percentage . '%',
                $status
            ]);
        }

        fputcsv($output, []); // Empty line after each position
    }

} else {
    // Export Departmental (Level-based) results

    // Write header
    fputcsv($output, ['LEVEL-BASED ELECTION RESULTS']);
    fputcsv($output, ['Generated on: ' . date('Y-m-d H:i:s')]);
    fputcsv($output, []); // Empty line

    // Get all department-level combinations
    $deptQuery = "SELECT DISTINCT department, level FROM candidates WHERE election_type_id = 2 ORDER BY department, level";
    $deptStmt = $conn->prepare($deptQuery);
    $deptStmt->execute();
    $result = $deptStmt->get_result();
    $deptLevels = $result->fetch_all(MYSQLI_ASSOC);

    if (empty($deptLevels)) {
        fputcsv($output, ['No level-based election results available.']);
    } else {
        foreach ($deptLevels as $deptLevel) {
            $department = $deptLevel['department'];
            $level = $deptLevel['level'];

            // Write department-level header
            fputcsv($output, ['DEPARTMENT: ' . $department . ' - LEVEL: ' . $level]);
            fputcsv($output, []); // Empty line

            // Get statistics for this level
            $deptStatsQuery = "SELECT
                                 COUNT(*) as total_voters,
                                 SUM(CASE WHEN has_voted_departmental = 1 THEN 1 ELSE 0 END) as voted_count
                             FROM users
                             WHERE department = ? AND level = ?";
            $deptStatsStmt = $conn->prepare($deptStatsQuery);
            $deptStatsStmt->bind_param('ss', $department, $level);
            $deptStatsStmt->execute();
            $result = $deptStatsStmt->get_result();
            $deptStats = $result->fetch_assoc();
            $deptTurnout = $deptStats['total_voters'] > 0 ? round(($deptStats['voted_count'] / $deptStats['total_voters']) * 100, 1) : 0;

            // Write statistics
            fputcsv($output, ['Statistics']);
            fputcsv($output, ['Eligible Voters', $deptStats['total_voters']]);
            fputcsv($output, ['Votes Cast', $deptStats['voted_count']]);
            fputcsv($output, ['Turnout', $deptTurnout . '%']);
            fputcsv($output, []); // Empty line

            // Get candidates for this level
            $deptCandidatesQuery = "SELECT c.*,
                                     (SELECT COUNT(*) FROM votes v WHERE v.candidate_id = c.id) as actual_votes
                                     FROM candidates c
                                     WHERE c.election_type_id = 2 AND c.department = ? AND c.level = ?
                                     ORDER BY c.position, c.vote_count DESC, c.full_name";
            $deptCandidatesStmt = $conn->prepare($deptCandidatesQuery);
            $deptCandidatesStmt->bind_param('ss', $department, $level);
            $deptCandidatesStmt->execute();
            $result = $deptCandidatesStmt->get_result();
            $deptCandidates = $result->fetch_all(MYSQLI_ASSOC);

            // Group by position
            $candidatesByPosition = [];
            $totalVotesByPosition = [];
            foreach ($deptCandidates as $candidate) {
                $position = $candidate['position'];
                if (!isset($totalVotesByPosition[$position])) {
                    $totalVotesByPosition[$position] = 0;
                }
                $totalVotesByPosition[$position] += $candidate['vote_count'];
                $candidatesByPosition[$position][] = $candidate;
            }

            // Write results by position
            fputcsv($output, ['Results by Position']);
            fputcsv($output, []); // Empty line

            foreach ($candidatesByPosition as $position => $candidates) {
                fputcsv($output, ['POSITION: ' . $position]);
                fputcsv($output, ['Rank', 'Candidate Name', 'Votes', 'Percentage', 'Status']);

                foreach ($candidates as $index => $candidate) {
                    $percentage = $totalVotesByPosition[$position] > 0
                        ? round(($candidate['vote_count'] / $totalVotesByPosition[$position]) * 100, 1)
                        : 0;
                    $status = ($index === 0 && $candidate['vote_count'] > 0) ? 'Leading' : 'Trailing';

                    fputcsv($output, [
                        '#' . ($index + 1),
                        $candidate['full_name'],
                        $candidate['vote_count'],
                        $percentage . '%',
                        $status
                    ]);
                }

                fputcsv($output, []); // Empty line after each position
            }

            fputcsv($output, ['===========================================']);
            fputcsv($output, []); // Empty line between departments
        }
    }
}

fclose($output);
exit();
?>
