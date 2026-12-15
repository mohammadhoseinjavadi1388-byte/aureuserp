<?php

return [
    'due-date-or-payment-term'      => 'La date d\'échéance de la facture ou les conditions de paiement doivent être indiquées.',
    'due-date-prohibited'           => 'La date d\'échéance ne peut pas être indiquée lorsque des conditions de paiement sont définies.',
    'payment-term-prohibited'       => 'Les conditions de paiement ne peuvent pas être indiquées lorsqu\'une date d\'échéance est définie.',
    'configurable-product'          => 'Le produit «:product» est configurable et ne peut pas être utilisé dans les factures. Sélectionnez plutôt une variante du produit.',
    'tax-base-line'                 => 'Le champ :attribute doit avoir exactement 1 ligne de base (:count trouvée(s)).',
    'tax-tax-line'                  => 'Le champ :attribute doit avoir au moins 1 ligne de taxe (:count trouvée(s)).',
    'repartition-base-line'         => 'La répartition de la facture et celle de l\'avoir doivent chacune avoir exactement une ligne de base.',
    'repartition-tax-line'          => 'La répartition de la facture et celle de l\'avoir doivent chacune avoir au moins une ligne de taxe.',
    'repartition-line-count'        => 'La répartition de la facture et celle de l\'avoir doivent avoir le même nombre de lignes.',
    'repartition-line-mismatch'     => 'La ligne :line n\'est pas identique dans la répartition de la facture et celle de l\'avoir.',
    'repartition-positive-total'    => 'Les pourcentages de taxe positifs de la répartition de la facture doivent totaliser 100% (actuellement :total%).',
    'repartition-negative-total'    => 'Les pourcentages de taxe négatifs de la répartition de la facture doivent totaliser -100% (actuellement :total%).',
    'repartition-invoice-base-line' => 'La répartition de la facture doit avoir exactement une ligne de base.',
    'repartition-refund-base-line'  => 'La répartition de l\'avoir doit avoir exactement une ligne de base.',
    'repartition-invoice-tax-line'  => 'La répartition de la facture doit avoir au moins une ligne de taxe.',
    'repartition-refund-tax-line'   => 'La répartition de l\'avoir doit avoir au moins une ligne de taxe.',
    'repartition-order-mismatch'    => 'Les lignes de répartition de la facture et de l\'avoir doivent correspondre en type et en pourcentage, dans le même ordre.',
];
