<?php

function isSupabaseStorageAktif(): bool
{
    $url = trim((string) (getenv('SUPABASE_URL') ?: ''));
    $key = trim((string) (getenv('SUPABASE_SERVICE_KEY') ?: ''));
    return ($url !== '' && $key !== '');
}

function getMimeDariEkstensi(string $filename): string
{
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $map = [
        'webp' => 'image/webp',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'jfif' => 'image/jpeg',
        'png'  => 'image/png',
        'gif'  => 'image/gif',
        'heic' => 'image/heic',
        'heif' => 'image/heif',
        'pdf'  => 'application/pdf',
        'doc'  => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls'  => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt'  => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'csv'  => 'text/csv',
        'txt'  => 'text/plain',
        'zip'  => 'application/zip',
        'rar'  => 'application/vnd.rar',
    ];
    return $map[$ext] ?? 'application/octet-stream';
}

function unggahKeSupabaseStorage(string $localFilePath, string $folder, string $filename, ?string $mimeType = null): ?string
{
    if (!isSupabaseStorageAktif() || !is_file($localFilePath) || !function_exists('curl_init')) {
        return null;
    }

    $baseUrl = rtrim(trim((string) getenv('SUPABASE_URL')), '/');
    $apiKey  = trim((string) getenv('SUPABASE_SERVICE_KEY'));
    $bucket  = trim((string) (getenv('SUPABASE_BUCKET') ?: 'oes-uploads'));
    $folder  = trim($folder, '/');

    $binary = @file_get_contents($localFilePath);
    if ($binary === false) {
        return null;
    }

    $mime       = $mimeType ?: getMimeDariEkstensi($filename);
    $objectPath = $folder . '/' . rawurlencode($filename);
    $endpoint   = $baseUrl . '/storage/v1/object/' . rawurlencode($bucket) . '/' . $objectPath;

    $headers = [
        'apikey: ' . $apiKey,
        'Content-Type: ' . $mime,
        'x-upsert: true',
    ];
    if (strpos($apiKey, 'sb_secret_') !== 0 && strpos($apiKey, 'sb_publishable_') !== 0) {
        $headers[] = 'Authorization: Bearer ' . $apiKey;
    }

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $binary,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 25,
        CURLOPT_HTTPHEADER     => $headers,
    ]);

    $resp     = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);

    if ($resp === false || $httpCode < 200 || $httpCode >= 300) {
        error_log('[OES SUPABASE UPLOAD ERROR] HTTP ' . $httpCode . ' ' . $curlErr . ' ' . (string) $resp);
        return null;
    }

    return $baseUrl . '/storage/v1/object/public/' . rawurlencode($bucket) . '/' . $objectPath;
}

function finalisasiSimpanMedia(string $fullLocalPath, string $folder, string $filename, ?string $mimeType = null): ?string
{
    if (!isSupabaseStorageAktif()) {
        return $filename;
    }

    $publicUrl = unggahKeSupabaseStorage($fullLocalPath, $folder, $filename, $mimeType);
    if ($publicUrl === null) {
        return null;
    }

    @unlink($fullLocalPath);
    return $publicUrl;
}

function urlMediaUpload(?string $storedValue, string $folder, string $basePath = '../'): string
{
    $val = trim((string) ($storedValue ?? ''));
    if ($val === '') {
        return '';
    }
    if (preg_match('/^https?:\/\//i', $val)) {
        return $val;
    }
    return rtrim($basePath, '/') . '/uploads/' . trim($folder, '/') . '/' . ltrim($val, '/');
}
