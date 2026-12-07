<?php

namespace App\Enums;

/**
 * How a product links to another one (product_relations.type).
 */
enum ProductRelationType: string
{
    /** "Схожі": alternatives to this product. */
    case Similar = 'similar';

    /** "З цим купують": add-ons such as filters or drip bags. */
    case CrossSell = 'cross_sell';
}
