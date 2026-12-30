<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Services\MediaService;

final class MediaApiController extends ApiController
{
    public function index(): void
    {
        $slots = [];
        foreach (array_keys(MediaService::slots()) as $slot) {
            $slots[$slot] = MediaService::forSlot($slot);
        }
        $this->ok(['slots' => $slots, 'assets' => MediaService::assets()]);
    }

    public function activate(): void
    {
        $payload = $this->payload();
        $slot = (string) ($payload['slot'] ?? '');
        $assetId = (int) ($payload['asset_id'] ?? 0);
        if (!MediaService::activateSlot($slot, $assetId)) {
            $this->fail('Choose a valid slot and active media asset.', [], 422);
        }
        $this->ok(MediaService::forSlot($slot), 'Background slot updated.');
    }
}
