<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Subscriber;
use Illuminate\View\View;

/**
 * Unsubscribing from the signed link in newsletter emails.
 *
 * The same signed URL serves the confirmation page (GET) and the unsubscribe
 * itself (POST), so mail clients can also use it for one-click unsubscribe
 * (RFC 8058). The signature, not a CSRF token, protects the POST.
 */
final class UnsubscribeController extends Controller
{
    public function show(string $subscriber): View
    {
        return view('frontend.unsubscribe', [
            'subscriber' => Subscriber::find($subscriber),
        ]);
    }

    public function destroy(string $subscriber): View
    {
        Subscriber::whereKey($subscriber)->delete();

        return view('frontend.unsubscribe', [
            'subscriber' => null,
        ]);
    }
}
