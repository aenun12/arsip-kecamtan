<?php
// classes/class.DriveFileManager.php
declare(strict_types=1);

require_once __DIR__ . '/class.DriveAuth.php';

use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use GuzzleHttp\Client as GuzzleClient;

class DriveFileManager
{
    private Drive $drive;

    public function __construct()
    {
        try {
            $auth        = new DriveAuth();
            $this->drive = $auth->getServiceDrive();

            // BATASI WAKTU HTTP KE GOOGLE DRIVE
            if (method_exists($this->drive, 'getClient')) {
                $client = $this->drive->getClient();
                if ($client instanceof \Google\Client) {
                    $client->setHttpClient(new GuzzleClient([
                        'timeout'         => 30,
                        'connect_timeout' => 5,
                    ]));
                }
            }
        } catch (\Exception $e) {
            if ($e->getMessage() === 'NO_TOKEN' || $e->getMessage() === 'NO_VALID_TOKEN') {
                throw new \Exception('NO_TOKEN');
            }
            throw $e;
        }
    }

    private function esc(string $s): string
    {
        return str_replace(["\\", "'"], ["\\\\", "\\'"], $s);
    }

    private function assertWritableParent(string $folderId): void
    {
        try {
            $meta = $this->drive->files->get($folderId, [
                'fields'            => 'id,mimeType,capabilities',
                'supportsAllDrives' => true,
            ]);

            if ($meta->getMimeType() !== 'application/vnd.google-apps.folder') {
                throw new \Exception('PARENT_NOT_FOLDER');
            }

            $cap = $meta->getCapabilities();
            if (is_object($cap) && method_exists($cap, 'getCanAddChildren')) {
                if ($cap->getCanAddChildren() === false) {
                    throw new \Exception('PARENT_NOT_WRITABLE');
                }
            }
        } catch (\Google\Service\Exception $e) {
            throw new \Exception("PARENT_ACCESS_ERROR:{$e->getCode()}:".$e->getMessage());
        }
    }

    public function getOrCreateFolder(string $name, string $parentId): string
    {
        $this->assertWritableParent($parentId);

        $q = sprintf(
            "mimeType='application/vnd.google-apps.folder' and name='%s' and '%s' in parents and trashed=false",
            $this->esc($name),
            $this->esc($parentId)
        );

        try {
            $res = $this->drive->files->listFiles([
                'q'                         => $q,
                'fields'                    => 'files(id,name)',
                'spaces'                    => 'drive',
                'pageSize'                  => 1,
                'supportsAllDrives'         => true,
                'includeItemsFromAllDrives' => true,
                'corpora'                   => 'allDrives',
            ]);

            $files = $res->getFiles();
            if (!empty($files)) {
                return $files[0]->getId();
            }

            $file = new DriveFile([
                'name'     => $name,
                'mimeType' => 'application/vnd.google-apps.folder',
                'parents'  => [$parentId],
            ]);

            $created = $this->drive->files->create($file, [
                'fields'            => 'id',
                'supportsAllDrives' => true,
            ]);

            return $created->getId();
        } catch (\Google\Service\Exception $e) {
            throw new \Exception("FOLDER_CREATE_FAILED:{$e->getCode()}:".$e->getMessage());
        }
    }

    /**
     * Struktur seksi: hanya 2 folder (Surat Masuk & Surat Keluar).
     * Tidak lagi membuat folder "Laporan".
     */
    public function ensureSeksiScaffold(string $rootId, string $seksiName): array
    {
        $seksi  = $this->getOrCreateFolder($seksiName, $rootId);
        $masuk  = $this->getOrCreateFolder('Surat Masuk',  $seksi);
        $keluar = $this->getOrCreateFolder('Surat Keluar', $seksi);

        return [
            'seksi'  => $seksi,
            'masuk'  => $masuk,
            'keluar' => $keluar,
            // Kalau butuh kompatibilitas dengan kode lama:
            // 'lap' => null,
        ];
    }

    public function createDateTree(string $parent, string $tanggal): string
    {
        $ts      = strtotime($tanggal) ?: time();
        $tahun   = date('Y', $ts);
        $bulanEn = date('F', $ts);

        $map = [
            'January'   => 'Januari',
            'February'  => 'Februari',
            'March'     => 'Maret',
            'April'     => 'April',
            'May'       => 'Mei',
            'June'      => 'Juni',
            'July'      => 'Juli',
            'August'    => 'Agustus',
            'September' => 'September',
            'October'   => 'Oktober',
            'November'  => 'November',
            'December'  => 'Desember',
        ];

        $bulan = $map[$bulanEn] ?? $bulanEn;
        $hari  = date('d', $ts);
        $leaf  = "{$hari} {$bulan} {$tahun}";

        $y = $this->getOrCreateFolder($tahun, $parent);
        $b = $this->getOrCreateFolder($bulan, $y);
        $d = $this->getOrCreateFolder($leaf,  $b);

        return $d;
    }

    public function uploadFile(string $tmpPath, string $displayName, string $mime, string $parentFolderId): string
    {
        if (!is_readable($tmpPath)) {
            throw new \Exception('TEMP_FILE_NOT_READABLE');
        }

        $driveFile = new DriveFile([
            'name'    => $displayName,
            'parents' => [$parentFolderId],
        ]);

        $created = $this->drive->files->create($driveFile, [
            'data'              => file_get_contents($tmpPath),
            'mimeType'          => $mime,
            'uploadType'        => 'multipart',
            'fields'            => 'id, webViewLink, webContentLink',
            'supportsAllDrives' => true,
        ]);

        $fileId = $created->getId();

        return $created->getWebViewLink()
            ?: $created->getWebContentLink()
            ?: ('https://drive.google.com/file/d/'.$fileId.'/view');
    }
}
