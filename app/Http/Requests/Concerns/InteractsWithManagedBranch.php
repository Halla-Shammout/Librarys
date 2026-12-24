<?php

namespace App\Http\Requests\Concerns;

use App\Http\Middleware\EnsureActiveManagedBranch;
use App\Models\Branch;

trait InteractsWithManagedBranch
{
    public function managedBranch(): Branch
    {
        return $this->attributes->get(EnsureActiveManagedBranch::ATTRIBUTE);
    }
}
