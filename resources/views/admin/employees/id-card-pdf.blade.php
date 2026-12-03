<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; }
        body {
            font-family: DejaVu Sans, sans-serif;
            margin: 0;
            padding: 0;
            background: #FFFFFF;
            color: #333333;
            text-align: center;
        }
        .header {
            background-color: #2E7D32;
            color: #FFFFFF;
            padding: 12px 10px;
        }
        .brand { font-size: 15px; font-weight: bold; margin: 0; }
        .sub { font-size: 8.5px; margin: 2px 0 0; opacity: 0.92; letter-spacing: 0.4px; }
        .body { padding: 12px 14px; }
        .photo {
            width: 108px;
            height: 108px;
            border-radius: 14px;
            border: 3px solid #2E7D32;
            margin: 0 auto 8px;
            display: block;
        }
        .photo-initials {
            width: 108px;
            height: 108px;
            line-height: 108px;
            border-radius: 14px;
            border: 3px solid #2E7D32;
            background-color: #E8F5E9;
            color: #2E7D32;
            font-size: 32px;
            font-weight: bold;
            margin: 0 auto 8px;
        }
        .name { font-size: 14.5px; font-weight: bold; margin: 2px 0 2px; color: #1F2937; }
        .position { font-size: 10.5px; color: #1565C0; font-weight: bold; margin: 0 0 10px; }
        .qr-box {
            display: inline-block;
            padding: 6px;
            border: 1px solid #E0E0E0;
            border-radius: 8px;
            background: #FFFFFF;
        }
        .code { font-size: 10px; font-weight: bold; color: #555555; margin: 6px 0 0; }
        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #F5F7FA;
            border-top: 2px solid #2E7D32;
            padding: 7px;
            font-size: 8.5px;
            color: #555555;
        }
    </style>
</head>
<body>
    @php
        $photoSrc = null;
        $rawPath  = $employee->photo_path ?? $employee->photo ?? null;
        $fullPath = $rawPath ? storage_path('app/public/' . ltrim($rawPath, '/')) : null;

        if ($fullPath && file_exists($fullPath)) {
            $photoSrc = $fullPath;

            // Center-crop to a clean 1:1 square so DomPDF never stretches rectangular photos
            if (function_exists('imagecreatefromstring') && function_exists('imagecrop')) {
                $bytes = @file_get_contents($fullPath);
                $src   = $bytes ? @imagecreatefromstring($bytes) : false;
                if ($src) {
                    $w    = imagesx($src);
                    $h    = imagesy($src);
                    $size = min($w, $h);
                    $cropped = imagecrop($src, [
                        'x'      => intdiv($w - $size, 2),
                        'y'      => intdiv($h - $size, 2),
                        'width'  => $size,
                        'height' => $size,
                    ]);
                    if ($cropped) {
                        ob_start();
                        imagejpeg($cropped, null, 92);
                        $jpegData = ob_get_clean();
                        if ($jpegData) {
                            $photoSrc = 'data:image/jpeg;base64,' . base64_encode($jpegData);
                        }
                        unset($cropped);
                    }
                    unset($src);
                }
            }
        }

        $parts    = preg_split('/\s+/', trim((string) $employee->full_name)) ?: [];
        $initials = strtoupper(
            mb_substr($parts[0] ?? 'E', 0, 1) .
            (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '')
        );
    @endphp

    <div class="header">
        <p class="brand">WangjeeTime</p>
        <p class="sub">WANGJEE AGRIBIOTECH &mdash; EMPLOYEE ID</p>
    </div>

    <div class="body">
        @if($photoSrc)
            <img src="{{ $photoSrc }}" class="photo" alt="{{ $employee->full_name }}">
        @else
            <div class="photo-initials">{{ $initials }}</div>
        @endif

        <p class="name">{{ $employee->full_name }}</p>
        <p class="position">{{ $employee->position }}</p>

        <div class="qr-box">
            <img src="data:image/svg+xml;base64,{{ $qrSvg }}" width="122" height="122" alt="QR Code">
        </div>

        <p class="code">ID: {{ $employee->qr_code }}</p>
    </div>

    <div class="footer">
        Scan QR code upon arrival &amp; departure.
    </div>
</body>
</html>