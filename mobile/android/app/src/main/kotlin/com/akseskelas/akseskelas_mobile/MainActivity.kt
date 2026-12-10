package com.akseskelas.akseskelas_mobile

import android.speech.tts.TextToSpeech
import android.speech.tts.UtteranceProgressListener
import android.app.Activity
import android.content.Intent
import android.net.Uri
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.embedding.android.FlutterActivity
import io.flutter.plugin.common.MethodChannel
import io.flutter.plugin.common.EventChannel
import java.util.Locale
import java.util.UUID

class MainActivity : FlutterActivity(), TextToSpeech.OnInitListener {
    private val documentChannelName = "akseskelas/document_picker"
    private var pendingDocumentResult: MethodChannel.Result? = null
    private val documentRequestCode = 7412
    private var pendingPickerMaxBytes = 10 * 1024 * 1024
    private val channelName = "akseskelas/local_speech"
    private var speech: TextToSpeech? = null
    private var speechReady = false
    private var activeText = ""
    private var currentOffset = 0
    private var rate = 1.0f
    private var utteranceId = ""
    private var channel: MethodChannel? = null
    private var speechEvents: EventChannel.EventSink? = null
    private var utteranceBaseOffset = 0

    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)
        channel = MethodChannel(flutterEngine.dartExecutor.binaryMessenger, channelName)
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, documentChannelName).setMethodCallHandler { call, result ->
            val mimeTypes = when (call.method) {
                "pickDocument" -> arrayOf("application/pdf", "application/vnd.openxmlformats-officedocument.wordprocessingml.document")
                "pickImage" -> arrayOf("image/jpeg", "image/png")
                "pickAttachment" -> when (call.argument<String>("contentType")) {
                    "pdf" -> arrayOf("application/pdf")
                    "image" -> arrayOf("image/jpeg", "image/png")
                    "video" -> arrayOf("video/mp4")
                    else -> { result.error("UNSUPPORTED_TYPE", "Jenis lampiran tidak didukung.", null); return@setMethodCallHandler }
                }
                else -> { result.notImplemented(); return@setMethodCallHandler }
            }
            if (pendingDocumentResult != null) { result.error("PICKER_BUSY", "Pemilih dokumen sedang digunakan.", null); return@setMethodCallHandler }
            pendingDocumentResult = result
            pendingPickerMaxBytes = if (call.method == "pickImage") 5 * 1024 * 1024 else 10 * 1024 * 1024
            val intent = Intent(Intent.ACTION_OPEN_DOCUMENT).apply {
                addCategory(Intent.CATEGORY_OPENABLE)
                type = "*/*"
                putExtra(Intent.EXTRA_MIME_TYPES, mimeTypes)
            }
            startActivityForResult(intent, documentRequestCode)
        }
        EventChannel(flutterEngine.dartExecutor.binaryMessenger, "akseskelas/local_speech_events")
            .setStreamHandler(object : EventChannel.StreamHandler {
                override fun onListen(arguments: Any?, events: EventChannel.EventSink?) { speechEvents = events }
                override fun onCancel(arguments: Any?) { speechEvents = null }
            })
        speech = TextToSpeech(this, this)
        channel?.setMethodCallHandler { call, result ->
            when (call.method) {
                "speak" -> {
                    activeText = call.argument<String>("text")?.trim().orEmpty()
                    rate = (call.argument<Double>("rate") ?: 1.0).toFloat().coerceIn(0.5f, 2.0f)
                    currentOffset = (call.argument<Int>("startAt") ?: 0).coerceIn(0, activeText.length)
                    if (!speechReady) result.error("SPEECH_UNAVAILABLE", "Suara perangkat belum siap.", null)
                    else speakFromOffset(result)
                }
                "pause" -> {
                    utteranceId = UUID.randomUUID().toString()
                    speech?.stop()
                    result.success(null)
                }
                "resume" -> {
                    if (!speechReady) result.error("SPEECH_UNAVAILABLE", "Suara perangkat belum siap.", null)
                    else speakFromOffset(result)
                }
                "stop" -> {
                    utteranceId = UUID.randomUUID().toString()
                    activeText = ""
                    currentOffset = 0
                    speech?.stop()
                    result.success(null)
                }
                else -> result.notImplemented()
            }
        }
    }

    @Deprecated("Handled for the Flutter document picker method channel")
    override fun onActivityResult(requestCode: Int, resultCode: Int, data: Intent?) {
        super.onActivityResult(requestCode, resultCode, data)
        if (requestCode != documentRequestCode) return
        val callback = pendingDocumentResult ?: return
        pendingDocumentResult = null
        if (resultCode != Activity.RESULT_OK || data?.data == null) { callback.success(null); return }
        try {
            val uri: Uri = data.data!!
            val bytes = contentResolver.openInputStream(uri)?.use { stream ->
                val output = java.io.ByteArrayOutputStream()
                val buffer = ByteArray(8192)
                var total = 0
                while (true) {
                    val count = stream.read(buffer)
                    if (count < 0) break
                    total += count
                    if (total > pendingPickerMaxBytes) throw IllegalArgumentException("Berkas melebihi batas ukuran pemilih.")
                    output.write(buffer, 0, count)
                }
                output.toByteArray()
            } ?: throw IllegalArgumentException("Dokumen tidak dapat dibaca.")
            val name = queryDisplayName(uri) ?: "dokumen"
            callback.success(mapOf("name" to name, "mime" to (contentResolver.getType(uri) ?: "application/octet-stream"), "bytes" to bytes))
        } catch (error: Exception) {
            callback.error("DOCUMENT_READ_FAILED", error.message ?: "Dokumen tidak dapat dibaca.", null)
        }
    }

    private fun queryDisplayName(uri: Uri): String? {
        contentResolver.query(uri, arrayOf(android.provider.OpenableColumns.DISPLAY_NAME), null, null, null)?.use { cursor ->
            if (cursor.moveToFirst()) return cursor.getString(0)
        }
        return null
    }

    override fun onInit(status: Int) {
        val languageStatus = speech?.setLanguage(Locale("id", "ID"))
        val localIndonesianVoice = speech?.voices?.firstOrNull {
            it.locale.language == "id" && !it.isNetworkConnectionRequired
        }
        speechReady = status == TextToSpeech.SUCCESS &&
            languageStatus != TextToSpeech.LANG_MISSING_DATA &&
            languageStatus != TextToSpeech.LANG_NOT_SUPPORTED &&
            localIndonesianVoice != null
        localIndonesianVoice?.let { speech?.voice = it }
        speech?.setOnUtteranceProgressListener(object : UtteranceProgressListener() {
            override fun onStart(id: String?) { runOnUiThread { if (id == utteranceId) speechEvents?.success("playing") } }
            override fun onDone(id: String?) { runOnUiThread { if (id == utteranceId) { currentOffset = activeText.length; speechEvents?.success("completed") } } }
            override fun onError(id: String?) { runOnUiThread { if (id == utteranceId) speechEvents?.success("error") } }
            override fun onRangeStart(id: String?, start: Int, end: Int, frame: Int) { if (id == utteranceId) currentOffset = utteranceBaseOffset + start }
        })
    }

    private fun speakFromOffset(result: MethodChannel.Result) {
        val remainingText = activeText.substring(currentOffset)
        val leadingWhitespace = remainingText.length - remainingText.trimStart().length
        val text = remainingText.trimStart()
        if (text.isEmpty()) {
            result.error("EMPTY_TEXT", "Tidak ada teks yang dapat dibacakan.", null)
            return
        }
        speech?.setSpeechRate(rate)
        utteranceId = UUID.randomUUID().toString()
        utteranceBaseOffset = currentOffset + leadingWhitespace
        val outcome = speech?.speak(text, TextToSpeech.QUEUE_FLUSH, null, utteranceId)
        if (outcome == TextToSpeech.SUCCESS) result.success(null)
        else result.error("SPEECH_FAILED", "Pembaca suara perangkat gagal memulai.", null)
    }

    override fun onDestroy() {
        speech?.stop()
        speech?.shutdown()
        speech = null
        super.onDestroy()
    }
}
