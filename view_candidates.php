<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get all candidates grouped by position
$candidates_query = "
    SELECT c.*, p.party_name 
    FROM candidates c 
    LEFT JOIN party_lists p ON c.party_id = p.party_id 
    ORDER BY 
        FIELD(c.position, 'President', 'Vice President', 'Secretary', 'Treasurer', 'Auditor', 'PRO'),
        c.position, c.full_name
";
$candidates_result = mysqli_query($conn, $candidates_query);

$candidates_by_position = [];
while ($candidate = mysqli_fetch_assoc($candidates_result)) {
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
    <title>View Candidates - SSC Voting System</title>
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
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .position-title .badge {
            background: #667eea;
            color: white;
            padding: 2px 12px;
            border-radius: 20px;
            font-size: 14px;
        }
        
        .candidates-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }
        
        .candidate-card {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s;
            background: white;
        }
        
        .candidate-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .candidate-card .candidate-photo {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 15px;
            border: 3px solid #e2e8f0;
        }
        
        .candidate-card .candidate-name {
            font-size: 18px;
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 5px;
        }
        
        .candidate-card .candidate-party {
            color: #667eea;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 10px;
        }
        
        .candidate-card .candidate-platform {
            color: #718096;
            font-size: 14px;
            padding: 10px;
            background: #f7fafc;
            border-radius: 5px;
            margin-top: 10px;
            text-align: left;
        }
        
        .no-candidates {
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
            
            .candidates-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-content">
            <h1>👥 View Candidates</h1>
            <div class="header-right">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                <a href="user_dashboard.php">Dashboard</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </header>
    
    <div class="container">
        <a href="user_dashboard.php" class="back-link">← Back to Dashboard</a>
        
        <?php if (empty($candidates_by_position)): ?>
            <div class="no-candidates">
                <h3>No candidates available</h3>
                <p>Please check back later when candidates have been added.</p>
            </div>
        <?php else: ?>
            <?php foreach ($candidates_by_position as $position => $candidates): ?>
                <div class="position-section">
                    <div class="position-title">
                        <?php echo htmlspecialchars($position); ?>
                        <span class="badge"><?php echo count($candidates); ?> candidates</span>
                    </div>
                    
                    <div class="candidates-grid">
                        <?php foreach ($candidates as $candidate): ?>
                            <div class="candidate-card">
                                <?php if ($candidate['photo_path'] && file_exists($candidate['photo_path'])): ?>
                                    <img src="<?php echo $candidate['photo_path']; ?>" alt="Candidate" class="candidate-photo">
                                <?php else: ?>
                                    <div class="candidate-photo" style="background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-size: 50px; color: #a0aec0;">
                                        👤
                                    </div>
                                <?php endif; ?>
                                
                                <div class="candidate-name"><?php echo htmlspecialchars($candidate['full_name']); ?></div>
                                <div class="candidate-party">🏛️ <?php echo htmlspecialchars($candidate['party_name'] ?? 'Independent'); ?></div>
                                
                                <?php if ($candidate['platform']): ?>
                                    <div class="candidate-platform">
                                        <strong>Platform:</strong><br>
                                        <?php echo nl2br(htmlspecialchars($candidate['platform'])); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <div style="text-align: center; margin-top: 20px;">
                <a href="vote.php" class="btn btn-primary">🗳️ Cast Your Vote Now</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>