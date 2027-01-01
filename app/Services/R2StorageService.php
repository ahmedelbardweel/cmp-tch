<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class R2StorageService
{
    public function isConfigured(): bool
    {
        return ! empty($this->accessKey())
            && ! empty($this->secretKey())
            && ! empty($this->bucket())
            && ! empty($this->endpoint());
    }

    public function putObject(string $key, string $contents, string $contentType = 'application/octet-stream'): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $uriPath = $this->canonicalPath($key);
        $host = parse_url($this->endpoint(), PHP_URL_HOST);
        $amzDate = gmdate('Ymd\THis\Z');
        $dateStamp = gmdate('Ymd');
        $payloadHash = hash('sha256', $contents);

        $canonicalHeaders = "host:{$host}\nx-amz-content-sha256:{$payloadHash}\nx-amz-date:{$amzDate}\n";
        $signedHeaders = 'host;x-amz-content-sha256;x-amz-date';

        $canonicalRequest = "PUT\n{$uriPath}\n\n{$canonicalHeaders}\n{$signedHeaders}\n{$payloadHash}";
        $credentialScope = "{$dateStamp}/{$this->region()}/s3/aws4_request";
        $stringToSign = "AWS4-HMAC-SHA256\n{$amzDate}\n{$credentialScope}\n".hash('sha256', $canonicalRequest);
        $signature = hash_hmac('sha256', $stringToSign, $this->signingKey($dateStamp));

        $authorization = "AWS4-HMAC-SHA256 Credential={$this->accessKey()}/{$credentialScope}, SignedHeaders={$signedHeaders}, Signature={$signature}";

        $res = Http::timeout(45)
            ->withHeaders([
                'Host' => $host,
                'x-amz-date' => $amzDate,
                'x-amz-content-sha256' => $payloadHash,
                'Authorization' => $authorization,
            ])
            ->withBody($contents, $contentType)
            ->put($this->endpoint().$uriPath);

        return $res->successful();
    }

    public function deleteObject(string $key): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $uriPath = $this->canonicalPath($key);
        $host = parse_url($this->endpoint(), PHP_URL_HOST);
        $amzDate = gmdate('Ymd\THis\Z');
        $dateStamp = gmdate('Ymd');
        $payloadHash = hash('sha256', '');

        $canonicalHeaders = "host:{$host}\nx-amz-content-sha256:{$payloadHash}\nx-amz-date:{$amzDate}\n";
        $signedHeaders = 'host;x-amz-content-sha256;x-amz-date';

        $canonicalRequest = "DELETE\n{$uriPath}\n\n{$canonicalHeaders}\n{$signedHeaders}\n{$payloadHash}";
        $credentialScope = "{$dateStamp}/{$this->region()}/s3/aws4_request";
        $stringToSign = "AWS4-HMAC-SHA256\n{$amzDate}\n{$credentialScope}\n".hash('sha256', $canonicalRequest);
        $signature = hash_hmac('sha256', $stringToSign, $this->signingKey($dateStamp));

        $authorization = "AWS4-HMAC-SHA256 Credential={$this->accessKey()}/{$credentialScope}, SignedHeaders={$signedHeaders}, Signature={$signature}";

        $res = Http::timeout(15)
            ->withHeaders([
                'Host' => $host,
                'x-amz-date' => $amzDate,
                'x-amz-content-sha256' => $payloadHash,
                'Authorization' => $authorization,
            ])
            ->delete($this->endpoint().$uriPath);

        return $res->successful();
    }

    public function presignedDownloadUrl(string $key, string $downloadFilename, int $ttlSeconds = 600): string
    {
        $uriPath = $this->canonicalPath($key);
        $host = parse_url($this->endpoint(), PHP_URL_HOST);
        $amzDate = gmdate('Ymd\THis\Z');
        $dateStamp = gmdate('Ymd');
        $credentialScope = "{$dateStamp}/{$this->region()}/s3/aws4_request";

        $safeName = preg_replace('/["\\\\\r\n]/', '', $downloadFilename) ?: basename($key);

        $queryParams = [
            'X-Amz-Algorithm' => 'AWS4-HMAC-SHA256',
            'X-Amz-Credential' => "{$this->accessKey()}/{$credentialScope}",
            'X-Amz-Date' => $amzDate,
            'X-Amz-Expires' => (string) $ttlSeconds,
            'X-Amz-SignedHeaders' => 'host',
            'response-content-disposition' => "attachment; filename=\"{$safeName}\"",
        ];
        ksort($queryParams);

        $canonicalQuery = implode('&', array_map(
            fn ($k, $v) => rawurlencode((string) $k).'='.rawurlencode((string) $v),
            array_keys($queryParams),
            array_values($queryParams)
        ));

        $canonicalHeaders = "host:{$host}\n";
        $canonicalRequest = "GET\n{$uriPath}\n{$canonicalQuery}\n{$canonicalHeaders}\nhost\nUNSIGNED-PAYLOAD";
        $stringToSign = "AWS4-HMAC-SHA256\n{$amzDate}\n{$credentialScope}\n".hash('sha256', $canonicalRequest);
        $signature = hash_hmac('sha256', $stringToSign, $this->signingKey($dateStamp));

        return $this->endpoint().$uriPath.'?'.$canonicalQuery.'&X-Amz-Signature='.$signature;
    }

    /** @param  ?string  $type  shown in the browser as this type, whatever type the file was uploaded with */
    public function presignedStreamUrl(string $key, int $ttlSeconds = 3600, ?string $type = null): string
    {
        $uriPath = $this->canonicalPath($key);
        $host = parse_url($this->endpoint(), PHP_URL_HOST);
        $amzDate = gmdate('Ymd\THis\Z');
        $dateStamp = gmdate('Ymd');
        $credentialScope = "{$dateStamp}/{$this->region()}/s3/aws4_request";

        $queryParams = [
            'X-Amz-Algorithm' => 'AWS4-HMAC-SHA256',
            'X-Amz-Credential' => "{$this->accessKey()}/{$credentialScope}",
            'X-Amz-Date' => $amzDate,
            'X-Amz-Expires' => (string) $ttlSeconds,
            'X-Amz-SignedHeaders' => 'host',
            ...($type ? ['response-content-type' => $type, 'response-content-disposition' => 'inline'] : []),
        ];
        ksort($queryParams);

        $canonicalQuery = implode('&', array_map(
            fn ($k, $v) => rawurlencode((string) $k).'='.rawurlencode((string) $v),
            array_keys($queryParams),
            array_values($queryParams)
        ));

        $canonicalHeaders = "host:{$host}\n";
        $canonicalRequest = "GET\n{$uriPath}\n{$canonicalQuery}\n{$canonicalHeaders}\nhost\nUNSIGNED-PAYLOAD";
        $stringToSign = "AWS4-HMAC-SHA256\n{$amzDate}\n{$credentialScope}\n".hash('sha256', $canonicalRequest);
        $signature = hash_hmac('sha256', $stringToSign, $this->signingKey($dateStamp));

        return $this->endpoint().$uriPath.'?'.$canonicalQuery.'&X-Amz-Signature='.$signature;
    }

    /** Asks for the first byte only; the answer names the whole size */
    public function size(string $key): ?int
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $res = Http::timeout(3)->withHeaders(['Range' => 'bytes=0-0'])->get($this->presignedStreamUrl($key, 60));

        return $res->status() === 206 && preg_match('#/(\d+)\z#', $res->header('Content-Range'), $found) ? (int) $found[1] : null;
    }

    public function presignedPutUrl(string $key, int $ttlSeconds = 900): string
    {
        $uriPath = $this->canonicalPath($key);
        $host = parse_url($this->endpoint(), PHP_URL_HOST);
        $amzDate = gmdate('Ymd\THis\Z');
        $dateStamp = gmdate('Ymd');
        $credentialScope = "{$dateStamp}/{$this->region()}/s3/aws4_request";

        $queryParams = [
            'X-Amz-Algorithm' => 'AWS4-HMAC-SHA256',
            'X-Amz-Credential' => "{$this->accessKey()}/{$credentialScope}",
            'X-Amz-Date' => $amzDate,
            'X-Amz-Expires' => (string) $ttlSeconds,
            'X-Amz-SignedHeaders' => 'host',
        ];
        ksort($queryParams);

        $canonicalQuery = implode('&', array_map(
            fn ($k, $v) => rawurlencode((string) $k).'='.rawurlencode((string) $v),
            array_keys($queryParams),
            array_values($queryParams)
        ));

        $canonicalHeaders = "host:{$host}\n";
        $canonicalRequest = "PUT\n{$uriPath}\n{$canonicalQuery}\n{$canonicalHeaders}\nhost\nUNSIGNED-PAYLOAD";
        $stringToSign = "AWS4-HMAC-SHA256\n{$amzDate}\n{$credentialScope}\n".hash('sha256', $canonicalRequest);
        $signature = hash_hmac('sha256', $stringToSign, $this->signingKey($dateStamp));

        return $this->endpoint().$uriPath.'?'.$canonicalQuery.'&X-Amz-Signature='.$signature;
    }

    private function canonicalPath(string $key): string
    {
        $segments = array_filter(explode('/', ltrim($key, '/')), fn ($s) => $s !== '');
        $encoded = implode('/', array_map('rawurlencode', $segments));

        return '/'.rawurlencode($this->bucket()).'/'.$encoded;
    }

    private function signingKey(string $dateStamp): string
    {
        $kDate = hash_hmac('sha256', $dateStamp, 'AWS4'.$this->secretKey(), true);
        $kRegion = hash_hmac('sha256', $this->region(), $kDate, true);
        $kService = hash_hmac('sha256', 's3', $kRegion, true);

        return hash_hmac('sha256', 'aws4_request', $kService, true);
    }

    private function accessKey(): string
    {
        return (string) config('filesystems.disks.s3.key', '');
    }

    private function secretKey(): string
    {
        return (string) config('filesystems.disks.s3.secret', '');
    }

    private function bucket(): string
    {
        return (string) config('filesystems.disks.s3.bucket', '');
    }

    private function region(): string
    {
        return (string) (config('filesystems.disks.s3.region') ?: 'auto');
    }

    private function endpoint(): string
    {
        return rtrim((string) config('filesystems.disks.s3.endpoint', ''), '/');
    }
}
