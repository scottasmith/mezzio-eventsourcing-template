<?php

declare(strict_types=1);

namespace Ssmiff\MezzioHelpers;

enum Environment: string
{
    case Local = 'local';
    case Production = 'production';
    case Develop = 'develop';
    case Testing = 'testing';
}
