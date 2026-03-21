<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'youtube_id',
    'title',
    'url',
    'thumbnail',
    'published_at',
    'sent_to_whatsapp',
    'sent_at',
    'send_attempts',
    'last_error',
])]
class Video extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'sent_to_whatsapp' => 'boolean',
            'sent_at' => 'datetime',
            'send_attempts' => 'integer',
        ];
    }
}
