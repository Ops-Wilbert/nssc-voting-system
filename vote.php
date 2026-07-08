<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if user is student
if ($_SESSION['role'] != 'student') {
    header("Location: admin_dashboard.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Check if user has already voted
$check_vote = mysqli_query($conn, "SELECT * FROM votes WHERE user_id = '$user_id'");
if (mysqli_num_rows($check_vote) > 0) {
    $already_voted = true;
} else {
    $already_voted = false;
}

// Get candidates grouped by position
$candidates_query = "
    SELECT c.*, p.party_name, p.party_id 
    FROM candidates c 
    LEFT JOIN party_lists p ON c.party_id = p.party_id 
    ORDER BY 
        FIELD(c.position, 'President', 'Vice President', 'Secretary', 'Treasurer', 'Auditor', 'PRO'),
        c.position, c.full_name
";
$candidates_result = mysqli_query($conn, $candidates_query);

// Group candidates by position
$candidates_by_position = [];
while ($candidate = mysqli_fetch_assoc($candidates_result)) {
    $position = $candidate['position'];
    if (!isset($candidates_by_position[$position])) {
        $candidates_by_position[$position] = [];
    }
    $candidates_by_position[$position][] = $candidate;
}

// Handle vote submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['vote'])) {
    if ($already_voted) {
        $error = "You have already voted!";
    } else {
        // Get the selected candidate for each position
        $selected_candidates = $_POST['candidates'] ?? [];
        
        if (empty($selected_candidates)) {
            $error = "Please select at least one candidate to vote for.";
        } else {
            // Process each vote
            $voted_count = 0;
            foreach ($selected_candidates as $candidate_id) {
                // Get candidate info
                $candidate_info = mysqli_fetch_assoc(mysqli_query($conn, 
                    "SELECT party_id FROM candidates WHERE candidate_id = '$candidate_id'"
                ));
                
                if ($candidate_info) {
                    $party_id = $candidate_info['party_id'];
                    $sql = "INSERT INTO votes (user_id, candidate_id, party_id) 
                            VALUES ('$user_id', '$candidate_id', '$party_id')";
                    if (mysqli_query($conn, $sql)) {
                        $voted_count++;
                    }
                }
            }
            
            if ($voted_count > 0) {
                $success = "Your vote has been successfully recorded! Thank you for voting.";
                $already_voted = true;
            } else {
                $error = "Failed to record your vote. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vote - SSC Voting System</title>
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
            position: sticky;
            top: 0;
            z-index: 100;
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
        
        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .error-message {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .success-message {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .info-message {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
            padding: 20px;
            border-radius: 5px;
            text-align: center;
        }
        
        .position-section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .position-title {
            font-size: 22px;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
        }
        
        .candidates-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }
        
        .candidate-card {
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            padding: 20px;
            transition: all 0.3s;
            cursor: pointer;
            position: relative;
            background: white;
        }
        
        .candidate-card:hover {
            border-color: #667eea;
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .candidate-card.selected {
            border-color: #48bb78;
            background: #f0fff4;
            box-shadow: 0 0 0 3px rgba(72, 187, 120, 0.2);
        }
        
        .candidate-card input[type="radio"] {
            display: none;
        }
        
        .candidate-card .candidate-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 15px;
            display: block;
            border: 3px solid #e2e8f0;
        }
        
        .candidate-card .candidate-name {
            font-size: 18px;
            font-weight: 600;
            color: #2d3748;
            text-align: center;
            margin-bottom: 5px;
        }
        
        .candidate-card .candidate-party {
            color: #667eea;
            font-size: 14px;
            text-align: center;
            margin-bottom: 10px;
            font-weight: 500;
        }
        
        .candidate-card .candidate-platform {
            color: #718096;
            font-size: 14px;
            text-align: center;
            margin-top: 10px;
            padding: 10px;
            background: #f7fafc;
            border-radius: 5px;
        }
        
        .candidate-card .select-indicator {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            border: 2px solid #cbd5e0;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }
        
        .candidate-card.selected .select-indicator {
            background: #48bb78;
            border-color: #48bb78;
            color: white;
        }
        
        .candidate-card.selected .select-indicator::after {
            content: "✓";
            font-weight: bold;
        }
        
        .submit-section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            margin-top: 20px;
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-block;
            text-decoration: none;
        }
        
        .btn-primary {
            background: #48bb78;
            color: white;
        }
        
        .btn-primary:hover {
            background: #38a169;
            transform: scale(1.02);
        }
        
        .btn-primary:disabled {
            background: #a0aec0;
            cursor: not-allowed;
            transform: none;
        }
        
        .btn-secondary {
            background: #e2e8f0;
            color: #4a5568;
        }
        
        .btn-secondary:hover {
            background: #cbd5e0;
        }
        
        .no-candidates {
            text-align: center;
            color: #718096;
            padding: 40px;
            background: #f7fafc;
            border-radius: 10px;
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
            <h1>🗳️ SSC Voting System</h1>
            <div class="header-right">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?> (<?php echo htmlspecialchars($_SESSION['grade_level'] ?? 'Student'); ?>)</span>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </header>
    
    <div class="container">
        <?php if ($error): ?>
            <div class="message error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="message success-message"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($already_voted && empty($success)): ?>
            <div class="info-message">
                <h2>✅ You have already voted!</h2>
                <p style="margin-top: 10px;">Thank you for participating in the SSC elections.</p>
                <br>
                <a href="logout.php" class="btn btn-secondary">Logout</a>
            </div>
        <?php elseif (empty($candidates_by_position)): ?>
            <div class="info-message">
                <h2>No candidates available</h2>
                <p style="margin-top: 10px;">Please check back later when candidates have been added.</p>
            </div>
        <?php else: ?>
            <form method="POST" action="" id="voteForm">
                <?php foreach ($candidates_by_position as $position => $candidates): ?>
                    <div class="position-section">
                        <h2 class="position-title"><?php echo htmlspecialchars($position); ?></h2>
                        
                        <div class="candidates-grid">
                            <?php foreach ($candidates as $candidate): ?>
                                <div class="candidate-card" onclick="selectCandidate('<?php echo $candidate['candidate_id']; ?>', this)">
                                    <input type="radio" name="candidates[]" value="<?php echo $candidate['candidate_id']; ?>" id="candidate_<?php echo $candidate['candidate_id']; ?>">
                                    
                                    <?php if ($candidate['photo_path'] && file_exists($candidate['photo_path'])): ?>
                                        <img src="<?php echo $candidate['photo_path']; ?>" alt="Candidate" class="candidate-photo">
                                    <?php else: ?>
                                        <div class="candidate-photo" style="background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-size: 40px; color: #a0aec0;">
                                            👤
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="candidate-name"><?php echo htmlspecialchars($candidate['full_name']); ?></div>
                                    <div class="candidate-party"><?php echo htmlspecialchars($candidate['party_name'] ?? 'Independent'); ?></div>
                                    <?php if ($candidate['platform']): ?>
                                        <div class="candidate-platform"><?php echo htmlspecialchars(substr($candidate['platform'], 0, 100)) . '...'; ?></div>
                                    <?php endif; ?>
                                    
                                    <div class="select-indicator"></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <div class="submit-section">
                    <button type="submit" name="vote" class="btn btn-primary" id="submitVote">
                        Submit Vote
                    </button>
                    <p style="margin-top: 10px; color: #718096; font-size: 14px;">
                        ⚠️ You can only vote once. Make sure your choices are final.
                    </p>
                </div>
            </form>
        <?php endif; ?>
    </div>
    
    <script>
        function selectCandidate(candidateId, cardElement) {
            // Deselect other cards in the same position section
            const section = cardElement.closest('.position-section');
            const cards = section.querySelectorAll('.candidate-card');
            cards.forEach(card => {
                card.classList.remove('selected');
                const radio = card.querySelector('input[type="radio"]');
                radio.checked = false;
            });
            
            // Select this card
            cardElement.classList.add('selected');
            const radio = cardElement.querySelector('input[type="radio"]');
            radio.checked = true;
            
            // Enable submit button if at least one candidate is selected
            const selectedRadios = document.querySelectorAll('input[name="candidates[]"]:checked');
            const submitBtn = document.getElementById('submitVote');
            submitBtn.disabled = selectedRadios.length === 0;
        }
        
        // Check if any candidates are pre-selected
        document.addEventListener('DOMContentLoaded', function() {
            const selectedRadios = document.querySelectorAll('input[name="candidates[]"]:checked');
            const submitBtn = document.getElementById('submitVote');
            if (submitBtn) {
                submitBtn.disabled = selectedRadios.length === 0;
            }
            
            // Highlight pre-selected cards
            selectedRadios.forEach(radio => {
                const card = radio.closest('.candidate-card');
                if (card) {
                    card.classList.add('selected');
                }
            });
        });
    </script>
</body>
</html>