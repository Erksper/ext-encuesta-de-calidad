<?php

namespace Espo\Modules\EncuestaCalidadServicio\Controllers;

use Espo\Core\Controllers\Record;

class EncaseEncuesta extends Record
{
    protected function checkAccess(): bool
    {
        return $this->getUser()->isAdmin();
    }
}
