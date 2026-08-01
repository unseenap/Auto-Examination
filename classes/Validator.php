<?php
/**
 * Validator Class
 * Handles input validation and sanitization
 */
class Validator {
    
    /**
     * Sanitize string input
     */
    public static function sanitizeString($input) {
        return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Sanitize input (alias for sanitizeString for instance usage)
     */
    public function sanitize($input) {
        return self::sanitizeString($input);
    }

    /**
     * Sanitize email
     */
    public static function sanitizeEmail($email) {
        return filter_var(trim($email), FILTER_SANITIZE_EMAIL);
    }

    /**
     * Validate email
     */
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validate required field
     */
    public static function required($value) {
        return !empty(trim($value));
    }

    /**
     * Validate minimum length
     */
    public static function minLength($value, $min) {
        return strlen(trim($value)) >= $min;
    }

    /**
     * Validate maximum length
     */
    public static function maxLength($value, $max) {
        return strlen(trim($value)) <= $max;
    }

    /**
     * Validate numeric value
     */
    public static function isNumeric($value) {
        return is_numeric($value);
    }

    /**
     * Validate integer value
     */
    public static function isInteger($value) {
        return filter_var($value, FILTER_VALIDATE_INT) !== false;
    }

    /**
     * Validate positive integer
     */
    public static function isPositiveInteger($value) {
        return self::isInteger($value) && $value > 0;
    }

    /**
     * Validate date format (YYYY-MM-DD)
     */
    public static function isValidDate($date) {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }

    /**
     * Validate phone number (basic)
     */
    public static function isValidPhone($phone) {
        return preg_match('/^[0-9]{10}$/', $phone);
    }

    /**
     * Validate roll number format
     */
    public static function isValidRollNo($rollNo) {
        return preg_match('/^[A-Z0-9\-]+$/i', $rollNo);
    }

    /**
     * Validate room number format
     */
    public static function isValidRoomNo($roomNo) {
        return preg_match('/^[A-Z0-9\-]+$/i', $roomNo);
    }

    /**
     * Validate username (alphanumeric and underscore)
     */
    public static function isValidUsername($username) {
        return preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username);
    }

    /**
     * Validate password strength
     */
    public static function isStrongPassword($password) {
        // At least 8 characters, one uppercase, one lowercase, one number
        return strlen($password) >= 8 
            && preg_match('/[A-Z]/', $password) 
            && preg_match('/[a-z]/', $password) 
            && preg_match('/[0-9]/', $password);
    }

    /**
     * Validate enum value
     */
    public static function inArray($value, $array) {
        return in_array($value, $array);
    }

    /**
     * Validate file upload
     */
    public static function validateFileUpload($file, $allowedExtensions = [], $maxSize = MAX_FILE_SIZE) {
        $errors = [];
        
        if (!isset($file['error']) || is_array($file['error'])) {
            $errors[] = 'Invalid file upload';
            return $errors;
        }
        
        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_NO_FILE:
                $errors[] = 'No file uploaded';
                return $errors;
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $errors[] = 'File size exceeds limit';
                return $errors;
            default:
                $errors[] = 'Unknown upload error';
                return $errors;
        }
        
        if ($file['size'] > $maxSize) {
            $errors[] = 'File size exceeds ' . ($maxSize / 1024 / 1024) . 'MB';
        }
        
        if (!empty($allowedExtensions)) {
            $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($fileExtension, $allowedExtensions)) {
                $errors[] = 'Invalid file type. Allowed: ' . implode(', ', $allowedExtensions);
            }
        }
        
        return $errors;
    }

    /**
     * Validate multiple fields at once
     */
    public static function validateFields($data, $rules) {
        $errors = [];
        
        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? '';
            
            foreach ($fieldRules as $rule => $param) {
                switch ($rule) {
                    case 'required':
                        if (!self::required($value)) {
                            $errors[$field][] = ucfirst($field) . ' is required';
                        }
                        break;
                    
                    case 'email':
                        if (!empty($value) && !self::validateEmail($value)) {
                            $errors[$field][] = 'Invalid email format';
                        }
                        break;
                    
                    case 'min':
                        if (!self::minLength($value, $param)) {
                            $errors[$field][] = ucfirst($field) . ' must be at least ' . $param . ' characters';
                        }
                        break;
                    
                    case 'max':
                        if (!self::maxLength($value, $param)) {
                            $errors[$field][] = ucfirst($field) . ' must not exceed ' . $param . ' characters';
                        }
                        break;
                    
                    case 'numeric':
                        if (!empty($value) && !self::isNumeric($value)) {
                            $errors[$field][] = ucfirst($field) . ' must be numeric';
                        }
                        break;
                    
                    case 'integer':
                        if (!empty($value) && !self::isInteger($value)) {
                            $errors[$field][] = ucfirst($field) . ' must be an integer';
                        }
                        break;
                    
                    case 'positive':
                        if (!empty($value) && !self::isPositiveInteger($value)) {
                            $errors[$field][] = ucfirst($field) . ' must be a positive number';
                        }
                        break;
                    
                    case 'date':
                        if (!empty($value) && !self::isValidDate($value)) {
                            $errors[$field][] = 'Invalid date format (YYYY-MM-DD)';
                        }
                        break;
                    
                    case 'in':
                        if (!empty($value) && !self::inArray($value, $param)) {
                            $errors[$field][] = 'Invalid ' . $field . ' value';
                        }
                        break;
                }
            }
        }
        
        return $errors;
    }

    /**
     * Generate error message string from errors array
     */
    public static function formatErrors($errors) {
        $messages = [];
        foreach ($errors as $field => $fieldErrors) {
            if (is_array($fieldErrors)) {
                $messages = array_merge($messages, $fieldErrors);
            } else {
                $messages[] = $fieldErrors;
            }
        }
        return implode(', ', $messages);
    }
}
?>
