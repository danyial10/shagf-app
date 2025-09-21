<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personal Data with Social Footer</title>
    <style>
        body {
            font-family: "DejaVu Sans", sans-serif;
            margin: 0;
            padding: 20px;
            color: #000;
            background: linear-gradient(to bottom, #f5f9ff, #e6f2ff);
            min-height: 100vh;
            position: relative;
            padding-bottom: 70px;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .header .title {
            text-align: center;
            flex: 1;
        }

        .header .title h2 {
            margin: 0;
            font-size: 24px;
            color: #0b2d6b;
        }

        .header .title p {
            margin: 2px 0 0;
            font-size: 16px;
            color: #0b2d6b;
        }

        .line {
            border-top: 1px solid #0b2d6b;
            margin: 15px 0 25px;
        }

        .main-section {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            flex-wrap: wrap;
        }

        .data-box {
            background: #d4ebf8;
            border-radius: 10px;
            padding: 15px 20px;
            width: 100%;
            max-width: 600px;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.1);
        }
        .measurements-box {
            border-radius: 10px;
            padding: 15px 20px;
            width: 100%;
            max-width: 600px;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
        }

        table.data-table td {
            padding: 6px 10px;
            font-size: 14px;
            border-bottom: 1px solid #eeeeee;
        }
        .data-box .label {
            font-weight: bold;
        }
        .measurements-box .label {
            font-weight: normal;
        }

        .value {
            text-align: right;
            font-weight: 600;
            color: #0b2d6b;
            width: 40%;
        }

        /* Measurements Section */
        .measurements {
            margin-top: 10px;
            text-align: right;
        }

        .measurements h3 {
            margin: 0;
            font-size: 20px;
            font-weight: bold;
            color: #0b2d6b;
        }

        .measurements p {
            margin: 5px 0 15px;
            font-size: 16px;
            font-weight: bold;
            color: #0b2d6b;
        }

        .check-list {
            margin-top: 10px;
        }

        .check-item {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            justify-content: flex-end;
        }

        .check-box {
            width: 20px;
            height: 20px;
            background: #d4ebf8;
            margin-left: 10px;
            border: 1px solid #999;
            border-radius: 4px;
        }

        .check-label {
            font-size: 15px;
            font-weight: bold;
        }

        .footer {
            position: fixed;
            bottom: 0;
            right: 0;
            width: 100%;
            padding: 15px 20px;
            display: flex;
            justify-content: flex-end; /* align to right */
            align-items: center;
            gap: 30px; /* spacing between items */
            background: transparent;
            font-size: 15px;
            color: #0b2d6b;
            font-weight: 600;
        }

        .footer-contact {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .footer-icon {
            font-size: 18px;
            width: 20px;
            text-align: center;
        }

    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <div style="float: right">
            <img src="https://dev74.codegreen.technology/nawat/admin/img/logo.png" alt="Shagf" style="width: 100%; max-width: 200px" />
        </div>
        <div class="title">
            <h2>بيانات شخصية</h2>
            <p>Personal data</p>
        </div>
    </div>

    <div class="line"></div>

    <div class="main-section">
        <!-- Personal Info -->
        <div class="data-box">
            <table class="data-table">
                <tr>
                    <td class="label">Name / الاسم</td>
                    <td class="value">{{ $user->userprofile->name ?? '---' }}</td>
                </tr>
                <tr>
                    <td class="label">Age / العمر</td>
                    <td class="value">{{ $age ?? '---' }}</td>
                </tr>
                <tr>
                    <td class="label">Date / التاريخ</td>
                    <td class="value">{{ now()->format('d-m-Y') }}</td>
                </tr>
                <tr>
                    <td class="label">Mobile / رقم الجوال</td>
                    <td class="value">{{ $user->mobileno ?? '---' }}</td>
                </tr>
            </table>
        </div>

        <!-- Measurements -->
        <div class="measurements">
            <h3>المقاسات</h3>
            <p>MEASUREMENTS</p>
            <div class="check-list">
                <div class="check-item">
                    <span class="check-label">CM</span>
                </div>
                <div class="check-item">

                    <span class="check-label">INCHES</span>
                </div>
            </div>
        </div>

        <!-- Body Measurements -->
        <div class="measurements-box">
            <table class="data-table">
                <tr>
                    <td class="label">Right arm circumference / محيط الذراع اليمين</td>
                    <td class="value">{{ $healthProfile->right_arm_circumference ?? '---' }}</td>
                </tr>
                <tr>
                    <td class="label">Left arm circumference / محيط الذراع اليسار</td>
                    <td class="value">{{ $healthProfile->left_arm_circumference ?? '---' }}</td>
                </tr>
                <tr>
                    <td class="label">Chest circumference / محيط الصدر</td>
                    <td class="value">{{ $healthProfile->chest_circumference ?? '---' }}</td>
                </tr>
                <tr>
                    <td class="label">Waistline / محيط الخصر</td>
                    <td class="value">{{ $healthProfile->waistline ?? '---' }}</td>
                </tr>
                <tr>
                    <td class="label">Abdominal circumference / محيط البطن</td>
                    <td class="value">{{ $healthProfile->abdominal_circumference ?? '---' }}</td>
                </tr>
                <tr>
                    <td class="label">Left thigh circumference / محيط الفخذ اليسار</td>
                    <td class="value">{{ $healthProfile->left_thigh_circumference ?? '---' }}</td>
                </tr>
                <tr>
                    <td class="label">Hip or pelvis circumference / محيط الورك او الحوض</td>
                    <td class="value">{{ $healthProfile->hip_or_pelvis_circumference ?? '---' }}</td>
                </tr>
                <tr>
                    <td class="label">Right thigh circumference / محيط الفخذ اليمين</td>
                    <td class="value">{{ $healthProfile->right_thigh_circumference ?? '---' }}</td>
                </tr>
                <tr>
                    <td class="label">Height /  ارتفاع </td>
                    <td class="value">{{ $healthProfile->height ?? '---' }}</td>
                </tr>
                <tr>
                    <td class="label">Weight /  وزن </td>
                    <td class="value">{{ $healthProfile->weight ?? '---' }}</td>
                </tr>
            </table>
        </div>
    </div>
    <table style="width:100%; border-collapse:collapse;">
        <tr>
            <td style="height:90px;">&nbsp;</td>
        </tr>
    </table>
{{--    footer--}}

    <table style="width:100%; border-collapse:collapse; font-family: DejaVu Sans, sans-serif; font-size:14px;">
        <tr>
            <td style="width:65%;"></td>
            <td style="width:35%; text-align:right; vertical-align:middle;">
                <table style="border-collapse:collapse; display:inline-table; white-space:nowrap;">
                    <tr>
                        <!-- WhatsApp -->
                        <td style="padding:0 8px; white-space:nowrap; vertical-align:middle;">
                            <img src="{{ public_path('images/whatsapp.jpg') }}"
                                 alt="WA"
                                 style="height:16px; display:inline-block; vertical-align:middle;">
                            <span style="margin-left:6px; display:inline-block; vertical-align:middle;">
              0551309323
            </span>
                        </td>

                        <!-- Instagram -->
                        <td style="padding:0 8px; white-space:nowrap; vertical-align:middle;">
                            <img src="{{ public_path('images/insta.jpg') }}"
                                 alt="IG"
                                 style="height:16px; display:inline-block; vertical-align:middle;">
                            <span style="margin-left:6px; display:inline-block; vertical-align:middle;">
              shagf.app
            </span>
                        </td>

                        <!-- Gmail -->
                        <td style="padding:0 8px; white-space:nowrap; vertical-align:middle;">
                            <img src="{{ public_path('images/gmail.png') }}"
                                 alt="Mail"
                                 style="height:16px; display:inline-block; vertical-align:middle;">
                            <span style="margin-left:6px; display:inline-block; vertical-align:middle;">
              shagfapp@gmail.com
            </span>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
