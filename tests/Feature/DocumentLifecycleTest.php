<?php

use App\Kernel\Document\Document;
use App\Kernel\Document\DocumentLifecycle;
use App\Kernel\Document\InvalidDocumentAction;
use App\Kernel\Enums\DocStatus;
use App\Kernel\NamingSeries;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TestDocument extends Document
{
    protected $table = 'test_documents';

    protected $guarded = [];

    public function numberPrefix(): string
    {
        return 'TST';
    }
}

beforeEach(function () {
    // Satu CREATE TEMPORARY tanpa ALTER: MySQL tidak melakukan implicit commit, jadi transaksi RefreshDatabase tetap utuh.
    DB::statement('CREATE TEMPORARY TABLE test_documents (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        number VARCHAR(40) NOT NULL UNIQUE,
        status VARCHAR(20) NOT NULL,
        amended_from_id BIGINT UNSIGNED NULL,
        created_by BIGINT UNSIGNED NOT NULL,
        submitted_at TIMESTAMP NULL,
        submitted_by BIGINT UNSIGNED NULL,
        cancelled_at TIMESTAMP NULL,
        cancelled_by BIGINT UNSIGNED NULL,
        note VARCHAR(255) NULL,
        created_at TIMESTAMP NULL,
        updated_at TIMESTAMP NULL
    )');

    $this->user = User::factory()->create();
    $this->lifecycle = new DocumentLifecycle;
    $this->draft = fn () => TestDocument::create(['created_by' => $this->user->id, 'note' => 'contoh']);
});

it('memberi nomor berurutan tanpa ganda per prefix dan tahun', function () {
    Carbon::setTestNow('2026-12-09');

    $numbers = collect(range(1, 3))->map(fn () => ($this->draft)()->number);

    expect($numbers->all())->toBe(['TST-2026-00001', 'TST-2026-00002', 'TST-2026-00003'])
        ->and(NamingSeries::next('SO'))->toBe('SO-2026-00001')
        ->and(NamingSeries::next('TST', Carbon::parse('2027-01-02')))->toBe('TST-2027-00001');
});

it('membuat dokumen baru sebagai draf', function () {
    expect(($this->draft)()->status)->toBe(DocStatus::Draft);
});

it('memfinalkan draf dan mencatat pengguna serta waktunya', function () {
    $doc = $this->lifecycle->submit(($this->draft)(), $this->user);

    expect($doc->status)->toBe(DocStatus::Submitted)
        ->and($doc->submitted_by)->toBe($this->user->id)
        ->and($doc->submitted_at)->not->toBeNull();
});

it('menolak transisi status yang tidak sah', function (Closure $act) {
    $act($this->lifecycle, ($this->draft)(), $this->user);
})->throws(InvalidDocumentAction::class)->with([
    'finalkan dua kali' => function ($lc, $doc, $user) {
        $lc->submit($doc, $user);
        $lc->submit($doc, $user);
    },
    'batalkan draf' => fn ($lc, $doc, $user) => $lc->cancel($doc, $user),
    'amend dokumen final' => fn ($lc, $doc, $user) => $lc->amend($lc->submit($doc, $user), $user),
    'batalkan dua kali' => function ($lc, $doc, $user) {
        $lc->cancel($lc->submit($doc, $user), $user);
        $lc->cancel($doc, $user);
    },
]);

it('membatalkan perubahan status kalau posting gagal', function () {
    $doc = ($this->draft)();

    expect(fn () => $this->lifecycle->submit($doc, $this->user, fn () => throw new RuntimeException('ledger gagal')))
        ->toThrow(RuntimeException::class);

    expect($doc->fresh()->status)->toBe(DocStatus::Draft);
});

it('membuat draf bernomor -1 lalu -2 saat amend berulang', function () {
    $original = ($this->draft)();
    $cancelled = $this->lifecycle->cancel($this->lifecycle->submit($original, $this->user), $this->user);

    $first = $this->lifecycle->amend($cancelled, $this->user);
    $second = $this->lifecycle->amend(
        $this->lifecycle->cancel($this->lifecycle->submit($first, $this->user), $this->user),
        $this->user,
    );

    expect($first->number)->toBe($original->number.'-1')
        ->and($first->status)->toBe(DocStatus::Draft)
        ->and($first->amended_from_id)->toBe($original->id)
        ->and($first->note)->toBe('contoh')
        ->and($first->submitted_at)->toBeNull()
        ->and($second->number)->toBe($original->number.'-2');
});

it('menolak amend kedua dari dokumen yang sama', function () {
    $cancelled = $this->lifecycle->cancel($this->lifecycle->submit(($this->draft)(), $this->user), $this->user);

    $this->lifecycle->amend($cancelled, $this->user);
    $this->lifecycle->amend($cancelled, $this->user);
})->throws(InvalidDocumentAction::class, 'sudah pernah di-amend');
