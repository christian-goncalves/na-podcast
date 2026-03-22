<?php

declare(strict_types=1);

namespace App\Http\Requests\Manual;

use App\Support\YoutubeUrl;
use Illuminate\Foundation\Http\FormRequest;

final class ManualYoutubeSendRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'youtube_url' => [
                'required',
                'string',
                'max:1000',
                static function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! is_string($value) || YoutubeUrl::extractVideoId($value) === null) {
                        $fail('Informe uma URL valida do YouTube.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'youtube_url' => 'URL do YouTube',
        ];
    }
}