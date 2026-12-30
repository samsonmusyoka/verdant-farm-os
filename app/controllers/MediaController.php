<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Services\MediaService;

final class MediaController extends Controller
{
    public function index(): void
    {
        $assets = MediaService::assets();
        $mappings = MediaService::mappings();
        $slots = MediaService::config()['slots'];
        $resolved = [];
        foreach (array_keys($slots) as $slot) {
            $resolved[$slot] = MediaService::forSlot($slot);
        }
        $this->view('admin/media', [
            'title' => 'Media library', 'assets' => $assets, 'mappings' => $mappings,
            'slots' => $slots, 'resolved' => $resolved, 'canManage' => Auth::can('media.manage'),
        ]);
    }

    public function activate(): void
    {
        $slot = (string) request()->post('slot', '');
        $assetId = (int) request()->post('asset_id', 0);
        try {
            if (!MediaService::activateSlot($slot, $assetId)) {
                throw new \RuntimeException('Choose a valid slot and active media asset.');
            }
            $this->flashSuccess('Background slot "' . $slot . '" now points at asset #' . $assetId . '.');
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
        }
        $this->back('/admin/media');
    }

    public function provenance(string $id = ''): void
    {
        try {
            $data = [
                'title' => trim((string) request()->post('title', '')),
                'provider' => trim((string) request()->post('provider', '')),
                'creator' => trim((string) request()->post('creator', '')),
                'source_url' => trim((string) request()->post('source_url', '')),
                'license' => trim((string) request()->post('license', '')),
                'license_url' => trim((string) request()->post('license_url', '')),
                'active' => request()->post('active'),
            ];
            if ($data['title'] === '') {
                throw new \RuntimeException('Title is required.');
            }
            foreach (['source_url', 'license_url'] as $urlField) {
                if ($data[$urlField] !== '' && !filter_var($data[$urlField], FILTER_VALIDATE_URL)) {
                    throw new \RuntimeException('Enter a valid URL for ' . pretty_label($urlField) . '.');
                }
            }
            MediaService::updateProvenance((int) $id, $data);
            $this->flashSuccess('Provenance updated.');
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
        }
        $this->back('/admin/media');
    }

    public function replace(string $id = ''): void
    {
        try {
            $kind = (string) request()->post('kind', 'video') === 'poster' ? 'poster' : 'video';
            $file = request()->file('file');
            if (!$file) {
                throw new \RuntimeException('Choose a file to upload.');
            }
            $result = MediaService::replaceMedia((int) $id, $file, $kind);
            $this->flashSuccess(ucfirst($kind) . ' replaced with ' . $result['filename'] . '.');
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
        }
        $this->back('/admin/media');
    }
}
