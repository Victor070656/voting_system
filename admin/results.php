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

// Get SUG results
$sugQuery = "SELECT c.*,
             (SELECT COUNT(*) FROM votes v WHERE v.candidate_id = c.id) as actual_votes
             FROM candidates c
             WHERE c.election_type_id = 1
             ORDER BY c.position, c.vote_count DESC, c.full_name";
$sugStmt = $conn->prepare($sugQuery);
$sugStmt->execute();
$result = $sugStmt->get_result();
$sugCandidates = $result->fetch_all(MYSQLI_ASSOC);

// Group SUG by position
$sugResultsByPosition = [];
$sugTotalVotesByPosition = [];
foreach ($sugCandidates as $candidate) {
    $position = $candidate['position'];
    if (!isset($sugTotalVotesByPosition[$position])) {
        $sugTotalVotesByPosition[$position] = 0;
    }
    $sugTotalVotesByPosition[$position] += $candidate['vote_count'];
}

foreach ($sugCandidates as $candidate) {
    $position = $candidate['position'];
    $percentage = $sugTotalVotesByPosition[$position] > 0
        ? round(($candidate['vote_count'] / $sugTotalVotesByPosition[$position]) * 100, 1)
        : 0;
    $candidate['percentage'] = $percentage;
    $sugResultsByPosition[$position][] = $candidate;
}

// Get SUG voting statistics
$sugStatsQuery = "SELECT
                     COUNT(*) as total_voters,
                     SUM(CASE WHEN has_voted_sug = 1 THEN 1 ELSE 0 END) as voted_count
                 FROM users";
$sugStatsStmt = $conn->prepare($sugStatsQuery);
$sugStatsStmt->execute();
$result = $sugStatsStmt->get_result();
$sugStats = $result->fetch_assoc();
$sugTurnout = $sugStats['total_voters'] > 0 ? round(($sugStats['voted_count'] / $sugStats['total_voters']) * 100, 1) : 0;

// Get all department and level combinations
$deptQuery = "SELECT DISTINCT department, level FROM candidates WHERE election_type_id = 2 ORDER BY department, level";
$deptStmt = $conn->prepare($deptQuery);
$deptStmt->execute();
$result = $deptStmt->get_result();
$deptLevels = $result->fetch_all(MYSQLI_ASSOC);

