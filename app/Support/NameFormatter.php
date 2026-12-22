<?php

namespace App\Support;

class NameFormatter
{
    /**
     * Kamus gelar belakang Indonesia (kunci: lowercase tanpa titik dan spasi).
     * Gelar di luar kamus tetap dirapikan tanda bacanya tanpa diubah ejaannya.
     */
    private const BACK_TITLES = [
        // Diploma & Sarjana Terapan
        'ama' => 'A.Ma.',
        'amapd' => 'A.Ma.Pd.',
        'amapdsd' => 'A.Ma.Pd.SD.',
        'amapust' => 'A.Ma.Pust.',
        'amd' => 'A.Md.',
        'amdak' => 'A.Md.Ak.',
        'amdfarm' => 'A.Md.Farm.',
        'amdgz' => 'A.Md.Gz.',
        'amdkeb' => 'A.Md.Keb.',
        'amdkep' => 'A.Md.Kep.',
        'amdkes' => 'A.Md.Kes.',
        'amdkl' => 'A.Md.KL.',
        'amdkom' => 'A.Md.Kom.',
        'amdpar' => 'A.Md.Par.',
        'amdpi' => 'A.Md.Pi.',
        'amdpt' => 'A.Md.Pt.',
        'amdrad' => 'A.Md.Rad.',
        'amdrmik' => 'A.Md.RMIK.',
        'amdsi' => 'A.Md.Si.',
        'amdt' => 'A.Md.T.',
        'amdtra' => 'A.Md.Tra.',
        'strak' => 'S.Tr.Ak.',
        'strgz' => 'S.Tr.Gz.',
        'strip' => 'S.Tr.IP.',
        'strkeb' => 'S.Tr.Keb.',
        'strkep' => 'S.Tr.Kep.',
        'strkes' => 'S.Tr.Kes.',
        'strkom' => 'S.Tr.Kom.',
        'strt' => 'S.Tr.T.',
        'strtra' => 'S.Tr.Tra.',

        // Sarjana (S1)
        'ap' => 'AP.',
        'sag' => 'S.Ag.',
        'sak' => 'S.Ak.',
        'sakt' => 'S.Akt.',
        'sap' => 'S.AP.',
        'sars' => 'S.Ars.',
        'sds' => 'S.Ds.',
        'se' => 'S.E.',
        'sei' => 'S.E.I.',
        'sesy' => 'S.E.Sy.',
        'sfarm' => 'S.Farm.',
        'sfil' => 'S.Fil.',
        'sfili' => 'S.Fil.I.',
        'sgz' => 'S.Gz.',
        'sh' => 'S.H.',
        'shi' => 'S.H.I.',
        'shum' => 'S.Hum.',
        'shut' => 'S.Hut.',
        'sik' => 'S.IK.',
        'sikom' => 'S.I.Kom.',
        'sip' => 'S.IP.',
        'skeb' => 'S.Keb.',
        'sked' => 'S.Ked.',
        'skel' => 'S.Kel.',
        'skep' => 'S.Kep.',
        'skg' => 'S.KG.',
        'skm' => 'S.KM.',
        'skom' => 'S.Kom.',
        'sm' => 'S.M.',
        'sp' => 'S.P.',
        'spd' => 'S.Pd.',
        'spdaud' => 'S.Pd.AUD.',
        'spdi' => 'S.Pd.I.',
        'spdk' => 'S.Pd.K.',
        'spdsd' => 'S.Pd.SD.',
        'spi' => 'S.Pi.',
        'spsi' => 'S.Psi.',
        'spt' => 'S.Pt.',
        'spwk' => 'S.PWK.',
        'ss' => 'S.S.',
        'ssi' => 'S.Si.',
        'ssn' => 'S.Sn.',
        'ssos' => 'S.Sos.',
        'ssosi' => 'S.Sos.I.',
        'sst' => 'S.ST.',
        'sstat' => 'S.Stat.',
        'sstp' => 'S.STP.',
        'sstpar' => 'S.St.Par.',
        'ssy' => 'S.Sy.',
        'st' => 'S.T.',
        'stp' => 'S.TP.',

        // Magister (S2) & Doktor (S3)
        'ma' => 'M.A.',
        'madmkp' => 'M.Adm.KP.',
        'mag' => 'M.Ag.',
        'mak' => 'M.Ak.',
        'makt' => 'M.Akt.',
        'manimsc' => 'M.Anim.Sc.',
        'map' => 'M.AP.',
        'mars' => 'M.Ars.',
        'mba' => 'M.B.A.',
        'me' => 'M.E.',
        'mei' => 'M.E.I.',
        'meng' => 'M.Eng.',
        'mesy' => 'M.E.Sy.',
        'mfarm' => 'M.Farm.',
        'mh' => 'M.H.',
        'mhi' => 'M.H.I.',
        'mhum' => 'M.Hum.',
        'mhut' => 'M.Hut.',
        'mikom' => 'M.I.Kom.',
        'mip' => 'M.IP.',
        'mkeb' => 'M.Keb.',
        'mked' => 'M.Ked.',
        'mkedklin' => 'M.Ked.Klin.',
        'mkes' => 'M.Kes.',
        'mkm' => 'M.KM.',
        'mkn' => 'M.Kn.',
        'mkom' => 'M.Kom.',
        'mm' => 'M.M.',
        'mp' => 'M.P.',
        'mpd' => 'M.Pd.',
        'mpdi' => 'M.Pd.I.',
        'mph' => 'M.P.H.',
        'mpi' => 'M.Pi.',
        'mpsi' => 'M.Psi.',
        'mpsit' => 'M.Psi.T.',
        'mpt' => 'M.Pt.',
        'mpwk' => 'M.PWK.',
        'msc' => 'M.Sc.',
        'mse' => 'M.SE.',
        'msi' => 'M.Si.',
        'msos' => 'M.Sos.',
        'mstp' => 'M.STP.',
        'mt' => 'M.T.',
        'mtp' => 'M.TP.',
        'llm' => 'LL.M.',
        'phd' => 'Ph.D.',

        // Profesi, Spesialis & Sertifikasi
        'ak' => 'Ak.',
        'apt' => 'Apt.',
        'ns' => 'Ns.',
        'gr' => 'Gr.',
        'spa' => 'Sp.A.',
        'span' => 'Sp.An.',
        'spb' => 'Sp.B.',
        'spbm' => 'Sp.BM.',
        'spdve' => 'Sp.DVE.',
        'spgk' => 'Sp.GK.',
        'spjp' => 'Sp.JP.',
        'spkfr' => 'Sp.KFR.',
        'spkg' => 'Sp.KG.',
        'spkj' => 'Sp.KJ.',
        'spkk' => 'Sp.KK.',
        'spm' => 'Sp.M.',
        'spmk' => 'Sp.MK.',
        'spn' => 'Sp.N.',
        'spog' => 'Sp.OG.',
        'spok' => 'Sp.OK.',
        'spot' => 'Sp.OT.',
        'spp' => 'Sp.P.',
        'sppa' => 'Sp.PA.',
        'sppd' => 'Sp.PD.',
        'sppk' => 'Sp.PK.',
        'sprad' => 'Sp.Rad.',
        'sps' => 'Sp.S.',
        'sptht' => 'Sp.THT.',
        'sptht-kl' => 'Sp.THT-KL.',
        'spu' => 'Sp.U.',
        'cpa' => 'CPA',
        'cfra' => 'CFrA',
        'cgcae' => 'CGCAE',
        'cgre' => 'CGRE',
        'qia' => 'QIA',
        'cfa' => 'CFA',
    ];

