<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class View
{
    private string $viewsPath;
    /** @var array<string, mixed> */
    private array $appConfig;

    /**
     * @param array<string, mixed> $appConfig
     */
    public function __construct(string $viewsPath, array $appConfig = [])
    {
        $this->viewsPath = rtrim($viewsPath, DIRECTORY_SEPARATOR);
        $this->appConfig = $appConfig;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data = []): void
    {
        $templateFile = $this->viewsPath . DIRECTORY_SEPARATOR . str_replace('.', DIRECTORY_SEPARATOR, $template) . '.php';

        if (!is_file($templateFile)) {
            throw new RuntimeException("View template not found: {$template}");
        }

        $appConfig = $this->appConfig;

        extract($data, EXTR_SKIP);

        require $templateFile;
    }
}
