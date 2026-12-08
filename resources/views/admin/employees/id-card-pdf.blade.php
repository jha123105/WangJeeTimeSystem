<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>ID Card — {{ $employee->full_name }}</title>
    <style>
        @page {
            size: 260pt 410pt;
            margin: 0;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            width: 260pt;
            height: 410pt;
            font-family: 'DejaVu Sans', sans-serif;
            background-color: #FFFFFF;
            color: #1F2937;
            position: relative;
            overflow: hidden;
        }

        /* Header Banner */
        .header {
            background-color: #2E7D32;
            color: #FFFFFF;
            padding: 8pt 14pt 11pt 14pt;
            border-bottom: 3pt solid #1B5E20;
            text-align: center;
        }

        .lanyard-slot {
            width: 34pt;
            height: 6pt;
            margin: 0 auto 7pt auto;
            background-color: #FFFFFF;
            border: 1pt solid #1B5E20;
            border-radius: 4pt;
        }

        .brand-table {
            margin: 0 auto;
            border-collapse: collapse;
        }

        .brand-logo-cell {
            width: 28pt;
            vertical-align: middle;
            padding-right: 7pt;
        }

        .brand-logo-box {
            width: 26pt;
            height: 26pt;
            background-color: #FFFFFF;
            border-radius: 6pt;
            padding: 2pt;
            text-align: center;
        }

        .brand-text-cell {
            text-align: left;
            vertical-align: middle;
        }

        .brand-title {
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: -0.2pt;
            line-height: 1.1;
            color: #FFFFFF;
        }

        .brand-subtitle {
            font-size: 6pt;
            font-weight: bold;
            letter-spacing: 0.7pt;
            text-transform: uppercase;
            color: #D1FAE5;
            margin-top: 2pt;
        }

        /* Main Body */
        .body-content {
            padding: 13pt 16pt 0 16pt;
            text-align: center;
        }

        /* Avatar Frame */
        .avatar-frame {
            width: 82pt;
            height: 82pt;
            margin: 0 auto;
            border-radius: 15pt;
            border: 2pt solid #2E7D32;
            background-color: #ECFDF5;
            overflow: hidden;
        }

        .avatar-photo {
            width: 82pt;
            height: 82pt;
            object-fit: cover;
            display: block;
        }

        .avatar-initials-table {
            width: 100%;
            height: 82pt;
            border-collapse: collapse;
        }

        .avatar-initials-cell {
            width: 100%;
            height: 82pt;
            text-align: center;
            vertical-align: middle;
            font-size: 25pt;
            font-weight: bold;
            color: #2E7D32;
            letter-spacing: 1pt;
        }

        /* Employee Name & Position */
        .employee-name {
            margin-top: 9pt;
            font-size: 13pt;
            font-weight: bold;
            color: #111827;
            line-height: 1.2;
        }

        .position-wrap {
            margin-top: 4pt;
        }

        .position-badge {
            display: inline-block;
            background-color: #EFF6FF;
            color: #1565C0;
            border: 0.8pt solid #BFDBFE;
            border-radius: 10pt;
            padding: 2.5pt 10pt;
            font-size: 8pt;
            font-weight: bold;
        }

        /* QR Code Card */
        .qr-card {
            width: 134pt;
            margin: 11pt auto 0 auto;
            padding: 8pt 8pt 7pt 8pt;
            background-color: #F9FAFB;
            border: 1pt solid #E5E7EB;
            border-radius: 11pt;
            text-align: center;
        }

        .qr-box {
            width: 96pt;
            height: 96pt;
            margin: 0 auto;
            padding: 4pt;
            background-color: #FFFFFF;
            border: 0.8pt solid #D1D5DB;
            border-radius: 7pt;
        }

        .qr-image {
            width: 86pt;
            height: 86pt;
            display: block;
            margin: 0 auto;
        }

        .id-pill {
            display: inline-block;
            margin-top: 6pt;
            padding: 2.5pt 8pt;
            background-color: #FFFFFF;
            border: 0.8pt solid #D1D5DB;
            border-radius: 5pt;
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 7.8pt;
            font-weight: bold;
            color: #1F2937;
            letter-spacing: 0.3pt;
        }

        /* Pinned Footer */
