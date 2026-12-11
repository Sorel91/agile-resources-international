<?php
declare(strict_types=1);

function ari_testimonial_photo_path(string $path): bool {
    return $path === '' || preg_match('~^/(?:assets/testimonials/[a-z0-9-]+\.webp|uploads/testimonials/[a-f0-9]{32}\.(?:jpg|png|webp))$~D', $path) === 1;
}

// Called only after administrator authentication and CSRF validation.
function ari_testimonial_photo(array $file): string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new InvalidArgumentException('Le portrait n’a pas pu être envoyé.');
    $tmp = (string)($file['tmp_name'] ?? '');
    if (!is_uploaded_file($tmp) || filesize($tmp) > 2 * 1024 * 1024) throw new InvalidArgumentException('Choisissez un portrait JPG, PNG ou WebP de 2 Mo maximum.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $types = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp'];
    $size = @getimagesize($tmp);
    if (!isset($types[$mime]) || !$size || $size[0] < 80 || $size[1] < 80 || $size[0] > 4096 || $size[1] > 4096 || $size[0]*$size[1] > 12000000) {
        throw new InvalidArgumentException('Choisissez une image JPG, PNG ou WebP entre 80 et 4096 pixels de côté (12 mégapixels maximum).');
    }
    $dir = dirname(__DIR__).'/uploads/testimonials';
    if (!is_dir($dir) && !mkdir($dir,0755,true) && !is_dir($dir)) throw new RuntimeException('Dossier des portraits indisponible.');
    $path = '/uploads/testimonials/'.bin2hex(random_bytes(16)).'.'.$types[$mime];
    if (!move_uploaded_file($tmp,dirname(__DIR__).$path)) throw new RuntimeException('Enregistrement du portrait indisponible.');
    chmod(dirname(__DIR__).$path,0644);
    return $path;
}
