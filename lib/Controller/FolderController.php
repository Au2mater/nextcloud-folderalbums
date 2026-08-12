<?php

declare(strict_types=1);

namespace OCA\FolderAlbums\Controller;

use OCA\FolderAlbums\AppInfo\Application;
use OCA\FolderAlbums\Service\FolderScanner;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;

class FolderController extends Controller {
    public function __construct(
        IRequest $request,
        private FolderScanner $scanner,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    public function list(string $path = '/', bool $recursive = true): DataResponse {
        return new DataResponse([
            'folders' => $this->scanner->listFolders($path, $recursive),
        ]);
    }

    public function media(string $path, bool $includeSubfolders = true): DataResponse {
        return new DataResponse([
            'media' => $this->scanner->listMedia($path, $includeSubfolders),
        ]);
    }
}
