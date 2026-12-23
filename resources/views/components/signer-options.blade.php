@props([
    'opd' => null,
    'signers' => collect(),
    'requireOpd' => false,
])

@if($requireOpd)
    <option value="">Pilih OPD terlebih dahulu</option>
@else
    @php
        $leaderTitle = trim($opd?->leader_title ?: ($opd ? 'Kepala ' . $opd->name : 'Kepala OPD'));
        $leaderName = trim((string) ($opd?->leader_name ?? ''));
        $leaderLabel = $leaderName !== '' ? $leaderTitle . ' - ' . $leaderName : $leaderTitle;

        $mainSigners = collect();
        $uptdSigners = collect();
        $kelurahanSigners = collect();

        foreach ($signers as $signer) {
            $title = trim((string) ($signer->title ?? ''));
            if (preg_match('/(?:\bUPTD?\b|Puskesmas|Laboratorium\s+Kesehatan|RS\s+Pratama)/i', $title)) {
                $uptdSigners->push($signer);
            } elseif (preg_match('/\bLurah\b/i', $title)) {
                $kelurahanSigners->push($signer);
            } else {
                $mainSigners->push($signer);
            }
        }

        $hasGroups = $uptdSigners->isNotEmpty() || $kelurahanSigners->isNotEmpty();
        $formatLabel = fn ($signer) => trim((string) ($signer->name ?? '')) !== ''
            ? trim((string) ($signer->title ?? '')) . ' - ' . trim((string) $signer->name)
            : trim((string) ($signer->title ?? ''));
    @endphp

    @if($hasGroups)
        <optgroup label="Pejabat Utama">
            <option value="kepala_opd">{{ $leaderLabel }}</option>
            @foreach($mainSigners as $s)
                <option value="{{ $s->id }}">{{ $formatLabel($s) }}</option>
            @endforeach
        </optgroup>

        @if($uptdSigners->isNotEmpty())
            <optgroup label="UPTD">
                @foreach($uptdSigners as $s)
                    <option value="{{ $s->id }}">{{ $formatLabel($s) }}</option>
                @endforeach
            </optgroup>
        @endif

        @if($kelurahanSigners->isNotEmpty())
            <optgroup label="Kelurahan">
                @foreach($kelurahanSigners as $s)
                    <option value="{{ $s->id }}">{{ $formatLabel($s) }}</option>
                @endforeach
            </optgroup>
        @endif
    @else
        <option value="kepala_opd">{{ $leaderLabel }}</option>
        @foreach($mainSigners as $s)
            <option value="{{ $s->id }}">{{ $formatLabel($s) }}</option>
        @endforeach
    @endif
@endif
