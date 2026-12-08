<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class JabatanPolicy extends BasePolicy
{
    /** Struktur organisasi: boleh dilihat semua role yang punya modul. */
    public function chart(User $user): Response
    {
        return $this->accessProtected($user, __FUNCTION__) ? Response::deny() : Response::allow();
    }
}
