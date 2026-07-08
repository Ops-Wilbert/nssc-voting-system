<?php
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

$candidate_id = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : 0;
$candidate = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT * FROM candidates WHERE candidate_id = '$candidate_id'"
));

if (!$candidate) {
    header("Location: admin_dashboard.php");
    exit();
}

$parties = mysqli_query($conn, "SELECT * FROM party_lists ORDER BY party_name");
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $position = mysqli_real_escape_string($conn, $_POST['position']);
    $party_id = mysqli_real_escape_string($conn, $_POST['party_id']);
    $platform = mysqli_real_escape_string($conn, $_POST['platform']);
    
    $photo_path = $candidate['photo_path'];
    
    // Handle file upload
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['photo']['name'];
        $fileext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($fileext, $allowed)) {
            $new_filename = uniqid() . '.' . $fileext;
            $upload_dir = 'uploads/candidates/';
            
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
                // Delete old photo if exists
                if ($candidate['photo_path'] && file_exists($candidate['photo_path'])) {
                    unlink($candidate['photo_path']);
                }
                $photo_path = $upload_path;
            } else {
                $error = "Failed to upload photo.";
            }
        } else {
            $error = "Invalid file type. Only JPG, PNG, and GIF are allowed.";
        }
    }
    
    if (empty($error)) {
        $sql = "UPDATE candidates SET 
                full_name = '$full_name',
                position = '$position',
                party_id = '$party_id',
                platform = '$platform',
                photo_path = '$photo_path'
                WHERE candidate_id = '$candidate_id'";
        
        if (mysqli_query($conn, $sql)) {
            $success = "Candidate updated successfully!";
            // Refresh candidate data
            $candidate = mysqli_fetch_assoc(mysqli_query($conn, 
                "SELECT * FROM candidates WHERE candidate_id = '$candidate_id'"
            ));
        } else {
            $error = "Error: " . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Candidate</title>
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
            max-width: 600px;
            margin: 0 auto;
            background: white;
            padding: 30px;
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
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .form-group input[type="file"] {
            padding: 10px 0;
            border: none;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5a67d8;
        }
        
        .btn-secondary {
            background: #e2e8f0;
            color: #4a5568;
        }
        
        .btn-secondary:hover {
            background: #cbd5e0;
        }
        
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }
        
        .current-photo {
            margin: 10px 0;
            text-align: center;
        }
        
        .current-photo img {
            max-width: 150px;
            border-radius: 10px;
            border: 2px solid #e2e8f0;
        }
        
        .photo-preview {
            margin-top: 10px;
            max-width: 200px;
        }
        
        .photo-preview img {
            width: 100%;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>✏️ Edit Candidate</h1>
        <p class="subtitle">Update candidate information</p>
        
        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success-message"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" enctype="multipart/form-data">
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($candidate['full_name']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="position">Position</label>
                <select id="position" name="position" required>
                    <option value="">Select Position</option>
                    <option value="President" <?php echo $candidate['position'] == 'President' ? 'selected' : ''; ?>>President</option>
                    <option value="Vice President" <?php echo $candidate['position'] == 'Vice President' ? 'selected' : ''; ?>>Vice President</option>
                    <option value="Secretary" <?php echo $candidate['position'] == 'Secretary' ? 'selected' : ''; ?>>Secretary</option>
                    <option value="Treasurer" <?php echo $candidate['position'] == 'Treasurer' ? 'selected' : ''; ?>>Treasurer</option>
                    <option value="Auditor" <?php echo $candidate['position'] == 'Auditor' ? 'selected' : ''; ?>>Auditor</option>
                    <option value="PRO" <?php echo $candidate['position'] == 'PRO' ? 'selected' : ''; ?>>PRO</option>
                    <option value="Grade 7 Representative" <?php echo $candidate['position'] == 'Grade 7 Representative' ? 'selected' : ''; ?>>Grade 7 Representative</option>
                    <option value="Grade 8 Representative" <?php echo $candidate['position'] == 'Grade 8 Representative' ? 'selected' : ''; ?>>Grade 8 Representative</option>
                    <option value="Grade 9 Representative" <?php echo $candidate['position'] == 'Grade 9 Representative' ? 'selected' : ''; ?>>Grade 9 Representative</option>
                    <option value="Grade 10 Representative" <?php echo $candidate['position'] == 'Grade 10 Representative' ? 'selected' : ''; ?>>Grade 10 Representative</option>
                    <option value="Grade 11 Representative" <?php echo $candidate['position'] == 'Grade 11 Representative' ? 'selected' : ''; ?>>Grade 11 Representative</option>
                    <option value="Grade 12 Representative" <?php echo $candidate['position'] == 'Grade 12 Representative' ? 'selected' : ''; ?>>Grade 12 Representative</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="party_id">Party List</label>
                <select id="party_id" name="party_id" required>
                    <option value="">Select Party</option>
                    <?php while ($party = mysqli_fetch_assoc($parties)): ?>
                        <option value="<?php echo $party['party_id']; ?>" 
                            <?php echo $candidate['party_id'] == $party['party_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($party['party_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="platform">Platform</label>
                <textarea id="platform" name="platform"><?php echo htmlspecialchars($candidate['platform']); ?></textarea>
            </div>
            
            <div class="form-group">
                <label>Current Photo</label>
                <div class="current-photo">
                    <?php if ($candidate['photo_path'] && file_exists($candidate['photo_path'])): ?>
                        <img src="<?php echo $candidate['photo_path']; ?>" alt="Current Photo">
                    <?php else: ?>
                        <p style="color: #718096;">No photo uploaded</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="form-group">
                <label for="photo">Change Photo (optional)</label>
                <input type="file" id="photo" name="photo" accept="image/*">
                <div class="photo-preview" id="photoPreview"></div>
            </div>
            
            <div class="btn-group">
                <button type="submit" class="btn btn-primary">Update Candidate</button>
                <a href="admin_dashboard.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
    
    <script>
        document.getElementById('photo').addEventListener('change', function(e) {
            const preview = document.getElementById('photoPreview');
            const file = this.files[0];
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
                };
                reader.readAsDataURL(file);
            } else {
                preview.innerHTML = '';
            }
        });
    </script>
</body>
</html>