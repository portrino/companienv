<?php

namespace Companienv\DotEnv;

class File
{
    /**
     * @param string $header
     * @param Block[] $blocks
     */
    public function __construct(private readonly string $header = '', private readonly array $blocks = []) {}

    /**
     * @return string
     */
    public function getHeader(): string
    {
        return $this->header;
    }

    /**
     * @return Block[]
     */
    public function getBlocks(): array
    {
        return $this->blocks;
    }

    /**
     * @return Variable[]
     */
    public function getAllVariables(): array
    {
        return array_reduce($this->blocks, fn(array $carry, Block $block) => array_merge($carry, $block->getVariables()), []);
    }
}
