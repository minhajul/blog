<?php

declare(strict_types=1);

namespace App\Models;

use App\Mail\ContactMessageReceived;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;

final class Contact extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'message',
    ];

    /**
     * Queue an email about this message to the configured contact address, or else to the site owner's account.
     */
    public function notifyOwner(): void
    {
        $recipient = config('site.contact_email') ?: User::query()->oldest('id')->value('email');

        if (! $recipient) {
            return;
        }

        Mail::to($recipient)->queue(new ContactMessageReceived(
            senderName: $this->name,
            senderEmail: $this->email,
            body: $this->message,
            dashboardUrl: route('contacts.index', ['selected' => $this->id]),
        ));
    }
}
