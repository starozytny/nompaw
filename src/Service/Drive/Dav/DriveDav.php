<?php

namespace App\Service\Drive\Dav;

use App\Entity\Drive\DrAlbum;
use App\Entity\Drive\DrFile;
use App\Entity\Main\User;
use App\Repository\Drive\DrAlbumRepository;
use App\Repository\Drive\DrFileRepository;
use App\Repository\Main\UserRepository;
use App\Service\Drive\DriveAccess;
use Sabre\DAV\Auth\Backend\AbstractBasic;
use Sabre\DAV\Auth\Plugin as AuthPlugin;
use Sabre\DAV\Exception\Forbidden;
use Sabre\DAV\Exception\InsufficientStorage;
use Sabre\DAV\Locks\Backend\File as LockFile;
use Sabre\DAV\Locks\Plugin as LockPlugin;
use Sabre\DAV\Server;
use Sabre\HTTP\Request as DavRequest;
use Sabre\HTTP\Sapi;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Expose le Drive en WebDAV (/dav) : « Connecter un lecteur réseau » sous Windows, « Se connecter au serveur » sous macOS.
 * Authentification Basic avec un mot de passe d'application (User::davPassword), jamais le vrai mot de passe.
 * Mêmes droits que l'interface web (DriveAccess), même quota, mêmes fichiers sur disque.
 */
class DriveDav
{
    public User $user;

    public function __construct(
        public readonly DrFileRepository $files,
        public readonly DrAlbumRepository $albums,
        public readonly DriveAccess $access,
        private readonly UserRepository $users,
        private readonly string $privateDirectory,
        #[Autowire('%kernel.project_dir%')] private readonly string $projectDir,
    ) {
    }

    public function handle(Request $request): Response
    {
        $backend = new class($this->users, fn (User $u) => $this->user = $u) extends AbstractBasic {
            public function __construct(private readonly UserRepository $users, private readonly \Closure $onUser)
            {
                $this->setRealm('Nompaw Drive');
            }

            protected function validateUserPass($username, $password)
            {
                $user = $this->users->findOneBy(['username' => $username]);
                // Compte sans mot de passe d'application = pas d'accès WebDAV.
                if (!$user || !$user->getDavPassword() || !password_verify($password, $user->getDavPassword())) {
                    return false;
                }
                ($this->onUser)($user);

                return true;
            }
        };

        Server::$exposeVersion = false;
        $server = new Server(new DavAlbum($this));
        $server->sapi = new class extends Sapi {
            public static function sendResponse(\Sabre\HTTP\ResponseInterface $response): void
            {
            }
        };
        $server->httpRequest = new DavRequest($request->getMethod(), $request->getRequestUri(), $request->headers->all(), $request->getContent(true));
        $server->setBaseUri('/dav/');
        $server->addPlugin(new AuthPlugin($backend));
        $locks = $this->projectDir . '/var/dav-locks';
        $server->addPlugin(new LockPlugin(new LockFile($locks)));
        $server->start();

        $res = $server->httpResponse;
        $body = $res->getBody();
        $headers = array_map(fn ($v) => implode(', ', (array) $v), $res->getHeaders());

        return is_resource($body)
            ? new StreamedResponse(function () use ($body) { fpassthru($body); fclose($body); }, $res->getStatus(), $headers)
            : new Response((string) $body, $res->getStatus(), $headers);
    }

    /** Enregistre le contenu reçu : nouveau fichier, ou remplacement de $replace. Le quota est vérifié pendant l'écriture. */
    public function store($data, ?DrAlbum $album, string $name, ?DrFile $replace = null): string
    {
        $dir = $this->privateDirectory . DrFile::FOLDER . '/' . $this->user->getId();
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $ext = strtolower(preg_replace('/[^A-Za-z0-9]/', '', pathinfo($name, PATHINFO_EXTENSION)));
        $fileName = uniqid('', true) . ($ext ? '.' . substr($ext, 0, 10) : '');
        $path = $dir . '/' . $fileName;

        $left = $this->user->getDriveQuota() - $this->files->getUsedSize($this->user) + ($replace?->getSize() ?? 0);
        $out = fopen($path, 'wb');
        // +1 octet lu au-delà du reste : suffit à détecter le dépassement sans remplir le disque.
        $written = is_resource($data) ? stream_copy_to_stream($data, $out, max(0, $left) + 1) : fwrite($out, (string) $data);
        fclose($out);
        if ($written > $left) {
            unlink($path);
            throw new InsufficientStorage('Espace insuffisant.');
        }

        $file = $replace ?? (new DrFile())->setOwner($this->user)->setAlbum($album)->setName($name);
        if ($replace) {
            $this->purge($replace, false);
        }
        $this->files->save($file->setFile($fileName)->setSize($written)->setMime(mime_content_type($path) ?: null), true);

        return $this->etag($file);
    }

    /** Supprime le fichier du disque et ses dérivés (miniatures, pages de PDF) ; avec $remove, la ligne en base aussi. */
    public function purge(DrFile $file, bool $remove = true): void
    {
        $base = $this->privateDirectory . $file->getFolder();
        @unlink($base . '/' . $file->getFile());
        foreach (glob($base . '/thumbs/' . pathinfo($file->getFile(), PATHINFO_FILENAME) . '*') ?: [] as $derived) {
            unlink($derived);
        }
        if ($remove) {
            $this->files->remove($file, true);
        }
    }

    public function path(DrFile $file): string
    {
        return $this->privateDirectory . $file->getFolder() . '/' . $file->getFile();
    }

    public function etag(DrFile $file): string
    {
        return '"' . md5($file->getId() . $file->getFile() . $file->getSize()) . '"';
    }

    /** Même règle que l'interface web : pas de « / », « \ » ni caractère de contrôle, 255 caractères au plus. */
    public function checkName(string $name): void
    {
        if ($name === '' || mb_strlen($name) > 255 || preg_match('#[/\\\\\x00-\x1F\x7F]#', $name)) {
            throw new Forbidden('Nom invalide.');
        }
    }
}
