<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$database = new Database();
$conn = $database->getConnection();

// Get election types
$electionTypesQuery = "SELECT * FROM election_types WHERE is_active = 1";
$electionTypesStmt = $conn->prepare($electionTypesQuery);
$electionTypesStmt->execute();
$result = $electionTypesStmt->get_result();
$electionTypes = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Voting System - Election Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen">
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center space-x-4">
                    <i class="fas fa-vote-yea text-2xl text-blue-600"></i>
                    <h1 class="text-xl font-bold text-gray-800">E-Voting Dashboard</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-600">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                    <span class="text-sm text-gray-500">(<?php echo htmlspecialchars($_SESSION['department']); ?>)</span>
                    <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg transition duration-200">
                        <i class="fas fa-sign-out-alt mr-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-4 py-8">
        <div class="max-w-4xl mx-auto">
            <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-4">
                    <i class="fas fa-ballot-check mr-3 text-blue-600"></i>Available Elections
                </h2>
                <p class="text-gray-600 mb-6">Choose the election you want to participate in. You can vote in multiple elections.</p>

                <div class="grid md:grid-cols-2 gap-6">
                    <!-- SUG Election Card -->
                    <div class="bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl p-6 text-white">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h3 class="text-xl font-bold">Student Union Government</h3>
                                <p class="text-blue-100">University-wide Elections</p>
                            </div>
                            <i class="fas fa-university text-3xl text-blue-200"></i>
                        </div>

                        <div class="space-y-2 mb-6">
                            <p class="text-sm"><strong>Positions:</strong> President, Vice President, Secretary, Treasurer</p>
                            <p class="text-sm"><strong>Scope:</strong> All students can vote</p>
                            <p class="text-sm">
                                <strong>Status:</strong>
                                <?php if ($auth->hasVoted('sug')): ?>
                                    <span class="bg-green-200 text-green-800 px-2 py-1 rounded">Voted ✓</span>
                                <?php else: ?>
                                    <span class="bg-yellow-200 text-yellow-800 px-2 py-1 rounded">Pending</span>
                                <?php endif; ?>
                            </p>
                        </div>

                        <?php if ($auth->canVoteIn('sug')): ?>
                            <a href="voting.php?type=sug"
                               class="inline-flex items-center bg-white text-blue-600 px-4 py-2 rounded-lg hover:bg-blue-50 transition duration-200 font-medium">
                                <i class="fas fa-vote-yea mr-2"></i>Vote in SUG Election
                            </a>
                        <?php else: ?>
                            <a href="results.php?type=sug"
                               class="inline-flex items-center bg-blue-200 text-blue-800 px-4 py-2 rounded-lg hover:bg-blue-300 transition duration-200 font-medium">
                                <i class="fas fa-chart-bar mr-2"></i>View SUG Results
                            </a>
                        <?php endif; ?>
                    </div>

                    <!-- Departmental Election Card -->
                    <div class="bg-gradient-to-br from-green-500 to-emerald-600 rounded-xl p-6 text-white">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h3 class="text-xl font-bold">Level Elections</h3>
                                <p class="text-green-100"><?php echo htmlspecialchars($_SESSION['department']); ?> - <?php echo htmlspecialchars($_SESSION['level']); ?></p>
                            </div>
                            <i class="fas fa-building text-3xl text-green-200"></i>
                        </div>

                        <div class="space-y-2 mb-6">
                            <p class="text-sm"><strong>Positions:</strong> Class Representative, Assistant Class Rep</p>
                            <p class="text-sm"><strong>Scope:</strong> <?php echo htmlspecialchars($_SESSION['department']); ?> (<?php echo htmlspecialchars($_SESSION['level']); ?>) students only</p>
                            <p class="text-sm">
                                <strong>Status:</strong>
                                <?php if ($auth->hasVoted('departmental')): ?>
                                    <span class="bg-green-200 text-green-800 px-2 py-1 rounded">Voted ✓</span>
                                <?php else: ?>
                                    <span class="bg-yellow-200 text-yellow-800 px-2 py-1 rounded">Pending</span>
                                <?php endif; ?>
                            </p>
                        </div>

                        <?php if ($auth->canVoteIn('departmental')): ?>
                            <a href="voting.php?type=departmental"
                               class="inline-flex items-center bg-white text-green-600 px-4 py-2 rounded-lg hover:bg-green-50 transition duration-200 font-medium">
                                <i class="fas fa-vote-yea mr-2"></i>Vote in Level Election
                            </a>
                        <?php else: ?>
                            <a href="results.php?type=departmental"
                               class="inline-flex items-center bg-green-200 text-green-800 px-4 py-2 rounded-lg hover:bg-green-300 transition duration-200 font-medium">
                                <i class="fas fa-chart-bar mr-2"></i>View Level Results
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Voting Status Summary -->
                <div class="mt-8 bg-gray-50 rounded-lg p-4">
                    <h4 class="font-semibold text-gray-800 mb-3">
                        <i class="fas fa-info-circle mr-2 text-blue-600"></i>Your Voting Status
                    </h4>
                    <div class="grid md:grid-cols-2 gap-4">
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600">SUG Election:</span>
                            <?php if ($auth->hasVoted('sug')): ?>
                                <span class="flex items-center text-green-600">
                                    <i class="fas fa-check-circle mr-1"></i>Completed
                                </span>
                            <?php else: ?>
                                <span class="flex items-center text-orange-600">
                                    <i class="fas fa-clock mr-1"></i>Pending
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600">Level Election:</span>
                            <?php if ($auth->hasVoted('departmental')): ?>
                                <span class="flex items-center text-green-600">
                                    <i class="fas fa-check-circle mr-1"></i>Completed
                                </span>
                            <?php else: ?>
                                <span class="flex items-center text-orange-600">
                                    <i class="fas fa-clock mr-1"></i>Pending
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="mt-6 flex flex-wrap gap-4">
                    <!-- <a href="results.php"
                       class="inline-flex items-center bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition duration-200">
                        <i class="fas fa-chart-line mr-2"></i>View All Results
                    </a> -->

                    <?php if (!$auth->hasVoted('sug') && !$auth->hasVoted('departmental')): ?>
                        <div class="inline-flex items-center text-gray-600 text-sm">
                            <i class="fas fa-lightbulb mr-2 text-yellow-500"></i>
                            You can participate in both elections!
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>