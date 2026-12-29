<?php

namespace App\Enums;

enum AdPlacement: string
{
    case Sidebar = 'sidebar';
    case Footer = 'footer';

    public function label(): string
    {
        return __('forum.ad_placements.'.$this->value);
    }
}
