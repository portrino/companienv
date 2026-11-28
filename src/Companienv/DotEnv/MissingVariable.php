<?php

namespace Companienv\DotEnv;

class MissingVariable extends Variable
{
    public function __construct(Variable $variable, private readonly ?string $currentValue = null)
    {
        parent::__construct($variable->getName(), $variable->getValue());
    }

    /**
     * @return string|null
     */
    public function getCurrentValue(): ?string
    {
        return $this->currentValue;
    }
}
