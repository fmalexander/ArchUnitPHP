<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain;

final class PhpTrait extends PhpClassLike
{
    /** @var list<PhpClassLike> */
    private array $users = [];

    private bool $usersBound = false;

    /** @var list<string> */
    public readonly array $usedTraitNames;

    /**
     * @param list<PhpModifier> $modifiers
     * @param list<PhpAttribute> $attributes
     * @param list<PhpTrait> $usedTraits Resolved (in-scope only).
     * @param list<string> $usedTraitNames Raw FQCNs (all, including external).
     */
    public function __construct(
        string $fqcn,
        array $modifiers,
        array $attributes,
        SourceCodeLocation $sourceCodeLocation,
        ?Source $source,
        public readonly array $usedTraits,
        array $usedTraitNames = [],
    ) {
        parent::__construct($fqcn, PhpClassKind::TRAIT, $modifiers, $attributes, $sourceCodeLocation, $source);
        $this->usedTraitNames = array_map(static fn (string $n): string => ltrim($n, '\\'), $usedTraitNames);
    }

    /**
     * @return list<PhpTrait>
     */
    public function getUsedTraits(): array
    {
        return $this->usedTraits;
    }

    /**
     * Raw FQCNs of all directly-used traits, including external ones not in
     * the imported set.
     *
     * @return list<string>
     */
    public function getUsedTraitNames(): array
    {
        return $this->usedTraitNames;
    }

    /**
     * Reverse-dependency: classes/traits/enums that `use` this trait.
     * Empty in Sessions 1–2.
     *
     * @return list<PhpClassLike>
     */
    public function getUsers(): array
    {
        return $this->users;
    }

    /**
     * All transitive users of this trait — direct users, users of traits that
     * use this one, and subclasses of any using class. Limited to the imported
     * set; deduplicated by FQCN.
     *
     * @return list<PhpClassLike>
     */
    public function getAllUsers(): array
    {
        $result = [];
        $stack = $this->users;
        while ($stack !== []) {
            $current = array_pop($stack);
            if (isset($result[$current->fqcn])) {
                continue;
            }
            $result[$current->fqcn] = $current;
            if ($current instanceof self) {
                foreach ($current->users as $user) {
                    $stack[] = $user;
                }
            }
            if ($current instanceof PhpClass) {
                foreach ($current->getAllSubclasses() as $sub) {
                    if (!isset($result[$sub->fqcn])) {
                        $result[$sub->fqcn] = $sub;
                    }
                }
            }
        }
        return array_values($result);
    }

    /**
     * @return list<PhpMethod>
     */
    public function getAbstractMethods(): array
    {
        return array_values(array_filter(
            $this->getMethods(),
            static fn (PhpMethod $m): bool => $m->isAbstract(),
        ));
    }

    /**
     * Traits aren't types in PHP (you can't typehint `function f(MyTrait $x)`),
     * so a trait has no supertypes for assignability purposes — even when it
     * `use`s other traits. Returns `[]`.
     *
     * @return list<string>
     */
    #[\Override]
    public function getDirectSupertypeNames(): array
    {
        return [];
    }

    /**
     * @return list<PhpClassLike>
     */
    #[\Override]
    protected function getResolvedDirectSupertypes(): array
    {
        return [];
    }

    /**
     * @internal
     * @param list<PhpClassLike> $users
     */
    public function _bindUsers(array $users): void
    {
        if ($this->usersBound) {
            throw new \LogicException(sprintf('Users already bound for %s.', $this->fqcn));
        }
        $this->users = $users;
        $this->usersBound = true;
    }
}
