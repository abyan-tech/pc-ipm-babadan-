<?php

namespace App\Http\Requests;

use App\Models\Bidang;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BidangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('organization.manage') ?? false;
    }

    public function rules(): array
    {
        $bidang = $this->route('bidang');
        $periodId = $this->input('period_id')
            ?? ($bidang instanceof Bidang ? $bidang->period_id : null);
        $uniqueName = Rule::unique('bidangs', 'name')
            ->where(fn ($query) => $query->where('period_id', $periodId));

        if ($bidang instanceof Bidang) {
            $uniqueName->ignore($bidang->id);
        }

        return [
            'period_id' => $this->isMethod('post')
                ? ['required', 'integer', Rule::exists('periods', 'id')]
                : ['prohibited'],
            'name' => [
                'required',
                'string',
                'max:120',
                $uniqueName,
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999999'],
        ];
    }
}
