<?php

namespace App\Http\Requests\Tickets;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'ticket_type' => ['nullable', Rule::in(['incident', 'service_request', 'access_request'])],
            'priority' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])],
            'requester_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}
