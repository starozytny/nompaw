<?php

namespace App\Service\Drive\Dav;

use App\Entity\Drive\DrAlbum;
use Sabre\DAV\Collection;
use Sabre\DAV\Exception\Forbidden;
use Sabre\DAV\Exception\NotFound;
use Sabre\DAV\INode;
use Sabre\DAV\IMoveTarget;
use Sabre\DAV\IQuota;

/** Un dossier du Drive ; $album = null pour la racine (« Mon Drive » + dossiers partagés avec soi). */
class DavAlbum extends Collection implements IMoveTarget, IQuota
{
    public function __construct(private readonly DriveDav $dav, public readonly ?DrAlbum $album = null, private readonly string $name = '')
    {
    }

    public function getName()
    {
        return $this->name;
    }

    public function getChildren()
    {
        $user = $this->dav->user;
        $items = []; // [id, nom, entité]
        if ($this->album) {
            $albums = $this->dav->albums->findBy(['parent' => $this->album], ['name' => 'ASC']);
            $files = $this->dav->files->findBy(['album' => $this->album], ['name' => 'ASC']);
        } else {
            $albums = [];
            foreach ($this->dav->access->accessibleAlbums($user) as $row) {
                if ($row['sharedRoot'] || ($row['album']->getOwner() === $user && !$row['album']->getParent())) {
                    $albums[] = $row['album'];
                }
            }
            $files = $this->dav->files->findBy(['owner' => $user, 'album' => null], ['name' => 'ASC']);
        }

        // WebDAV exige des noms uniques dans un dossier, pas le Drive : un doublon reçoit « (id) » avant l'extension.
        $children = [];
        foreach ([...$albums, ...$files] as $entity) {
            $name = $entity->getName();
            if (isset($children[$name])) {
                $p = pathinfo($name);
                $name = $p['filename'] . ' (' . $entity->getId() . ')' . (isset($p['extension']) ? '.' . $p['extension'] : '');
            }
            $children[$name] = $entity instanceof DrAlbum ? new self($this->dav, $entity, $name) : new DavFile($this->dav, $entity, $name);
        }

        return array_values($children);
    }

    public function getChild($name)
    {
        foreach ($this->getChildren() as $child) {
            if ($child->getName() === $name) {
                return $child;
            }
        }
        throw new NotFound($name);
    }

    public function createFile($name, $data = null)
    {
        $this->assertCanWrite();
        $this->dav->checkName($name);

        return $this->dav->store($data, $this->album, $name);
    }

    public function createDirectory($name)
    {
        // Comme l'interface web : on ne crée un dossier que dans l'un des siens.
        if ($this->album && $this->album->getOwner() !== $this->dav->user) {
            throw new Forbidden();
        }
        $this->dav->checkName($name);
        $this->dav->albums->save((new DrAlbum())->setOwner($this->dav->user)->setName($name)->setParent($this->album), true);
    }

    public function delete()
    {
        $this->assertOwner();
        // Contrairement à l'interface web (le contenu remonte), on refuse un dossier non vide : le client doit vider d'abord.
        if ($this->getChildren()) {
            throw new Forbidden('Dossier non vide.');
        }
        $this->dav->albums->remove($this->album, true);
    }

    public function setName($name)
    {
        $this->assertOwner();
        $this->dav->checkName($name);
        $this->dav->albums->save($this->album->setName($name), true);
    }

    public function moveInto($targetName, $sourcePath, INode $sourceNode)
    {
        $user = $this->dav->user;
        if ($sourceNode instanceof DavFile) {
            $file = $sourceNode->file;
            if ($file->getOwner() !== $user || !$this->dav->access->canWriteInto($this->album, $user)) {
                throw new Forbidden();
            }
            $this->dav->checkName($targetName);
            $this->dav->files->save($file->setAlbum($this->album)->setName($targetName), true);

            return true;
        }
        if ($sourceNode instanceof self && $sourceNode->album) {
            $moved = $sourceNode->album;
            if ($moved->getOwner() !== $user || ($this->album && $this->album->getOwner() !== $user)) {
                throw new Forbidden();
            }
            // Ni dans lui-même ni dans un de ses descendants.
            for ($a = $this->album; $a !== null; $a = $a->getParent()) {
                if ($a === $moved) {
                    throw new Forbidden();
                }
            }
            $this->dav->checkName($targetName);
            $this->dav->albums->save($moved->setParent($this->album)->setName($targetName), true);

            return true;
        }

        return false;
    }

    public function getQuotaInfo()
    {
        $used = $this->dav->files->getUsedSize($this->dav->user);

        return [$used, max(0, $this->dav->user->getDriveQuota() - $used)];
    }

    private function assertCanWrite(): void
    {
        if (!$this->dav->access->canWriteInto($this->album, $this->dav->user)) {
            throw new Forbidden();
        }
    }

    private function assertOwner(): void
    {
        if (!$this->album || $this->album->getOwner() !== $this->dav->user) {
            throw new Forbidden();
        }
    }
}
