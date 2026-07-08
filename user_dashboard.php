<?php
require_once 'config.php';

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$grade_level = $_SESSION['grade_level'] ?? 'Not specified';

// Check if user has already voted
$check_vote = mysqli_query($conn, "SELECT * FROM votes WHERE user_id = '$user_id'");
$already_voted = mysqli_num_rows($check_vote) > 0;

// Get election statistics
$total_candidates = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM candidates"))['count'];
$total_partylists = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM party_lists"))['count'];
$total_votes = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM votes"))['count'];

// Get positions available
$positions = mysqli_query($conn, "SELECT DISTINCT position FROM candidates ORDER BY 
    FIELD(position, 'President', 'Vice President', 'Secretary', 'Treasurer', 'Auditor', 'PRO')");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - SSC Voting System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .header h1 {
            font-size: 24px;
        }
        
        .header-right {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .header-right .user-info {
            background: rgba(255,255,255,0.2);
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 14px;
        }
        
        .header-right a {
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            background: rgba(255,255,255,0.2);
            border-radius: 5px;
            transition: background 0.3s;
        }
        
        .header-right a:hover {
            background: rgba(255,255,255,0.3);
        }
        
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .welcome-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .welcome-card h2 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .welcome-card p {
            color: #666;
            font-size: 16px;
        }
        
        .welcome-card .badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
            margin-top: 10px;
        }
        
        .badge-success {
            background: #48bb78;
            color: white;
        }
        
        .badge-warning {
            background: #ecc94b;
            color: #744210;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card .icon {
            font-size: 36px;
            margin-bottom: 10px;
        }
        
        .stat-card .number {
            font-size: 28px;
            font-weight: bold;
            color: #667eea;
        }
        
        .stat-card .label {
            color: #718096;
            font-size: 14px;
            margin-top: 5px;
        }
        
        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .action-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            transition: all 0.3s;
            text-decoration: none;
            color: inherit;
            display: block;
        }
        
        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        .action-card .icon {
            font-size: 48px;
            margin-bottom: 15px;
        }
        
        .action-card h3 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .action-card p {
            color: #718096;
            font-size: 14px;
        }
        
        .action-card .btn {
            display: inline-block;
            padding: 10px 30px;
            border: none;
            border-radius: 5px;
            margin-top: 15px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5a67d8;
        }
        
        .btn-success {
            background: #48bb78;
            color: white;
        }
        
        .btn-success:hover {
            background: #38a169;
        }
        
        .btn-secondary {
            background: #e2e8f0;
            color: #4a5568;
        }
        
        .btn-secondary:hover {
            background: #cbd5e0;
        }
        
        .btn-danger {
            background: #fc8181;
            color: white;
        }
        
        .btn-danger:hover {
            background: #f56565;
        }
        
        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .info-box {
            background: #ebf8ff;
            border: 1px solid #bee3f8;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .info-box .icon {
            font-size: 30px;
        }
        
        .info-box .content {
            flex: 1;
        }
        
        .info-box .content h4 {
            color: #2b6cb0;
            margin-bottom: 5px;
        }
        
        .info-box .content p {
            color: #2c5282;
            font-size: 14px;
        }
        
        .voted-info {
            background: #f0fff4;
            border: 2px solid #48bb78;
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            margin: 20px 0;
        }
        
        .voted-info .icon {
            font-size: 64px;
            margin-bottom: 15px;
        }
        
        .voted-info h3 {
            color: #276749;
            margin-bottom: 10px;
        }
        
        .voted-info p {
            color: #276749;
        }
        
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
            
            .action-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-content">
            <h1>🗳️ SSC Voting System</h1>
            <div class="header-right">
                <span class="user-info">
                    👤 <?php echo htmlspecialchars($full_name); ?> 
                    (<?php echo htmlspecialchars($grade_level); ?>)
                </span>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </header>
    
    <div class="container">
        <!-- Welcome Card -->
        <div class="welcome-card">
            <h2>Welcome, <?php echo htmlspecialchars($full_name); ?>! 👋</h2>
            <p>Welcome to the Supreme Student Council (SSC) Voting System. 
               <?php if ($already_voted): ?>
                   You have already cast your vote. Thank you for participating!
               <?php else: ?>
                   Please cast your vote for the candidates of your choice.
               <?php endif; ?>
            </p>
            <?php if ($already_voted): ?>
                <span class="badge badge-success">✅ Already Voted</span>
            <?php else: ?>
                <span class="badge badge-warning">⏳ Ready to Vote</span>
            <?php endif; ?>
        </div>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="icon">👤</div>
                <div class="number"><?php echo $total_candidates; ?></div>
                <div class="label">Total Candidates</div>
            </div>
            <div class="stat-card">
                <div class="icon">🏛️</div>
                <div class="number"><?php echo $total_partylists; ?></div>
                <div class="label">Party Lists</div>
            </div>
            <div class="stat-card">
                <div class="icon">📊</div>
                <div class="number"><?php echo $total_votes; ?></div>
                <div class="label">Total Votes Cast</div>
            </div>
            <div class="stat-card">
                <div class="icon">📌</div>
                <div class="number"><?php echo mysqli_num_rows($positions); ?></div>
                <div class="label">Positions Available</div>
            </div>
        </div>
        
        <!-- Info Box -->
        <div class="info-box">
            <div class="icon">ℹ️</div>
            <div class="content">
                <h4>Important Reminders</h4>
                <p>• You can only vote once. Make sure your choices are final before submitting.<br>
                   • Vote for one candidate per position.<br>
                   • The election results will be announced after the voting period ends.</p>
            </div>
        </div>
        
        <?php if ($already_voted): ?>
            <!-- Already Voted Message -->
            <div class="voted-info">
                <div class="icon">✅</div>
                <h3>You Have Already Voted!</h3>
                <p>Thank you for exercising your right to vote. The election results will be announced soon.</p>
                <br>
                <a href="logout.php" class="btn btn-secondary">Logout</a>
            </div>
        <?php else: ?>
            <!-- Action Cards -->
            <div class="action-grid">
                <a href="vote.php" class="action-card">
                    <div class="icon">🗳️</div>
                    <h3>Cast Your Vote</h3>
                    <p>View all candidates and cast your vote for the SSC election.</p>
                    <span class="btn btn-primary">Vote Now</span>
                </a>
                
                <a href="view_candidates.php" class="action-card">
                    <div class="icon">👥</div>
                    <h3>View Candidates</h3>
                    <p>Browse all candidates and their platforms for each position.</p>
                    <span class="btn btn-secondary">View Candidates</span>
                </a>
                
                <a href="election_results.php" class="action-card">
                    <div class="icon">📊</div>
                    <h3>View Results</h3>
                    <p>Check the current election results and standings.</p>
                    <span class="btn btn-secondary">View Results</span>
                </a>
                
                <a href="logout.php" class="action-card">
                    <div class="icon">🚪</div>
                    <h3>Logout</h3>
                    <p>Securely logout from the voting system.</p>
                    <span class="btn btn-danger">Logout</span>
                </a>
            </div>
        <?php endif; ?>
        
        <!-- Footer -->
        <div style="margin-top: 40px; text-align: center; color: #a0aec0; font-size: 14px; padding: 20px 0;">
            <p>© <?php echo date('Y'); ?> SSC Voting System. All rights reserved.</p>
        </div>
    </div>
</body>
</html>