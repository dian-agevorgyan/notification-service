<?php

declare(strict_types=1);

namespace App\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SendNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'channel' => ['required', 'string', Rule::in(['sms', 'email'])],
            'message' => ['required', 'string', 'min:1', 'max:5000'],
            'recipient_ids' => ['required', 'array', 'min:1', 'max:1000'],
            'recipient_ids.*' => ['required', 'string', 'max:255'],
            'priority' => ['required', 'string', Rule::in(['high', 'normal', 'low'])],
            'idempotency_key' => ['required', 'string', 'max:255'],
        ];
    }
}
