<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get election statistics
$total_votes = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM votes"))['count'];

// Get top candidates by position
$top_candidates = mysqli_query($conn, "
    SELECT 
        c.position,
        c.full_name as candidate_name,
        p.party_name,
        COUNT(v.vote_id) as vote_count,
        ROUND((COUNT(v.vote_id) / (SELECT COUNT(*) FROM votes WHERE candidate_id IN (SELECT candidate_id FROM candidates WHERE position = c.position)) * 100), 2) as percentage
    FROM candidates c
    LEFT JOIN votes v ON c.candidate_id = v.candidate_id
    LEFT JOIN party_lists p ON c.party_id = p.party_id
    GROUP BY c.candidate_id
    ORDER BY c.position, vote_count DESC
");

// Get current position for grouping
$current_position = '';
$candidates_by_position = [];
while ($candidate = mysqli_fetch_assoc($top_candidates)) {
    $position = $candidate['position'];
    if (!isset($candidates_by_position[$position])) {
        $candidates_by_position[$position] = [];
    }
    $candidates_by_position[$position][] = $candidate;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Election Results - SSC Voting System</title>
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
        
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        
        .back-link:hover {
            text-decoration: underline;
        }
        
        .position-section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .position-title {
            font-size: 24px;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 3px solid #667eea;
        }
        
        .candidate-result {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #e2e8f0;
            transition: background 0.3s;
        }
        
        .candidate-result:hover {
            background: #f7fafc;
        }
        
        .candidate-result:last-child {
            border-bottom: none;
        }
        
        .candidate-result .rank {
            width: 40px;
            font-weight: bold;
            color: #718096;
            font-size: 18px;
        }
        
        .candidate-result .rank.gold {
            color: #d69e2e;
        }
        
        .candidate-result .rank.silver {
            color: #a0aec0;
        }
        
        .candidate-result .rank.bronze {
            color: #ed8936;
        }
        
        .candidate-result .info {
            flex: 1;
            padding: 0 15px;
        }
        
        .candidate-result .info .name {
            font-weight: 600;
            color: #2d3748;
            font-size: 16px;
        }
        
        .candidate-result .info .party {
            color: #718096;
            font-size: 14px;
        }
        
        .candidate-result .votes {
            text-align: right;
            min-width: 120px;
        }
        
        .candidate-result .votes .count {
            font-weight: 600;
            color: #2d3748;
        }
        
        .candidate-result .votes .percentage {
            color: #718096;
            font-size: 14px;
        }
        
        .candidate-result .progress {
            width: 200px;
            margin-left: 15px;
        }
        
        .candidate-result .progress .bar {
            height: 8px;
            background: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
        }
        
        .candidate-result .progress .bar .fill {
            height: 100%;
            background: linear-gradient(90deg, #667eea, #764ba2);
            border-radius: 10px;
            transition: width 1s;
        }
        
        .no-votes {
            text-align: center;
            color: #718096;
            padding: 40px;
            background: #f7fafc;
            border-radius: 10px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5a67d8;
        }
        
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
            
            .candidate-result {
                flex-wrap: wrap;
            }
            
            .candidate-result .progress {
                width: 100%;
                margin-left: 0;
                margin-top: 10px;
            }
            
            .candidate-result .votes {
                min-width: 80px;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-content">
            <h1>📊 Election Results</h1>
            <div class="header-right">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                <a href="user_dashboard.php">Dashboard</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </header>
    
    <div class="container">
        <a href="user_dashboard.php" class="back-link">← Back to Dashboard</a>
        
        <div style="background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <h2 style="color: #333;">🏆 Election Results</h2>
            <p style="color: #718096;">Total Votes Cast: <strong><?php echo $total_votes; ?></strong></p>
        </div>
        
        <?php if (empty($candidates_by_position) || $total_votes == 0): ?>
            <div class="no-votes">
                <h3>No votes have been cast yet</h3>
                <p>Results will be displayed once voting begins.</p>
                <?php if ($_SESSION['role'] == 'student'): ?>
                    <br>
                    <a href="vote.php" class="btn btn-primary">🗳️ Cast Your Vote Now</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php foreach ($candidates_by_position as $position => $candidates): ?>
                <div class="position-section">
                    <h2 class="position-title"><?php echo htmlspecialchars($position); ?></h2>
                    
                    <?php 
                    $rank = 0;
                    $max_votes = $candidates[0]['vote_count'] ?? 0;
                    foreach ($candidates as $candidate):
                        $rank++;
                        $rank_class = $rank == 1 ? 'gold' : ($rank == 2 ? 'silver' : ($rank == 3 ? 'bronze' : ''));
                        $progress_width = $max_votes > 0 ? ($candidate['vote_count'] / $max_votes) * 100 : 0;
                    ?>
                        <div class="candidate-result">
                            <div class="rank <?php echo $rank_class; ?>">
                                #<?php echo $rank; ?>
                            </div>
                            
                            <div class="info">
                                <div class="name"><?php echo htmlspecialchars($candidate['candidate_name']); ?></div>
                                <div class="party">🏛️ <?php echo htmlspecialchars($candidate['party_name'] ?? 'Independent'); ?></div>
                            </div>
                            
                            <div class="progress">
                                <div class="bar">
                                    <div class="fill" style="width: <?php echo $progress_width; ?>%"></div>
                                </div>
                            </div>
                            
                            <div class="votes">
                                <div class="count"><?php echo $candidate['vote_count']; ?></div>
                                <div class="percentage"><?php echo $candidate['percentage'] ?? 0; ?>%</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <div style="text-align: center; margin-top: 20px;">
            <a href="user_dashboard.php" class="btn btn-primary">Back to Dashboard</a>
        </div>
    </div>
</body>
</html>