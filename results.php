<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once 'includes/auth.php';
require_once 'config/database.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: index.php');
    exit();
}

// Get election type from URL parameter
$election_type = isset($_GET['type']) ? $_GET['type'] : '';
if (!in_array($election_type, ['sug', 'departmental', ''])) {
    $election_type = 'sug'; // Default to SUG
}

$database = new Database();
$conn = $database->getConnection();

// If no specific type, show combined results or redirect to dashboard
if (empty($election_type)) {
    header('Location: election_dashboard.php');
    exit();
}

$el_type = $election_type === 'sug' ? 'SUG' : 'Departmental';
// Get election type ID
$electionTypeQuery = "SELECT id FROM election_types WHERE name = ?";
$electionTypeStmt = $conn->prepare($electionTypeQuery);
$electionTypeStmt->bind_param('s', $el_type);
$electionTypeStmt->execute();
$result = $electionTypeStmt->get_result();
$electionTypeData = $result->fetch_assoc();

if (!$electionTypeData) {
    header('Location: election_dashboard.php');
    exit();
}

$election_type_id = $electionTypeData['id'];

// Get results for this election type
if ($election_type === 'sug') {
    $query = "SELECT c.*,
                     COALESCE(c.vote_count, 0) as total_votes,
                     (SELECT COUNT(*) FROM votes v WHERE v.candidate_id = c.id) as actual_votes
              FROM candidates c
              WHERE c.election_type_id = ?
              ORDER BY c.position, c.vote_count DESC, c.full_name";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $election_type_id);
} else {
    $query = "SELECT c.*,
                     COALESCE(c.vote_count, 0) as total_votes,
                     (SELECT COUNT(*) FROM votes v WHERE v.candidate_id = c.id) as actual_votes
              FROM candidates c
              WHERE c.election_type_id = ? AND c.department = ? AND c.level = ?
              ORDER BY c.position, c.vote_count DESC, c.full_name";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('iss', $election_type_id, $_SESSION['department'], $_SESSION['level']);
}

$stmt->execute();
$result = $stmt->get_result();
$candidates = $result->fetch_all(MYSQLI_ASSOC);

// Group by position and calculate percentages
$resultsByPosition = [];
$totalVotesByPosition = [];

foreach ($candidates as $candidate) {
    $position = $candidate['position'];
    if (!isset($totalVotesByPosition[$position])) {
        $totalVotesByPosition[$position] = 0;
    }
    $totalVotesByPosition[$position] += $candidate['total_votes'];
}

foreach ($candidates as $candidate) {
    $position = $candidate['position'];
    $percentage = $totalVotesByPosition[$position] > 0
        ? round(($candidate['total_votes'] / $totalVotesByPosition[$position]) * 100, 1)
        : 0;

    $candidate['percentage'] = $percentage;
    $resultsByPosition[$position][] = $candidate;
}

// Get voting statistics for this election type
if ($election_type === 'sug') {
    $voterStatsQuery = "SELECT
                           COUNT(*) as total_voters,
                           SUM(CASE WHEN has_voted_sug = 1 THEN 1 ELSE 0 END) as voted_count
                       FROM users";
} else {
    $voterStatsQuery = "SELECT
                           COUNT(*) as total_voters,
                           SUM(CASE WHEN has_voted_departmental = 1 THEN 1 ELSE 0 END) as voted_count
                       FROM users
                       WHERE department = ? AND level = ?";
}

$voterStatsStmt = $conn->prepare($voterStatsQuery);
if ($election_type === 'departmental') {
    $voterStatsStmt->bind_param('ss', $_SESSION['department'], $_SESSION['level']);
}
$voterStatsStmt->execute();
$result = $voterStatsStmt->get_result();
$voterStats = $result->fetch_assoc();

