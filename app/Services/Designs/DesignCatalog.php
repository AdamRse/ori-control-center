<?php

namespace App\Services\Designs;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Discovers design proposals: resources/views/designs/<YYYY-MM-DD>-<slug>/v<N>.blade.php.
 * The optional first-line Blade comment of a variant is used as its label.
 */
class DesignCatalog
{
    public const PROPOSAL_PATTERN = '\d{4}-\d{2}-\d{2}-[a-z0-9-]+';

    public const VARIANT_PATTERN = 'v\d+';

    public function __construct(private readonly string $path) {}

    /**
     * @return Collection<int, array{id: string, title: string, date: Carbon, variants: Collection}>
     */
    public function proposals(): Collection
    {
        return collect(glob($this->path.'/*', GLOB_ONLYDIR) ?: [])
            ->map(fn (string $dir) => basename($dir))
            ->filter(fn (string $id) => preg_match('/^'.self::PROPOSAL_PATTERN.'$/', $id))
            ->sortDesc()
            ->values()
            ->map(fn (string $id) => $this->find($id));
    }

    /**
     * @return array{id: string, title: string, date: Carbon, variants: Collection}|null
     */
    public function find(string $id): ?array
    {
        if (! preg_match('/^'.self::PROPOSAL_PATTERN.'$/', $id) || ! is_dir($this->path.'/'.$id)) {
            return null;
        }

        return [
            'id' => $id,
            'title' => Str::headline(substr($id, 11)),
            'date' => Carbon::parse(substr($id, 0, 10)),
            'variants' => $this->variants($id),
        ];
    }

    public function variantPath(string $id, string $variant): ?string
    {
        if (! preg_match('/^'.self::VARIANT_PATTERN.'$/', $variant) || ! $this->find($id)) {
            return null;
        }

        $file = "{$this->path}/{$id}/{$variant}.blade.php";

        return is_file($file) ? $file : null;
    }

    /**
     * @return Collection<int, array{id: string, label: string}>
     */
    private function variants(string $id): Collection
    {
        return collect(glob("{$this->path}/{$id}/v*.blade.php") ?: [])
            ->map(fn (string $file) => ['id' => basename($file, '.blade.php'), 'file' => $file])
            ->filter(fn (array $v) => preg_match('/^'.self::VARIANT_PATTERN.'$/', $v['id']))
            ->sortBy(fn (array $v) => (int) substr($v['id'], 1))
            ->values()
            ->map(fn (array $v) => ['id' => $v['id'], 'label' => $this->label($v['file']) ?? strtoupper($v['id'])]);
    }

    private function label(string $file): ?string
    {
        $handle = fopen($file, 'r');
        $line = fgets($handle) ?: '';
        fclose($handle);

        return preg_match('/^\{\{--\s*(.+?)\s*--\}\}/', $line, $m) ? $m[1] : null;
    }
}
