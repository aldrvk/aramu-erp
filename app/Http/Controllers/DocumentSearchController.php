<?php

namespace App\Http\Controllers;

use App\Kernel\Document\Document;
use App\Kernel\Document\DocumentPage;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Pencarian cepat nomor dokumen di header. Hanya mengembalikan dokumen yang boleh dilihat user.
 */
class DocumentSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $q = trim($request->string('q')->toString());
        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $user = $request->user();
        $results = [];

        foreach (config('aramu_permissions.documents') as $type => $meta) {
            if (! $user->can("{$type}.view")) {
                continue;
            }

            $class = Relation::getMorphedModel($type);
            if (! $class || ! is_a($class, Document::class, true)) {
                continue;
            }

            $matches = $class::query()
                ->where('number', 'like', "%{$q}%")
                ->orderByDesc('id')
                ->limit(5)
                ->get();

            foreach ($matches as $doc) {
                $results[] = [
                    'no' => $doc->number,
                    'label' => $meta['label'],
                    'status' => $doc->status->label(),
                    'href' => DocumentPage::href($doc),
                ];

                if (count($results) >= 10) {
                    break 2;
                }
            }
        }

        return response()->json(['results' => $results]);
    }
}
