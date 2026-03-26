<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OrganizationController extends Controller
{
    private function logoDisk(): string
    {
        return env('ORG_LOGO_DISK', 'public');
    }

    private function logoUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $request = request();
        if ($request) {
            return rtrim($request->getSchemeAndHttpHost(), '/') . '/storage/' . ltrim($path, '/');
        }

        return Storage::disk($this->logoDisk())->url($path);
    }

    /** Public – no auth required. Returns just branding fields. */
    public function branding(): JsonResponse
    {
        $org = Organization::firstOrCreate(['id' => 1], ['name' => 'AssessHub']);

        return response()->json([
            'name'     => $org->name,
            'logo_url' => $this->logoUrl($org->logo_path),
        ]);
    }

    public function show(): JsonResponse
    {
        $org = Organization::firstOrCreate(['id' => 1], ['name' => 'My Organization']);

        return response()->json([
            'name' => $org->name,
            'logo_url' => $this->logoUrl($org->logo_path),
            'notify_on_completion' => $org->notify_on_completion,
            'notify_on_start' => $org->notify_on_start,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'notify_on_completion' => ['required', 'boolean'],
            'notify_on_start' => ['required', 'boolean'],
        ]);

        $org = Organization::firstOrCreate(['id' => 1], ['name' => 'My Organization']);
        $org->update($data);

        return response()->json(['message' => 'Organization updated.']);
    }

    public function uploadLogo(Request $request): JsonResponse
    {
        $request->validate([
            'logo' => ['required', 'image', 'max:2048'],
        ]);

        $org = Organization::firstOrCreate(['id' => 1], ['name' => 'My Organization']);

        $disk = $this->logoDisk();
        if ($org->logo_path && Storage::disk($disk)->exists($org->logo_path)) {
            Storage::disk($disk)->delete($org->logo_path);
        }

        $path = $request->file('logo')->store('logos', $disk);
        $org->update(['logo_path' => $path]);

        return response()->json([
            'url' => Storage::disk($disk)->url($path),
        ]);
    }
}
