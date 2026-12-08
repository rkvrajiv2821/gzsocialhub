<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Brand;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BrandService
{
    public function save(Brand $brand, array $data, ?UploadedFile $logo = null): Brand
    {
        $oldLogo = $brand->logo_path;
        $newLogo = $logo?->store('logos', 'local');

        DB::transaction(function () use ($brand, $data, $newLogo) {
            $creating = ! $brand->exists;
            $brand->fill(collect($data)->only([
                'name', 'primary_color', 'secondary_color', 'description', 'default_hashtags', 'is_active',
            ])->all());

            if ($creating) {
                $brand->slug = $this->uniqueSlug($data['name']);
            }
            if ($newLogo) {
                $brand->logo_path = $newLogo;
            }
            $brand->save();

            $brand->guideline()->updateOrCreate([], [
                'typography' => $data['typography'] ?? null,
                'guidelines' => $data['guidelines'] ?? null,
            ]);

            AuditLog::record($creating ? 'brand.created' : 'brand.updated', $brand);
        });

        if ($newLogo && $oldLogo) {
            Storage::disk('local')->delete($oldLogo);
        }

        return $brand;
    }

    public function delete(Brand $brand): void
    {
        if ($brand->posts()->exists() || $brand->socialAccounts()->exists()) {
            throw new DomainException('This brand has posts or social accounts. Deactivate it instead.');
        }

        $logo = $brand->logo_path;
        DB::transaction(function () use ($brand) {
            AuditLog::record('brand.deleted', $brand, ['name' => $brand->name]);
            $brand->delete();
        });

        if ($logo) {
            Storage::disk('local')->delete($logo);
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'brand';
        $slug = $base;
        for ($i = 2; Brand::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
