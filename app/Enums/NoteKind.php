<?php

namespace App\Enums;

enum NoteKind: string
{
    case Administrative = 'administrative';
    case Clinical = 'clinical';
}
