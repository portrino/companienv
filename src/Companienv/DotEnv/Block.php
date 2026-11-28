<?php

namespace Companienv\DotEnv;

class Block
{
    /**
     * @param string $title
     * @param string $description
     * @param Variable[] $variables
     * @param Attribute[] $attributes
     */
    public function __construct(private readonly string $title = '', private string $description = '', private array $variables = [], private array $attributes = []) {}

    public function appendToDescription(string $string): void
    {
        $this->description .= ($this->description !== '' ? ' ' : '') . $string;
    }

    public function addVariable(Variable $variable): void
    {
        $this->variables[] = $variable;
    }

    public function addAttribute(Attribute $attribute): void
    {
        $this->attributes[] = $attribute;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * @return Attribute[]
     */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    /**
     * @return Variable[]
     */
    public function getVariables(): array
    {
        return $this->variables;
    }

    /**
     * Return only the variables that are in the block.
     *
     * @param Variable[] $variables
     *
     * @return Variable[]
     */
    public function getVariablesInBlock(array $variables): array
    {
        $blockVariableNames = array_map(static fn(Variable $variable) => $variable->getName(), $this->variables);

        return array_filter($variables, static fn(Variable $variable) => in_array($variable->getName(), $blockVariableNames, true));
    }

    /**
     * @param string $name
     *
     * @return Variable|null
     */
    public function getVariable(string $name): ?Variable
    {
        foreach ($this->variables as $variable) {
            if ($variable->getName() === $name) {
                return $variable;
            }
        }

        return null;
    }

    /**
     * @param string $name
     * @param Variable|null $forVariable Will return only attribute for the given variables
     *
     * @return Attribute|null
     */
    public function getAttribute(string $name, ?Variable $forVariable = null): ?Attribute
    {
        foreach ($this->attributes as $attribute) {
            if (
                $attribute->getName() === $name
                && (
                    $forVariable === null
                    || in_array($forVariable->getName(), $attribute->getVariableNames(), true)
                )
            ) {
                return $attribute;
            }
        }

        return null;
    }
}
