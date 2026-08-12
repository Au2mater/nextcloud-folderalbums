<?php

declare(strict_types=1);

namespace OCA\FolderAlbums\Service;

use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\Files\Node;
use OCP\Files\NotFoundException;
use OCP\IUserSession;

class FolderScanner {
    private const MEDIA_MIME_PREFIXES = ['image/', 'video/'];

    public function __construct(
        private IRootFolder $rootFolder,
        private IUserSession $userSession,
    ) {}

    /** @return array<int, array<string, mixed>> */
    public function listFolders(string $path = '/', bool $recursive = true): array {
        $folder = $this->resolveFolder($path);
        $rows = [];

        foreach ($folder->getDirectoryListing() as $node) {
            if (!$node instanceof Folder) {
                continue;
            }

            $summary = $this->summarizeFolder($node, $recursive);
            if ($summary['totalMediaCount'] > 0) {
                $rows[] = $summary;
            }

            if ($recursive) {
                array_push($rows, ...$this->listChildFolders($node));
            }
        }

        usort($rows, static fn(array $a, array $b): int => strnatcasecmp($a['path'], $b['path']));
        return $rows;
    }

    /** @return array<int, string> */
    public function listMedia(string $path, bool $includeSubfolders): array {
        $folder = $this->resolveFolder($path);
        $items = [];
        $this->collectMedia($folder, $includeSubfolders, $items);
        sort($items, SORT_NATURAL | SORT_FLAG_CASE);
        return $items;
    }

    /** @return array<int, array<string, mixed>> */
    private function listChildFolders(Folder $folder): array {
        $rows = [];
        foreach ($folder->getDirectoryListing() as $node) {
            if (!$node instanceof Folder) {
                continue;
            }

            $summary = $this->summarizeFolder($node, true);
            if ($summary['totalMediaCount'] > 0) {
                $rows[] = $summary;
            }
            array_push($rows, ...$this->listChildFolders($node));
        }
        return $rows;
    }

    /** @return array<string, mixed> */
    private function summarizeFolder(Folder $folder, bool $recursive): array {
        $direct = 0;
        $total = 0;

        foreach ($folder->getDirectoryListing() as $node) {
            if ($node instanceof File && $this->isMedia($node)) {
                $direct++;
                $total++;
            } elseif ($recursive && $node instanceof Folder) {
                $total += $this->countMediaRecursive($node);
            }
        }

        return [
            'name' => $folder->getName(),
            'path' => $this->toUserPath($folder),
            'directMediaCount' => $direct,
            'totalMediaCount' => $total,
        ];
    }

    private function countMediaRecursive(Folder $folder): int {
        $count = 0;
        foreach ($folder->getDirectoryListing() as $node) {
            if ($node instanceof File && $this->isMedia($node)) {
                $count++;
            } elseif ($node instanceof Folder) {
                $count += $this->countMediaRecursive($node);
            }
        }
        return $count;
    }

    /** @param array<int, string> $items */
    private function collectMedia(Folder $folder, bool $recursive, array &$items): void {
        foreach ($folder->getDirectoryListing() as $node) {
            if ($node instanceof File && $this->isMedia($node)) {
                $items[] = $this->toUserPath($node);
            } elseif ($recursive && $node instanceof Folder) {
                $this->collectMedia($node, true, $items);
            }
        }
    }

    private function isMedia(File $file): bool {
        $mime = $file->getMimeType();
        foreach (self::MEDIA_MIME_PREFIXES as $prefix) {
            if (str_starts_with($mime, $prefix)) {
                return true;
            }
        }
        return false;
    }

    private function resolveFolder(string $path): Folder {
        $user = $this->userSession->getUser();
        if ($user === null) {
            throw new NotFoundException('No active user');
        }

        $userFolder = $this->rootFolder->getUserFolder($user->getUID());
        $normalized = trim($path);
        if ($normalized === '' || $normalized === '/') {
            return $userFolder;
        }

        $node = $userFolder->get(ltrim($normalized, '/'));
        if (!$node instanceof Folder) {
            throw new NotFoundException('Folder not found');
        }
        return $node;
    }

    private function toUserPath(Node $node): string {
        $user = $this->userSession->getUser();
        if ($user === null) {
            return '/';
        }
        $userFolder = $this->rootFolder->getUserFolder($user->getUID());
        $base = rtrim($userFolder->getPath(), '/');
        $full = $node->getPath();
        $relative = str_starts_with($full, $base) ? substr($full, strlen($base)) : $full;
        return '/' . ltrim($relative, '/');
    }
}
