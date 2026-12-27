<?php
namespace Mason\Site\BlockLayout;

use Laminas\View\Renderer\PhpRenderer;
use Omeka\Api\Representation\SitePageBlockRepresentation;
use Omeka\Api\Representation\SitePageRepresentation;
use Omeka\Api\Representation\SiteRepresentation;
use Omeka\Site\BlockLayout\AbstractBlockLayout;

class Lightbox extends AbstractBlockLayout
{
    private const BROWSER_IMAGE_TYPES = [
        'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/avif', 'image/bmp', 'image/svg+xml',
    ];

    public function getLabel()
    {
        return 'Image lightbox'; // @translate
    }

    public function form(PhpRenderer $view, SiteRepresentation $site,
        ?SitePageRepresentation $page = null, ?SitePageBlockRepresentation $block = null
    ) {
        return $view->blockAttachmentsForm($block) . $view->blockThumbnailTypeSelect($block);
    }

    public function prepareRender(PhpRenderer $view)
    {
        $view->headLink()->appendStylesheet($view->assetUrl('css/lightbox.css', 'Mason'));
        $view->headScript()->appendFile($view->assetUrl('js/lightbox.js', 'Mason'), 'text/javascript', ['defer' => true]);
    }

    public function render(PhpRenderer $view, SitePageBlockRepresentation $block)
    {
        $images = [];
        foreach ($block->attachments() as $attachment) {
            $item = $attachment->item();
            if (!$item) {
                continue;
            }
            $media = $attachment->media() ?: $item->primaryMedia();
            if (!$media || strpos((string) $media->mediaType(), 'image/') !== 0) {
                continue;
            }

            // Use Omeka's large derivative for formats browsers cannot display, such as TIFF.
            $url = in_array($media->mediaType(), self::BROWSER_IMAGE_TYPES, true) ? $media->originalUrl() : null;
            if (!$url && $media->hasThumbnails()) {
                $url = $media->thumbnailUrl('large');
            }
            if ($url) {
                $images[] = [
                    'media' => $media,
                    'url' => $url,
                    'caption' => $attachment->caption(),
                ];
            }
        }

        return $images ? $view->partial('common/block-layout/mason-lightbox', [
            'images' => $images,
            'thumbnailType' => $block->dataValue('thumbnail_type', 'square'),
        ]) : '';
    }
}
