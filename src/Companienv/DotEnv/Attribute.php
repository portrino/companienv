<?php

namespace Companienv\DotEnv;

class Attribute
{
    /**
     * @param string $name
     * @param string[] $variableNames
     * @param string[] $labels        String key associated array of string
     */
    public function __construct(private readonly string $name, private readonly array $variableNames, private readonly array $labels) {}

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return string[]
     */
    public function getVariableNames(): array
    {
        return $this->variableNames;
    }

    /**
     * @return string[]
     */
    public function getLabels(): array
    {
        return $this->labels;
    }
}
