<?php

namespace App\Observers;

use App\Models\Sparepart;
use App\Services\TireSizeParser;

class SparepartObserver
{
    public function __construct(private TireSizeParser $parser)
    {
    }

    public function saving(Sparepart $sparepart): void
    {
        if (! $sparepart->isDirty(['size']) && $sparepart->volume_m3 !== null) {
            return;
        }

        $dimensions = $this->parser->parse($sparepart->size);

        if ($dimensions === null) {
            return;
        }

        $sparepart->fill($dimensions);
    }
}
