<?php

declare(strict_types=1);

namespace Laratusk\Invoice\Components;

use finfo;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

final class Image extends Component
{
    /** @var array<string, string> */
    private static array $cache = [];

    public ?string $uri = null;

    public function __construct(
        public ?string $src = null,
        public float $height = 40,
        public ?float $width = null,
        public float $mb = 0,
    ) {}

    public function render(): View
    {
        if ($this->src !== null && file_exists($this->src)) {
            $this->uri = $this->dataUri($this->src);
        }

        return view('invoice::components.image');
    }

    private function dataUri(string $path): string
    {
        if (isset(self::$cache[$path])) {
            return self::$cache[$path];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($path) ?: 'image/png';
        $data = base64_encode((string) file_get_contents($path));
        self::$cache[$path] = sprintf('data:%s;base64,%s', $mime, $data);

        return self::$cache[$path];
    }
}
