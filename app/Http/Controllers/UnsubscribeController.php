<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Subscriber;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The signed unsubscribe link in newsletter emails: GET asks for confirmation, POST unsubscribes.
 *
 * Reusing the link after unsubscribing shows the "unsubscribed" page rather than an error. A link only
 * matches the subscriber whose email it was made for, so it can never remove someone else.
 */
final class UnsubscribeController extends Controller
{
    public function __invoke(Request $request, string $subscriber): View
    {
        $match = Subscriber::find($subscriber);

        if ($match && ! hash_equals($match->unsubscribeCheck(), (string) $request->query('check'))) {
            $match = null;
        }

        if ($match && $request->isMethod('post')) {
            $match->delete();
            $match = null;
        }

        return view('frontend.unsubscribe', [
            'subscriber' => $match,
        ]);
    }
}
