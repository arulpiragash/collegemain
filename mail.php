<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';


// Database connection
$servername = "localhost";
$username   = "root";       // DB username
$password   = "1234";           // DB password
$dbname     = "contacts"; // DB name

$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// Only allow POST; redirect others to the form
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header('Location: /collegemain/contact.html', true, 302);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name    = $conn->real_escape_string(trim($_POST['name'] ?? ''));
    $phone   = $conn->real_escape_string(trim($_POST['phone'] ?? ''));
    $email   = $conn->real_escape_string(trim($_POST['email'] ?? ''));
    $purpose = $conn->real_escape_string(trim($_POST['contact_purpose'] ?? ''));
    $course_heading = $conn->real_escape_string(trim($_POST['course_heading'] ?? ''));
    $message = $conn->real_escape_string(trim($_POST['message'] ?? ''));
    $course = $conn->real_escape_string(trim($_POST['course'] ?? ''));

    // Basic validations
    $errors = [];
    if ($name === '') { $errors[] = 'Full Name is required.'; }
    if ($phone === '') { $errors[] = 'Telephone Number is required.'; }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Valid Email is required.'; }
    if ($purpose === '') { $errors[] = 'Contact Purpose is required.'; }
    if ($course_heading === '' && ($purpose == "administration" || $purpose == "other")) { $errors[] = 'Course Heading is required.'; }
    if ($message === '' && ($purpose == "administration" && $purpose == "other")) { $errors[] = 'Message is required.'; }

    if (!empty($errors)) {
        echo '<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Form Validation Errors</title>
  <style>
    body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
    .container { max-width: 600px; margin: 50px auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1);} 
    h1 { color: #dc3545; }
    ul { text-align: left; }
    a.btn { display: inline-block; padding: 10px 20px; background: #004080; color: #fff; text-decoration: none; border-radius: 5px; margin-top: 20px; }
    a.btn:hover { background: #0066cc; }
  </style>
</head>
<body>
  <div class="container">
    <h1>Please fix the following</h1>
    <ul>';
        foreach ($errors as $e) { echo '<li>' . htmlspecialchars($e) . '</li>'; }
        echo '</ul>
    <a href="contact.html" class="btn">Back to Contact Form</a>
  </div>
</body>
</html>';
        exit;
    }

    // Save into database (use existing columns if present; ignore removed ones)
    $sql = "INSERT INTO contacts (name, phone, email, contact_purpose, course_heading, message) 
            VALUES ('$name', '$phone', '$email', '$purpose', '$course_heading', '$message')";

    if ($conn->query($sql) === TRUE) {
        // Build email body and subject derived from purpose
        $derivedSubject = 'New Inquiry - ' . ucfirst($purpose);

        $body  ='
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>New Inquiry</title>
  <style>
    body { font-family: Arial, sans-serif; background-color: #f4f4f4; color: #333; }
    .container { max-width: 600px; margin: 0 auto; background: #fff; padding: 20px; border-radius: 8px; }
    h2 { color: #004080; }
    p { line-height: 1.5; }
    .info { background-color: #e8f0fe; padding: 10px; border-radius: 5px; margin-top: 10px; }
    .footer { font-size: 12px; color: #777; text-align: center; margin-top: 20px; }
    .label { font-weight: bold; color: #004080; }
  </style>
</head>
<body>
  <div class="container">
    <h2>New Contact Form Submission</h2>
    <p>You have received a new inquiry from your website. Details are below:</p>
    
    <div class="info">
      <p><span class="label">Name:</span> ' . htmlspecialchars($name) . '</p>
      <p><span class="label">Phone:</span> ' . htmlspecialchars($phone) . '</p>
      <p><span class="label">Email:</span> ' . htmlspecialchars($email) . '</p>
      <p><span class="label">Purpose:</span> ' . htmlspecialchars($purpose) .'</p>'.

      ($purpose == "administration" || $purpose == "other" ?
      '<p><span class="label">Course Heading:</span> ' . htmlspecialchars($course_heading) . '</p>
      <p><span class="label">Message:</span><br>' . nl2br(htmlspecialchars($message)) . '</p>':
      '<p><span class="label">Course:</span><br>' . nl2br(htmlspecialchars($course)) . '</p>').
      
      '
    </div>

    <p>Please respond to the user as soon as possible.</p>
    
    <div class="footer">
      &copy; ' . date("Y") . ' Your Institute Name. All rights reserved.
    </div>
  </div>
</body>
</html>
';

        // PHPMailer
        $mail = new PHPMailer(true);

         try {
        // SMTP settings
        $mail->isSMTP();
        $mail->isHTML(true);
        $mail->Host       = 'smtp.gmail.com'; // Gmail SMTP server
        $mail->SMTPAuth   = true;
        $mail->Username   = 'arulpiragashj19@gmail.com'; // your Gmail
        $mail->Password   = 'wgxeeneozbspjcij'; // Gmail app password
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;

        // Recipients
        $mail->setFrom($email, $name);
        $mail->addAddress($email); // send to institute inbox
        $mail->addReplyTo($email, $name);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $derivedSubject;
        $mail->Body    = $body;

        $mail->send();
         echo '<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Message Sent Successfully</title>
  <style>
    body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
    .container { max-width: 600px; margin: 50px auto; background: #fff; padding: 30px; border-radius: 8px; text-align: center; box-shadow: 0 4px 8px rgba(0,0,0,0.1);} 
    h1 { color: #28a745; }
    p { font-size: 16px; line-height: 1.5; }
    a.btn { display: inline-block; padding: 10px 20px; background: #004080; color: #fff; text-decoration: none; border-radius: 5px; margin-top: 20px; }
    a.btn:hover { background: #0066cc; }
  </style>
</head>
<body>
  <div class="container">
    <h1>Thank You!</h1>
    <p>Your message has been sent successfully. Our team will get back to you shortly.</p>
    <a href="index.html" class="btn">Return to Home</a>
  </div>
</body>
</html>';
    } catch (Exception $e) {
        echo '<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Message Not Sent</title>
  <style>
    body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
    .container { max-width: 600px; margin: 50px auto; background: #fff; padding: 30px; border-radius: 8px; text-align: center; box-shadow: 0 4px 8px rgba(0,0,0,0.1);} 
    h1 { color: #dc3545; }
    p { font-size: 16px; line-height: 1.5; }
    a.btn { display: inline-block; padding: 10px 20px; background: #004080; color: #fff; text-decoration: none; border-radius: 5px; margin-top: 20px; }
    a.btn:hover { background: #0066cc; }
  </style>
</head>
<body>
  <div class="container">
    <h1>Oops!</h1>
    <p>There was a problem sending your message. Please try again or contact us directly at <a href="mailto:' . htmlspecialchars($to) . '">' . htmlspecialchars($to) . '</a>.</p>
    <a href="contact.html" class="btn">Back to Contact Form</a>
  </div>
</body>
</html>
';
    }
    } else {
        echo '<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Message Not Sent</title>
  <style>
    body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
    .container { max-width: 600px; margin: 50px auto; background: #fff; padding: 30px; border-radius: 8px; text-align: center; box-shadow: 0 4px 8px rgba(0,0,0,0.1);} 
    h1 { color: #dc3545; }
    p { font-size: 16px; line-height: 1.5; }
    a.btn { display: inline-block; padding: 10px 20px; background: #004080; color: #fff; text-decoration: none; border-radius: 5px; margin-top: 20px; }
    a.btn:hover { background: #0066cc; }
  </style>
</head>
<body>
  <div class="container">
    <h1>Oops!</h1>
    <p>' . htmlspecialchars($conn->error) . '</p>
    <a href="contact.html" class="btn">Back to Contact Form</a>
  </div>
</body>
</html>
';
    }
}
$conn->close();
?>
