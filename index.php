<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Voting System - Student Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gradient-to-br from-blue-100 to-indigo-200 min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <div class="max-w-md mx-auto bg-white rounded-2xl shadow-xl overflow-hidden">
            <div class="bg-gradient-to-r from-blue-600 to-indigo-600 px-6 py-8 text-center">
                <i class="fas fa-vote-yea text-4xl text-white mb-4"></i>
                <h1 class="text-2xl font-bold text-white">E-Voting System</h1>
                <p class="text-blue-100 mt-2">Student Representative Elections</p>
            </div>

            <div class="px-6 py-8">
                <?php if (isset($_GET['error'])): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                        Invalid credentials. Please try again.
                    </div>
                <?php endif; ?>

                <form action="login_process.php" method="POST" class="space-y-6">
                    <div>
                        <label for="matric_number" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-id-card mr-2"></i>Matric Number
                        </label>
                        <input type="text" id="matric_number" name="matric_number" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition duration-200"
                               placeholder="e.g., CSC/2020/001">
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-lock mr-2"></i>Password
                        </label>
                        <input type="password" id="password" name="password" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition duration-200"
                               placeholder="Enter your password">
                    </div>

                    <button type="submit"
                            class="w-full bg-gradient-to-r from-blue-600 to-indigo-600 text-white py-3 px-4 rounded-lg hover:from-blue-700 hover:to-indigo-700 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition duration-200 font-medium">
                        <i class="fas fa-sign-in-alt mr-2"></i>Login to Vote
                    </button>
                </form>

                <div class="mt-6 text-center">
                    <a href="admin/" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                        <i class="fas fa-user-shield mr-1"></i>Admin Login
                    </a>
                </div>

                <div class="mt-6 text-center text-sm text-gray-600">
                    <p><strong>Demo Credentials:</strong></p>
                    <p>Matric: CSC/2020/001</p>
                    <p>Password: password</p>
                </div>
            </div>
        </div>

        <div class="max-w-md mx-auto mt-8 bg-white rounded-xl shadow-lg p-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-4 text-center">
                <i class="fas fa-info-circle mr-2 text-blue-600"></i>Election Information
            </h2>
            <div class="space-y-2 text-sm text-gray-600">
                <p><strong>Election Type:</strong> Student Representative</p>
                <p><strong>Positions:</strong> President, Vice President</p>
                <p><strong>Voting Period:</strong> Active Now</p>
                <p><strong>Note:</strong> Each student can vote only once</p>
            </div>
        </div>
    </div>
</body>
</html>