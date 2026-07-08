<?php
require_once 'config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Handle delete party list
if (isset($_GET['delete_party'])) {
    $party_id = mysqli_real_escape_string($conn, $_GET['delete_party']);
    $delete_sql = "DELETE FROM party_lists WHERE party_id = '$party_id'";
    mysqli_query($conn, $delete_sql);
    header("Location: admin_dashboard.php");
    exit();
}

// Handle delete candidate
if (isset($_GET['delete_candidate'])) {
    $candidate_id = mysqli_real_escape_string($conn, $_GET['delete_candidate']);
    $delete_sql = "DELETE FROM candidates WHERE candidate_id = '$candidate_id'";
    mysqli_query($conn, $delete_sql);
    header("Location: admin_dashboard.php");
    exit();
}

// Get statistics
$total_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role='student'"))['count'];
$total_votes = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM votes"))['count'];
$total_candidates = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM candidates"))['count'];
$total_partylists = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM party_lists"))['count'];

// Get recent votes
$recent_votes = mysqli_query($conn, "
    SELECT v.*, u.full_name as voter_name, c.full_name as candidate_name, p.party_name 
    FROM votes v 
    JOIN users u ON v.user_id = u.user_id 
    JOIN candidates c ON v.candidate_id = c.candidate_id 
    JOIN party_lists p ON v.party_id = p.party_id 
    ORDER BY v.vote_date DESC LIMIT 10
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SSC Voting System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f6fa;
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
        }
        
        .header h1 {
            font-size: 24px;
        }
        
        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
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
        }
        
        .stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .stat-card .number {
            font-size: 32px;
            font-weight: bold;
            color: #667eea;
        }
        
        .section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .section-header h2 {
            color: #333;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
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
        
        .btn-danger {
            background: #fc8181;
            color: white;
        }
        
        .btn-danger:hover {
            background: #f56565;
        }
        
        .btn-warning {
            background: #ecc94b;
            color: white;
        }
        
        .btn-warning:hover {
            background: #d69e2e;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        table th {
            background: #f7fafc;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #4a5568;
            border-bottom: 2px solid #e2e8f0;
        }
        
        table td {
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        table tr:hover {
            background: #f7fafc;
        }
        
        .actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .actions .btn {
            padding: 5px 12px;
            font-size: 12px;
        }
        
        .voting-link-container {
            background: #ebf8ff;
            border: 1px solid #bee3f8;
            border-radius: 10px;
            padding: 20px;
            margin-top: 10px;
        }
        
        .voting-link {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .voting-link input {
            flex: 1;
            padding: 10px;
            border: 1px solid #b2d4e8;
            border-radius: 5px;
            font-size: 14px;
            min-width: 200px;
        }
        
        .candidate-img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #667eea;
        }
        
        .no-image {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            color: #718096;
        }
        
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 15px;
            }
            
            .section-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            table {
                font-size: 14px;
            }
            
            .actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-content">
            <h1>🏫 SSC Voting System - Admin</h1>
            <div class="header-right">
                <span>Welcome, <?php echo $_SESSION['full_name']; ?></span>
                <a href="generate_voting_link.php">Generate Voting Link</a>
                <a href="generate_report.php">Generate Report</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </header>
    
    <div class="container">
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Students</h3>
                <div class="number"><?php echo $total_students; ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Votes Cast</h3>
                <div class="number"><?php echo $total_votes; ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Candidates</h3>
                <div class="number"><?php echo $total_candidates; ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Party Lists</h3>
                <div class="number"><?php echo $total_partylists; ?></div>
            </div>
        </div>
        
        <!-- Party Lists Section -->
        <div class="section">
            <div class="section-header">
                <h2>📋 Party Lists</h2>
                <a href="add_party.php" class="btn btn-primary">+ Add Party List</a>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Party Name</th>
                        <th>Description</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $parties = mysqli_query($conn, "SELECT * FROM party_lists ORDER BY created_at DESC");
                    while ($party = mysqli_fetch_assoc($parties)):
                    ?>
                    <tr>
                        <td><?php echo $party['party_id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($party['party_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars(substr($party['description'], 0, 50)) . '...'; ?></td>
                        <td><?php echo date('M d, Y', strtotime($party['created_at'])); ?></td>
                        <td>
                            <div class="actions">
                                <a href="edit_party.php?id=<?php echo $party['party_id']; ?>" class="btn btn-warning">Edit</a>
                                <a href="?delete_party=<?php echo $party['party_id']; ?>" class="btn btn-danger" onclick="return confirm('Delete this party list?')">Delete</a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Candidates Section -->
        <div class="section">
            <div class="section-header">
                <h2>👤 Candidates</h2>
                <a href="add_candidate.php" class="btn btn-primary">+ Add Candidate</a>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Name</th>
                        <th>Position</th>
                        <th>Party</th>
                        <th>Platform</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $candidates = mysqli_query($conn, "
                        SELECT c.*, p.party_name 
                        FROM candidates c 
                        LEFT JOIN party_lists p ON c.party_id = p.party_id 
                        ORDER BY c.created_at DESC
                    ");
                    while ($candidate = mysqli_fetch_assoc($candidates)):
                    ?>
                    <tr>
                        <td>
                            <?php if ($candidate['photo_path'] && file_exists($candidate['photo_path'])): ?>
                                <img src="<?php echo $candidate['photo_path']; ?>" alt="Candidate" class="candidate-img">
                            <?php else: ?>
                                <div class="no-image">No Photo</div>
                            <?php endif; ?>
                        </td>
                        <td><strong><?php echo htmlspecialchars($candidate['full_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($candidate['position']); ?></td>
                        <td><?php echo htmlspecialchars($candidate['party_name'] ?? 'Independent'); ?></td>
                        <td><?php echo htmlspecialchars(substr($candidate['platform'], 0, 50)) . '...'; ?></td>
                        <td>
                            <div class="actions">
                                <a href="edit_candidate.php?id=<?php echo $candidate['candidate_id']; ?>" class="btn btn-warning">Edit</a>
                                <a href="?delete_candidate=<?php echo $candidate['candidate_id']; ?>" class="btn btn-danger" onclick="return confirm('Delete this candidate?')">Delete</a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Recent Votes -->
        <div class="section">
            <div class="section-header">
                <h2>📊 Recent Votes</h2>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>Voter</th>
                        <th>Candidate</th>
                        <th>Party</th>
                        <th>Date/Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($vote = mysqli_fetch_assoc($recent_votes)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($vote['voter_name']); ?></td>
                        <td><?php echo htmlspecialchars($vote['candidate_name']); ?></td>
                        <td><?php echo htmlspecialchars($vote['party_name']); ?></td>
                        <td><?php echo date('M d, Y h:i A', strtotime($vote['vote_date'])); ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if (mysqli_num_rows($recent_votes) == 0): ?>
                    <tr>
                        <td colspan="4" style="text-align: center; color: #718096;">No votes cast yet</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>