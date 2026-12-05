<?php

namespace App\Http\Requests\Admin\CRM;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLeadStageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update-stage-leads');
    }

    public function rules(): array
    {
        return [
            'lead_stage_id' => ['required', 'exists:lead_stages,lead_stage_id'],
        ];
    }

    public function messages(): array
    {
        return [
            'lead_stage_id.required' => 'Tahap (stage) prospek wajib dipilih.',
            'lead_stage_id.exists' => 'Tahap prospek tidak valid.',
        ];
    }
}
