<?php

use App\Kernel\Document\DocumentActions;
use App\Kernel\Document\DocumentLifecycle;
use App\Kernel\Document\InvalidDocumentAction;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Tests\Support\TestDocument;

beforeEach(function () {
    TestDocument::install();

    $this->creator = User::factory()->create()->givePermissionTo(['test_document.view', 'test_document.create']);
    $this->manager = User::factory()->create()->givePermissionTo(['test_document.view', 'test_document.submit', 'test_document.cancel']);
    $this->lifecycle = new DocumentLifecycle;

    $this->draft = fn (array $attributes = []) => TestDocument::create($attributes + ['created_by' => $this->creator->id]);
    $this->submitted = fn (array $attributes = []) => $this->lifecycle->submit(($this->draft)($attributes), $this->manager);
    $this->child = fn (TestDocument $parent) => ($this->submitted)(['source_type' => 'test_document', 'source_id' => $parent->id]);
});

it('menolak pembuat memfinalkan dokumennya sendiri dengan menyebut peran yang berwenang', function () {
    $response = Gate::forUser($this->creator)->inspect('submit', ($this->draft)());

    expect($response->denied())->toBeTrue()
        ->and($response->status())->toBe(403)
        ->and($response->message())->toBe('Anda tidak memiliki akses untuk memfinalkan Dokumen Uji. Peran yang berwenang: Manajer.');
});

it('mengizinkan penyetuju memfinalkan draf tetapi menolak aksi yang tidak sesuai status', function () {
    $draft = ($this->draft)();
    $final = ($this->submitted)();

    expect(Gate::forUser($this->manager)->allows('submit', $draft))->toBeTrue()
        ->and(Gate::forUser($this->manager)->inspect('submit', $final)->status())->toBe(409)
        ->and(Gate::forUser($this->manager)->inspect('cancel', $draft)->status())->toBe(409)
        ->and(Gate::forUser($this->creator)->allows('update', $draft))->toBeTrue()
        ->and(Gate::forUser($this->creator)->inspect('update', $final)->status())->toBe(409);
});

it('menolak pembatalan selama ada turunan final', function () {
    $parent = ($this->submitted)();
    ($this->child)($parent);

    $response = Gate::forUser($this->manager)->inspect('cancel', $parent);

    expect($response->status())->toBe(409)
        ->and($response->message())->toContain('masih ada Dokumen Uji final')
        ->and(fn () => $this->lifecycle->cancel($parent, $this->manager))->toThrow(InvalidDocumentAction::class);
});

it('mengizinkan pembatalan setelah turunannya dibatalkan', function () {
    $parent = ($this->submitted)();
    $this->lifecycle->cancel(($this->child)($parent), $this->manager);
    ($this->draft)(['source_type' => 'test_document', 'source_id' => $parent->id]);

    expect(Gate::forUser($this->manager)->allows('cancel', $parent))->toBeTrue();
});

it('mengirim tombol terkunci dengan peran yang berwenang atau alasan aturan dokumen', function () {
    $url = fn (string $key) => "/test/{$key}";
    $draftActions = collect(DocumentActions::for($this->creator, ($this->draft)(), $url))->keyBy('key');

    $parent = ($this->submitted)();
    ($this->child)($parent);
    $finalActions = collect(DocumentActions::for($this->manager, $parent, $url))->keyBy('key');

    expect($draftActions->keys()->all())->toBe(['save', 'submit'])
        ->and($draftActions['submit'])->toMatchArray(['lockedHint' => 'Butuh peran Manajer', 'blockedReason' => null, 'url' => '/test/submit'])
        ->and($finalActions->keys()->all())->toBe(['cancel', 'next'])
        ->and($finalActions['cancel']['blockedReason'])->toContain('Batalkan dokumen turunannya dulu')
        ->and($finalActions['next']['label'])->toBe('Buat Dokumen Uji');
});
