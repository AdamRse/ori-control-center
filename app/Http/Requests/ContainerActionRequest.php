<?php

namespace App\Http\Requests;

use App\Services\Docker\Docker;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** POST /docker/{container}/{action}: full container id + known action (OCC's own containers: refused by the controller). */
class ContainerActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-host');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'container' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/'],
            'action' => ['required', Rule::in(Docker::ACTIONS)],
        ];
    }

    /** @return array<string, mixed> */
    public function validationData(): array
    {
        return $this->route()->parameters();
    }
}
