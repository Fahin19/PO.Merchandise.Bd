<?php
declare(strict_types=1);

function sinkronPesananGoogleSheets(array $cfg, array $pesanan): array {
    $url = trim((string)($cfg['google_sheets_webapp_url'] ?? ''));
    $token = trim((string)($cfg['google_sheets_token'] ?? ''));
    if ($url === '' || stripos($url, 'MASUKKAN_') !== false) {
        return ['ok' => false, 'error' => 'URL Google Sheets belum dikonfigurasi.'];
    }
    if ($token === '') {
        return ['ok' => false, 'error' => 'Token Google Sheets belum dikonfigurasi.'];
    }

    $payload = json_encode([
        'token' => $token,
        'action' => 'upsert',
        'order' => $pesanan,
    ], JSON_UNESCAPED_UNICODE);
    if ($payload === false) {
        return ['ok' => false, 'error' => 'Data pesanan gagal dikodekan.'];
    }

    $hasil = null;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_POSTREDIR => CURL_REDIR_POST_ALL,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20,
        ]);
        if (defined('CURLOPT_SSL_OPTIONS') && defined('CURLSSLOPT_NATIVE_CA')) {
            curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
        }
        $hasil = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        if ($hasil === false || $curlError !== '') {
            return ['ok' => false, 'error' => 'Google Sheets tidak dapat dihubungi: ' . $curlError];
        }
        // Windows PHP tertentu menerima respons 405 setelah redirect Google Apps Script,
        // meskipun certificate chain sudah memakai trust store Windows. Pakai jalur .NET
        // bawaan Windows sebagai fallback sebelum mengembalikan kegagalan.
        if ($httpCode === 405 && PHP_OS_FAMILY === 'Windows' && function_exists('proc_open')) {
            $payloadFile = tempnam(sys_get_temp_dir(), 'bdr-sync-');
            if ($payloadFile !== false) {
                file_put_contents($payloadFile, $payload);
                $psUrl = str_replace("'", "''", $url);
                $psFile = str_replace("'", "''", $payloadFile);
                $script = '$b=[IO.File]::ReadAllText(' . "'" . $psFile . "'" . ');'
                    . '$r=Invoke-RestMethod -Uri ' . "'" . $psUrl . "'"
                    . ' -Method Post -ContentType "application/json" -Body $b;'
                    . '$r|ConvertTo-Json -Compress';
                $encoded = base64_encode(mb_convert_encoding($script, 'UTF-16LE', 'UTF-8'));
                $process = proc_open(
                    ['powershell.exe', '-NoProfile', '-NonInteractive', '-EncodedCommand', $encoded],
                    [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                    $pipes
                );
                if (is_resource($process)) {
                    $hasil = stream_get_contents($pipes[1]);
                    fclose($pipes[1]);
                    stream_get_contents($pipes[2]);
                    fclose($pipes[2]);
                    proc_close($process);
                    $httpCode = 200;
                }
                @unlink($payloadFile);
            }
        }
        if ($httpCode < 200 || $httpCode >= 300) {
            return ['ok' => false, 'error' => 'Google Sheets merespons HTTP ' . $httpCode . '.'];
        }
    } else {
        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n",
                'content' => $payload,
                'ignore_errors' => true,
                'timeout' => 20,
            ],
        ]);
        $hasil = @file_get_contents($url, false, $ctx);
        if ($hasil === false) {
            return ['ok' => false, 'error' => 'Google Sheets tidak dapat dihubungi.'];
        }
    }

    $data = json_decode((string)$hasil, true);
    if (!is_array($data)) {
        return ['ok' => false, 'error' => 'Respons Google Sheets tidak valid.'];
    }
    if (empty($data['ok'])) {
        return ['ok' => false, 'error' => (string)($data['error'] ?? 'Sinkronisasi ditolak Google Sheets.')];
    }
    return $data;
}
