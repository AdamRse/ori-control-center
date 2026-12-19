<?php

namespace App\Http\Requests;

use App\Services\Metrics\Period;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MetricRangeRequest extends FormRequest
{
    /** Access is handled by the auth middleware. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['period' => ['required', Rule::enum(Period::class)]];
    }

    public function period(): Period
    {
        return $this->enum('period', Period::class);
    }
}
