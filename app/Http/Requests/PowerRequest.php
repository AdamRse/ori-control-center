<?php

namespace App\Http\Requests;

use App\Services\Host\Systemd;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** POST /power/{action}: reboot/poweroff, only with the confirmation box ticked. */
class PowerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-host');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(Systemd::POWER_ACTIONS)],
            'confirmed' => ['accepted'],
        ];
    }

    /** @return array<string, mixed> */
    public function validationData(): array
    {
        return [...$this->all(), ...$this->route()->parameters()];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['confirmed.accepted' => 'Cochez la case de confirmation.'];
    }
}
