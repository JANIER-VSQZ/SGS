<?php

namespace App\Policies\Solicitudes\Catalogos;

use App\Models\User;

class PlataformaPolicy extends CatalogoPolicy
{
    protected const string PERMISO = 'plataformas';
}
