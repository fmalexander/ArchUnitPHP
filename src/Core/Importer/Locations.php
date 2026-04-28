<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer;

/**
 * Discovers `.php` files under one or more directory roots.
 */
final class Locations
{
    /**
     * @return list<Location>
     */
    public static function ofPaths(string ...$paths): array
    {
        $result = [];
        foreach ($paths as $path) {
            $absolute = realpath($path);
            if ($absolute === false) {
                throw new \InvalidArgumentException(sprintf('Path does not exist: %s', $path));
            }
            if (is_file($absolute)) {
                $result[] = new Location($absolute, basename($absolute));
                continue;
            }
            if (is_dir($absolute)) {
                /** @var \RecursiveIteratorIterator<\RecursiveDirectoryIterator> $iterator */
                $iterator = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($absolute, \FilesystemIterator::SKIP_DOTS),
                );
                /** @var \SplFileInfo $file */
                foreach ($iterator as $file) {
                    if (!$file->isFile() || $file->getExtension() !== 'php') {
                        continue;
                    }
                    $result[] = Location::ofFile($file->getPathname(), $absolute);
                }
                continue;
            }
            throw new \InvalidArgumentException(sprintf('Path is neither file nor directory: %s', $path));
        }
        return $result;
    }
}
