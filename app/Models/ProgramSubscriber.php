<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

class ProgramSubscriber extends Model
{
    protected $fillable = ['email', 'consented_at', 'confirmation_sent_at', 'unsubscribed_at'];

    protected $casts = [
        'consented_at' => 'datetime',
        'confirmation_sent_at' => 'datetime',
        'unsubscribed_at' => 'datetime',
    ];

    /** Formulir hanya dibuka setelah pengiriman email di server siap. */
    public static function formEnabled(): bool
    {
        return (bool) config('edulaw.program_notifications.enabled', false);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('unsubscribed_at');
    }

    public function unsubscribeUrl(): string
    {
        return URL::signedRoute('program-subscriptions.unsubscribe', ['subscriber' => $this->getKey()]);
    }
}
