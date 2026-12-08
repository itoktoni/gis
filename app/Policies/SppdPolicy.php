<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class SppdPolicy extends BasePolicy
{
    /** LPJ: pemilik peserta, admin, developer, sekretaris. */
    public function lpj(User $user): Response
    {
        return $this->accessProtected($user, __FUNCTION__) ? Response::deny() : Response::allow();
    }

    /** Upload gambar dari editor WYSIWYG: sama haknya seperti isi LPJ. */
    public function editorUpload(User $user): Response
    {
        return $this->accessProtected($user, __FUNCTION__) ? Response::deny() : Response::allow();
    }

    /** Verifikasi + bayar: hanya finance, admin, developer. */
    public function verify(User $user): Response
    {
        if (! in_array($user->role ?? '', ['admin', 'developer', 'finance'])) {
            return Response::deny('Hanya finance yang dapat memverifikasi.');
        }

        return $this->accessProtected($user, __FUNCTION__) ? Response::deny() : Response::allow();
    }

    public function pay(User $user): Response
    {
        if (! in_array($user->role ?? '', ['admin', 'developer', 'finance'])) {
            return Response::deny('Hanya finance yang dapat membayar.');
        }

        return $this->accessProtected($user, __FUNCTION__) ? Response::deny() : Response::allow();
    }

    public function print(User $user): Response
    {
        return $this->accessProtected($user, __FUNCTION__) ? Response::deny() : Response::allow();
    }

    public function penyelesaian(User $user): Response
    {
        return $this->accessProtected($user, __FUNCTION__) ? Response::deny() : Response::allow();
    }

    public function exportpdf(User $user): Response
    {
        return $this->accessProtected($user, __FUNCTION__) ? Response::deny() : Response::allow();
    }

    public function exportdocx(User $user): Response
    {
        return $this->accessProtected($user, __FUNCTION__) ? Response::deny() : Response::allow();
    }
}
