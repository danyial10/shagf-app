<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Customer Health Profile</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 14px;
            color: #333;
            line-height: 1.4;
        }
        .container {
            max-width: 800px;
            margin: auto;
            padding: 20px;
            border: 1px solid #eee;
        }
        h1, h2 {
            margin: 0 0 10px 0;
            color: #000;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        table, th, td {
            border: 1px solid #ccc;
        }
        th, td {
            padding: 8px;
            text-align: left;
        }
        .label {
            font-weight: bold;
            background: #f5f5f5;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Customer Health Profile</h1>
    <p><strong>Customer ID:</strong> {{ $profile->user_id }}</p>
    <p><strong>Trainer ID:</strong> {{ $profile->service_provider_id }}</p>
    <p><strong>Date:</strong> {{ \Carbon\Carbon::now()->format('Y-m-d') }}</p>

    <h2>Measurements</h2>
    <table>
        <tr>
            <th class="label">Right Arm Circumference</th>
            <td>{{ $profile->right_arm_circumference }} cm</td>
        </tr>
        <tr>
            <th class="label">Left Arm Circumference</th>
            <td>{{ $profile->left_arm_circumference }} cm</td>
        </tr>
        <tr>
            <th class="label">Chest Circumference</th>
            <td>{{ $profile->chest_circumference }} cm</td>
        </tr>
        <tr>
            <th class="label">Waistline</th>
            <td>{{ $profile->waistline }} cm</td>
        </tr>
        <tr>
            <th class="label">Abdominal Circumference</th>
            <td>{{ $profile->abdominal_circumference }} cm</td>
        </tr>
        <tr>
            <th class="label">Hip/Pelvis Circumference</th>
            <td>{{ $profile->hip_or_pelvis_circumference }} cm</td>
        </tr>
        <tr>
            <th class="label">Left Thigh Circumference</th>
            <td>{{ $profile->left_thigh_circumference }} cm</td>
        </tr>
        <tr>
            <th class="label">Right Thigh Circumference</th>
            <td>{{ $profile->right_thigh_circumference }} cm</td>
        </tr>
    </table>
</div>
</body>
</html>
