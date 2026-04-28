<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\Internal\Raw;

/**
 * Per-class accumulator of access records produced by visiting one PHP file.
 *
 * A single file may declare zero, one, or many class-likes (multiple top-level
 * class/interface/trait/enum declarations are legal in PHP though uncommon),
 * so the visitor emits one `RawClassFile` per declared class-like FQCN.
 *
 * @internal
 */
final readonly class RawClassFile
{
    /**
     * @param list<RawAccessRecord> $accessRecords
     */
    public function __construct(
        public string $classFqcn,
        public string $filePath,
        public array $accessRecords,
    ) {
    }
}