    /**
     * Kamus gelar depan yang diizinkan (kunci: lowercase tanpa titik).
     * Token "dr" ditangani khusus agar membedakan dokter (dr.) dan doktor (Dr.).
     */
    private const FRONT_TITLES = [
        'prof' => 'Prof.',
        'drs' => 'Drs.',
        'dra' => 'Dra.',
        'ir' => 'Ir.',
        'hj' => 'Hj.',
        'h' => 'H.',
        'kh' => 'K.H.',
        'drg' => 'drg.',
        'drh' => 'drh.',
        'bdn' => 'Bdn.',
        'ns' => 'Ns.',
        'apt' => 'Apt.',
    ];

    /**
     * Rapikan spasi, tanda baca, serta penulisan gelar depan dan belakang standar EYD
     * tanpa mengubah kapitalisasi nama inti.
     */
    public static function normalize(?string $rawName): string
    {
        $name = trim((string) $rawName);
        if ($name === '') {
            return '';
        }

        // Rapikan spasi ganda, spasi sekitar koma, serta koma berlebih/menggantung.
        $name = preg_replace('/\s+/u', ' ', $name) ?? $name;
        $name = preg_replace('/\bM\.?\s*Anim\s*,\s*Sc\.?/iu', 'M.Anim.Sc.', $name) ?? $name;
        $name = preg_replace('/\s*,\s*/u', ', ', $name) ?? $name;
        $name = preg_replace('/(?:,\s*){2,}/u', ', ', $name) ?? $name;
        $name = trim($name, " \t\n\r\0\x0B,");

        if ($name === '') {
            return '';
        }

        $segments = explode(', ', $name);
        $mainPart = array_shift($segments);

        // Deteksi gelar belakang yang tertulis tanpa koma di akhir nama (contoh: "SUARDI.SE", "MUSTAKING.S.Sos", "NUR FITRIANAH S.I.P").
        $detachedTitles = [];
        if (empty($segments)) {
            [$mainPart, $detachedTitles] = self::extractTrailingTitleWithoutComma($mainPart);
        }

        $mainPart = self::normalizeFrontTitles($mainPart);
        $mainPart = self::stripStrayTrailingDot($mainPart);

        $backTitles = [];
        foreach (array_merge($detachedTitles, $segments) as $segment) {
            foreach (self::normalizeBackSegment($segment) as $title) {
                $backTitles[] = $title;
            }
        }

        if (empty($backTitles)) {
            return $mainPart;
        }

        return $mainPart . ', ' . implode(', ', $backTitles);
    }

