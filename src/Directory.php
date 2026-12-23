<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream;

use Iterator;

use function array_values;
use function count;
use function strlen;
use function substr;
use function time;

/** @api */
class Directory extends BaseNode implements Container
{
    /** @var  Node[] */
    protected array $children = [];

    /** @throws  VfsStreamException */
    public function __construct(string $name, int|null $permissions = null)
    {
        $this->type = ContentType::Directory;

        parent::__construct($name, $permissions);
    }

    protected function getDefaultPermissions(): int
    {
        return 0777;
    }

    /**
     * The size of a directory is always 0 bytes. To calculate the summarized
     * size of all children in the directory use sizeSummarized().
     */
    public function size(): int
    {
        return 0;
    }

    /**
     * returns summarized size of directory and its children
     */
    public function sizeSummarized(): int
    {
        $size = 0;
        foreach ($this->children as $child) {
            if ($child instanceof self) {
                $size += $child->sizeSummarized();
            } else {
                $size += $child->size();
            }
        }

        return $size;
    }

    /** @internal  only to be set by parent */
    public function setParentPath(string $parentPath): void
    {
        parent::setParentPath($parentPath);

        foreach ($this->children as $child) {
            $child->setParentPath($this->path());
        }
    }

    public function addChild(Node $child): void
    {
        $child->setParentPath($this->path());
        $this->children[$child->getName()] = $child;
        $this->updateModifications();
    }

    public function removeChild(string $name): bool
    {
        foreach ($this->children as $key => $child) {
            if ($child->appliesTo($name)) {
                $child->removeParentPath();
                unset($this->children[$key]);
                $this->updateModifications();

                return true;
            }
        }

        return false;
    }

    protected function updateModifications(): void
    {
        $time = time();
        $this->lastAttributeModified = $time;
        $this->lastModified = $time;
    }

    public function hasChild(string $name): bool
    {
        return $this->getChild($name) !== null;
    }

    public function getChild(string $name): Node|null
    {
        $childName = $this->getRealChildName($name);
        foreach ($this->children as $child) {
            if ($child->getName() === $childName) {
                return $child;
            }

            if (! $child instanceof Container) {
                continue;
            }

            if ($child->appliesTo($childName) && $child->hasChild($childName)) {
                return $child->getChild($childName);
            }
        }

        return null;
    }

    protected function getRealChildName(string $name): string
    {
        if ($this->appliesTo($name) === true) {
            return self::getChildName($name, $this->name);
        }

        return $name;
    }

    protected static function getChildName(string $name, string $ownName): string
    {
        if ($name === $ownName) {
            return $name;
        }

        return substr($name, strlen($ownName) + 1);
    }

    public function hasChildren(): bool
    {
        return count($this->children) > 0;
    }

    /** @return  Node[] */
    public function getChildren(): array
    {
        return array_values($this->children);
    }

    /** @return Iterator<string, Node> */
    public function getIterator(): Iterator
    {
        return new ContainerIterator($this->children);
    }

    public function isDot(): bool
    {
        return $this->name === '.' || $this->name === '..';
    }
}
