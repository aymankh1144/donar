<?php
/**
 * Safe image and icon upload helpers.
 * Never falls back to raw file copying when decoding/sanitizing fails.
 */

function fixJpegExifOrientation($src, string $tmpPath) {
    if (!$src || !function_exists('exif_read_data')) {
        return $src;
    }
    $exif = @exif_read_data($tmpPath);
    $orientation = is_array($exif) ? (int)($exif['Orientation'] ?? 1) : 1;
    $angle = match ($orientation) {
        3 => 180,
        6 => -90,
        8 => 90,
        default => 0,
    };
    if ($angle !== 0 && function_exists('imagerotate')) {
        $rotated = @imagerotate($src, $angle, 0);
        if ($rotated) {
            imagedestroy($src);
            return $rotated;
        }
    }
    return $src;
}

function uploadImage(array $file, string $prefix = 'item'): array {
    if (empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'فشل رفع الملف'];
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        return ['success' => false, 'message' => 'حجم الملف كبير جداً (max 5MB)'];
    }

    $allowed  = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $realMime = $finfo->file($file['tmp_name']);
    if (!in_array($realMime, $allowed, true)) {
        return ['success' => false, 'message' => 'نوع الملف غير مدعوم'];
    }

    if (!extension_loaded('gd') || !function_exists('imagejpeg')) {
        return ['success' => false, 'message' => 'مكتبة معالجة الصور (GD) غير مفعّلة في الخادم'];
    }

    if ($realMime === 'image/png' && function_exists('imagecreatefrompng')) {
        $src = @imagecreatefrompng($file['tmp_name']);
        if ($src) {
            $w = imagesx($src);
            $h = imagesy($src);
            $flat = imagecreatetruecolor($w, $h);
            $white = imagecolorallocate($flat, 255, 255, 255);
            imagefill($flat, 0, 0, $white);
            imagecopy($flat, $src, 0, 0, 0, 0, $w, $h);
            imagedestroy($src);
            $src = $flat;
        }
    } elseif ($realMime === 'image/webp' && function_exists('imagecreatefromwebp')) {
        $src = @imagecreatefromwebp($file['tmp_name']);
    } elseif (function_exists('imagecreatefromjpeg')) {
        $src = fixJpegExifOrientation(@imagecreatefromjpeg($file['tmp_name']), $file['tmp_name']);
    } else {
        $src = false;
    }

    if (!$src) {
        return ['success' => false, 'message' => 'تعذر قراءة الصورة — الملف غير صالح'];
    }

    $origW = imagesx($src);
    $origH = imagesy($src);
    $maxW  = 1200;
    if ($origW > $maxW && $origW > 0) {
        $newH = max(1, (int)round($origH * $maxW / $origW));
        $resized = imagecreatetruecolor($maxW, $newH);
        imagecopyresampled($resized, $src, 0, 0, 0, 0, $maxW, $newH, $origW, $origH);
        imagedestroy($src);
        $src = $resized;
    }

    $safePrefix = preg_replace('/[^a-z0-9_-]/i', '', $prefix) ?: 'img';
    $filename   = $safePrefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.jpg';
    $path       = UPLOADS_PATH . $filename;

    if (!imagejpeg($src, $path, 82)) {
        imagedestroy($src);
        return ['success' => false, 'message' => 'فشل ضغط الصورة'];
    }
    imagedestroy($src);

    return ['success' => true, 'filename' => $filename];
}

function uploadIcon(array $file): array {
    if (empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'فشل رفع الأيقونة'];
    }
    if (($file['size'] ?? 0) > 512 * 1024) {
        return ['success' => false, 'message' => 'حجم الأيقونة كبير جداً (max 512KB)'];
    }

    $allowed  = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/svg+xml'];
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $realMime = $finfo->file($file['tmp_name']);
    if (!in_array($realMime, $allowed, true)) {
        return ['success' => false, 'message' => 'نوع الملف غير مدعوم (PNG/SVG/WEBP/JPG)'];
    }

    if ($realMime === 'image/svg+xml') {
        $rawSvg   = @file_get_contents($file['tmp_name']);
        $cleanSvg = is_string($rawSvg) ? sanitizeSvg($rawSvg) : '';
        if ($cleanSvg === '') {
            return ['success' => false, 'message' => 'ملف SVG غير صالح أو يحتوي عناصر غير مسموحة'];
        }
        $filename = 'icon_' . time() . '_' . bin2hex(random_bytes(3)) . '.svg';
        if (@file_put_contents(ICONS_PATH . $filename, $cleanSvg) === false) {
            return ['success' => false, 'message' => 'فشل حفظ الأيقونة'];
        }
        return ['success' => true, 'filename' => $filename];
    }

    if (!extension_loaded('gd') || !function_exists('imagepng')) {
        return ['success' => false, 'message' => 'مكتبة معالجة الصور (GD) غير مفعّلة في الخادم'];
    }

    if ($realMime === 'image/png' && function_exists('imagecreatefrompng')) {
        $src = @imagecreatefrompng($file['tmp_name']);
    } elseif ($realMime === 'image/webp' && function_exists('imagecreatefromwebp')) {
        $src = @imagecreatefromwebp($file['tmp_name']);
    } elseif (function_exists('imagecreatefromjpeg')) {
        $src = fixJpegExifOrientation(@imagecreatefromjpeg($file['tmp_name']), $file['tmp_name']);
    } else {
        $src = false;
    }

    if (!$src) {
        return ['success' => false, 'message' => 'تعذر قراءة ملف الأيقونة'];
    }

    $resized = imagecreatetruecolor(64, 64);
    imagealphablending($resized, false);
    imagesavealpha($resized, true);
    $trans = imagecolorallocatealpha($resized, 0, 0, 0, 127);
    imagefill($resized, 0, 0, $trans);
    imagecopyresampled($resized, $src, 0, 0, 0, 0, 64, 64, imagesx($src), imagesy($src));
    imagedestroy($src);

    $filename = 'icon_' . time() . '_' . bin2hex(random_bytes(3)) . '.png';
    $ok = imagepng($resized, ICONS_PATH . $filename);
    imagedestroy($resized);

    if (!$ok) {
        return ['success' => false, 'message' => 'فشل حفظ الأيقونة'];
    }
    return ['success' => true, 'filename' => $filename];
}
