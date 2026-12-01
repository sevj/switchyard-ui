<?php

declare(strict_types=1);

namespace Switchyard\Ui\Tests\Fixtures;

/** Stands for switchyard-contracts' Tone, which this package does not depend on. */
enum Tone: string
{
    case Neutral = 'neutral';
    case Warning = 'warning';
    case Bad = 'bad';
}
