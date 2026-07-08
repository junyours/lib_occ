<!DOCTYPE html>
<html>
<head>
    <title>Your OTP</title>
</head>
<body>
    <p>Hello {{ $name }},</p>
    <p>Your OTP is: <strong>{{ $otp }}</strong></p>
    <p>This code expires in 10 minutes.</p>
    <p>If you did not request this, please ignore this email.</p>
</body>
</html>