<?php

namespace App\Http\Controllers;

use App\Services\PrivateFileStorage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves public site media (news images, hero video) kept in R2 or on the local disk.
 */
class MediaController extends Controller
{
    public function __invoke(string $path, PrivateFileStorage $files): Response
    {
        $response = $files->publicMedia($path);

        // R2 links are valid for an hour, so the redirect may be reused for less than that.
        $response->headers->set('Cache-Control', 'public, max-age=3000');

        return $response;
    }
}
