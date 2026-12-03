package com.kantor.checkin

import java.text.SimpleDateFormat
import java.time.LocalDateTime
import java.time.OffsetDateTime
import java.time.ZoneId
import java.time.format.DateTimeFormatter
import java.util.Locale
import java.util.TimeZone

/**
 * Format waktu laporan dalam WIB (Asia/Jakarta).
 *
 * Server (Laravel) mem-serialize timestamp ISO-8601 dalam UTC — mis.
 * "2026-12-03T02:15:30.000000Z". Parser lama memotong 19 karakter pertama lalu
 * memakai zona HP, sehingga jam meleset 7 jam dan tanggal ikut salah dekat
 * tengah malam. Di sini offset/Z dibaca apa adanya lalu dikonversi ke WIB,
 * supaya cocok dengan banner foto & laporan web (Asia/Jakarta).
 */
object TimeFmt {

    private val wib: ZoneId = ZoneId.of("Asia/Jakarta")
    private val out: DateTimeFormatter =
        DateTimeFormatter.ofPattern("dd MMM yyyy HH:mm", Locale("in", "ID")).withZone(wib)

    /** "2026-12-03T02:15:30.000000Z" -> "03 Des 2026 09:15" (WIB). */
    fun pretty(iso: String?): String {
        val s = iso?.trim().orEmpty()
        if (s.isEmpty()) return "-"

        // 1) ISO dengan offset / Z (normal: hasil serialize Laravel).
        try {
            return out.format(OffsetDateTime.parse(s).toInstant())
        } catch (_: Exception) { }

        // 2) ISO tanpa offset — anggap sudah waktu WIB.
        try {
            return out.format(LocalDateTime.parse(s).atZone(wib).toInstant())
        } catch (_: Exception) { }

        // 3) Format lain ("2026-12-03 09:15:30") — baca sebagai WIB.
        for (pat in listOf("yyyy-MM-dd HH:mm:ss", "yyyy-MM-dd HH:mm", "yyyy-MM-dd")) {
            try {
                val d = SimpleDateFormat(pat, Locale.US)
                    .apply { timeZone = TimeZone.getTimeZone("Asia/Jakarta") }
                    .parse(s) ?: continue
                return out.format(d.toInstant())
            } catch (_: Exception) { }
        }

        return s
    }
}
