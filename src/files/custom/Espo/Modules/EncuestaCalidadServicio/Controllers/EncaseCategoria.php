<?php

namespace Espo\Modules\EncuestaCalidadServicio\Controllers;

use Espo\Core\Controllers\Record;

class EncaseCategoria extends Record
{
    protected function checkAccess(): bool
    {
        return $this->getUser()->isAdmin();
    }
}
