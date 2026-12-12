<?php

namespace App\Http\Requests\Admin;

use App\Models\VillageActivity;
use App\Services\Media\PublicImageStorage;

class UpdateActivityRequest extends BaseActivityRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var VillageActivity|null $activity */
        $activity = $this->route('activity');

        return [
            ...$this->baseRules($activity?->id),
            'remove_image' => PublicImageStorage::removeFlagRules(),
        ];
    }
}
