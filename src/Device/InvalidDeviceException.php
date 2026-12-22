<?php

namespace App\Device;

/**
 * A device file in devices/ cannot be parsed, breaks the schema or has inconsistent references.
 */
final class InvalidDeviceException extends \RuntimeException
{
    /**
     * @param list<string> $problems
     */
    public static function forFile(string $file, array $problems, ?\Throwable $previous = null): self
    {
        return new self(\sprintf("Device file %s is invalid:\n- %s", basename($file), implode("\n- ", $problems)), 0, $previous);
    }
}
