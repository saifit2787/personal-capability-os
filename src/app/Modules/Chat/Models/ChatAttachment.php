<?php

namespace App\Modules\Chat\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ChatAttachment extends Model
{
    protected $table = 'chat_attachments';

    protected $fillable = [
        'conversation_id',
        'message_id',
        'original_name',
        'path',
        'mime',
        'size',
        'kind',
    ];

    protected $hidden = ['path'];

    protected $appends = ['url'];

    protected static function booted(): void
    {
        // Hapus file fisik juga saat baris lampiran dihapus (kecuali file masih dipakai baris lain).
        static::deleting(function (ChatAttachment $attachment) {
            $stillUsed = static::query()
                ->where('path', $attachment->path)
                ->whereKeyNot($attachment->getKey())
                ->exists();

            if (! $stillUsed) {
                Storage::disk((string) config('chat.attachments.disk', 'local'))->delete($attachment->path);
            }
        });
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    public function isImage(): bool
    {
        return $this->kind === 'image';
    }

    public function getUrlAttribute(): string
    {
        return route('chat.attachment', ['attachment' => $this->getKey()]);
    }
}
