<?php

namespace App\Enums;

enum DeliveryMethod: string
{
    case SumgayitCourier = 'sumgayit_courier';
    case BakuMetroInside = 'baku_metro_inside';
    case BakuMetroOutside = 'baku_metro_outside';
    case NationalPost = 'national_post';
}
