<?php

namespace App\Http\Requests\Admin;

use App\Models\CampaignTool;
use App\Models\CampaignToolPortfolioSection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CampaignToolPortfolioSectionRequest extends FormRequest
{
    /** Kept apart from the website and package forms' errors on the same page. */
    protected $errorBag = 'portfolioSections';

    public function authorize(): bool
    {
        return $this->user()?->canAccess('aspirants.update') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => trim((string) $this->input('name'))]);
    }

    public function rules(): array
    {
        $tool = $this->route('campaignTool');
        $section = $this->route('section');

        return [
            'name' => [
                'required', 'string', 'max:80',
                Rule::unique('campaign_tool_portfolio_sections', 'name')
                    ->where('campaign_tool_id', $tool instanceof CampaignTool ? $tool->id : $tool)
                    ->ignore($section instanceof CampaignToolPortfolioSection ? $section->id : null),
            ],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return ['name.unique' => 'There is already a section called ":input".'];
    }
}
