<?php

declare(strict_types=1);

namespace App\Models;

use App\Mail\SubscriberConfirmation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

final class Subscriber extends Model
{
    use HasFactory;

    protected $fillable = [
        'email',
        'verified_at',
    ];

    // Scopes
    public function scopeVerified(Builder $builder): Builder
    {
        return $builder->where('verified_at', '!=', null);
    }

    public function scopeUnverified(Builder $builder): Builder
    {
        return $builder->whereNull('verified_at');
    }

    // Methods
    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    public function status(): string
    {
        return $this->isVerified() ? 'Verified' : 'Unverified';
    }

    /**
     * The Flux badge color used to display this subscriber's status.
     */
    public function badgeColor(): string
    {
        return $this->isVerified() ? 'green' : 'zinc';
    }

    /**
     * Queue the email asking this subscriber to confirm their address.
     */
    public function sendConfirmation(): void
    {
        Mail::to($this->email)->queue(new SubscriberConfirmation($this));
    }

    /**
     * The signed, non-expiring link that lets this subscriber unsubscribe.
     */
    public function unsubscribeUrl(): string
    {
        return URL::signedRoute('subscription.unsubscribe', ['subscriber' => $this->id]);
    }

    public function markAsVerified()
    {
        $this->update([
            'verified_at' => now(),
        ]);
    }
}
