<?php

namespace PhpBench\Examples\Benchmark;

use Generator;
use PhpBench\Attributes\ParamProviders;

final class SqlBench
{
    #[ParamProviders('provideSets')]
    public function benchCreate(array $param): void
    {
        usleep($param['sleep']);
    }

    #[ParamProviders('provideSets')]
    public function benchUpdate(array $param): void
    {
        usleep($param['sleep']);
    }

    #[ParamProviders('provideSets')]
    public function benchDelete(array $param): void
    {
        usleep($param['sleep']);
    }

    public function provideSets(): Generator
    {
        yield 'limit100' => [
            'sleep' => rand(50, 500),
        ];

        yield 'filter92films' => [
            'sleep' => rand(1000, 10000),
        ];
    }
}
