<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Certificate of Completion</title>
    <style>
        @page {
            margin: 0;
            size: A4 landscape;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            margin: 0;
            padding: 40px;
            background-color: #f8fafc;
            color: #1e293b;
            text-align: center;
            box-sizing: border-box;
        }
        .border-container {
            border: 8px solid #4f46e5;
            padding: 40px;
            background: #ffffff;
            height: 82%;
            position: relative;
            box-shadow: 0 0 20px rgba(0,0,0,0.05);
        }
        .inner-border {
            border: 2px dashed #cbd5e1;
            padding: 30px;
            height: 90%;
        }
        .header {
            font-size: 14px;
            letter-spacing: 4px;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 10px;
        }
        .title {
            font-size: 34px;
            font-weight: bold;
            color: #1e1b4b;
            margin: 0 0 15px 0;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        .subtitle {
            font-size: 15px;
            color: #64748b;
            margin-bottom: 25px;
        }
        .student-name {
            font-size: 36px;
            font-weight: bold;
            color: #4f46e5;
            border-bottom: 2px solid #e2e8f0;
            display: inline-block;
            padding: 0 40px 10px 40px;
            margin-bottom: 25px;
        }
        .course-desc {
            font-size: 16px;
            color: #334155;
            max-width: 650px;
            margin: 0 auto 35px auto;
            line-height: 1.6;
        }
        .course-title {
            font-weight: bold;
            color: #0f172a;
        }
        .footer {
            margin-top: 40px;
            display: table;
            width: 100%;
        }
        .footer-col {
            display: table-cell;
            width: 33.33%;
            vertical-align: bottom;
            text-align: center;
        }
        .signature-line {
            width: 180px;
            border-bottom: 1px solid #94a3b8;
            margin: 0 auto 8px auto;
        }
        .signature-name {
            font-size: 13px;
            font-weight: bold;
            color: #334155;
        }
        .signature-title {
            font-size: 11px;
            color: #64748b;
        }
        .cert-id {
            font-size: 11px;
            color: #94a3b8;
            letter-spacing: 1px;
        }
    </style>
</head>
<body>
    <div class="border-container">
        <div class="inner-border">
            <div class="header">Certificate of Completion</div>
            <div class="title">E-Learning Platform</div>
            <div class="subtitle">This is proudly presented to</div>

            <div class="student-name">{{ $student_name }}</div>

            <div class="course-desc">
                for successfully completing all requirements and comprehensive curriculum of the online course
                <br>
                <span class="course-title">"{{ $course_title }}"</span>
            </div>

            <div class="footer">
                <div class="footer-col">
                    <div class="signature-line"></div>
                    <div class="signature-name">{{ $completed_date }}</div>
                    <div class="signature-title">Date of Completion</div>
                </div>
                <div class="footer-col">
                    <div class="cert-id">{{ $certificate_id }}</div>
                </div>
                <div class="footer-col">
                    <div class="signature-line"></div>
                    <div class="signature-name">{{ $teacher_name }}</div>
                    <div class="signature-title">Course Instructor</div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>