<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Access\Target;

/**
 * PHP-specific access target used when the receiver's static type couldn't be
 * resolved at import time: untyped local, untyped parameter without a docblock,
 * dynamic dispatch through `call_user_func`, etc.
 *
 * Preserves the textual receiver expression and the attempted member name so
 * failure messages can quote the original code, but `getOwner()` returns
 * `null` and `resolveMember()` returns `null`.
 *
 * `wasDynamic === true` indicates the *member name* itself was dynamic
 * (`$obj->{$name}`, `$obj->$name`); `wasDynamic === false` means only the
 * receiver was unresolvable.
 */
final class PhpUnresolvedTarget extends PhpAccessTarget
{
    public function __construct(
        string $name,
        public readonly ?string $receiverExpression,
        public readonly bool $wasDynamic = false,
    ) {
        parent::__construct(
            name: $name,
            owner: null,
            ownerFqcn: '',
            fullName: $receiverExpression !== null
                ? sprintf('%s::%s', $receiverExpression, $name)
                : $name,
        );
    }

    #[\Override]
    public function isUnresolved(): bool
    {
        return true;
    }

    public function getReceiverExpression(): ?string
    {
        return $this->receiverExpression;
    }

    public function wasDynamic(): bool
    {
        return $this->wasDynamic;
    }
}
