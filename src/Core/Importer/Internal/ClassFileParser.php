<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\Internal;

use ArchUnitPhp\Core\Importer\Internal\Raw\RawClassFile;
use ArchUnitPhp\Core\Importer\Internal\Visitor\DocblockTypeExtractor;
use ArchUnitPhp\Core\Importer\Internal\Visitor\ReferenceExtractingVisitor;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\Parser;
use PhpParser\ParserFactory;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Parses a single PHP file with nikic/php-parser and runs
 * `ReferenceExtractingVisitor` to produce per-class raw access records.
 *
 * Each parser instance is reusable across many files. The parser, the
 * `NameResolver`, and the `DocblockTypeExtractor` are all stateless across
 * calls (they're recreated only when needed for state isolation), so a single
 * `ClassFileParser` per import call is sufficient.
 *
 * Errors (unreadable file, unparseable syntax) result in an empty result
 * array — Phase A treats malformed files as "no edges from this file" rather
 * than aborting the whole import.  Better-reflection's parse will surface
 * structural errors via the first pass.
 *
 * @internal
 */
final class ClassFileParser
{
    private readonly Parser $parser;

    private readonly DocblockTypeExtractor $docblocks;

    private readonly LoggerInterface $logger;

    public function __construct(?LoggerInterface $logger = null)
    {
        $this->parser = (new ParserFactory())->createForHostVersion();
        $this->logger = $logger ?? new NullLogger();
        $this->docblocks = new DocblockTypeExtractor($this->logger);
    }

    /**
     * @return list<RawClassFile>
     */
    public function parse(string $absolutePath, bool $ignoresDocblockTypes): array
    {
        $source = @file_get_contents($absolutePath);
        if ($source === false) {
            $this->logger->warning('Could not read file: {path}', ['path' => $absolutePath]);
            return [];
        }
        try {
            $stmts = $this->parser->parse($source);
        } catch (\Throwable $t) {
            $this->logger->warning('Could not parse file {path}: {error}', [
                'path' => $absolutePath,
                'error' => $t->getMessage(),
            ]);
            return [];
        }
        if ($stmts === null) {
            return [];
        }

        $nameResolver = new NameResolver(null, ['preserveOriginalNames' => true]);
        $visitor = new ReferenceExtractingVisitor(
            $nameResolver->getNameContext(),
            $this->docblocks,
            $absolutePath,
            $ignoresDocblockTypes,
        );

        $traverser = new NodeTraverser($nameResolver, $visitor);
        $traverser->traverse($stmts);

        return $visitor->getResults();
    }
}
