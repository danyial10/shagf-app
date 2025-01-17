<!DOCTYPE html>
<html>
<head>
    <title>OTP for Registration</title>
</head>
<body>
    <h1>Your Otp has been generated</h1>
    <p>Dear {{ $name }},  </p>
    <p>Your OTP for shagfapp is successfully generated.Please don't share with it anyone.
        Your OTP is: <strong>{{ $otp }}</strong></p><br>
    <p>Please note that your otp is valid for only 5 mins.For any further assistances,please contact us <a href="mailto:{{ $customer_care_email }}">{{ $customer_care_email }}</a></p><br>
    <p>Thanks,</p>
    <p>Shagf Team</p> 
    <br>
    <div style="padding: 50px;background-color: #ccc;">
        <p style="text-align: center;">Shagf</p>
        <p style="text-align:center;">Riyadh</p>
        <p style="text-align:center;">KSA</p>
    </div>
</body>
</html>