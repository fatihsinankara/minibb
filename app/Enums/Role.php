<?php

namespace App\Enums;

enum Role: string
{
    case Member = 'member';
    case Moderator = 'moderator';
    case Admin = 'admin';

    public function label(): string
    {
        return __('forum.roles.'.$this->value);
    }
}
