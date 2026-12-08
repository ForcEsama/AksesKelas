<x-student.layout
    title="Pengaturan Aksesibilitas"
    active-page="accessibility-settings"
    :accessibility-preferences="$studentAccessibilityPreferences"
    :scripts="['resources/js/student-accessibility-settings.js']"
>
    <x-student.page-header
        number="05"
        kicker="Preferensi belajar"
        title="Pengaturan Aksesibilitas"
        description="Sesuaikan tampilan dan pengalaman belajar dengan kebutuhan Anda."
    />

    <section class="mx-auto w-full max-w-7xl px-4 py-12 sm:px-7 sm:py-16 lg:px-10">
        @if (session('status'))
            <div class="mb-8 border-y border-green-300 bg-green-50 px-5 py-4 text-sm font-medium text-green-900" role="status" aria-live="polite">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-8 border-y border-red-300 bg-red-50 px-5 py-4 text-sm text-red-900" role="alert" aria-labelledby="settings-errors-title">
                <h2 class="font-semibold" id="settings-errors-title">Periksa kembali pengaturan Anda</h2>
                <ul class="mt-2 list-inside list-disc space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form action="{{ route('student.accessibility-settings.update') }}" method="POST" id="accessibility-settings-form" class="grid min-w-0 items-start gap-12 xl:grid-cols-[minmax(0,1.15fr)_minmax(20rem,0.85fr)] xl:gap-14">
            @csrf
            @foreach ($preferences as $field => $value)
                @php($baselineValue = $field === 'audio_playback_speed' ? rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.') : $value)
                <input type="hidden" name="_baseline[{{ $field }}]" value="{{ $baselineValue }}">
            @endforeach

            <div class="min-w-0 space-y-12">
                <section class="border-b border-ak-line pb-10" aria-labelledby="appearance-title">
                    <div class="mb-7">
                        <p class="flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">
                            <span class="h-px w-6 bg-ak-teal-dark" aria-hidden="true"></span>
                            <span>05.1 / Tampilan teks &amp; kontras</span>
                        </p>
                        <h2 class="mt-2.5 text-2xl font-semibold tracking-tight text-ak-navy sm:text-3xl" id="appearance-title">Preferensi tampilan</h2>
                        <p class="mt-1.5 text-sm leading-6 text-ak-muted">Perubahan dapat dilihat langsung pada contoh materi di samping.</p>
                    </div>

                    <fieldset class="mb-7">
                        <legend class="text-sm font-semibold text-ak-navy">Ukuran teks</legend>
                        <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                            @foreach (['default' => 'Normal', 'large' => 'Besar', 'larger' => 'Ekstra besar'] as $value => $label)
                                <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-lg border border-ak-line bg-ak-surface px-4 py-2 text-sm text-ak-ink transition-colors hover:border-ak-brand has-checked:border-ak-brand has-checked:bg-ak-brand-soft has-checked:font-semibold has-checked:text-ak-navy">
                                    <input class="size-4 accent-ak-brand" type="radio" name="font_size" value="{{ $value }}" @checked(old('font_size', $preferences['font_size']) === $value) @if ($errors->has('font_size')) aria-describedby="font-size-error" @endif>
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('font_size')<p class="mt-2 text-sm text-red-800" id="font-size-error">{{ $message }}</p>@enderror
                    </fieldset>

                    <div class="grid gap-6 sm:grid-cols-2">
                        <label class="grid gap-1.5 text-sm font-semibold text-ak-navy" for="font_family">Jenis huruf
                            <select class="min-h-11 rounded-lg border border-ak-line bg-white px-3 font-normal text-ak-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="font_family" name="font_family" @if ($errors->has('font_family')) aria-describedby="font-family-error" aria-invalid="true" @endif data-preview-control>
                                <option value="poppins" @selected(old('font_family', $preferences['font_family']) === 'poppins')>Plus Jakarta Sans</option>
                                <option value="system" @selected(old('font_family', $preferences['font_family']) === 'system')>Font sistem</option>
                            </select>
                            @error('font_family')<span class="text-sm font-normal text-red-800" id="font-family-error">{{ $message }}</span>@enderror
                        </label>
                        <label class="grid gap-1.5 text-sm font-semibold text-ak-navy" for="contrast_mode">Kontras
                            <select class="min-h-11 rounded-lg border border-ak-line bg-white px-3 font-normal text-ak-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="contrast_mode" name="contrast_mode" @if ($errors->has('contrast_mode')) aria-describedby="contrast-mode-error" aria-invalid="true" @endif data-preview-control>
                                <option value="standard" @selected(old('contrast_mode', $preferences['contrast_mode']) === 'standard')>Standar</option>
                                <option value="high" @selected(old('contrast_mode', $preferences['contrast_mode']) === 'high')>Kontras tinggi</option>
                            </select>
                            @error('contrast_mode')<span class="text-sm font-normal text-red-800" id="contrast-mode-error">{{ $message }}</span>@enderror
                        </label>
                        <label class="grid gap-1.5 text-sm font-semibold text-ak-navy" for="line_spacing">Jarak antarbaris
                            <select class="min-h-11 rounded-lg border border-ak-line bg-white px-3 font-normal text-ak-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="line_spacing" name="line_spacing" @if ($errors->has('line_spacing')) aria-describedby="line-spacing-error" aria-invalid="true" @endif data-preview-control>
                                <option value="normal" @selected(old('line_spacing', $preferences['line_spacing']) === 'normal')>Normal</option>
                                <option value="relaxed" @selected(old('line_spacing', $preferences['line_spacing']) === 'relaxed')>Renggang</option>
                                <option value="wide" @selected(old('line_spacing', $preferences['line_spacing']) === 'wide')>Sangat renggang</option>
                            </select>
                            @error('line_spacing')<span class="text-sm font-normal text-red-800" id="line-spacing-error">{{ $message }}</span>@enderror
                        </label>
                        <label class="grid gap-1.5 text-sm font-semibold text-ak-navy" for="paragraph_spacing">Jarak antarparagraf
                            <select class="min-h-11 rounded-lg border border-ak-line bg-white px-3 font-normal text-ak-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="paragraph_spacing" name="paragraph_spacing" @if ($errors->has('paragraph_spacing')) aria-describedby="paragraph-spacing-error" aria-invalid="true" @endif data-preview-control>
                                <option value="normal" @selected(old('paragraph_spacing', $preferences['paragraph_spacing']) === 'normal')>Normal</option>
                                <option value="relaxed" @selected(old('paragraph_spacing', $preferences['paragraph_spacing']) === 'relaxed')>Renggang</option>
                                <option value="wide" @selected(old('paragraph_spacing', $preferences['paragraph_spacing']) === 'wide')>Sangat renggang</option>
                            </select>
                            @error('paragraph_spacing')<span class="text-sm font-normal text-red-800" id="paragraph-spacing-error">{{ $message }}</span>@enderror
                        </label>
                    </div>
                </section>

                <section class="border-b border-ak-line pb-10" aria-labelledby="learning-preferences-title">
                    <div class="mb-7">
                        <p class="flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">
                            <span class="h-px w-6 bg-ak-teal-dark" aria-hidden="true"></span>
                            <span>05.2 / Format &amp; audio</span>
                        </p>
                        <h2 class="mt-2.5 text-2xl font-semibold tracking-tight text-ak-navy sm:text-3xl" id="learning-preferences-title">Preferensi pembelajaran</h2>
                        <p class="mt-1.5 text-sm leading-6 text-ak-muted">Pilihan ini disimpan untuk pengalaman belajar mendatang.</p>
                    </div>
                    <div class="grid gap-6 sm:grid-cols-2">
                        <label class="grid gap-1.5 text-sm font-semibold text-ak-navy" for="preferred_material_format">Format materi pilihan
                            <select class="min-h-11 rounded-lg border border-ak-line bg-white px-3 font-normal text-ak-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="preferred_material_format" name="preferred_material_format" @if ($errors->has('preferred_material_format')) aria-describedby="format-error" aria-invalid="true" @endif>
                                <option value="automatic" @selected(old('preferred_material_format', $preferences['preferred_material_format']) === 'automatic')>Otomatis</option>
                                <option value="text" @selected(old('preferred_material_format', $preferences['preferred_material_format']) === 'text')>Teks</option>
                                <option value="audio" @selected(old('preferred_material_format', $preferences['preferred_material_format']) === 'audio')>Audio</option>
                                <option value="visual" @selected(old('preferred_material_format', $preferences['preferred_material_format']) === 'visual')>Visual</option>
                                <option value="simplified" @selected(old('preferred_material_format', $preferences['preferred_material_format']) === 'simplified')>Materi sederhana</option>
                            </select>
                            @error('preferred_material_format')<span class="text-sm font-normal text-red-800" id="format-error">{{ $message }}</span>@enderror
                        </label>
                        <label class="grid gap-1.5 text-sm font-semibold text-ak-navy" for="audio_playback_speed">Kecepatan audio
                            <select class="min-h-11 rounded-lg border border-ak-line bg-white px-3 font-normal text-ak-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" id="audio_playback_speed" name="audio_playback_speed" @if ($errors->has('audio_playback_speed')) aria-describedby="audio-speed-error" aria-invalid="true" @endif>
                                @foreach ([0.75, 1.00, 1.25, 1.50, 1.75, 2.00] as $speed)
                                    <option value="{{ $speed }}" @selected((float) old('audio_playback_speed', $preferences['audio_playback_speed']) === $speed)>{{ number_format($speed, 2) }}×</option>
                                @endforeach
                            </select>
                            @error('audio_playback_speed')<span class="text-sm font-normal text-red-800" id="audio-speed-error">{{ $message }}</span>@enderror
                        </label>
                    </div>
                    <p class="mt-6 border-l-2 border-ak-brand bg-ak-paper px-5 py-4 text-sm leading-6 text-ak-ink">Format audio dan materi sederhana disimpan sebagai preferensi. Dukungan kontennya belum tersedia untuk semua materi. Kecepatan audio akan digunakan jika tersedia pemutar audio yang mendukung pengaturan ini.</p>
                </section>

                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <button class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-ak-line bg-ak-surface px-4 text-sm font-semibold text-ak-navy transition-colors hover:bg-ak-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" type="submit" formaction="{{ route('student.accessibility-settings.reset') }}" formnovalidate data-reset-button>
                        <x-icon name="rotate-ccw" class="size-4" />Atur ulang ke nilai awal
                    </button>
                    <button class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-ak-brand px-6 text-sm font-semibold text-white transition-colors hover:bg-ak-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand disabled:opacity-60" type="submit" data-save-button>
                        <x-icon name="check" class="size-4" /><span>Simpan pengaturan</span>
                    </button>
                </div>
            </div>

            <aside class="min-w-0 xl:sticky xl:top-24" aria-labelledby="preview-title">
                <section class="accessibility-preview rounded-xl border p-6 sm:p-7" id="accessibility-preview"
                    data-font-size="{{ old('font_size', $preferences['font_size']) }}"
                    data-font-family="{{ old('font_family', $preferences['font_family']) }}"
                    data-contrast-mode="{{ old('contrast_mode', $preferences['contrast_mode']) }}"
                    data-line-spacing="{{ old('line_spacing', $preferences['line_spacing']) }}"
                    data-paragraph-spacing="{{ old('paragraph_spacing', $preferences['paragraph_spacing']) }}">
                    <div class="mb-5">
                        <h2 class="text-lg font-semibold" id="preview-title">Pratinjau tampilan</h2>
                        <p class="mt-1 text-sm leading-6">Contoh materi · perubahan belum disimpan</p>
                    </div>
                    <article class="accessibility-preview__content rounded-lg border p-5" aria-label="Contoh materi untuk pratinjau">
                        <p class="mb-2 text-sm font-medium">Contoh materi</p>
                        <h3 class="mb-4 text-xl font-semibold">Pengenalan Pecahan</h3>
                        <p class="accessibility-preview__paragraph">Pecahan merupakan bagian dari suatu keseluruhan. Pecahan terdiri dari pembilang dan penyebut.</p>
                        <p class="accessibility-preview__paragraph">Jika sebuah kue dibagi menjadi empat bagian sama besar, setiap bagian bernilai <strong>satu per empat</strong>.</p>
                    </article>
                    <p class="mt-4 text-sm leading-6">Audio dan materi sederhana belum mengubah konten pada pratinjau ini.</p>
                </section>
            </aside>
        </form>
    </section>
</x-student.layout>
