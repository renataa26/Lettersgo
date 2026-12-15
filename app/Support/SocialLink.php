<?php

namespace App\Support;

class SocialLink
{
    /** Nama kanal YouTube tanpa "@" (mis. youtube.com/namaku) memberi halaman 404. Ubah jadi youtube.com/@namaku. */
    public static function normalize(string $key, string $url): string
    {
        $url = trim($url);
        if ($key !== 'youtube' || $url === '') {
            return $url;
        }
        $p = parse_url($url);
        $host = strtolower(preg_replace('/^www\./', '', (string)($p['host'] ?? '')));
        if (!in_array($host, ['youtube.com', 'm.youtube.com'], true)) {
            return $url;
        }
        $segs = array_values(array_filter(explode('/', (string)($p['path'] ?? '')), fn ($s) => $s !== ''));
        $reserved = ['channel', 'c', 'user', 'watch', 'playlist', 'shorts', 'live', 'embed', 'feed', 'results', 'hashtag', 'about'];
        if (count($segs) === 1 && $segs[0][0] !== '@' && !in_array(strtolower($segs[0]), $reserved, true)) {
            return ($p['scheme'] ?? 'https').'://www.youtube.com/@'.$segs[0].(isset($p['query']) ? '?'.$p['query'] : '');
        }

        return $url;
    }

    /** Ikon logo (garis) untuk tiap tautan sosial. */
    public static function icon(string $key, int $size = 17): string
    {
        $paths = [
            'facebook' => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
            'instagram' => '<rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/>',
            'tiktok' => '<path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"/>',
            'youtube' => '<path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"/><polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02"/>',
            'x' => '<path d="M4 4l11.733 16h4.267l-11.733-16z"/><path d="M4 20l6.768-6.768m2.46-2.46l6.772-6.772"/>',
        ];
        $p = $paths[$key] ?? '<circle cx="12" cy="12" r="9"/>';

        return '<svg class="lg-soc-ic" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$p.'</svg>';
    }
}
