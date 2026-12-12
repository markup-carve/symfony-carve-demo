<?php

declare(strict_types=1);

namespace App\Carve;

use MarkupCarve\Carve\Include\IncludeResolver;
use MarkupCarve\Carve\Include\IncludeRequest;
use MarkupCarve\Carve\Include\IncludeResponse;
use MarkupCarve\Carve\Include\IncludeFailure;

/**
 * Resolves `{{ name }}` includes from trusted application configuration instead of the file system.
 */
final class ConfigIncludeResolver implements IncludeResolver
{
    /** @param array<string, string> $snippets */
    public function __construct(private readonly array $snippets)
    {
    }

    public function resolve(IncludeRequest $request): IncludeResponse
    {
        $source = $this->snippets[$request->path] ?? null;

        return $source === null
            ? new IncludeResponse(failure: IncludeFailure::NotFound)
            : new IncludeResponse(text: $source, id: 'config:'.$request->path);
    }
}
