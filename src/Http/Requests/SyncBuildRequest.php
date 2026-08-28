<?php

namespace Readymate\BuildSync\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SyncBuildRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'base_url' => ['required', 'string', 'max:2048', 'url:http,https'],
            'token' => ['nullable', 'string', 'max:255'],
            'force' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'base_url.required' => 'Enter the base install URL to sync from.',
            'base_url.url' => 'The base URL must be a full http:// or https:// address.',
        ];
    }

    /**
     * The base URL with any trailing slash removed.
     */
    public function baseUrl(): string
    {
        return rtrim(trim((string) $this->input('base_url')), '/');
    }

    /**
     * The per-request token override, or null to fall back to the configured one.
     */
    public function token(): ?string
    {
        $token = trim((string) $this->input('token', ''));

        return $token === '' ? null : $token;
    }

    /**
     * Whether to reinstall a build this install already reports as current.
     */
    public function force(): bool
    {
        return $this->boolean('force');
    }
}
