<?php

namespace App\Http\Requests\Admin;

use App\Models\CampaignTool;
use App\Services\Admin\CampaignToolPortfolioService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CampaignToolPortfolioItemRequest extends FormRequest
{
    /** Kept apart from the package forms' errors on the same page. */
    protected $errorBag = 'portfolio';

    public function authorize(): bool
    {
        return $this->user()?->canAccess('aspirants.update') ?? false;
    }

    public function rules(): array
    {
        $tool = $this->route('campaignTool');
        $sections = $tool instanceof CampaignTool ? app(CampaignToolPortfolioService::class)->sectionNames($tool) : [];

        return [
            // Picked from the sections the admin has defined for this tool.
            'section' => ['required', 'string', Rule::in($sections)],
            'title' => ['required', 'string', 'max:150'],
            'website_url' => ['required', 'url:http,https', 'max:500'],
            'description' => ['nullable', 'string', 'max:500'],
            'preview_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'remove_image' => ['nullable', 'boolean'],
            'in_banner' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'website_url.url' => 'Enter the full website link, starting with https://',
            'section.in' => 'Pick one of the sections in the list. Add a new section under Sections first.',
        ];
    }
}
