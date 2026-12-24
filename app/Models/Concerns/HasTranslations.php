<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;

trait HasTranslations
{
    public function translation(?string $locale = null): ?Model
    {
        $locale ??= app()->getLocale();

        return $this->translations->firstWhere('locale', $locale)
            ?? $this->translations->firstWhere('locale', 'en')
            ?? $this->translations->first();
    }
}
