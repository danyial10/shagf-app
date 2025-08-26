<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Google Meet Invitation</title>
</head>
<body>
    <h2>Dear {{ $email }},</h2>

    <p>Your Google Meet session has been scheduled with the following details:</p>

    <ul>
        <li><strong>Meeting Link:</strong> <a href="{{ $link }}">{{ $link }}</a></li>
        <li><strong>Date:</strong> {{ $date }}</li>
        <li><strong>Time:</strong> {{ $time }}</li>
    </ul>

    <p>We look forward to your participation.</p>
</body>
</html>
