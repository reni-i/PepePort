<?php

namespace App\Http\Requests\Admin;

class StoreActivityRequest extends BaseActivityRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->baseRules();
    }
}
