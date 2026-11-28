<?php

namespace Companienv\DotEnv;

class Variable
{
    public function __construct(private readonly string $name, private readonly ?string $value = null) {}

    public function getName(): string
    {
        return $this->name;
    }

    public function hasValue(): bool
    {
        return $this->value !== null;
    }

    public function getValue(): ?string
    {
        return $this->value;
    }
}
