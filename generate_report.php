<?php
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Get election statistics
$total_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role='student'"))['count'];
$total_votes = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM votes"))['count'];
$voter_turnout = $total_students > 0 ? round(($total_votes / $total_students) * 100, 2) : 0;

// Get votes by position
$votes_by_position = mysqli_query($conn, "
    SELECT 
        c.position,
        COUNT(v.vote_id) as vote_count
    FROM votes v
    JOIN candidates c ON v.candidate_id = c.candidate_id
    GROUP BY c.position
    ORDER BY 
        FIELD(c.position, 'President', 'Vice President', 'Secretary', 'Treasurer', 'Auditor', 'PRO'),
        c.position
");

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

// Get party list standings
$party_standings = mysqli_query($conn, "
    SELECT 
        p.party_name,
        COUNT(v.vote_id) as total_votes,
        COUNT(DISTINCT v.user_id) as total_voters
    FROM party_lists p
    LEFT JOIN candidates c ON p.party_id = c.party_id
    LEFT JOIN votes v ON c.candidate_id = v.candidate_id
    GROUP BY p.party_id
    ORDER BY total_votes DESC
");

// Get voters by grade level
$voters_by_grade = mysqli_query($conn, "
    SELECT 
        u.grade_level,
        COUNT(DISTINCT v.user_id) as voted_count,
        COUNT(DISTINCT u.user_id) as total_students,
        ROUND((COUNT(DISTINCT v.user_id) / COUNT(DISTINCT u.user_id)) * 100, 2) as turnout_percentage
    FROM users u
    LEFT JOIN votes v ON u.user_id = v.user_id
    WHERE u.role = 'student'
    GROUP BY u.grade_level
    ORDER BY u.grade_level
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Election Report</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f6fa;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
        }
        
        .report-header {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 3px solid #667eea;
        }
        
        .report-header h1 {
            color: #333;
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .report-header .subtitle {
            color: #666;
            font-size: 16px;
        }
        
        .report-header .date {
            color: #999;
            font-size: 14px;
            margin-top: 5px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: #f7fafc;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            border: 1px solid #e2e8f0;
        }
        
        .stat-card .number {
            font-size: 32px;
            font-weight: bold;
            color: #667eea;
        }
        
        .stat-card .label {
            color: #718096;
            font-size: 14px;
            margin-top: 5px;
        }
        
        .section {
            margin-bottom: 40px;
        }
        
        .section-title {
            font-size: 22px;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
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
        
        .progress-bar {
            width: 100%;
            height: 20px;
            background: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
        }
        
        .progress-bar .fill {
            height: 100%;
            background: linear-gradient(90deg, #667eea, #764ba2);
            transition: width 1s;
            border-radius: 10px;
        }
        
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-gold {
            background: #f6e05e;
            color: #744210;
        }
        
        .badge-silver {
            background: #e2e8f0;
            color: #4a5568;
        }
        
        .badge-bronze {
            background: #fbd38d;
            color: #744210;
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
        
        .btn-secondary {
            background: #e2e8f0;
            color: #4a5568;
        }
        
        .btn-secondary:hover {
            background: #cbd5e0;
        }
        
        .btn-success {
            background: #48bb78;
            color: white;
        }
        
        .btn-success:hover {
            background: #38a169;
        }
        
        .btn-group {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        
        @media print {
            .btn-group {
                display: none;
            }
            body {
                background: white;
                padding: 0;
            }
            .container {
                box-shadow: none;
                padding: 20px;
            }
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }
            table {
                font-size: 14px;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <div class="container" id="reportContent">
        <div class="report-header">
            <h1>📊 SSC Election Report</h1>
            <div class="subtitle">Supreme Student Council Election Results</div>
            <div class="date">Generated: <?php echo date('F d, Y h:i A'); ?></div>
        </div>
        
        <!-- Overall Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="number"><?php echo $total_students; ?></div>
                <div class="label">Total Registered Students</div>
            </div>
            <div class="stat-card">
                <div class="number"><?php echo $total_votes; ?></div>
                <div class="label">Total Votes Cast</div>
            </div>
            <div class="stat-card">
                <div class="number"><?php echo $voter_turnout; ?>%</div>
                <div class="label">Voter Turnout</div>
            </div>
            <div class="stat-card">
                <div class="number"><?php echo $total_votes > 0 ? count(mysqli_fetch_all(mysqli_query($conn, "SELECT DISTINCT position FROM candidates"), MYSQLI_ASSOC)) : 0; ?></div>
                <div class="label">Positions Contested</div>
            </div>
        </div>
        
        <!-- Votes by Position -->
        <div class="section">
            <h2 class="section-title">📊 Votes by Position</h2>
            <table>
                <thead>
                    <tr>
                        <th>Position</th>
                        <th>Total Votes</th>
                        <th>Percentage</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $max_votes = 0;
                    $position_data = [];
                    while ($row = mysqli_fetch_assoc($votes_by_position)) {
                        $position_data[] = $row;
                        if ($row['vote_count'] > $max_votes) {
                            $max_votes = $row['vote_count'];
                        }
                    }
                    foreach ($position_data as $row): 
                        $percentage = $total_votes > 0 ? round(($row['vote_count'] / $total_votes) * 100, 2) : 0;
                        $width = $max_votes > 0 ? ($row['vote_count'] / $max_votes) * 100 : 0;
                    ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($row['position']); ?></strong></td>
                        <td><?php echo $row['vote_count']; ?></td>
                        <td>
                            <div class="progress-bar">
                                <div class="fill" style="width: <?php echo $width; ?>%"></div>
                            </div>
                            <span style="font-size: 12px; color: #718096;"><?php echo $percentage; ?>%</span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Top Candidates by Position -->
        <div class="section">
            <h2 class="section-title">🏆 Top Candidates by Position</h2>
            <?php 
            $current_position = '';
            $rank = 0;
            while ($candidate = mysqli_fetch_assoc($top_candidates)):
                if ($current_position != $candidate['position']) {
                    $current_position = $candidate['position'];
                    $rank = 0;
                    echo '<h3 style="margin-top: 20px; color: #4a5568;">' . htmlspecialchars($current_position) . '</h3>';
                }
                $rank++;
                $badge_class = $rank == 1 ? 'badge-gold' : ($rank == 2 ? 'badge-silver' : 'badge-bronze');
            ?>
            <table>
                <tr>
                    <td style="width: 50px;"><span class="badge <?php echo $badge_class; ?>">#<?php echo $rank; ?></span></td>
                    <td><strong><?php echo htmlspecialchars($candidate['candidate_name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($candidate['party_name'] ?? 'Independent'); ?></td>
                    <td><?php echo $candidate['vote_count']; ?> votes</td>
                    <td style="width: 150px;">
                        <div class="progress-bar">
                            <?php 
                            $percent = $candidate['vote_count'] > 0 ? min($candidate['percentage'], 100) : 0;
                            ?>
                            <div class="fill" style="width: <?php echo $percent; ?>%"></div>
                        </div>
                    </td>
                    <td><?php echo $candidate['percentage']; ?>%</td>
                </tr>
            </table>
            <?php endwhile; ?>
        </div>
        
        <!-- Party Standings -->
        <div class="section">
            <h2 class="section-title">🏛️ Party Standings</h2>
            <table>
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Party Name</th>
                        <th>Total Votes</th>
                        <th>Voters</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $party_rank = 0;
                    while ($party = mysqli_fetch_assoc($party_standings)): 
                        $party_rank++;
                        $badge_class = $party_rank == 1 ? 'badge-gold' : ($party_rank == 2 ? 'badge-silver' : 'badge-bronze');
                    ?>
                    <tr>
                        <td><span class="badge <?php echo $badge_class; ?>"><?php echo $party_rank; ?></span></td>
                        <td><strong><?php echo htmlspecialchars($party['party_name']); ?></strong></td>
                        <td><?php echo $party['total_votes']; ?></td>
                        <td><?php echo $party['total_voters']; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Voters by Grade Level -->
        <div class="section">
            <h2 class="section-title">🎓 Voter Turnout by Grade Level</h2>
            <table>
                <thead>
                    <tr>
                        <th>Grade Level</th>
                        <th>Total Students</th>
                        <th>Voted</th>
                        <th>Turnout</th>
                        <th>Progress</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($grade = mysqli_fetch_assoc($voters_by_grade)): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($grade['grade_level']); ?></strong></td>
                        <td><?php echo $grade['total_students']; ?></td>
                        <td><?php echo $grade['voted_count']; ?></td>
                        <td><?php echo $grade['turnout_percentage']; ?>%</td>
                        <td style="width: 200px;">
                            <div class="progress-bar">
                                <div class="fill" style="width: <?php echo $grade['turnout_percentage']; ?>%"></div>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <div class="btn-group">
            <button onclick="window.print()" class="btn btn-primary">🖨️ Print Report</button>
            <a href="admin_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
        </div>
    </div>
</body>
</html>