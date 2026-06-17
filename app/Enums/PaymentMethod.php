<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case CashOnDelivery = 'cash_on_delivery';
    case CardTransferOnDelivery = 'card_transfer_on_delivery';
    case CardPrepayment = 'card_prepayment';
}
