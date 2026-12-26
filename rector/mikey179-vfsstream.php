<?php

declare(strict_types=1);

/**
 * Rector set that upgrades code from mikey179/vfsstream 1.6 to alein/vfsstream, see UPGRADE.md.
 *
 * The renamed methods are configured for the old and the new classes: with mikey179/vfsstream still installed
 * one run is enough, without it Rector does not know the old classes and needs a second run to rename the
 * methods called on the new ones.
 */

use PHPStan\Type\ObjectType;
use Rector\Config\RectorConfig;
use Rector\Renaming\Rector\ClassConstFetch\RenameClassConstFetchRector;
use Rector\Renaming\Rector\MethodCall\RenameMethodRector;
use Rector\Renaming\Rector\Name\RenameClassRector;
use Rector\Renaming\ValueObject\MethodCallRename;
use Rector\Renaming\ValueObject\RenameClassAndConstFetch;
use Rector\TypeDeclaration\Rector\ClassMethod\AddReturnTypeDeclarationRector;
use Rector\TypeDeclaration\ValueObject\AddReturnTypeDeclaration;

return static function (RectorConfig $rectorConfig): void {
    $old = 'org\\bovigo\\vfs\\';
    $new = 'Alein\\VfsStream\\';

    $rectorConfig->ruleWithConfiguration(RenameClassConstFetchRector::class, [
        new RenameClassAndConstFetch($old . 'vfsStreamContent', 'TYPE_FILE', $new . 'ContentType', 'File'),
        new RenameClassAndConstFetch($old . 'vfsStreamContent', 'TYPE_DIR', $new . 'ContentType', 'Directory'),
        new RenameClassAndConstFetch($old . 'vfsStreamContent', 'TYPE_BLOCK', $new . 'ContentType', 'Block'),
    ]);

    $methods = [
        ['vfsStream', 'VfsStream', ['useDotfiles' => 'dotfilesEnabled']],
        [
            'vfsStreamContent',
            'Node',
            [
                'lastModified' => 'setLastModified',
                'lastAccessed' => 'setLastAccessed',
                'lastAttributeModified' => 'setLastAttributeModified',
                'appliesTo' => 'matchesPath',
                'getUser' => 'getOwner',
                'isOwnedByUser' => 'isOwnedBy',
            ],
        ],
        [
            'vfsStreamFile',
            'File',
            ['withContent' => 'setContent', 'getContent' => 'content', 'getBytesRead' => 'position'],
        ],
        ['vfsStreamDirectory', 'Directory', ['sizeSummarized' => 'totalSize']],
        ['content\\SeekableFileContent', 'Content\\SeekableFileContent', ['bytesRead' => 'position']],
    ];
    $methodRenames = [];
    foreach ($methods as [$oldClass, $newClass, $renames]) {
        foreach ($renames as $from => $to) {
            $methodRenames[] = new MethodCallRename($old . $oldClass, $from, $to);
            $methodRenames[] = new MethodCallRename($new . $newClass, $from, $to);
        }
    }

    $rectorConfig->ruleWithConfiguration(RenameMethodRector::class, $methodRenames);

    $rectorConfig->ruleWithConfiguration(RenameClassRector::class, [
        $old . 'vfsStream' => $new . 'VfsStream',
        $old . 'vfsStreamException' => $new . 'VfsStreamException',
        $old . 'vfsStreamWrapper' => $new . 'StreamWrapper',
        $old . 'vfsStreamContent' => $new . 'Node',
        $old . 'vfsStreamAbstractContent' => $new . 'BaseNode',
        $old . 'vfsStreamContainer' => $new . 'Container',
        $old . 'vfsStreamContainerIterator' => $new . 'Internal\\ContainerIterator',
        $old . 'vfsStreamDirectory' => $new . 'Directory',
        $old . 'vfsStreamFile' => $new . 'File',
        $old . 'vfsStreamBlock' => $new . 'BlockDevice',
        $old . 'DotDirectory' => $new . 'Internal\\DotDirectory',
        $old . 'Quota' => $new . 'Internal\\Quota',
        $old . 'content\\FileContent' => $new . 'Content\\FileContent',
        $old . 'content\\LargeFileContent' => $new . 'Content\\LargeFileContent',
        $old . 'content\\SeekableFileContent' => $new . 'Content\\SeekableFileContent',
        $old . 'content\\StringBasedFileContent' => $new . 'Content\\StringBasedFileContent',
        $old . 'visitor\\vfsStreamVisitor' => $new . 'Visitor\\Visitor',
        $old . 'visitor\\vfsStreamAbstractVisitor' => $new . 'Visitor\\BaseVisitor',
        $old . 'visitor\\vfsStreamPrintVisitor' => $new . 'Visitor\\PrintVisitor',
        $old . 'visitor\\vfsStreamStructureVisitor' => $new . 'Visitor\\StructureVisitor',
    ]);

    $visitor = new ObjectType($new . 'Visitor\\Visitor');
    $returnTypes = [];
    foreach ([$old . 'visitor\\vfsStreamVisitor', $new . 'Visitor\\Visitor'] as $interface) {
        foreach (['visit', 'visitFile', 'visitDirectory', 'visitBlockDevice'] as $method) {
            $returnTypes[] = new AddReturnTypeDeclaration($interface, $method, $visitor);
        }
    }

    $rectorConfig->ruleWithConfiguration(AddReturnTypeDeclarationRector::class, $returnTypes);
};
