<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

trait HandlesUploads
{
    /** อัปโหลดรูปใหม่ (ถ้ามี) และลบรูปเก่า; คืน path ที่ต้องเก็บใน DB */
    protected function storeImage(Request $request, string $field, string $dir, ?string $old = null): ?string
    {
        if ($request->boolean("remove_{$field}") && $old) {
            Storage::disk('public')->delete($old);
            $old = null;
        }

        if ($request->hasFile($field)) {
            if ($old) {
                Storage::disk('public')->delete($old);
            }

            return $request->file($field)->store($dir, 'public');
        }

        return $old;
    }

    protected function deleteImages(?string ...$paths): void
    {
        foreach (array_filter($paths) as $p) {
            Storage::disk('public')->delete($p);
        }
    }

    /** ส่งออก CSV (UTF-8 BOM เพื่อให้ Excel อ่านภาษาไทยได้) */
    protected function csv(string $filename, array $headers, iterable $rows)
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($rows as $r) {
                fputcsv($out, $r);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
