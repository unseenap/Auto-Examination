<?php
// Email notification handler (for future use)

class EmailHandler {
    private $from = 'noreply@exammanagement.com';
    private $fromName = 'Exam Management System';
    
    public function sendDutyNotification($facultyEmail, $facultyName, $examDetails) {
        $subject = 'Invigilation Duty Assignment';
        $message = "Dear $facultyName,\n\n";
        $message .= "You have been assigned invigilation duty for:\n";
        $message .= "Exam: {$examDetails['exam_name']}\n";
        $message .= "Date: {$examDetails['date']}\n";
        $message .= "Session: {$examDetails['session']}\n";
        $message .= "Room: {$examDetails['room_no']}\n\n";
        $message .= "Please report 15 minutes before the exam starts.\n\n";
        $message .= "Thank you.";
        
        return $this->sendEmail($facultyEmail, $subject, $message);
    }
    
    public function sendReplacementNotification($facultyEmail, $facultyName, $replacementDetails) {
        $subject = 'Invigilation Duty Replacement';
        $message = "Dear $facultyName,\n\n";
        $message .= "Your invigilation duty has been replaced.\n";
        $message .= "Details:\n";
        $message .= "Exam: {$replacementDetails['exam_name']}\n";
        $message .= "Date: {$replacementDetails['date']}\n";
        $message .= "Replacement Faculty: {$replacementDetails['replacement_faculty']}\n\n";
        $message .= "Thank you.";
        
        return $this->sendEmail($facultyEmail, $subject, $message);
    }
    
    private function sendEmail($to, $subject, $message) {
        $headers = "From: {$this->fromName} <{$this->from}>\r\n";
        $headers .= "Reply-To: {$this->from}\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        
        // Use mail() function or PHPMailer library
        return mail($to, $subject, $message, $headers);
    }
}
?>