// Get departmental results for each department-level combination
$departmentalResults = [];
foreach ($deptLevels as $deptLevel) {
    $department = $deptLevel['department'];
    $level = $deptLevel['level'];
    $key = $department . ' - ' . $level;

    // Get departmental candidates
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
    $deptResultsByPosition = [];
    $deptTotalVotesByPosition = [];
    foreach ($deptCandidates as $candidate) {
        $position = $candidate['position'];
        if (!isset($deptTotalVotesByPosition[$position])) {
            $deptTotalVotesByPosition[$position] = 0;
        }
        $deptTotalVotesByPosition[$position] += $candidate['vote_count'];
    }

    foreach ($deptCandidates as $candidate) {
        $position = $candidate['position'];
        $percentage = $deptTotalVotesByPosition[$position] > 0
            ? round(($candidate['vote_count'] / $deptTotalVotesByPosition[$position]) * 100, 1)
            : 0;
        $candidate['percentage'] = $percentage;
        $deptResultsByPosition[$position][] = $candidate;
    }

    // Get level voting statistics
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

    $departmentalResults[$key] = [
        'results' => $deptResultsByPosition,
        'stats' => $deptStats,
        'turnout' => $deptTurnout,
        'department' => $department,
        'level' => $level
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Voting System - Election Results</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen">
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center space-x-4">
                    <i class="fas fa-poll text-2xl text-purple-600"></i>
                    <h1 class="text-xl font-bold text-gray-800">Election Results</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="dashboard.php" class="text-gray-600 hover:text-gray-800 transition duration-200">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                    </a>
                    <span class="text-gray-600">Welcome, <?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
                    <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg transition duration-200">
                        <i class="fas fa-sign-out-alt mr-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-4 py-8">
        <!-- Page Header -->
        <div class="bg-gradient-to-r from-purple-600 to-blue-600 rounded-xl shadow-lg p-8 mb-8 text-white">
            <h2 class="text-3xl font-bold mb-2">
                <i class="fas fa-chart-bar mr-3"></i>Comprehensive Election Results
            </h2>
            <p class="text-purple-100">Real-time voting results for SUG and Departmental elections</p>
        </div>

        <!-- SUG Results Section -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-2xl font-bold text-gray-800">
                    <i class="fas fa-university mr-2 text-blue-600"></i>SUG Election Results
                </h3>
                <button onclick="exportResults('sug')" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition duration-200">
                    <i class="fas fa-download mr-2"></i>Export SUG Results
                </button>
            </div>

            <!-- SUG Statistics -->
            <div class="grid md:grid-cols-3 gap-4 mb-6">
                <div class="bg-blue-50 rounded-lg p-4">
                    <div class="flex items-center">
                        <div class="bg-blue-100 p-3 rounded-full">
                            <i class="fas fa-users text-2xl text-blue-600"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm text-gray-600 mb-1">Total Eligible Voters</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $sugStats['total_voters']; ?></p>
                        </div>
                    </div>
                </div>
                <div class="bg-green-50 rounded-lg p-4">
                    <div class="flex items-center">
                        <div class="bg-green-100 p-3 rounded-full">
                            <i class="fas fa-vote-yea text-2xl text-green-600"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm text-gray-600 mb-1">Votes Cast</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $sugStats['voted_count']; ?></p>
                        </div>
                    </div>
                </div>
                <div class="bg-purple-50 rounded-lg p-4">
                    <div class="flex items-center">
                        <div class="bg-purple-100 p-3 rounded-full">
                            <i class="fas fa-percentage text-2xl text-purple-600"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm text-gray-600 mb-1">Turnout</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $sugTurnout; ?>%</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SUG Results by Position -->
            <?php if (empty($sugResultsByPosition)): ?>
                <div class="text-center py-8">
                    <i class="fas fa-info-circle text-4xl text-gray-400 mb-4"></i>
                    <p class="text-gray-500">No SUG results available yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($sugResultsByPosition as $position => $positionCandidates): ?>
                    <div class="mb-6">
                        <h4 class="text-lg font-semibold text-gray-800 mb-3 border-b-2 border-blue-500 pb-2">
                            <i class="fas fa-crown mr-2 text-blue-600"></i><?php echo htmlspecialchars($position); ?>
                        </h4>
                        <div class="overflow-x-auto">
                            <table class="min-w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Rank</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Candidate</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Manifesto</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Votes</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Percentage</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($positionCandidates as $index => $candidate): ?>
                                        <tr class="<?php echo $index === 0 && $candidate['vote_count'] > 0 ? 'bg-blue-50' : ''; ?>">
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span class="text-lg font-bold text-gray-800">#<?php echo $index + 1; ?></span>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <div class="w-10 h-10 bg-blue-500 rounded-full flex items-center justify-center text-white font-bold">
                                                        <?php echo strtoupper(substr($candidate['full_name'], 0, 1)); ?>
                                                    </div>
                                                    <div class="ml-3">
                                                        <p class="text-sm font-medium text-gray-900">
                                                            <?php echo htmlspecialchars($candidate['full_name']); ?>
                                                            <?php if ($index === 0 && $candidate['vote_count'] > 0): ?>
                                                                <i class="fas fa-trophy text-yellow-500 ml-2"></i>
                                                            <?php endif; ?>
                                                        </p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($candidate['manifesto']); ?></p>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span class="text-lg font-bold text-gray-800"><?php echo $candidate['vote_count']; ?></span>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <div class="w-24 bg-gray-200 rounded-full h-2 mr-2">
                                                        <div class="bg-blue-600 h-2 rounded-full" style="width: <?php echo $candidate['percentage']; ?>%"></div>
                                                    </div>
                                                    <span class="text-sm font-medium text-gray-700"><?php echo $candidate['percentage']; ?>%</span>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <?php if ($index === 0 && $candidate['vote_count'] > 0): ?>
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                        <i class="fas fa-check-circle mr-1"></i>Leading
                                                    </span>
                                                <?php else: ?>
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                                        Trailing
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Level-Based Results Section -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-2xl font-bold text-gray-800">
                    <i class="fas fa-building mr-2 text-green-600"></i>Level-Based Election Results
                </h3>
                <button onclick="exportResults('departmental')" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg transition duration-200">
                    <i class="fas fa-download mr-2"></i>Export Level Results
                </button>
            </div>

            <?php if (empty($deptLevels)): ?>
                <div class="text-center py-8">
                    <i class="fas fa-info-circle text-4xl text-gray-400 mb-4"></i>
                    <p class="text-gray-500">No level-based election results available yet.</p>
                </div>
            <?php else: ?>
                <!-- Department Selector -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Filter by Department/Level</label>
                    <select id="departmentSelector" onchange="showDepartmentResults()" class="w-full md:w-64 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                        <option value="">-- All Levels --</option>
                        <?php foreach ($deptLevels as $dl): ?>
                            <option value="<?php echo htmlspecialchars($dl['department'] . ' - ' . $dl['level']); ?>">
                                <?php echo htmlspecialchars($dl['department'] . ' - ' . $dl['level']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php foreach ($departmentalResults as $key => $deptData): ?>
                    <div class="department-results mb-8 pb-8 border-b border-gray-200 last:border-b-0" data-department="<?php echo htmlspecialchars($key); ?>">
                        <h4 class="text-xl font-bold text-gray-800 mb-4">
                            <i class="fas fa-graduation-cap mr-2 text-green-600"></i><?php echo htmlspecialchars($deptData['department']); ?> - <?php echo htmlspecialchars($deptData['level']); ?>
                        </h4>

                        <!-- Department Statistics -->
                        <div class="grid md:grid-cols-3 gap-4 mb-6">
                            <div class="bg-green-50 rounded-lg p-4">
                                <div class="flex items-center">
                                    <div class="bg-green-100 p-3 rounded-full">
                                        <i class="fas fa-users text-2xl text-green-600"></i>
                                    </div>
                                    <div class="ml-4">
                                        <p class="text-sm text-gray-600 mb-1">Eligible Voters</p>
                                        <p class="text-2xl font-bold text-gray-800"><?php echo $deptData['stats']['total_voters']; ?></p>
                                    </div>
                                </div>
                            </div>
                            <div class="bg-blue-50 rounded-lg p-4">
                                <div class="flex items-center">
                                    <div class="bg-blue-100 p-3 rounded-full">
                                        <i class="fas fa-vote-yea text-2xl text-blue-600"></i>
                                    </div>
                                    <div class="ml-4">
                                        <p class="text-sm text-gray-600 mb-1">Votes Cast</p>
                                        <p class="text-2xl font-bold text-gray-800"><?php echo $deptData['stats']['voted_count']; ?></p>
                                    </div>
                                </div>
                            </div>
                            <div class="bg-purple-50 rounded-lg p-4">
                                <div class="flex items-center">
                                    <div class="bg-purple-100 p-3 rounded-full">
                                        <i class="fas fa-percentage text-2xl text-purple-600"></i>
                                    </div>
                                    <div class="ml-4">
                                        <p class="text-sm text-gray-600 mb-1">Turnout</p>
                                        <p class="text-2xl font-bold text-gray-800"><?php echo $deptData['turnout']; ?>%</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Department Results by Position -->
                        <?php foreach ($deptData['results'] as $position => $positionCandidates): ?>
                            <div class="mb-6">
                                <h5 class="text-lg font-semibold text-gray-800 mb-3 border-b-2 border-green-500 pb-2">
                                    <i class="fas fa-crown mr-2 text-green-600"></i><?php echo htmlspecialchars($position); ?>
                                </h5>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Rank</th>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Candidate</th>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Manifesto</th>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Votes</th>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Percentage</th>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-200">
                                            <?php foreach ($positionCandidates as $index => $candidate): ?>
                                                <tr class="<?php echo $index === 0 && $candidate['vote_count'] > 0 ? 'bg-green-50' : ''; ?>">
                                                    <td class="px-4 py-3 whitespace-nowrap">
                                                        <span class="text-lg font-bold text-gray-800">#<?php echo $index + 1; ?></span>
                                                    </td>
                                                    <td class="px-4 py-3 whitespace-nowrap">
                                                        <div class="flex items-center">
                                                            <div class="w-10 h-10 bg-green-500 rounded-full flex items-center justify-center text-white font-bold">
                                                                <?php echo strtoupper(substr($candidate['full_name'], 0, 1)); ?>
                                                            </div>
                                                            <div class="ml-3">
                                                                <p class="text-sm font-medium text-gray-900">
                                                                    <?php echo htmlspecialchars($candidate['full_name']); ?>
                                                                    <?php if ($index === 0 && $candidate['vote_count'] > 0): ?>
                                                                        <i class="fas fa-trophy text-yellow-500 ml-2"></i>
                                                                    <?php endif; ?>
                                                                </p>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="px-4 py-3">
                                                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($candidate['manifesto']); ?></p>
                                                    </td>
                                                    <td class="px-4 py-3 whitespace-nowrap">
                                                        <span class="text-lg font-bold text-gray-800"><?php echo $candidate['vote_count']; ?></span>
                                                    </td>
                                                    <td class="px-4 py-3 whitespace-nowrap">
                                                        <div class="flex items-center">
                                                            <div class="w-24 bg-gray-200 rounded-full h-2 mr-2">
                                                                <div class="bg-green-600 h-2 rounded-full" style="width: <?php echo $candidate['percentage']; ?>%"></div>
                                                            </div>
                                                            <span class="text-sm font-medium text-gray-700"><?php echo $candidate['percentage']; ?>%</span>
                                                        </div>
                                                    </td>
                                                    <td class="px-4 py-3 whitespace-nowrap">
                                                        <?php if ($index === 0 && $candidate['vote_count'] > 0): ?>
                                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                                <i class="fas fa-check-circle mr-1"></i>Leading
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                                                Trailing
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Auto-refresh notification -->
        <div class="bg-purple-100 border border-purple-400 text-purple-700 px-6 py-4 rounded-lg mt-8">
            <div class="flex items-center">
                <i class="fas fa-sync-alt mr-3"></i>
                <p>Results update automatically every 30 seconds. Last updated: <span id="lastUpdated"></span></p>
            </div>
        </div>
    </div>

    <script>
        function showDepartmentResults() {
            const selector = document.getElementById('departmentSelector');
            const selectedDept = selector.value;
            const allDeptResults = document.querySelectorAll('.department-results');

            allDeptResults.forEach(deptResult => {
                if (selectedDept === '' || deptResult.dataset.department === selectedDept) {
                    deptResult.style.display = 'block';
                } else {
                    deptResult.style.display = 'none';
                }
            });
        }

        function exportResults(electionType) {
            // Redirect to export script
            window.location.href = 'export_results.php?type=' + electionType;
        }

        // Update timestamp
        function updateTimestamp() {
            document.getElementById('lastUpdated').textContent = new Date().toLocaleTimeString();
        }
        updateTimestamp();

        // Auto-refresh every 30 seconds
        setInterval(function() {
            location.reload();
        }, 30000);
    </script>
</body>
</html>
