<?php

namespace App\Http\Controllers;

use App\Services\MailOutbox;
use Illuminate\Http\JsonResponse;

/** Open to anyone: it can only send, once, what the site has already decided to send. */
class MailRunController extends Controller
{
    public function __invoke(MailOutbox $outbox): JsonResponse
    {
        return response()->json(['more' => $outbox->run()]);
    }
}