$election_title = $election_type === 'sug' ? 'Student Union Government' : $_SESSION['department'] . ' - ' . $_SESSION['level'];
$election_color = $election_type === 'sug' ? 'blue' : 'green';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Voting System - <?php echo $election_title; ?> Results</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body
    class="bg-gradient-to-br from-<?php echo $election_color; ?>-50 to-<?php echo $election_color; ?>-100 min-h-screen">
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center space-x-4">
                    <i class="fas fa-chart-bar text-2xl text-<?php echo $election_color; ?>-600"></i>
                    <h1 class="text-xl font-bold text-gray-800"><?php echo $election_title; ?> Results</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="election_dashboard.php" class="text-gray-600 hover:text-gray-800">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                    </a>
                    <span class="text-gray-600">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                    <a href="logout.php"
                        class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg transition duration-200">
                        <i class="fas fa-sign-out-alt mr-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-4 py-8">
        <?php if (isset($_GET['success']) && $_GET['success'] == 'voted'): ?>
            <div class="max-w-4xl mx-auto mb-8">
                <div class="bg-green-100 border border-green-400 text-green-700 px-6 py-4 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle text-2xl mr-4"></i>
                        <div>
                            <h3 class="font-bold text-lg">Vote Submitted Successfully!</h3>
                            <p>Thank you for participating in the <?php echo $election_title; ?> election. Your vote has
                                been recorded.</p>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="max-w-6xl mx-auto">
            <!-- Election Type Indicator -->
            <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800 flex items-center">
                            <i
                                class="fas fa-<?php echo $election_type === 'sug' ? 'university' : 'building'; ?> mr-3 text-<?php echo $election_color; ?>-600"></i>
                            <?php echo $election_title; ?> Election Results
                        </h2>
                        <p class="text-gray-600 mt-2">
                            <?php if ($election_type === 'sug'): ?>
                                University-wide student union government election results
                            <?php else: ?>
                                Departmental class representative election results for
                                <?php echo htmlspecialchars($_SESSION['department']); ?>
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="text-right">
                        <span
                            class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-<?php echo $election_color; ?>-100 text-<?php echo $election_color; ?>-800">
                            <i
                                class="fas fa-<?php echo $election_type === 'sug' ? 'university' : 'building'; ?> mr-2"></i>
                            <?php echo $election_type === 'sug' ? 'University-wide' : 'Department Only'; ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Voting Statistics -->
            <div class="grid md:grid-cols-3 gap-6 mb-8">
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="flex items-center">
                        <div class="bg-<?php echo $election_color; ?>-100 p-3 rounded-full">
                            <i class="fas fa-users text-2xl text-<?php echo $election_color; ?>-600"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-gray-600 text-sm">
                                <?php echo $election_type === 'sug' ? 'Total Eligible Voters' : 'Department Voters'; ?>
                            </p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $voterStats['total_voters']; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="flex items-center">
                        <div class="bg-green-100 p-3 rounded-full">
                            <i class="fas fa-vote-yea text-2xl text-green-600"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-gray-600 text-sm">Votes Cast</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $voterStats['voted_count']; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="flex items-center">
                        <div class="bg-purple-100 p-3 rounded-full">
                            <i class="fas fa-percentage text-2xl text-purple-600"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-gray-600 text-sm">Turnout</p>
                            <p class="text-2xl font-bold text-gray-800">
                                <?php echo $voterStats['total_voters'] > 0 ? round(($voterStats['voted_count'] / $voterStats['total_voters']) * 100, 1) : 0; ?>%
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Results by Position -->
            <?php if (empty($resultsByPosition)): ?>
                <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                    <i class="fas fa-info-circle text-4xl text-gray-400 mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-600 mb-2">No Results Available</h3>
                    <p class="text-gray-500">There are currently no results for this election.</p>
                </div>
            <?php else: ?>
                <?php foreach ($resultsByPosition as $position => $positionCandidates): ?>
                    <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
                        <h2
                            class="text-2xl font-bold text-gray-800 mb-6 border-b-2 border-<?php echo $election_color; ?>-500 pb-2">
                            <i
                                class="fas fa-crown mr-3 text-<?php echo $election_color; ?>-600"></i><?php echo htmlspecialchars($position); ?>
                        </h2>

                        <div class="grid lg:grid-cols-2 gap-8">
                            <!-- Candidates List -->
                            <div class="space-y-4">
                                <?php foreach ($positionCandidates as $index => $candidate): ?>
                                    <div
                                        class="bg-gray-50 rounded-lg p-4 <?php echo $index === 0 && $candidate['total_votes'] > 0 ? 'border-l-4 border-' . $election_color . '-500' : ''; ?>">
                                        <div class="flex items-center justify-between">
                                            <div class="flex items-center space-x-4">
                                                <div
                                                    class="w-12 h-12 bg-gradient-to-br from-<?php echo $election_color; ?>-500 to-<?php echo $election_color; ?>-600 rounded-full flex items-center justify-center text-white text-lg font-bold">
                                                    <?php echo strtoupper(substr($candidate['full_name'], 0, 1)); ?>
                                                </div>
                                                <div>
                                                    <h3 class="text-lg font-semibold text-gray-800">
                                                        <?php echo htmlspecialchars($candidate['full_name']); ?>
                                                        <?php if ($index === 0 && $candidate['total_votes'] > 0): ?>
                                                            <i class="fas fa-trophy text-yellow-500 ml-2"></i>
                                                        <?php endif; ?>
                                                    </h3>
                                                    <?php if ($election_type === 'departmental'): ?>
                                                        <p class="text-sm text-gray-500">
                                                            <?php echo htmlspecialchars($candidate['department']); ?>
                                                            (<?php echo htmlspecialchars($candidate['level']); ?> Level)</p>
                                                    <?php endif; ?>
                                                    <p class="text-gray-600 text-sm">
                                                        <?php echo htmlspecialchars($candidate['manifesto']); ?></p>
                                                </div>
                                            </div>
                                            <div class="text-right">
                                                <p class="text-2xl font-bold text-gray-800"><?php echo $candidate['total_votes']; ?>
                                                </p>
                                                <p class="text-sm text-gray-600"><?php echo $candidate['percentage']; ?>%</p>
                                            </div>
                                        </div>

                                        <!-- Progress Bar -->
                                        <div class="mt-3">
                                            <div class="bg-gray-200 rounded-full h-2">
                                                <div class="bg-gradient-to-r from-<?php echo $election_color; ?>-500 to-<?php echo $election_color; ?>-600 h-2 rounded-full transition-all duration-500"
                                                    style="width: <?php echo $candidate['percentage']; ?>%"></div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- Chart -->
                            <div class="flex items-center justify-center">
                                <div class="w-full max-w-sm">
                                    <canvas
                                        id="chart_<?php echo strtolower(str_replace([' ', '/'], '_', $position)); ?>"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- Auto-refresh notification -->
            <div
                class="bg-<?php echo $election_color; ?>-100 border border-<?php echo $election_color; ?>-400 text-<?php echo $election_color; ?>-700 px-6 py-4 rounded-lg mb-8">
                <div class="flex items-center">
                    <i class="fas fa-sync-alt mr-3"></i>
                    <p>Results update automatically every 30 seconds. Last updated: <span id="lastUpdated"></span></p>
                </div>
            </div>

            <!-- Navigation Links -->
            <div class="text-center">
                <div class="inline-flex space-x-4">
                    <?php if ($election_type === 'sug'): ?>
                        <a href="results.php?type=departmental"
                            class="inline-flex items-center bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition duration-200">
                            <i class="fas fa-building mr-2"></i>View Department Results
                        </a>
                    <?php else: ?>
                        <a href="results.php?type=sug"
                            class="inline-flex items-center bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition duration-200">
                            <i class="fas fa-university mr-2"></i>View SUG Results
                        </a>
                    <?php endif; ?>
                    <a href="election_dashboard.php"
                        class="inline-flex items-center bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition duration-200">
                        <i class="fas fa-tachometer-alt mr-2"></i>Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Initialize charts
        const chartColors = [
            '<?php echo $election_color === "blue" ? "#3b82f6" : "#10b981"; ?>',
            '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4', '#84cc16'
        ];

        <?php foreach ($resultsByPosition as $position => $positionCandidates): ?>
            const chart_<?php echo strtolower(str_replace([' ', '/'], '_', $position)); ?> = new Chart(
                document.getElementById('chart_<?php echo strtolower(str_replace([' ', '/'], '_', $position)); ?>'),
                {
                    type: 'doughnut',
                    data: {
                        labels: [<?php echo implode(',', array_map(function ($c) {
                            return '"' . htmlspecialchars($c['full_name']) . '"'; }, $positionCandidates)); ?>],
                        datasets: [{
                            data: [<?php echo implode(',', array_map(function ($c) {
                                return $c['total_votes']; }, $positionCandidates)); ?>],
                            backgroundColor: chartColors.slice(0, <?php echo count($positionCandidates); ?>),
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 20,
                                    usePointStyle: true
                                }
                            }
                        }
                    }
                }
            );
        <?php endforeach; ?>

        // Update timestamp
        function updateTimestamp() {
            document.getElementById('lastUpdated').textContent = new Date().toLocaleTimeString();
        }
        updateTimestamp();

        // Auto-refresh every 30 seconds
        setInterval(function () {
            location.reload();
        }, 30000);
    </script>
</body>

</html>