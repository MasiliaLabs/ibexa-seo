<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSeo\Image;

/** An image as the SEO form shows it: where it is, what it is called, and where it comes from. */
final readonly class ImageMetaView
{
    public const string SOURCE_OWN = 'own';
    public const string SOURCE_CONTENT = 'content';
    public const string SOURCE_ROOT = 'root';

    /**
     * @param string   $url    The address of the variation, as the page gives it in its meta
     * @param string   $name   The name of the content the image is in
     * @param int|null $width  Null when the variation does not say
     * @param int|null $height
     * @param string   $source `own` (the image the editor chose), `content` (the one of the content being edited) or `root` (the one of the root content of the site)
     */
    public function __construct(
        public string $url,
        public string $name,
        public ?int $width = null,
        public ?int $height = null,
        public string $source = self::SOURCE_OWN,
    ) {
    }

    /** @return array{url: string, name: string, width: int|null, height: int|null, source: string} */
    public function toArray(): array
    {
        return ['url' => $this->url, 'name' => $this->name, 'width' => $this->width, 'height' => $this->height, 'source' => $this->source];
    }
}
