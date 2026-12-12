<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreScanRequest extends FormRequest
{
    /**
     * Anyone may submit a scan, because the app has no user accounts.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'url' => ['bail', 'required', 'string', 'max:2048', 'url:http,https'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'url.required' => 'Enter a web address to scan.',
            'url.max' => 'The web address is too long. The limit is 2,048 characters.',
            'url.url' => 'Enter a full web address that starts with http:// or https://.',
        ];
    }
}
