export interface ProductModifierOption {
    identifier: string;
    label: string;
    price: number;
    default?: boolean;
}

export interface ProductModifierGroup {
    identifier: string;
    label: string;
    type: 'single' | 'multiple';
    required?: boolean;
    min?: number;
    max?: number;
    options: ProductModifierOption[];
}

export interface ProductModifierSelection {
    group_identifier: string;
    group_label: string;
    option_identifier: string;
    option_label: string;
    price: number;
}

export interface ProductModifierResult {
    modifiers: ProductModifierSelection[];
    modifier_total: number;
    modifier_signature: string;
    kitchen_note: string | null;
}
