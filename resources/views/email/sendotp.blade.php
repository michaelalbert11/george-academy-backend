<!DOCTYPE html>
<html>

<head>
    <title>New Email</title>
</head>

<body>
    <h1>Hello, {{ $mail_data['name'] }}</h1>
    <h3>Your Login OTP is,{{$mail_data['otp']}}</h3>
</body>

</html>