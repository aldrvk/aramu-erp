<?php

namespace App\Kernel\Document;

use App\Kernel\PermissionMatrix;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Berlaku untuk semua subclass Document. Izin dari config/aramu_permissions.php, lalu status dokumen.
 * Tanpa izin ditolak 403, aksi yang tidak sesuai status atau aturan dokumen ditolak 409.
 */
class DocumentPolicy
{
    public function view(User $user, Document $document): Response
    {
        return $this->permitted($user, "{$document->documentType()}.view");
    }

    public function update(User $user, Document $document): Response
    {
        return $this->decide($user, $document, 'create', 'create');
    }

    public function submit(User $user, Document $document): Response
    {
        $response = $this->decide($user, $document, 'submit', 'submit');

        if ($response->allowed() && ($reason = $document->submitBlockedReason())) {
            return Response::denyWithStatus(409, $reason);
        }

        return $response;
    }

    public function cancel(User $user, Document $document): Response
    {
        $response = $this->decide($user, $document, 'cancel', 'cancel');

        if ($response->allowed() && $document->hasSubmittedChildren()) {
            return Response::denyWithStatus(409, DocumentLifecycle::childBlocksCancel($document));
        }

        return $response;
    }

    public function amend(User $user, Document $document): Response
    {
        return $this->decide($user, $document, 'amend', 'create');
    }

    private function decide(User $user, Document $document, string $action, string $verb): Response
    {
        $permitted = $this->permitted($user, "{$document->documentType()}.{$verb}");

        if ($permitted->denied()) {
            return $permitted;
        }

        if (! in_array($action, $document->status->allowedActions(), true)) {
            return Response::denyWithStatus(409, "{$document->number} berstatus {$document->status->label()}, aksi ini tidak berlaku.");
        }

        return Response::allow();
    }

    private function permitted(User $user, string $permission): Response
    {
        return PermissionMatrix::inspect($user, $permission);
    }
}
