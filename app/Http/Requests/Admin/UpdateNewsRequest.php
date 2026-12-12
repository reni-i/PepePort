<?php

namespace App\Http\Requests\Admin;

use App\Models\News;
use App\Services\Media\PublicImageStorage;

class UpdateNewsRequest extends BaseNewsRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var News|null $news */
        $news = $this->route('news');

        return [
            ...$this->baseRules($news?->id),
            'remove_image' => PublicImageStorage::removeFlagRules(),
        ];
    }
}
