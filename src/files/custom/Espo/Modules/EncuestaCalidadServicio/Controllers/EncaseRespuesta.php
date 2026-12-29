<?php

namespace Espo\Modules\EncuestaCalidadServicio\Controllers;

use Espo\Core\Controllers\Record;

class EncaseRespuesta extends Record
{
    protected function checkAccess(): bool
    {
        return $this->getUser()->isAdmin();
    }
}
