<?php

namespace App\Http\Requests;

use App\Models\Member;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('members.manage') ?? false;
    }

    public function rules(): array
    {
        $member = $this->route('member');
        $periodId = $this->input('period_id')
            ?? ($member instanceof Member ? $member->period_id : null);

        return [
            'period_id' => $this->isMethod('post')
                ? ['required', 'integer', Rule::exists('periods', 'id')]
                : ['prohibited'],
            'bidang_id' => [
                'required',
                'integer',
                Rule::exists('bidangs', 'id')
                    ->where(fn ($query) => $query->where('period_id', $periodId ?? 0)),
            ],
            'name' => ['required', 'string', 'max:150'],
            'position' => ['required', 'string', 'max:120'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
            'short_description' => ['nullable', 'string', 'max:2000'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999999'],
        ];
    }
}
