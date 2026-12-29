<?php

namespace Espo\Modules\EncuestaCalidadServicio\Controllers;

use Espo\Core\Controllers\Record;

class EncasePeriodo extends Record
{
    protected function checkAccess(): bool
    {
        return $this->getUser()->isAdmin();
    }
}