/* Pinned Footer */
        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 26pt;
            background-color: #F0FDF4;
            border-top: 1.5pt solid #2E7D32;
        }

        .footer-table {
            width: 100%;
            height: 24.5pt;
            border-collapse: collapse;
        }

        .footer-cell {
            text-align: center;
            vertical-align: middle;
            font-size: 7pt;
            font-weight: bold;
            color: #166534;
            line-height: 1;
        }
    </style>
</head>
<body>
@php
    // Compute clean 2-letter initials
    $parts    = preg_split('/\s+/', trim((string) $employee->full_name)) ?: [];
    $first    = mb_substr($parts[0] ?? 'E', 0, 1);
    $last     = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
    $initials = strtoupper($first . $last);

    // Resolve employee photo as base64 so DomPDF always renders it reliably
    $photoDataUri = null;
    $rawPhoto = $employee->photo_path ?? $employee->photo ?? null;
    if ($rawPhoto) {
        $candidatePaths = [
            public_path('storage/' . ltrim($rawPhoto, '/')),
            storage_path('app/public/' . ltrim($rawPhoto, '/')),
            public_path(ltrim($rawPhoto, '/')),
        ];
        foreach ($candidatePaths as $path) {
            if (is_file($path)) {
                $mime = mime_content_type($path) ?: 'image/jpeg';
                $photoDataUri = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
                break;
            }
        }
    }

    // WJA Sprout Logo SVG encoded for DomPDF
    $wjaLogoSvg = base64_encode('
        <svg viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg">
            <circle cx="32" cy="34" r="26" stroke="#166534" stroke-width="2" stroke-dasharray="3 3" opacity="0.35" fill="none"/>
            <path d="M32 22C32 14 25 9 18 11C19 17 25 21 32 22Z" fill="#16A34A"/>
            <path d="M32 22C32 14 39 9 46 11C45 17 39 21 32 22Z" fill="#22C55E"/>
            <path d="M32 22C29 14 29 7 32 4C35 7 35 14 32 22Z" fill="#15803D"/>
            <path d="M17 24C22 22 42 22 47 24L45 27C40 25.5 24 25.5 19 27L17 24Z" fill="#92400E"/>
            <path d="M15 28.5C21 26.8 43 26.8 49 28.5L48 31C42 29.5 22 29.5 16 31L15 28.5Z" fill="#78350F"/>
            <text x="32" y="42.5" text-anchor="middle" font-family="DejaVu Sans, sans-serif" font-weight="bold" font-size="13" fill="#166534">WJA</text>
            <path d="M16 45.5H48L45.5 52C44.5 54 42.5 55 40 55H24C21.5 55 19.5 54 18.5 52L16 45.5Z" fill="#78350F"/>
        </svg>
    ');
@endphp

    <!-- HEADER -->
    <div class="header">
        <div class="lanyard-slot"></div>

        <table class="brand-table">
            <tr>
                <td class="brand-logo-cell">
                    <div class="brand-logo-box">
                        <img src="data:image/svg+xml;base64,{{ $wjaLogoSvg }}" style="width: 22pt; height: 22pt;" alt="WJA">
                    </div>
                </td>
                <td class="brand-text-cell">
                    <div class="brand-title">WangjeeTime</div>
                    <div class="brand-subtitle">Wangjee Agribiotech &bull; Employee ID</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- BODY -->
    <div class="body-content">
        <!-- Photo or Vertically Centered Initials -->
        <div class="avatar-frame">
            @if($photoDataUri)
                <img src="{{ $photoDataUri }}" alt="{{ $employee->full_name }}" class="avatar-photo">
            @else
                <table class="avatar-initials-table">
                    <tr>
                        <td class="avatar-initials-cell">{{ $initials }}</td>
                    </tr>
                </table>
            @endif
        </div>

        <!-- Name & Position -->
        <div class="employee-name">{{ $employee->full_name }}</div>
        <div class="position-wrap">
            <span class="position-badge">{{ $employee->position }}</span>
        </div>

<!-- QR Code -->
        <div class="qr-card" style="width: 126pt; padding: 10pt;">
            <div class="qr-box" style="width: 104pt; height: 104pt;">
                <img src="data:image/svg+xml;base64,{{ $qrSvg }}" alt="QR Code" class="qr-image" style="width: 94pt; height: 94pt;">
            </div>
        </div>

   <!-- FOOTER -->
    <div class="footer">
        <table class="footer-table">
            <tr>
                <br>
                <td class="footer-cell">Scan QR code upon arrival &amp; departure.</td>
            </tr>
        </table>
    </div>

</body>
</html>