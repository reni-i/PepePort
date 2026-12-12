<?php

namespace App\Http\Requests\Admin;

class StoreNewsRequest extends BaseNewsRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->baseRules();
    }
}
