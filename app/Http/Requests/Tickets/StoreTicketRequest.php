<?php

namespace App\Http\Requests\Tickets;

use App\Models\User;
use Closure;
use Illuminate\Database\Query\Builder;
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
        /** @var User $actor */
        $actor = $this->user();

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'ticket_type' => ['nullable', Rule::in(['incident', 'service_request', 'access_request'])],
            'priority' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])],
            'requester_id' => [
                'nullable',
                'integer',
                Rule::exists(User::class, 'id')->where(function (Builder $query) use ($actor): void {
                    $query
                        ->where('organization_id', $actor->organization_id)
                        ->where('is_active', true);
                }),
                function (string $attribute, mixed $value, Closure $fail) use ($actor): void {
                    if ($value === null) {
                        return;
                    }

                    if (! $actor->hasRole('admin') && (int) $value !== $actor->id) {
                        $fail('TICKET_REQUESTER_OVERRIDE_FORBIDDEN');
                    }
                },
            ],
        ];
    }
}
