<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Customer Health Profile</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            margin: 0;
            padding: 0;
        }
        .body-container {
            position: relative;
            margin: 0 auto;
            width: 794px;   /* scaled A4 width */
            height: 1123px; /* scaled A4 height */
        }
        .body-image img {
            width: 794px;   /* scaled image width */
            height: 1123px; /* scaled image height */
            display: block;
        }
        .number-label {
            position: absolute;
            font-size: 14px;  /* adjust for smaller scale */
            font-weight: bold;
            color: #000;
            transform: translate(-50%, -50%);
        }

        /* Recalculate positions relative to scaled image */
        .label-a { top: 190px; left: 650px; }  /* Right Arm */
        .label-b { top: 190px; left: 150px; }  /* Left Arm */
        .label-c { top: 310px; left: 150px; }  /* Chest */
        .label-d { top: 410px; left: 150px; }  /* Waistline */
        .label-e { top: 510px; left: 150px; }  /* Abdomen */
        .label-f { top: 510px; left: 650px; }  /* Hip */
        .label-g { top: 730px; left: 150px; }  /* Left Thigh */
        .label-h { top: 730px; left: 650px; }  /* Right Thigh */
    </style>
</head>
<body>

<div class="body-container">
    <div class="body-image">
        <img src="{{ public_path('images/shagf Personal data form.png') }}" alt="Body Measurements">
    </div>

    <!-- Overlay numbers -->
    <div class="number-label label-a">{{ $profile->right_arm_circumference }}</div>
    <div class="number-label label-b">{{ $profile->left_arm_circumference }}</div>
    <div class="number-label label-c">{{ $profile->chest_circumference }}</div>
    <div class="number-label label-d">{{ $profile->waistline }}</div>
    <div class="number-label label-e">{{ $profile->abdominal_circumference }}</div>
    <div class="number-label label-f">{{ $profile->hip_or_pelvis_circumference }}</div>
    <div class="number-label label-g">{{ $profile->left_thigh_circumference }}</div>
    <div class="number-label label-h">{{ $profile->right_thigh_circumference }}</div>
</div>

</body>
</html>
