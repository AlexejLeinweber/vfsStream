<?php

declare(strict_types=1);

/**
 * This file is part of vfsStream.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Alein\VfsStream;

use Alein\VfsStream\Internal\ContainerIterator;
use Alein\VfsStream\Internal\Path;
use Iterator;

use function array_values;
use function count;
use function strlen;
use function substr;

class Directory extends BaseNode implements Container
{
    /** @var  Node[] */
    protected array $children = [];

    public function getType(): ContentType
    {
        return ContentType::Directory;
    }

    protected function getDefaultPermissions(): int
    {
        return 0777;
    }

    /**
     * The size of a directory is always 0 bytes. To calculate the summarized
     * size of all children in the directory use totalSize().
     */
    public function size(): int
    {
        return 0;
    }

    /**
     * size of all files below this directory
     */
    public function totalSize(): int
    {
        $size = 0;
        foreach ($this->children as $child) {
            if ($child instanceof self) {
                $size += $child->totalSize();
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
        if (! VfsStream::isCaseSensitive()) {
            foreach ($this->children as $key => $existing) {
                if (! Path::equal($existing->getName(), $child->getName())) {
                    continue;
                }

                unset($this->children[$key]);
            }
        }

        $this->children[$child->getName()] = $child;
        $this->touchModificationTimes();
    }

    public function removeChild(string $name): bool
    {
        foreach ($this->children as $key => $child) {
            if (Path::equal($child->getName(), $name)) {
                $child->removeParentPath();
                unset($this->children[$key]);
                $this->touchModificationTimes();

                return true;
            }

            if ($child instanceof Container && $child->matchesPath($name)) {
                return $child->removeChild(substr($name, strlen($child->getName()) + 1));
            }
        }

        return false;
    }

    public function hasChild(string $name): bool
    {
        return $this->getChild($name) !== null;
    }

    public function getChild(string $name): Node|null
    {
        $childName = $this->relativePath($name);
        foreach ($this->children as $child) {
            if (Path::equal($child->getName(), $childName)) {
                return $child;
            }

            if (! $child instanceof Container || ! $child->matchesPath($childName)) {
                continue;
            }

            $nested = $child->getChild($childName);
            if ($nested !== null) {
                return $nested;
            }
        }

        return null;
    }

    /**
     * strips this directory's name from the start of the path, if present
     */
    protected function relativePath(string $path): string
    {
        if (Path::equal($path, $this->name) || ! $this->matchesPath($path)) {
            return $path;
        }

        return substr($path, strlen($this->name) + 1);
    }

    public function hasChildren(): bool
    {
        return count($this->children) > 0;
    }

    /** @return list<Node> */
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
