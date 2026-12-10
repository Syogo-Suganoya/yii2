<?php

namespace yiiunit\framework\helpers\stubs;

enum IntBackedHtmlStatus: int
{
    case Draft = 0;
    case Published = 1;
}

enum StringBackedHtmlColor: string
{
    case Red = 'red';
    case Blue = 'blue';
}
