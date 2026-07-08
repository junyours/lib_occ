<!DOCTYPE html>
<html>
<head>
    <title>Staff Password Reset OTP</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 500px;
            margin: 30px auto;
            background: #ffffff;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .otp-code {
            font-size: 32px;
            font-weight: bold;
            color: #1e3a8a;
            text-align: center;
            letter-spacing: 5px;
            background: #eef2ff;
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
        }
        .footer {
            font-size: 12px;
            color: #6b7280;
            text-align: center;
            margin-top: 30px;
            border-top: 1px solid #e5e7eb;
            padding-top: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Password Reset Request</h2>
        </div>
        <p>Hello,</p>
        <p>You requested to reset your staff account password. Use the OTP below to complete the process. This code is valid for <strong>15 minutes</strong>.</p>
        <div class="otp-code">{{ $otp }}</div>
        <p>If you did not request a password reset, please ignore this email or contact the library administrator.</p>
        <div class="footer">
            &copy; {{ date('Y') }} Misamis Oriental Provincial Library. All rights reserved.
        </div>
    </div>
</body>
</html>