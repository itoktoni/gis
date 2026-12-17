package com.kantor.checkin

/**
 * Menentukan distrik default dropdown untuk akun yang sedang login.
 *
 * Server sudah membatasi /api/distrik-options dan /api/masalah/kebun-options
 * ke kebun yang boleh diakses user (tabel kebun_user). Jadi bila seluruh kebun
 * yang dikembalikan server berada di satu distrik, distrik itu pasti milik user
 * yang login — misalnya staf yang ditugaskan ke Distrik 1.
 *
 * Bila kosong atau lebih dari satu distrik, jangan menebak: admin/RO melihat
 * semua kebun, dan sebagian user memang punya kebun di beberapa distrik.
 */
object AreaPreselect {
    fun singleDistrik(distriks: List<DistrikOpt>, kebuns: List<KebunOpt>): DistrikOpt? {
        val ids = kebuns.mapNotNull { it.distrik_id }.distinct()
        if (ids.size != 1) return null

        return distriks.firstOrNull { it.id == ids.first() }
    }
}
