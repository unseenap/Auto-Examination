<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Faculty.php';
require_once '../../classes/Validator.php';

$facultyModel = new Faculty();
$errors = [];
$uploadResult = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['faculty_file'])) {
    $file = $_FILES['faculty_file'];
    
    // Validate file upload
    $fileErrors = Validator::validateFileUpload($file, ['csv', 'xlsx', 'xls']);
    
    if (!empty($fileErrors)) {
        $errors = $fileErrors;
    } else {
        // Upload file
        $uploadDir = '../../uploads/faculty';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $uploadResponse = uploadFile($file, $uploadDir, ['csv', 'xlsx', 'xls']);
        
        if ($uploadResponse['success']) {
            $filePath = $uploadResponse['path'];
            $fileExtension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            
            $facultyData = [];
            
            // Parse CSV file
            if ($fileExtension === 'csv') {
                if (($handle = fopen($filePath, 'r')) !== FALSE) {
                    $header = fgetcsv($handle); // Skip header row
                    
                    while (($row = fgetcsv($handle)) !== FALSE) {
                        if (count($row) >= 3) { // At least name, department, designation
                            $facultyData[] = [
                                'name' => $row[0] ?? '',
                                'department' => $row[1] ?? '',
                                'designation' => $row[2] ?? '',
                                'email' => $row[3] ?? null,
                                'phone' => $row[4] ?? null
                            ];
                        }
                    }
                    fclose($handle);
                }
            }
            // For Excel files, you would need PhpSpreadsheet library
            else {
                $errors[] = 'Excel file processing requires PhpSpreadsheet library. Please use CSV format.';
            }
            
            // Insert faculty data
            if (!empty($facultyData) && empty($errors)) {
                $uploadResult = $facultyModel->bulkInsert($facultyData);
                
                // Delete uploaded file
                deleteFile($filePath);
                
                if ($uploadResult['success'] > 0) {
                    $_SESSION['success_message'] = "Successfully uploaded {$uploadResult['success']} faculty members";
                    if ($uploadResult['failed'] > 0) {
                        $_SESSION['error_message'] = "{$uploadResult['failed']} records failed to upload";
                    }
                    redirect('index.php');
                }
            } elseif (empty($facultyData)) {
                $errors[] = 'No valid data found in the file';
            }
        } else {
            $errors[] = $uploadResponse['message'];
        }
    }
}

$page_title = 'Bulk Upload Faculty';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Bulk Upload Faculty</h1>
            <a href="index.php" class="btn btn-secondary">Back to List</a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="info-card">
            <h3>📋 Upload Instructions</h3>
            <ol>
                <li>Download the sample CSV template below</li>
                <li>Fill in the faculty details following the format</li>
                <li>Save the file as CSV format</li>
                <li>Upload the file using the form below</li>
            </ol>
        </div>

        <!-- Sample Template -->
        <div class="template-section">
            <h3>CSV File Format</h3>
            <div class="code-block">
                <pre>Name,Department,Designation,Email,Phone
Dr. John Smith,Computer Science,Professor,john.smith@example.com,9876543210
Dr. Jane Doe,Mathematics,Associate Professor,jane.doe@example.com,9876543211
Mr. Robert Brown,Physics,Assistant Professor,robert.brown@example.com,9876543212</pre>
            </div>
            <a href="download-template.php" class="btn btn-info">Download Sample Template</a>
        </div>

        <!-- Upload Form -->
        <div class="form-container">
            <form method="POST" action="" enctype="multipart/form-data" class="form">
                <div class="form-group">
                    <label for="faculty_file">Select CSV File: <span class="required">*</span></label>
                    <input type="file" id="faculty_file" name="faculty_file" accept=".csv,.xlsx,.xls" required>
                    <small>Accepted formats: CSV, Excel (.xlsx, .xls) - Max size: 5MB</small>
                </div>

                <div class="alert alert-info">
                    <h4>Required Fields:</h4>
                    <ul>
                        <li><strong>Name:</strong> Full name of faculty member</li>
                        <li><strong>Department:</strong> Department name</li>
                        <li><strong>Designation:</strong> Must be one of: <?php echo implode(', ', $DESIGNATIONS); ?></li>
                    </ul>
                    <h4>Optional Fields:</h4>
                    <ul>
                        <li><strong>Email:</strong> Valid email address</li>
                        <li><strong>Phone:</strong> 10-digit phone number</li>
                    </ul>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Upload Faculty</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>

        <!-- Upload Tips -->
        <div class="tips-section">
            <h3>💡 Tips for Successful Upload</h3>
            <ul>
                <li>Ensure the first row contains column headers</li>
                <li>Do not leave required fields (Name, Department, Designation) empty</li>
                <li>Use valid email format for email addresses</li>
                <li>Phone numbers should be exactly 10 digits</li>
                <li>Designation must match one of the predefined values</li>
                <li>Remove any special characters or formatting from the CSV file</li>
            </ul>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
