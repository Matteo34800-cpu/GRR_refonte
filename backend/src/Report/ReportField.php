<?php

declare(strict_types=1);

namespace App\Report;

/** Ce sur quoi porte un critère de recherche, en plus des champs additionnels. */
enum ReportField: string
{
    case Site = 'site';
    case Area = 'area';
    case Room = 'room';
    case Type = 'type';
    case Title = 'title';
    case Description = 'description';
    case Beneficiary = 'beneficiary';
}
