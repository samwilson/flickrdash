<?php
declare(strict_types = 1);

namespace App;

use App\Controller\FlickrAuthController;
use DateTime;
use OAuth\OAuth1\Token\StdOAuth1Token;
use PHPUnit\Framework\MockObject\Generator\RuntimeException;
use Samwilson\PhpFlickr\PhotosApi;
use Samwilson\PhpFlickr\PhpFlickr;
use Symfony\Component\HttpFoundation\RequestStack;

class Flickr
{

    /** @var PhpFlickr */
    protected $flickr;

    /** @var string */
    protected $sessionKey = 'phpflickr-oauth-access-token';

    /** @var mixed[] */
    protected $info = [];

    /** @var string */
    protected $userId;

    public function __construct(RequestStack $requestStack, PhpFlickr $phpFlickr)
    {
        /** @var StdOAuth1Token $accessToken */
        $accessToken = $requestStack->getSession()->get(FlickrAuthController::SESSION_KEY);
        $this->userId = '';
        if ($accessToken) {
            $phpFlickr->getOauthTokenStorage()->storeAccessToken('Flickr', $accessToken);
            $this->userId = $accessToken->getExtraParams()['user_nsid'];
        }
        $this->flickr = $phpFlickr;
    }

    public function getFlickr(): PhpFlickr
    {
        return $this->flickr;
    }

    /**
     * @return string
     */
    public function getUserId(): string
    {
        return $this->userId;
    }

    /**
     * @param int $id
     * @param bool $extended
     * @return mixed[]
     */
    public function getInfo(int $id, ?bool $extended = false): array
    {
        if (isset($this->info[$id])) {
            return $this->info[$id];
        }
        $largestSize = $this->flickr->photos()->getLargestSize($id);
        if (!isset($largestSize['source'])) {
            throw new RuntimeException('Unable to get original URL from Flickr.');
        }
        $largestSizeUrl = $largestSize['source'];
        $photoInfo = $this->flickr->photos()->getInfo($id);
        $exif = $this->flickr->photos()->getExif($id);
        $photoInfo['camera'] = $exif['camera'] ?? false;
        $photoInfo['shorturl'] = $this->flickr->urls()->getShortUrl($id);
        $photoInfo['img_src'] = $this->flickr->urls()->getImageUrl($photoInfo, PhotosApi::SIZE_MEDIUM_800);
        $photoInfo['original_url'] = $largestSizeUrl;
        if ($extended) {
            $photoInfo['dateuploaded_formatted'] = date('Y-m-d H:i:s', (int)$photoInfo['dateuploaded']);
            $sizes = $this->flickr->photos()->getSizes($id);
            foreach ($sizes['size'] as $size) {
                $photoInfo['sizes'][$size['label']] = $size;
            }
            $photoInfo['contexts'] = $this->flickr->photos()->getAllContexts($id);
        }
        $photoInfo['commons_license_template'] = '';
        foreach (Commons::getLicenses() as $license) {
            if ((int)$license['flickr_license_id'] === (int)$photoInfo['license']) {
                $photoInfo['commons_license_template'] = $license['commons_template'];
            }
        }
        $photoInfo['perms'] = [];
        foreach (['public', 'friend', 'family'] as $audience) {
            if ($photoInfo['visibility']['is'.$audience]) {
                $photoInfo['perms'][] = $audience;
            }
        }
        $photoInfo['ismine'] = $this->userId === $photoInfo['owner']['nsid'];
        $this->info[$id] = $photoInfo;
        return $this->info[$id];
    }

    /**
     * @return mixed[]
     */
    public function getRecentUploads(): array
    {
        if (!$this->userId) {
            return [];
        }
        $photos = $this->flickr->people()->getPhotos(
            'me',
            null,
            null,
            null,
            null,
            null,
            null,
            null,
            'url_'.PhotosApi::SIZE_THUMBNAIL,
            20
        );
        return $photos['photo'];
    }

    /**
     * @param int $photoId
     * @param string[] $data
     */
    public function save(int $photoId, array $data): void
    {
        $this->flickr->photos()->setMeta($photoId, $data['title'], $data['description']);
        $this->flickr->photos()->setDates($photoId, new DateTime($data['datetaken']), $data['datetakengranularity']);
        if (!empty($data['latitude'])) {
            $this->flickr->photosGeo()->setLocation($photoId, $data['latitude'], $data['longitude'], $data['accuracy']);
        }
        if (!empty($data['tags'])) {
            $this->flickr->photos()->setTags($photoId, $data['tags']);
        }
        /*
        $this->flickr->photos_setPerms(
            $photoId,
            isset($data['perms']['public']),
            isset($data['perms']['friend']),
            isset($data['perms']['family']),
            null,
            null
        );
        */
    }

    /**
     * @param int $photoId
     * @return string|bool The file, with 'File:' prepended.
     */
    public function getCommonsTitle(int $photoId)
    {
        $info = $this->getInfo($photoId);
        preg_match('|https://commons.wikimedia.org/wiki/([^"\'<>\|]+)|m', $info['description'], $matches);
        if (isset($matches[1])) {
            return $matches[1];
        }
        return false;
    }

    /**
     * @param string $searchTerm
     * @return string[][]
     */
    public function getTags(string $searchTerm): array
    {
        $tags = $this->flickr->tags()->getRelated($searchTerm);
        $out = [];
        if (!isset($tags['tag']) || !is_array($tags['tag'])) {
            return $out;
        }
        foreach ($tags['tag'] as $tag) {
            $out[] = $tag;
        }
        return $out;
    }

    /**
     * @return int|bool
     */
    public function getNextNonGeolocated()
    {
        $page = 1;
        do {
            $res = $this->flickr->people()->getPhotos(
                'me',
                null,
                null,
                null,
                null,
                null,
                1,
                null,
                'geo',
                100,
                $page
            );
            foreach ($res['photo'] as $photo) {
                if (0 === $photo['latitude'] && 0 === $photo['longitude']) {
                    return (int)$photo['id'];
                }
            }
            $page++;
        } while ($res['page'] <= $res['total']);
        return false;
    }
}
