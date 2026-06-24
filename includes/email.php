<?php
// includes/email.php
require_once 'email_config.php';
require_once 'config.php';

// Check and manually include PHPMailer files
$phpmailer_path = dirname(__DIR__) . '/vendor/PHPMailer/src/';

// Include the necessary files manually
require_once $phpmailer_path . 'Exception.php';
require_once $phpmailer_path . 'PHPMailer.php';
require_once $phpmailer_path . 'SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class EmailService {
    private $mail;
    
    public function __construct() {
        $this->mail = new PHPMailer(true);
        $this->configure();
    }
    
    private function configure() {
        try {
            // Server settings
            $this->mail->isSMTP();
            $this->mail->Host       = SMTP_HOST;
            $this->mail->SMTPAuth   = true;
            $this->mail->Username   = SMTP_USERNAME;
            $this->mail->Password   = SMTP_PASSWORD;
            $this->mail->SMTPSecure = SMTP_SECURE;
            $this->mail->Port       = SMTP_PORT;
            
            // From address
            $this->mail->setFrom(SMTP_FROM_EMAIL, 'Thanga Roja Jewellers');
            $this->mail->addReplyTo(SMTP_FROM_EMAIL, 'Thanga Roja Jewellers Support');
            
            // Email format
            $this->mail->isHTML(true);
            
        } catch (Exception $e) {
            error_log("Email configuration error: " . $e->getMessage());
        }
    }

    // ---------------------------------------------------------
    // NEW: Welcome Email
    // ---------------------------------------------------------
    public function sendWelcomeEmail($customerEmail, $fullName, $username, $password) {
        try {
            $this->mail->clearAddresses();
            $this->mail->addAddress($customerEmail, $fullName);
            
            $this->mail->Subject = 'Welcome to Thanga Roja Jewellers!';
            
            $body = "
                <!DOCTYPE html>
                <html>
                <head>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e2e8f0; border-radius: 10px; }
                        .header { background: #881337; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
                        .content { padding: 30px 20px; background: #fdfcfb; }
                        .credentials-box { background: #f8fafc; padding: 20px; border-left: 4px solid #B4941F; margin: 20px 0; border-radius: 4px; }
                        .footer { margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd; font-size: 12px; color: #666; text-align: center; }
                        .btn { background: #B4941F; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h2 style='margin: 0;'>Welcome, $fullName!</h2>
                        </div>
                        <div class='content'>
                            <p>Your customer account has been successfully created at <strong>Thanga Roja Jewellers</strong>.</p>
                            <p>We are thrilled to have you join our exclusive gold savings community. Start your legacy today!</p>
                            
                            <div class='credentials-box'>
                                <p style='margin-top: 0;'><strong>Your Login Credentials:</strong></p>
                                <ul style='margin-bottom: 0; padding-left: 20px;'>
                                    <li><strong>Username:</strong> $username</li>
                                    <li><strong>Email:</strong> $customerEmail</li>
                                    <li><strong>Password:</strong> $password</li>
                                </ul>
                            </div>
                            
                            <p style='color: #64748b; font-size: 0.9em;'><em>Please log in and change your password as soon as possible for security purposes.</em></p>
                            
                            <p style='text-align: center; margin-top: 30px;'>
                                <a href='" . APP_URL . "/login.php' class='btn'>Login to Your Account</a>
                            </p>
                        </div>
                        <div class='footer'>
                            <p>Thank you for choosing us!<br><strong>Thanga Roja Jewellers Team</strong></p>
                            <p>&copy; " . date('Y') . " Thanga Roja Jewellers. All rights reserved.</p>
                        </div>
                    </div>
                </body>
                </html>
            ";
            
            $this->mail->Body = $body;
            $this->mail->AltBody = "Welcome, $fullName!\n\nYour account has been created at Thanga Roja Jewellers.\n\nUsername: $username\nEmail: $customerEmail\nPassword: $password\n\nPlease log in and change your password. \n\nLogin here: " . APP_URL . "/login.php";
            
            return $this->mail->send();
        } catch (Exception $e) {
            error_log("Email send failed: " . $this->mail->ErrorInfo);
            return false;
        }
    }

    // ---------------------------------------------------------
    // NEW: Payment Received (E-Receipt)
    // ---------------------------------------------------------
    public function sendPaymentReceived($customerEmail, $fullName, $transactionId, $amount, $schemeName) {
        try {
            $this->mail->clearAddresses();
            $this->mail->addAddress($customerEmail, $fullName);
            
            $this->mail->Subject = 'Payment Receipt - Thanga Roja Jewellers';
            
            $body = "
                <!DOCTYPE html>
                <html>
                <head>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: #10B981; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                        .content { padding: 20px; background: #fdfcfb; border: 1px solid #e2e8f0; border-top: none; }
                        .receipt-box { background: white; padding: 20px; border: 1px solid #e2e8f0; border-radius: 8px; margin: 20px 0; }
                        .amount { font-size: 24px; font-weight: bold; color: #10B981; text-align: center; margin: 10px 0; }
                        .footer { margin-top: 20px; font-size: 12px; color: #666; text-align: center; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h2 style='margin:0;'>Payment Successful</h2>
                        </div>
                        <div class='content'>
                            <p>Dear $fullName,</p>
                            <p>We have successfully received your payment for the <strong>$schemeName</strong> scheme.</p>
                            
                            <div class='receipt-box'>
                                <div class='amount'>₹" . number_format($amount, 2) . "</div>
                                <hr style='border: 0; border-top: 1px dashed #ccc; margin: 15px 0;'>
                                <table width='100%' style='font-size: 14px;'>
                                    <tr><td style='padding: 5px 0; color: #666;'>Transaction ID:</td><td style='text-align: right; font-weight: bold;'>$transactionId</td></tr>
                                    <tr><td style='padding: 5px 0; color: #666;'>Date:</td><td style='text-align: right; font-weight: bold;'>" . date('d M Y, h:i A') . "</td></tr>
                                    <tr><td style='padding: 5px 0; color: #666;'>Status:</td><td style='text-align: right; font-weight: bold; color: #10B981;'>Completed</td></tr>
                                </table>
                            </div>
                            
                            <p>Your scheme ledger has been updated. You can view your updated gold weight accumulation in your dashboard.</p>
                            
                            <p style='text-align: center; margin-top: 30px;'>
                                <a href='" . APP_URL . "/customer/dashboard.php' style='background: #B4941F; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>View Dashboard</a>
                            </p>
                        </div>
                        <div class='footer'>
                            <p>&copy; " . date('Y') . " Thanga Roja Jewellers. All rights reserved.</p>
                        </div>
                    </div>
                </body>
                </html>
            ";
            
            $this->mail->Body = $body;
            $this->mail->AltBody = "Payment Successful\n\nDear $fullName,\nWe have received your payment of Rs. $amount for the $schemeName scheme.\nTransaction ID: $transactionId\nDate: " . date('d M Y') . "\n\nLogin to your dashboard to view details.";
            
            return $this->mail->send();
        } catch (Exception $e) {
            error_log("Email send failed: " . $this->mail->ErrorInfo);
            return false;
        }
    }

    // ---------------------------------------------------------
    // NEW: Payment Pending (Under Review)
    // ---------------------------------------------------------
    public function sendPaymentPending($customerEmail, $fullName, $transactionId, $amount, $schemeName) {
        try {
            $this->mail->clearAddresses();
            $this->mail->addAddress($customerEmail, $fullName);
            
            $this->mail->Subject = 'Payment Under Review - Thanga Roja Jewellers';
            
            $body = "
                <!DOCTYPE html>
                <html>
                <head>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: #F59E0B; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                        .content { padding: 20px; background: #fdfcfb; border: 1px solid #e2e8f0; border-top: none; }
                        .receipt-box { background: white; padding: 20px; border: 1px solid #e2e8f0; border-radius: 8px; margin: 20px 0; border-left: 4px solid #F59E0B; }
                        .footer { margin-top: 20px; font-size: 12px; color: #666; text-align: center; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h2 style='margin:0;'>Payment Submitted</h2>
                        </div>
                        <div class='content'>
                            <p>Dear $fullName,</p>
                            <p>We have received your payment submission for the <strong>$schemeName</strong> scheme. It is currently under review by our admin team.</p>
                            
                            <div class='receipt-box'>
                                <table width='100%' style='font-size: 14px;'>
                                    <tr><td style='padding: 5px 0; color: #666;'>Amount:</td><td style='text-align: right; font-weight: bold;'>₹" . number_format($amount, 2) . "</td></tr>
                                    <tr><td style='padding: 5px 0; color: #666;'>Transaction ID:</td><td style='text-align: right; font-weight: bold;'>$transactionId</td></tr>
                                    <tr><td style='padding: 5px 0; color: #666;'>Status:</td><td style='text-align: right; font-weight: bold; color: #F59E0B;'>Pending Verification</td></tr>
                                </table>
                            </div>
                            
                            <p>Once verified, your scheme balance and gold weight will be updated automatically. We will notify you when the transaction is completed.</p>
                        </div>
                        <div class='footer'>
                            <p>&copy; " . date('Y') . " Thanga Roja Jewellers. All rights reserved.</p>
                        </div>
                    </div>
                </body>
                </html>
            ";
            
            $this->mail->Body = $body;
            $this->mail->AltBody = "Payment Submitted\n\nDear $fullName,\nYour payment of Rs. $amount for the $schemeName scheme is currently under review.\nTransaction ID: $transactionId\n\nWe will notify you once it is verified.";
            
            return $this->mail->send();
        } catch (Exception $e) {
            error_log("Email send failed: " . $this->mail->ErrorInfo);
            return false;
        }
    }

    // ---------------------------------------------------------
    // NEW: Payment Reminder
    // ---------------------------------------------------------
    public function sendPaymentReminder($customerEmail, $fullName, $amount, $dueDate, $schemeName) {
        try {
            $this->mail->clearAddresses();
            $this->mail->addAddress($customerEmail, $fullName);
            
            $this->mail->Subject = 'Payment Reminder - Thanga Roja Jewellers';
            
            $isOverdue = strtotime($dueDate) < time();
            $headerColor = $isOverdue ? '#DC2626' : '#B4941F';
            $headerText = $isOverdue ? 'Payment Overdue' : 'Upcoming Payment Reminder';
            
            $body = "
                <!DOCTYPE html>
                <html>
                <head>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: $headerColor; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                        .content { padding: 20px; background: #fdfcfb; border: 1px solid #e2e8f0; border-top: none; }
                        .alert-box { background: #f8fafc; padding: 20px; border-left: 4px solid $headerColor; margin: 20px 0; }
                        .footer { margin-top: 20px; font-size: 12px; color: #666; text-align: center; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h2 style='margin:0;'>$headerText</h2>
                        </div>
                        <div class='content'>
                            <p>Dear $fullName,</p>
                            <p>This is a gentle reminder regarding your installment for the <strong>$schemeName</strong> savings plan.</p>
                            
                            <div class='alert-box'>
                                <table width='100%' style='font-size: 15px;'>
                                    <tr><td style='padding: 5px 0; color: #666;'>Installment Amount:</td><td style='text-align: right; font-weight: bold;'>₹" . number_format($amount, 2) . "</td></tr>
                                    <tr><td style='padding: 5px 0; color: #666;'>Due Date:</td><td style='text-align: right; font-weight: bold; color: $headerColor;'>" . date('d M Y', strtotime($dueDate)) . "</td></tr>
                                </table>
                            </div>
                            
                            <p>Please ensure your payment is made " . ($isOverdue ? "immediately" : "on or before the due date") . " to keep your savings on track and maximize your gold accumulation benefits.</p>
                            
                            <p style='text-align: center; margin-top: 30px;'>
                                <a href='" . APP_URL . "/customer/payments.php' style='background: #881337; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold;'>Pay Now</a>
                            </p>
                        </div>
                        <div class='footer'>
                            <p>If you have already made the payment, please ignore this email.</p>
                            <p>&copy; " . date('Y') . " Thanga Roja Jewellers. All rights reserved.</p>
                        </div>
                    </div>
                </body>
                </html>
            ";
            
            $this->mail->Body = $body;
            $this->mail->AltBody = "$headerText\n\nDear $fullName,\nThis is a reminder for your $schemeName installment.\nAmount: Rs. $amount\nDue Date: " . date('d M Y', strtotime($dueDate)) . "\n\nPlease login to your account to complete the payment.";
            
            return $this->mail->send();
        } catch (Exception $e) {
            error_log("Email send failed: " . $this->mail->ErrorInfo);
            return false;
        }
    }

    // ---------------------------------------------------------
    // Existing: Support Ticket Creation
    // ---------------------------------------------------------
    public function sendTicketConfirmation($customerEmail, $ticketNumber, $subject, $message) {
        try {
            $this->mail->clearAddresses();
            $this->mail->addAddress($customerEmail);
            
            $this->mail->Subject = 'Support Ticket Created: ' . $ticketNumber;
            
            $body = "
                <!DOCTYPE html>
                <html>
                <head>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: #881337; color: white; padding: 20px; text-align: center; }
                        .content { padding: 20px; background: #fdfcfb; }
                        .ticket-info { background: white; padding: 15px; border-left: 4px solid #881337; margin: 15px 0; }
                        .footer { margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd; font-size: 12px; color: #666; text-align: center; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h2>Thanga Roja Jewellers Support</h2>
                        </div>
                        <div class='content'>
                            <h3>Your Support Ticket Has Been Created</h3>
                            <p>Thank you for contacting Thanga Roja Jewellers support. Your ticket has been received and will be reviewed by our team.</p>
                            
                            <div class='ticket-info'>
                                <p><strong>Ticket Number:</strong> $ticketNumber</p>
                                <p><strong>Subject:</strong> $subject</p>
                                <p><strong>Submitted:</strong> " . date('F j, Y, g:i a') . "</p>
                            </div>
                            
                            <p><strong>Your Message:</strong></p>
                            <p>" . nl2br(htmlspecialchars($message)) . "</p>
                            
                            <p>You can track the status of your ticket by logging into your account.</p>
                            
                            <p style='margin-top: 30px; text-align: center;'>
                                <a href='" . APP_URL . "/customer/support.php' style='background: #881337; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>
                                    View Your Ticket
                                </a>
                            </p>
                        </div>
                        <div class='footer'>
                            <p>This is an automated message. Please do not reply to this email.</p>
                            <p>&copy; " . date('Y') . " Thanga Roja Jewellers. All rights reserved.</p>
                        </div>
                    </div>
                </body>
                </html>
            ";
            
            $this->mail->Body = $body;
            
            // Plain text alternative
            $this->mail->AltBody = "Support Ticket Created\n\nTicket Number: $ticketNumber\nSubject: $subject\n\nYour message: $message\n\nYou can track your ticket at: " . APP_URL . "/customer/support.php";
            
            return $this->mail->send();
            
        } catch (Exception $e) {
            error_log("Email send failed: " . $this->mail->ErrorInfo);
            return false;
        }
    }
    
    // ---------------------------------------------------------
    // Existing: Support Ticket Reply
    // ---------------------------------------------------------
    public function sendTicketReply($customerEmail, $ticketNumber, $adminName, $replyMessage) {
        try {
            $this->mail->clearAddresses();
            $this->mail->addAddress($customerEmail);
            
            $this->mail->Subject = 'Reply to Your Support Ticket: ' . $ticketNumber;
            
            $body = "
                <!DOCTYPE html>
                <html>
                <head>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: #B4941F; color: white; padding: 20px; text-align: center; }
                        .content { padding: 20px; background: #fdfcfb; }
                        .reply-box { background: white; padding: 15px; border-left: 4px solid #B4941F; margin: 15px 0; }
                        .footer { margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd; font-size: 12px; color: #666; text-align: center;}
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h2>Thanga Roja Jewellers Support</h2>
                        </div>
                        <div class='content'>
                            <h3>Update on Your Support Ticket</h3>
                            <p>Our support team has responded to your ticket.</p>
                            
                            <div class='reply-box'>
                                <p><strong>Ticket Number:</strong> $ticketNumber</p>
                                <p><strong>From:</strong> $adminName (Support Team)</p>
                                <p><strong>Date:</strong> " . date('F j, Y, g:i a') . "</p>
                            </div>
                            
                            <p><strong>Reply:</strong></p>
                            <p>" . nl2br(htmlspecialchars($replyMessage)) . "</p>
                            
                            <p style='margin-top: 30px; text-align: center;'>
                                <a href='" . APP_URL . "/customer/support.php' style='background: #B4941F; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>
                                    View Complete Conversation
                                </a>
                            </p>
                        </div>
                        <div class='footer'>
                            <p>This is an automated message. Please do not reply to this email.</p>
                            <p>&copy; " . date('Y') . " Thanga Roja Jewellers. All rights reserved.</p>
                        </div>
                    </div>
                </body>
                </html>
            ";
            
            $this->mail->Body = $body;
            $this->mail->AltBody = "Update on Your Support Ticket\n\nTicket Number: $ticketNumber\nFrom: $adminName\n\nReply: $replyMessage\n\nView complete conversation at: " . APP_URL . "/customer/support.php";
            
            return $this->mail->send();
            
        } catch (Exception $e) {
            error_log("Email send failed: " . $this->mail->ErrorInfo);
            return false;
        }
    }
    
    // ---------------------------------------------------------
    // Existing: Ticket Status Update
    // ---------------------------------------------------------
    public function sendTicketStatusUpdate($customerEmail, $ticketNumber, $oldStatus, $newStatus, $adminName) {
        try {
            $this->mail->clearAddresses();
            $this->mail->addAddress($customerEmail);
            
            $this->mail->Subject = 'Ticket Status Updated: ' . $ticketNumber;
            
            $statusColors = [
                'open' => '#881337',
                'in_progress' => '#B4941F',
                'resolved' => '#10B981',
                'closed' => '#64748B'
            ];
            
            $body = "
                <!DOCTYPE html>
                <html>
                <head>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: {$statusColors[$newStatus]}; color: white; padding: 20px; text-align: center; }
                        .content { padding: 20px; background: #fdfcfb; }
                        .status-box { background: white; padding: 15px; border-radius: 5px; margin: 15px 0; border: 1px solid #e2e8f0; }
                        .footer { margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd; font-size: 12px; color: #666; text-align: center; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h2>Ticket Status Updated</h2>
                        </div>
                        <div class='content'>
                            <h3>Your Support Ticket Status Has Changed</h3>
                            
                            <div class='status-box'>
                                <p><strong>Ticket Number:</strong> $ticketNumber</p>
                                <p><strong>Status Changed From:</strong> <span style='color: {$statusColors[$oldStatus]}'>" . ucfirst(str_replace('_', ' ', $oldStatus)) . "</span></p>
                                <p><strong>Status Changed To:</strong> <span style='color: {$statusColors[$newStatus]}; font-weight: bold;'>" . ucfirst(str_replace('_', ' ', $newStatus)) . "</span></p>
                                <p><strong>Updated By:</strong> $adminName</p>
                                <p><strong>Date:</strong> " . date('F j, Y, g:i a') . "</p>
                            </div>
                            
                            <p>You can view your ticket details by logging into your account.</p>
                            
                            <p style='margin-top: 30px; text-align: center;'>
                                <a href='" . APP_URL . "/customer/support.php' style='background: {$statusColors[$newStatus]}; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>
                                    View Ticket Details
                                </a>
                            </p>
                        </div>
                        <div class='footer'>
                            <p>This is an automated message. Please do not reply to this email.</p>
                            <p>&copy; " . date('Y') . " Thanga Roja Jewellers. All rights reserved.</p>
                        </div>
                    </div>
                </body>
                </html>
            ";
            
            $this->mail->Body = $body;
            $this->mail->AltBody = "Ticket Status Updated\n\nTicket Number: $ticketNumber\nStatus changed from " . ucfirst(str_replace('_', ' ', $oldStatus)) . " to " . ucfirst(str_replace('_', ' ', $newStatus)) . "\nUpdated by: $adminName\n\nView ticket at: " . APP_URL . "/customer/support.php";
            
            return $this->mail->send();
            
        } catch (Exception $e) {
            error_log("Email send failed: " . $this->mail->ErrorInfo);
            return false;
        }
    }
}
?>