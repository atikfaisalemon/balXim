<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    protected $fillable = [
        'ticket_number',
        'subscriber_id',
        'topic_id',
        'topic_name',
        'assigned_to',
        'opened_by',
        'details',
        'instructions',
        'status',
        'priority',
        'last_comment',
        'closed_by',
        'closed_at',
    ];

    protected $casts = [
        'closed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Ticket $ticket) {
            if (empty($ticket->ticket_number)) {
                $last = static::latest('id')->first();
                $seq = $last ? ($last->id + 1) : 1;
                $ticket->ticket_number = 'TKT-'.date('Y').'-'.str_pad($seq, 5, '0', STR_PAD_LEFT);
            }
            if ($ticket->topic_id && empty($ticket->topic_name)) {
                $ticket->topic_name = $ticket->topic?->name;
            }
        });
    }

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(TicketTopic::class, 'topic_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class)->latest();
    }

    public function getAgeAttribute(): string
    {
        return $this->created_at ? $this->created_at->diffForHumans(null, true) : '0m';
    }

    public function close(User $user, ?string $comment = null): void
    {
        $this->update([
            'status' => 'closed',
            'closed_by' => $user->id,
            'closed_at' => Carbon::now(),
            'last_comment' => $comment ?? $this->last_comment,
        ]);

        if ($comment) {
            $this->comments()->create([
                'user_id' => $user->id,
                'comment' => $comment,
            ]);
        }
    }
}