    /**
     * Rapikan gelar depan tanpa mengubah kapitalisasi bagian nama inti.
     */
    private static function normalizeFrontTitles(string $mainPart): string
    {
        $mainPart = trim($mainPart);
        if ($mainPart === '') {
            return '';
        }

        // Sisipkan spasi setelah titik pada gelar depan yang menempel (contoh: "DR.H.BUDI" -> "DR. H. BUDI").
        $mainPart = preg_replace(
            '/\b(Prof|Drs|Dra|Dr|drg|dr|Ir|Hj|H|K\.H|KH|Ns|Apt)\.(?=[A-Za-z])/iu',
            '$1. ',
            $mainPart
        ) ?? $mainPart;

        // Hilangkan spasi sebelum titik (contoh: "Drs . Budi" -> "Drs. Budi").
        $mainPart = preg_replace('/\s+\./u', '.', $mainPart) ?? $mainPart;
        $mainPart = preg_replace('/\s+/u', ' ', trim($mainPart)) ?? $mainPart;

        $tokens = explode(' ', $mainPart);
        $total = count($tokens);

        // Hanya proses token berurutan di paling depan selama masih berupa gelar depan yang dikenal.
        // Jangan mengubah token terakhir agar nama satu kata tidak salah dianggap gelar.
        for ($i = 0; $i < $total - 1; $i++) {
            $token = $tokens[$i];
            $plain = rtrim($token, '.');
            $lower = strtolower(str_replace('.', '', $plain));

            if ($lower === 'dr') {
                // Bedakan dokter (dr.) dan doktor (Dr.) dari kapitalisasi asal SIMPEG.
                $tokens[$i] = ($plain === 'dr') ? 'dr.' : 'Dr.';
                continue;
            }

            if (isset(self::FRONT_TITLES[$lower])) {
                $tokens[$i] = self::FRONT_TITLES[$lower];
                continue;
            }

            break;
        }

        return implode(' ', $tokens);
    }

    /**
     * Normalisasi satu segmen gelar belakang (bisa berisi lebih dari satu gelar dipisah spasi).
     *
     * @return list<string>
     */
    private static function normalizeBackSegment(string $segment): array
    {
        $segment = trim($segment);
        if ($segment === '') {
            return [];
        }

        $segment = preg_replace('/\s+/u', ' ', $segment) ?? $segment;
        $segment = preg_replace('/\.{2,}/u', '.', $segment) ?? $segment;

        // Cek seluruh segmen sekaligus (contoh: "S. Pd. I." atau "A. Md. Keb").
        $wholeKey = self::toTitleKey($segment);
        if (isset(self::BACK_TITLES[$wholeKey])) {
            return [self::BACK_TITLES[$wholeKey]];
        }

        // Coba pisahkan per spasi sebelum merapatkan titik agar "S.Kep. Ns." -> ["S.Kep.", "Ns."].
        $parts = explode(' ', $segment);
        if (count($parts) > 1) {
            $normalizedParts = [];
            $allMatched = true;
            foreach ($parts as $part) {
                $part = preg_replace('/\s*\.\s*/u', '.', $part) ?? $part;
                $key = self::toTitleKey($part);
                if (isset(self::BACK_TITLES[$key])) {
                    $normalizedParts[] = self::BACK_TITLES[$key];
                } else {
                    $allMatched = false;
                    $normalizedParts[] = $part;
                }
            }

            if ($allMatched) {
                return $normalizedParts;
            }
        }

        // Rapikan spasi di sekitar titik untuk gelar di luar kamus.
        $cleaned = preg_replace('/\s*\.\s*/u', '.', $segment) ?? $segment;
        $cleanedKey = self::toTitleKey($cleaned);
        if (isset(self::BACK_TITLES[$cleanedKey])) {
            return [self::BACK_TITLES[$cleanedKey]];
        }

        // Pecah beberapa gelar yang menempel tanpa spasi/koma (contoh: "S.Kep.Ns.M.M" -> ["S.Kep.", "Ns.", "M.M."]).
        $dotParts = array_values(array_filter(explode('.', trim($cleaned, '.')), static fn (string $p): bool => $p !== ''));
        $splitTitles = self::splitCompoundDotTitles($dotParts);
        if ($splitTitles !== null) {
            return $splitTitles;
        }

        return [$cleaned];
    }

