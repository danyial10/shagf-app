<!DOCTYPE html>
<html>
<head>
    <title>Email </title>
</head>
<body>
{{ is_object($message) ? json_encode($message) : $message }}
</body>
</html>
