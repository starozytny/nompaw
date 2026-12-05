<?php

namespace App\Service\Rando;

use App\Entity\Rando\RaSuggestion;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpClient\NoPrivateNetworkHttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Downloads the lead image (og:image / twitter:image) of a suggestion's source page into
 * public/suggestions/photos, so the AI never has to supply a direct image URL (it can't see images)
 * and the browser never hotlinks a third party. Never throws: no image found just means no photo.
 */
class SuggestionPhotoImporter
{
    private const MAX_PAGE_BYTES = 1_500_000;
    private const MAX_IMAGE_BYTES = 5_000_000;
    private const EXTENSIONS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    private HttpClientInterface $httpClient;

    public function __construct(
        HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
        private readonly string $publicDirectory,
    ) {
        // sourceUrl comes from an AI/user: refuse loopback/private targets (SSRF), redirects included.
        $this->httpClient = new NoPrivateNetworkHttpClient($httpClient);
    }

    /** @return string|null public path (e.g. /suggestions/photos/abc.jpg) or null */
    public function importFromPage(?string $pageUrl): ?string
    {
        if (!$pageUrl || !preg_match('#^https?://#i', $pageUrl)) {
            return null;
        }

        try {
            $page = $this->httpClient->request('GET', $pageUrl, ['timeout' => 10, 'max_redirects' => 3]);
            if ($page->getStatusCode() !== 200) {
                return null;
            }
            $html = substr($page->getContent(false), 0, self::MAX_PAGE_BYTES);

            $imageUrl = $this->findImageUrl($html, $page->getInfo('url'));
            if (!$imageUrl) {
                return null;
            }

            $image = $this->httpClient->request('GET', $imageUrl, ['timeout' => 15, 'max_redirects' => 3]);
            $mime = strtolower(trim(explode(';', $image->getHeaders(false)['content-type'][0] ?? '')[0]));
            if ($image->getStatusCode() !== 200 || !isset(self::EXTENSIONS[$mime])) {
                return null;
            }
            $content = $image->getContent(false);
            if ($content === '' || strlen($content) > self::MAX_IMAGE_BYTES || @getimagesizefromstring($content) === false) {
                return null;
            }
        } catch (\Throwable $e) {
            $this->logger->info('Suggestion photo: {url} failed: {error}', ['url' => $pageUrl, 'error' => $e->getMessage()]);

            return null;
        }

        $dir = rtrim($this->publicDirectory, '/') . '/' . RaSuggestion::FOLDER_PHOTOS;
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return null;
        }
        $name = uniqid('src-') . '.' . self::EXTENSIONS[$mime];
        if (file_put_contents("$dir/$name", $content) === false) {
            return null;
        }

        return '/' . RaSuggestion::FOLDER_PHOTOS . '/' . $name;
    }

    private function findImageUrl(string $html, string $baseUrl): ?string
    {
        foreach (['og:image:secure_url', 'og:image', 'twitter:image'] as $property) {
            // <meta property|name="..." content="..."> in either attribute order
            $quoted = preg_quote($property, '#');
            if (preg_match('#<meta[^>]+(?:property|name)=["\']' . $quoted . '["\'][^>]*content=["\']([^"\']+)["\']#i', $html, $m)
                || preg_match('#<meta[^>]+content=["\']([^"\']+)["\'][^>]*(?:property|name)=["\']' . $quoted . '["\']#i', $html, $m)) {
                $url = $this->absolute(html_entity_decode($m[1]), $baseUrl);
                if ($url) {
                    return $url;
                }
            }
        }

        return null;
    }

    private function absolute(string $url, string $baseUrl): ?string
    {
        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }
        $base = parse_url($baseUrl);
        if (!isset($base['scheme'], $base['host'])) {
            return null;
        }
        $origin = $base['scheme'] . '://' . $base['host'] . (isset($base['port']) ? ':' . $base['port'] : '');
        if (str_starts_with($url, '//')) {
            return $base['scheme'] . ':' . $url;
        }
        if (str_starts_with($url, '/')) {
            return $origin . $url;
        }

        return $origin . rtrim(dirname($base['path'] ?? '/'), '/') . '/' . $url;
    }
}
