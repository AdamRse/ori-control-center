<?php

namespace App\Http\Requests;

use App\Services\Host\Systemd;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** POST /services/{unit}/{action}: whitelisted unit (checked again by the host-agent) + known action. */
class UnitActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-host');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'unit' => ['required', 'string', Rule::in(config('occ.systemd_units'))],
            'action' => ['required', Rule::in(Systemd::ACTIONS)],
        ];
    }

    /** @return array<string, mixed> */
    public function validationData(): array
    {
        return $this->route()->parameters();
    }
}
