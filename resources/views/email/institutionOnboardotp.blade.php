<!DOCTYPE html>
<html>

<head>
    <title>New Email</title>
</head>

<body>
    <h1>{{ $mail_data['institution_name'] }} Successfully Onboarded on George Academy.</h1>
    <h2>Login Details :</h2>
    <h4>Your Username is,{{$mail_data['email_id']}}</h4>
    <h4>Your Password is,{{$mail_data['password']}}</h4>

</body>

</html>