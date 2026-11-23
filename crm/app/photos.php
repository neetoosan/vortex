<?php
/* order photos: checked, turned upright, shrunk, saved under random names outside the web root's reach */
declare(strict_types=1);

const PHOTO_MAX_BYTES = 20 * 1024 * 1024;
const PHOTO_MAX_SIDE = 2000;
const THUMB_SIDE = 480;

/* returns an error message, or null when the photo was saved */
function save_photo(array $file, int $orderId, int $userId): ?string {
    $name = clip((string)($file['name'] ?? 'photo'), 200);
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return match ($file['error'] ?? 0) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "$name is too big.",
            UPLOAD_ERR_NO_FILE => 'No photo was chosen.',
            default => "$name didn’t upload. Try again.",
        };
    }
    if (!is_uploaded_file($file['tmp_name'])) return "$name didn’t upload. Try again.";
    if ($file['size'] > PHOTO_MAX_BYTES) return "$name is bigger than 20 MB.";

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        return "$name isn’t a JPG, PNG or WebP photo." . (str_contains((string)$mime, 'heic') || str_contains((string)$mime, 'heif') ? ' On iPhone, choose “Most Compatible” in Camera settings, or send it as a screenshot.' : '');
    }
    $dims = @getimagesize($file['tmp_name']);
    if (!$dims || $dims[0] * $dims[1] > 60_000_000) return "$name is too large to process.";
    @ini_set('memory_limit', '512M');
    $img = @imagecreatefromstring((string)file_get_contents($file['tmp_name']));
    if (!$img) return "$name couldn’t be read as a photo.";

    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($file['tmp_name']);
        $rot = [3 => 180, 6 => -90, 8 => 90][(int)($exif['Orientation'] ?? 1)] ?? 0;
        if ($rot) { $r = imagerotate($img, $rot, 0); if ($r) { imagedestroy($img); $img = $r; } }
    }

    $base = bin2hex(random_bytes(16));
    $dir = STORAGE_DIR . '/uploads';
    $ok = write_jpeg($img, "$dir/$base.jpg", PHOTO_MAX_SIDE, 84) && write_jpeg($img, "$dir/t_$base.jpg", THUMB_SIDE, 78);
    imagedestroy($img);
    if (!$ok) return "$name couldn’t be saved.";

    q('INSERT INTO order_photos (order_id, file, original_name, mime, size, user_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$orderId, "$base.jpg", $name, 'image/jpeg', (int)filesize("$dir/$base.jpg"), $userId, now()]);
    return null;
}

function write_jpeg(GdImage $src, string $path, int $maxSide, int $quality): bool {
    $w = imagesx($src); $h = imagesy($src);
    $scale = min(1, $maxSide / max($w, $h));
    $nw = max(1, (int)round($w * $scale)); $nh = max(1, (int)round($h * $scale));
    $out = imagecreatetruecolor($nw, $nh);
    imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255)); /* transparent PNGs get a white background */
    imagecopyresampled($out, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    $ok = imagejpeg($out, $path, $quality);
    imagedestroy($out);
    return $ok;
}

function delete_photo_files(string $file): void {
    $file = basename($file);
    foreach (["$file", "t_$file"] as $f) @unlink(STORAGE_DIR . '/uploads/' . $f);
}
