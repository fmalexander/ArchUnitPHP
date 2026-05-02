<?php

declare(strict_types=1);

namespace Example\Domain;

/**
 * Marker attribute for domain operations that warrant extra scrutiny — used by
 * the architecture test that asserts only Application-layer code may invoke
 * high-risk domain operations.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD)]
final readonly class HighRisk
{
    public function __construct(public string $reason = '')
    {
    }
}
