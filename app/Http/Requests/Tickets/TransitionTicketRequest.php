<?php

namespace App\Http\Requests\Tickets;

use App\Domain\Shared\Enums\TicketStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransitionTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'to_status' => ['required', Rule::in(array_map(
                static fn (TicketStatus $status): string => $status->value,
                TicketStatus::cases()
            ))],
            'expected_status' => ['required', Rule::in(array_map(
                static fn (TicketStatus $status): string => $status->value,
                TicketStatus::cases()
            ))],
            'requester_response' => ['nullable', 'string'],
            'reason' => ['nullable', 'string'],
            'vendor_update' => ['nullable', 'string'],
            'resolution_summary' => ['nullable', 'string'],
            'reopen_reason' => ['nullable', 'string'],
            'correction_note' => ['nullable', 'string'],
        ];
    }
}
