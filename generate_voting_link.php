<?php
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Get the current server URL
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'];
$base_url = $protocol . $host . dirname($_SERVER['PHP_SELF']);
$voting_link = $base_url . '/vote.php';

// Generate a unique token for this voting session (optional security)
$token = bin2hex(random_bytes(32));
$_SESSION['voting_token'] = $token;

// Get voting statistics
$total_voters = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role='student'"))['count'];
$voted_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT user_id) as count FROM votes"))['count'];
$remaining_voters = $total_voters - $voted_count;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Voting Link</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f6fa;
            padding: 40px 20px;
        }
        
        .container {
            max-width: 700px;
            margin: 0 auto;
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        h1 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .subtitle {
            color: #666;
            margin-bottom: 30px;
        }
        
        .link-box {
            background: #f7fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
        }
        
        .link-box label {
            display: block;
            color: #4a5568;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .link-display {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .link-display input {
            flex: 1;
            padding: 12px;
            border: 1px solid #cbd5e0;
            border-radius: 5px;
            font-size: 14px;
            background: white;
            min-width: 200px;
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
            transform: translateY(-2px);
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
        
        .stats-box {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin: 30px 0;
        }
        
        .stat-item {
            background: #f7fafc;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-item .number {
            font-size: 28px;
            font-weight: bold;
            color: #667eea;
        }
        
        .stat-item .label {
            color: #718096;
            font-size: 14px;
            margin-top: 5px;
        }
        
        .warning-box {
            background: #fefcbf;
            border-left: 4px solid #d69e2e;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        
        .warning-box h3 {
            color: #744210;
            margin-bottom: 5px;
        }
        
        .warning-box p {
            color: #744210;
            font-size: 14px;
        }
        
        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔗 Generate Voting Link</h1>
        <p class="subtitle">Share this link with students to access the voting system</p>
        
        <div class="warning-box">
            <h3>⚠️ Important Information</h3>
            <p>Each student can only vote once. Make sure to verify student identities before voting.</p>
        </div>
        
        <div class="link-box">
            <label for="votingLink">Voting System Link:</label>
            <div class="link-display">
                <input type="text" id="votingLink" value="<?php echo $voting_link; ?>" readonly>
                <button class="btn btn-success" onclick="copyLink()">📋 Copy Link</button>
            </div>
        </div>
        
        <div class="stats-box">
            <div class="stat-item">
                <div class="number"><?php echo $total_voters; ?></div>
                <div class="label">Total Students</div>
            </div>
            <div class="stat-item">
                <div class="number"><?php echo $voted_count; ?></div>
                <div class="label">Already Voted</div>
            </div>
            <div class="stat-item">
                <div class="number"><?php echo $remaining_voters; ?></div>
                <div class="label">Remaining Voters</div>
            </div>
        </div>
        
        <div class="btn-group">
            <a href="admin_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
            <a href="vote.php" class="btn btn-primary" target="_blank">Open Voting Page</a>
        </div>
    </div>
    
    <script>
        function copyLink() {
            const input = document.getElementById('votingLink');
            input.select();
            input.setSelectionRange(0, 99999);
            document.execCommand('copy');
            
            const btn = event.target;
            const originalText = btn.textContent;
            btn.textContent = '✅ Copied!';
            setTimeout(() => {
                btn.textContent = originalText;
            }, 2000);
        }
    </script>
</body>
</html>