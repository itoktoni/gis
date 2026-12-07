package com.kantor.checkin

import com.google.gson.GsonBuilder
import okhttp3.OkHttpClient
import okhttp3.logging.HttpLoggingInterceptor
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory

/** Satu-satunya pembangun Retrofit. Selalu kirim Accept: application/json
 *  agar server membalas JSON (bukan redirect HTML ke /login) — mencegah
 *  crash Gson "Use JsonReader.setLenient(true)" saat token kedaluwarsa
 *  atau server error (mis. setelah upgrade database). */
object ApiClient {
    fun create(baseUrl: String, logBody: Boolean = false): ApiService {
        val log = HttpLoggingInterceptor().setLevel(
            if (logBody) HttpLoggingInterceptor.Level.BODY
            else HttpLoggingInterceptor.Level.BASIC
        )
        val client = OkHttpClient.Builder()
            .addInterceptor { chain ->
                chain.proceed(
                    chain.request().newBuilder()
                        .header("Accept", "application/json")
                        .build()
                )
            }
            .addInterceptor(log)
            .build()
        val base = if (baseUrl.endsWith("/")) baseUrl else "$baseUrl/"
        return Retrofit.Builder().baseUrl(base).client(client)
            .addConverterFactory(
                GsonConverterFactory.create(GsonBuilder().setLenient().create())
            )
            .build()
            .create(ApiService::class.java)
    }
}
