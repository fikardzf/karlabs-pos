<?php

namespace App\Models;

class ProductModifierPreset extends NsModel
{
    protected $table = 'nexopos_product_modifier_presets';

    protected $guarded = [];

    protected $casts = [
        'groups' => 'array',
    ];
}
