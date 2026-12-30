<?php

namespace App\Http\Controllers;

use App\Services\MailOutbox;
use App\Services\PendingPayments;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Open to anyone: it can only send, once, what the site has already decided to send, and finish payments Paylink confirms. */
class MailRunController extends Controller
{
    public function __invoke(Request $request, MailOutbox $outbox, PendingPayments $payments): JsonResponse
    {
        rescue(fn () => $payments->all($request));

        return response()->json(['more' => $outbox->run()]);
    }
}
