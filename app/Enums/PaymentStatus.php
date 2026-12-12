<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case CodPending = 'cod_pending';
    case CodCollected = 'cod_collected';
}