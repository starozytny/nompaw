<?php

namespace App\Service\Drive\Dav;

use App\Entity\Drive\DrFile;
use Sabre\DAV\Exception\Forbidden;
use Sabre\DAV\Exception\NotFound;
use Sabre\DAV\File;

class DavFile extends File
{
    public function __construct(private readonly DriveDav $dav, public readonly DrFile $file, private readonly string $name)
    {
    }

    public function getName()
    {
        return $this->name;
    }

    public function get()
    {
        $path = $this->dav->path($this->file);
        if (!is_file($path)) {
            throw new NotFound('Fichier introuvable.');
        }

        return fopen($path, 'rb');
    }

    public function put($data)
    {
        if (!$this->dav->access->canDelete($this->file, $this->dav->user)) {
            throw new Forbidden();
        }

        return $this->dav->store($data, $this->file->getAlbum(), $this->file->getName(), $this->file);
    }

    public function delete()
    {
        if (!$this->dav->access->canDelete($this->file, $this->dav->user)) {
            throw new Forbidden();
        }
        $this->dav->purge($this->file);
    }

    public function setName($name)
    {
        // Renommer : réservé à celui qui a déposé le fichier, comme dans l'interface web.
        if ($this->file->getOwner() !== $this->dav->user) {
            throw new Forbidden();
        }
        $this->dav->checkName($name);
        $this->dav->files->save($this->file->setName($name), true);
    }

    public function getSize()
    {
        return $this->file->getSize();
    }

    public function getETag()
    {
        return $this->dav->etag($this->file);
    }

    public function getContentType()
    {
        return $this->file->getMime();
    }

    public function getLastModified()
    {
        return @filemtime($this->dav->path($this->file)) ?: $this->file->getCreatedAt()->getTimestamp();
    }
}
