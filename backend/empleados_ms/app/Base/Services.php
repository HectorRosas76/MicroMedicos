<?php

namespace App\Base;

/** URLs base de cada microservicio (puertos de leer.txt). */
class Services
{
    const AUTH          = 'http://127.0.0.1:8091';
    const EMPLEADOS     = 'http://127.0.0.1:8081';
    const INCAPACIDADES = 'http://127.0.0.1:8071';
    const SEGUIMIENTO   = 'http://127.0.0.1:8061';
}
