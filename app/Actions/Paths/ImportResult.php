<?php

namespace App\Actions\Paths;

/**
 * Resumen de una importación: cuántos elementos se crearon, cuántos ya existían y qué URLs se rechazaron.
 */
final class ImportResult
{
    /** @var array<string, array{created: int, reused: int}> */
    private array $counts = [];

    /** @var list<array{url: string, reason: string}> */
    private array $rejected = [];

    public function created(string $what): void
    {
        $this->counts[$what]['created'] = ($this->counts[$what]['created'] ?? 0) + 1;
        $this->counts[$what]['reused'] ??= 0;
    }

    public function reused(string $what): void
    {
        $this->counts[$what]['reused'] = ($this->counts[$what]['reused'] ?? 0) + 1;
        $this->counts[$what]['created'] ??= 0;
    }

    public function reject(string $url, string $reason): void
    {
        $this->rejected[] = ['url' => $url, 'reason' => $reason];
    }

    public function createdCount(string $what): int
    {
        return $this->counts[$what]['created'] ?? 0;
    }

    public function reusedCount(string $what): int
    {
        return $this->counts[$what]['reused'] ?? 0;
    }

    /**
     * @return list<array{url: string, reason: string}>
     */
    public function rejected(): array
    {
        return $this->rejected;
    }
}
