<?php

declare(strict_types=1);

namespace ArchUnitPhp\Base;

/**
 * @template T
 * @extends \IteratorAggregate<array-key, T>
 */
interface DescribedIterable extends \IteratorAggregate, HasDescription
{
}
