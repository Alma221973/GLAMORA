<?php

namespace App\Enums;

enum UserRole: string
{
    case Administrador = 'administrador';
    case RecepcionistaCajero = 'recepcionista_cajero';
    case Empleado = 'empleado';
    case Cliente = 'cliente';
}
