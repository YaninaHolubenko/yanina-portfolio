<?php
// Record the start time to measure how long the script takes to run;
$executionStartTime = microtime(true);

header("Content-Type: application/json; charset=UTF-8");

// PHPMailer;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . "/../libraries/phpmailer/src/Exception.php";
require __DIR__ . "/../libraries/phpmailer/src/PHPMailer.php";
require __DIR__ . "/../libraries/phpmailer/src/SMTP.php";
require __DIR__ . "/config.php";

// Trim whitespace from text fields before using them;
$name = trim($_POST["name"] ?? "");
$email = trim($_POST["email"] ?? "");
$subject = trim($_POST["subject"] ?? "");
$message = trim($_POST["message"] ?? "");

$error = "";

if ($name === "") {
    $error = "Please enter your name.";
} elseif (mb_strlen($name) > 100) {
    $error = "Your name must be 100 characters or fewer.";
} elseif (preg_match("/[\r\n]/", $name)) {
    $error = "Your name must be on one line.";
} elseif ($email === "") {
    $error = "Please enter your email address.";
} elseif (mb_strlen($email) > 100) {
    $error = "Your email address must be 100 characters or fewer.";
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = "Please enter a valid email address, for example name@example.com.";
} elseif ($subject === "") {
    $error = "Please enter a subject.";
} elseif (mb_strlen($subject) > 100) {
    $error = "The subject must be 100 characters or fewer.";
} elseif (preg_match("/[\r\n]/", $subject)) {
    $error = "The subject must be on one line.";
} elseif ($message === "") {
    $error = "Please enter your message.";
} elseif (mb_strlen($message) > 5000) {
    $error = "Your message must be 5000 characters or fewer.";
}

if ($error !== "") {

    $output["status"]["code"] = "400";
    $output["status"]["name"] = "Validation failed.";
    $output["status"]["description"] = $error;
    $output["status"]["returnedIn"] = (microtime(true) - $executionStartTime) * 1000 . " ms";
    $output["data"] = [];

    echo json_encode($output);

    exit;
}

// Rate limit: no more than 3 messages from one IP address in 10 minutes;
$visitorIp = $_SERVER["REMOTE_ADDR"] ?? "unknown";
$sendLogFile = sys_get_temp_dir() . "/contact-form-" . md5($visitorIp) . ".json";

$maxMessages = 3;
$currentTime = time();
$tenMinutesAgo = $currentTime - 600;

$previousSendTimes = [];

if (file_exists($sendLogFile)) {
    $previousSendTimes = json_decode(file_get_contents($sendLogFile), true) ?? [];
}

$recentSendTimes = [];

foreach ($previousSendTimes as $sendTime) {
    if ($sendTime > $tenMinutesAgo) {
        $recentSendTimes[] = $sendTime;
    }
}

if (count($recentSendTimes) >= $maxMessages) {

    $output["status"]["code"] = "429";
    $output["status"]["name"] = "Too many requests.";
    $output["status"]["description"] = "You have sent several messages in a short time. Please try again in 10 minutes.";
    $output["status"]["returnedIn"] = (microtime(true) - $executionStartTime) * 1000 . " ms";
    $output["data"] = [];

    echo json_encode($output);

    exit;
}

// Create an instance; passing `true` enables exceptions;
$mail = new PHPMailer(true);

try {
    // Server settings;
    $mail->isSMTP();                                            
    $mail->Host       = $mailHost;
    $mail->SMTPAuth   = true;                                 
    $mail->Username   = $mailUser;                     
    $mail->Password   = $mailPassword;                               
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;           
    $mail->Port       = 465;                                    

    // Recipients;
    $mail->setFrom($mailUser, "Portfolio contact form");
    $mail->addAddress($mailTo);
    $mail->addReplyTo($email, $name);

    // Content;
    $safeName = htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
    $safeEmail = htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
    $safeSubject = htmlspecialchars($subject, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
    $safeMessage = nl2br(htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8"));

    $mail->isHTML(true);
    $mail->CharSet = "UTF-8";
    $mail->Subject = "New message: " . $subject;
    $mail->Body    = "<p><strong>Name:</strong> " . $safeName . "</p>"
        . "<p><strong>Email:</strong> " . $safeEmail . "</p>"
        . "<p><strong>Subject:</strong> " . $safeSubject . "</p>"
        . "<p>" . $safeMessage . "</p>";
    $mail->AltBody = "Name: " . $name . "\nEmail: " . $email . "\nSubject: " . $subject . "\n\n" . $message;

    $mail->send();
} catch (Exception $e) {
    error_log("PHPMailer error: " . $mail->ErrorInfo);

    $output["status"]["code"] = "500";
    $output["status"]["name"] = "Sending failed.";
    $output["status"]["description"] = "Your message could not be sent. Please try again later.";
    $output["status"]["returnedIn"] = (microtime(true) - $executionStartTime) * 1000 . " ms";
    $output["data"] = [];

    echo json_encode($output);

    exit;
}

// Save the time of this message for the rate limit;
$recentSendTimes[] = $currentTime;
file_put_contents($sendLogFile, json_encode($recentSendTimes));


$output["status"]["code"] = "200";
$output["status"]["name"] = "ok";
$output["status"]["description"] = "success";
$output["status"]["returnedIn"] = (microtime(true) - $executionStartTime) * 1000 . " ms";
$output["data"] = [];

echo json_encode($output);