    /**
     * Pisahkan gelar belakang yang tertulis tanpa koma di akhir nama jika cocok kamus BACK_TITLES.
     *
     * @return array{0: string, 1: list<string>}
     */
    private static function extractTrailingTitleWithoutComma(string $mainPart): array
    {
        $trimmed = trim($mainPart);
        if ($trimmed === '' || strlen($trimmed) < 5) {
            return [$trimmed, []];
        }

        // Pola A: gelar menempel setelah titik (contoh: "SUARDI.SE", "MUSTAKING.S.Sos").
        if (preg_match('/^(.+?[A-Za-z]{2})\.([A-Za-z][A-Za-z.\-]*)$/u', $trimmed, $m)) {
            $left = trim($m[1]);
            $candidate = trim($m[2]);
            $key = self::toTitleKey($candidate);
            if ($left !== '' && isset(self::BACK_TITLES[$key])) {
                return [$left, [$candidate]];
            }
        }

        // Pola B: token terakhir terpisah spasi dan mengandung titik (contoh: "NUR FITRIANAH S.I.P", "ANDI ... ASAPA. S.Sos.").
        $parts = explode(' ', $trimmed);
        if (count($parts) >= 2) {
            $last = array_pop($parts);
            if (str_contains($last, '.') && isset(self::BACK_TITLES[self::toTitleKey($last)])) {
                $left = rtrim(implode(' ', $parts), " \t.");
                if ($left !== '') {
                    return [$left, [$last]];
                }
            }
        }

        return [$trimmed, []];
    }

    /**
     * Hapus titik menggantung di akhir nama inti (contoh: "EDY HAFIL." -> "EDY HAFIL"),
     * namun pertahankan inisial satu huruf (contoh: "MUH. ZULQADRI Z.") dan gelar/singkatan umum.
     */
    private static function stripStrayTrailingDot(string $mainPart): string
    {
        if (! str_ends_with($mainPart, '.')) {
            return $mainPart;
        }

        $tokens = explode(' ', $mainPart);
        $lastToken = end($tokens);
        $plain = rtrim((string) $lastToken, '.');
        $lower = strtolower(str_replace('.', '', $plain));

        // Pertahankan inisial satu huruf, singkatan nama SulSel, dan gelar depan/tunggal.
        $keepDot = ['dr', 'drs', 'dra', 'prof', 'ir', 'h', 'hj', 'kh', 'drg', 'drh', 'bdn', 'ns', 'apt', 'st', 'muh', 'abd', 'moh', 'm'];
        if (strlen($plain) <= 1 || in_array($lower, $keepDot, true) || str_contains($plain, '.')) {
            return $mainPart;
        }

        return substr($mainPart, 0, -1);
    }

    /**
     * Cocokkan potongan gelar dipisah titik secara greedy longest-match terhadap kamus BACK_TITLES.
     *
     * @param list<string> $dotParts
     * @return list<string>|null
     */
    private static function splitCompoundDotTitles(array $dotParts): ?array
    {
        $count = count($dotParts);
        if ($count < 2) {
            return null;
        }

        $result = [];
        $index = 0;

        while ($index < $count) {
            $matched = null;
            $matchedLen = 0;

            for ($end = $count; $end > $index; $end--) {
                $candidate = implode('', array_slice($dotParts, $index, $end - $index));
                $key = self::toTitleKey($candidate);
                if (isset(self::BACK_TITLES[$key])) {
                    $matched = self::BACK_TITLES[$key];
                    $matchedLen = $end - $index;
                    break;
                }
            }

            if ($matched === null) {
                return null;
            }

            $result[] = $matched;
            $index += $matchedLen;
        }

        return $result;
    }

    private static function toTitleKey(string $token): string
    {
        return strtolower(preg_replace('/[\s.]+/u', '', trim($token)) ?? '');
    }
}
