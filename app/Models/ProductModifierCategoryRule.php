<?php

namespace App\Models;

class ProductModifierCategoryRule extends NsModel
{
    protected $table = 'nexopos_product_modifier_category_rules';

    protected $guarded = [];

    protected $casts = [
        'enabled' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo( ProductCategory::class, 'category_id' );
    }
}
