<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Subscriber;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The signed unsubscribe link in newsletter emails: GET asks for confirmation, POST unsubscribes.
 *
 * Reusing the link after unsubscribing shows the "unsubscribed" page rather than an error.
 */
final class UnsubscribeController extends Controller
{
    public function __invoke(Request $request, string $subscriber): View
    {
        if ($request->isMethod('post')) {
            Subscriber::whereKey($subscriber)->delete();
        }

        return view('frontend.unsubscribe', [
            'subscriber' => Subscriber::find($subscriber),
        ]);
    }
}
