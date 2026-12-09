package com.akseskelas.akseskelas_mobile

import android.speech.tts.TextToSpeech
import android.speech.tts.UtteranceProgressListener
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.embedding.android.FlutterActivity
import io.flutter.plugin.common.MethodChannel
import io.flutter.plugin.common.EventChannel
import java.util.Locale
import java.util.UUID

class MainActivity : FlutterActivity(), TextToSpeech.OnInitListener {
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
