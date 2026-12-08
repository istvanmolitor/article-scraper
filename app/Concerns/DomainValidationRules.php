<?php

namespace App\Concerns;

use App\Models\Domain;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

trait DomainValidationRules
{
    /**
     * @return array<string, array<int, Unique|ValidationRule|array<mixed>|string>>
     */
    protected function domainRules(?int $domainId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'base_url' => [
                'required',
                'string',
                'max:255',
                'url',
                $domainId === null
                    ? Rule::unique(Domain::class)
                    : Rule::unique(Domain::class)->ignore($domainId),
            ],
            'is_active' => ['sometimes', 'boolean'],
            'fetch_robots_txt' => ['sometimes', 'boolean'],
        ];
    }
}
