<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Fixtures\importer\accesses;

#[MyAttribute('classLevel')]
final class Origin extends BaseClass implements Marker
{
    use MyTrait;

    public Target $target;

    public function __construct(Target $target)
    {
        $this->target = $target;
    }

    public function callsAndAccesses(Target $t): string
    {
        $t->callee();
        Target::staticCallee();
        $ref = $t->callee(...);
        $name = Target::CONST_VALUE;
        $static = Target::$counter;
        Target::$counter = 5;
        $t->publicProp = 'x';
        $read = $t->publicProp;
        $new = new Target();
        if ($t instanceof Target) {
            // covered by INSTANCEOF
        }
        $cls = Target::class;
        return $name . $read . $ref();
    }

    public function throwsAndLambdas(): void
    {
        throw new MyException();
    }

    public function lambdaUsage(): \Closure
    {
        return function () {
            $local = new Target();
            $local->callee();
        };
    }

    /**
     * @param Target $t
     * @return Target
     */
    public function docblockReceiver($t): mixed
    {
        return $t;
    }

    public function magicCall(MagicTarget $m): mixed
    {
        return $m->doesNotExist();
    }
}
