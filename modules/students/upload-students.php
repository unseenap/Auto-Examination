<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Student.php';
require_once '../../classes/Validator.php';

$studentModel = new Student();
$errors = [];
$uploadResult = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['student_file'])) {
    $file = $_FILES['student_file'];
    
    // Validate file upload
    $fileErrors = Validator::validateFileUpload($file, ['csv', 'xlsx', 'xls']);
    
    if (!empty($fileErrors)) {
        $errors = $fileErrors;
    } else {
        // Upload file
        $uploadDir = '../../uploads/students';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $uploadResponse = uploadFile($file, $uploadDir, ['csv', 'xlsx', 'xls']);
        
        if ($uploadResponse['success']) {
            $filePath = $uploadResponse['path'];
            $fileExtension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            
            $studentData = [];
            
            // Parse CSV file
            if ($fileExtension === 'csv') {
                if (($handle = fopen($filePath, 'r')) !== FALSE) {
                    $header = fgetcsv($handle); // Skip header row
                    
                    while (($row = fgetcsv($handle)) !== FALSE) {
                        if (count($row) >= 4) { // At least roll_no, name, branch, semester
                            $studentData[] = [
                                'roll_no' => $row[0] ?? '',
                                'name' => $row[1] ?? '',
                                'branch' => $row[2] ?? '',
                                'semester' => $row[3] ?? '',
                                'section' => $row[4] ?? null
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
            
            // Insert student data
            if (!empty($studentData) && empty($errors)) {
                $uploadResult = $studentModel->bulkInsert($studentData);
                
                // Delete uploaded file
                deleteFile($filePath);
                
                if ($uploadResult['success'] > 0) {
                    $_SESSION['success_message'] = "Successfully uploaded {$uploadResult['success']} students";
                    if (!empty($uploadResult['errors'])) {
                        $_SESSION['error_message'] = count($uploadResult['errors']) . " records failed to upload";
                    }
                    redirect('index.php');
                }
            } elseif (empty($studentData)) {
                $errors[] = 'No valid data found in the file';
            }
        } else {
            $errors[] = $uploadResponse['message'];
        }
    }
}

$page_title = 'Bulk Upload Students';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Bulk Upload Students</h1>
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
                <li>Fill in the student details following the format</li>
                <li>Save the file as CSV format</li>
                <li>Upload the file using the form below</li>
            </ol>
        </div>

        <!-- Sample Template -->
        <div class="template-section">
            <h3>CSV File Format</h3>
            <div class="code-block">
                <pre>Roll No,Name,Branch,Semester,Section
CS2021001,John Doe,CSE,3,A
CS2021002,Jane Smith,CSE,3,A
EC2021001,Robert Brown,ECE,3,B
ME2021001,Alice Johnson,MECH,3,C</pre>
            </div>
        </div>

        <!-- Upload Form -->
        <div class="form-container">
            <form method="POST" action="" enctype="multipart/form-data" class="form">
                <div class="form-group">
                    <label for="student_file">Select CSV File: <span class="required">*</span></label>
                    <input type="file" id="student_file" name="student_file" accept=".csv,.xlsx,.xls" required>
                    <small>Accepted formats: CSV, Excel (.xlsx, .xls) - Max size: 5MB</small>
                </div>

                <div class="alert alert-info">
                    <h4>Required Fields:</h4>
                    <ul>
                        <li><strong>Roll No:</strong> Unique roll number</li>
                        <li><strong>Name:</strong> Full name of student</li>
                        <li><strong>Branch:</strong> Branch code (<?php echo implode(', ', array_keys($BRANCHES)); ?>)</li>
                        <li><strong>Semester:</strong> Semester number (1-8)</li>
                    </ul>
                    <h4>Optional Fields:</h4>
                    <ul>
                        <li><strong>Section:</strong> Section (A, B, C, etc.)</li>
                    </ul>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Upload Students</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>

        <!-- Upload Tips -->
        <div class="tips-section">
            <h3>💡 Tips for Successful Upload</h3>
            <ul>
                <li>Ensure the first row contains column headers</li>
                <li>Do not leave required fields (Roll No, Name, Branch, Semester) empty</li>
                <li>Use valid branch codes from the list above</li>
                <li>Semester must be a number between 1 and 8</li>
                <li>Roll numbers must be unique</li>
                <li>Remove any special characters or formatting from the CSV file</li>
            </ul>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
