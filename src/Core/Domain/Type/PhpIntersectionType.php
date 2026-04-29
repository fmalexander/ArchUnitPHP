<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Type;

/**
 * `A&B&C` — value must satisfy all listed member types simultaneously.
 *
 * In PHP, intersection members must be class-likes (interfaces in practice);
 * we don't enforce that here at construction time, but the importer should only
 * feed valid combinations.
 */
final readonly class PhpIntersectionType implements PhpType
{
    /** @var list<PhpType> */
    public array $members;

    /**
     * @param list<PhpType> $members
     */
    public function __construct(array $members)
    {
        if (count($members) < 2) {
            throw new \InvalidArgumentException('Intersection types must contain at least two members.');
        }
        $flattened = [];
        foreach ($members as $member) {
            if ($member instanceof self) {
                foreach ($member->members as $inner) {
                    $flattened[] = $inner;
                }
            } else {
                $flattened[] = $member;
            }
        }
        $this->members = $flattened;
    }

    /**
     * @return list<PhpType>
     */
    public function getMembers(): array
    {
        return $this->members;
    }

    #[\Override]
    public function getName(): string
    {
        return implode('&', array_map(static fn (PhpType $t): string => $t->getName(), $this->members));
    }

    #[\Override]
    public function getErasure(): array
    {
        $result = [];
        foreach ($this->members as $member) {
            foreach ($member->getErasure() as $fqcn) {
                $result[] = $fqcn;
            }
        }
        return array_values(array_unique($result));
    }

    #[\Override]
    public function getAllInvolvedRawTypes(): array
    {
        $result = [];
        foreach ($this->members as $member) {
            foreach ($member->getAllInvolvedRawTypes() as $fqcn) {
                $result[] = $fqcn;
            }
        }
        return array_values(array_unique($result));
    }

    #[\Override]
    public function isNullable(): bool
    {
        return false;
    }

    #[\Override]
    public function __toString(): string
    {
        return $this->getName();
    }
}
