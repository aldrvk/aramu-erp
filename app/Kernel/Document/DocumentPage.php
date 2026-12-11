<?php

namespace App\Kernel\Document;

use App\Kernel\Enums\DocStatus;
use App\Kernel\GeneralLedger\GlEntry;
use App\Kernel\PermissionMatrix;
use App\Kernel\StockLedger\StockLedgerEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Bagian halaman dokumen yang sama untuk semua jenis: info jenis, alur dokumen, dampak ledger, dan jejak audit.
 * Route modul diberi nama sesuai jenis dokumen, misalnya sales_order.index dan sales_order.show.
 */
final class DocumentPage
{
    /** @return array<string, mixed> */
    public static function meta(string $type): array
    {
        $def = config("aramu_permissions.documents.{$type}");

        return [
            'key' => $type,
            'label' => $def['label'],
            'indexUrl' => route("{$type}.index", [], false),
            'description' => $def['description'],
            'partyLabel' => $def['party'],
            'fromSource' => $def['source'] !== null,
            'createdBy' => PermissionMatrix::roleNames("{$type}.create"),
            'submittedBy' => PermissionMatrix::roleNames("{$type}.submit"),
            'cancelledBy' => PermissionMatrix::roleNames("{$type}.cancel"),
        ];
    }

    public static function href(Document $document): string
    {
        return route("{$document->documentType()}.show", $document, false);
    }

    /**
     * Rantai dari dokumen akar sampai semua turunannya. Jenis yang tidak boleh dilihat user tampil terkunci.
     *
     * @return list<array<string, mixed>>
     */
    public static function flow(User $user, Document $document): array
    {
        $root = $document;
        while ($root->source_type && Relation::getMorphedModel($root->source_type) && $root->source instanceof Document) {
            $root = $root->source;
        }

        $steps = [];
        $walk = function (Document $doc, int $depth) use (&$walk, &$steps, $user, $document) {
            $visible = $user->can("{$doc->documentType()}.view");
            $current = $doc->is($document);
            $label = fn (string $type) => config("aramu_permissions.documents.{$type}.label");

            $steps[] = [
                'kind' => $visible ? 'doc' : 'locked',
                'typeLabel' => $label($doc->documentType()),
                'no' => $visible ? $doc->number : null,
                'status' => $visible ? $doc->status->value : null,
                'href' => $visible && ! $current ? self::href($doc) : null,
                'depth' => min($depth, 5),
                'current' => $current,
            ];

            $children = $doc->children()?->orderBy('id')->get() ?? collect();
            $next = config("aramu_permissions.documents.{$doc->documentType()}.next");
            $hasActiveChild = $children->contains(fn (Document $child) => $child->status !== DocStatus::Cancelled);

            if ($current && $doc->status === DocStatus::Submitted && $next && ! $hasActiveChild) {
                $steps[] = ['kind' => 'next', 'typeLabel' => $label($next), 'no' => null, 'status' => null, 'href' => null, 'depth' => min($depth + 1, 5), 'current' => false];
            }

            foreach ($children as $child) {
                $walk($child, $depth + 1);
            }
        };
        $walk($root, 0);

        return $steps;
    }

    /** @return array<string, mixed> */
    public static function impact(Document $document): array
    {
        $type = $document->documentType();

        $journal = GlEntry::with('account')
            ->where('voucher_type', $type)->where('voucher_number', $document->number)
            ->orderBy('id')->get()
            ->map(fn (GlEntry $e) => [
                'account' => $e->account->code,
                'name' => $e->account->name,
                'debit' => (float) $e->debit,
                'credit' => (float) $e->credit,
                'reversal' => $e->is_reversal,
            ]);

        $stock = StockLedgerEntry::with(['item.uom', 'batch'])
            ->where('voucher_type', $type)->where('voucher_number', $document->number)
            ->orderBy('id')->get()
            ->map(fn (StockLedgerEntry $e) => [
                'item' => $e->item->name,
                'batch' => $e->batch->code,
                'qty' => (float) $e->qty,
                'unit' => $e->item->uom->code,
                'reversal' => $e->is_reversal,
            ]);

        $debit = $journal->sum('debit');
        $credit = $journal->sum('credit');

        return [
            'note' => match (true) {
                ! $document->writesLedger() => 'Dokumen ini tidak menulis ke buku besar maupun stok. Fungsinya mengunci kesepakatan dan memicu langkah berikutnya.',
                $document->status === DocStatus::Draft => 'Belum ada yang ditulis. Saat difinalkan, jurnal dan mutasi stok ditulis sekaligus dalam satu transaksi database.',
                $document->status === DocStatus::Submitted => 'Sudah ditulis. Baris ledger tidak bisa diubah atau dihapus.',
                default => 'Baris asli tetap ada. Pembatalan menambahkan baris pembalik dengan nilai berlawanan, sehingga saldonya kembali nol.',
            },
            'journal' => $journal->all(),
            'journalTotals' => ['debit' => $debit, 'credit' => $credit, 'balanced' => $debit === $credit],
            'stock' => $stock->all(),
        ];
    }

    /** @return list<array{label: string, date: string|null, user: string}> */
    public static function audit(Document $document): array
    {
        $names = User::whereIn('id', array_filter([$document->created_by, $document->submitted_by, $document->cancelled_by]))
            ->pluck('name', 'id');

        return array_values(array_filter([
            ['label' => 'Dibuat', 'date' => $document->created_at?->toDateString(), 'user' => $names[$document->created_by] ?? ''],
            $document->submitted_at ? ['label' => 'Difinalkan', 'date' => $document->submitted_at->toDateString(), 'user' => $names[$document->submitted_by] ?? ''] : null,
            $document->cancelled_at ? ['label' => 'Dibatalkan', 'date' => $document->cancelled_at->toDateString(), 'user' => $names[$document->cancelled_by] ?? ''] : null,
        ]));
    }
}
