<?php

namespace App\Support;

class Sanitizer
{
    public static function clean(string $html): string
    {
        $html = strip_tags($html, '<p><br><h2><h3><strong><b><em><i><u><blockquote><ul><ol><li><a><img>');
        $d = new \DOMDocument();
        libxml_use_internal_errors(true);
        $d->loadHTML('<?xml encoding="utf-8"?><div id="r">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        $xp = new \DOMXPath($d);
        $root = $xp->query('//div[@id="r"]')->item(0);
        if (!$root) {
            return '';
        }
        foreach ($xp->query('.//*', $root) as $n) {
            foreach (iterator_to_array($n->attributes) as $a) {
                $ok = ($n->nodeName === 'a' && $a->name === 'href' && preg_match('#^(https?://|mailto:|/)#i', trim($a->value)))
                 || ($n->nodeName === 'img' && ($a->name === 'src' && preg_match('#^(https?://|/storage/|/media/)#i', trim($a->value)) || $a->name === 'alt'));
                if (!$ok) {
                    $n->removeAttribute($a->name);
                }
            }
            if ($n->nodeName === 'a') {
                $n->setAttribute('rel', 'noopener nofollow ugc');
            }
        }
        $out = '';
        foreach ($root->childNodes as $c) {
            $out .= $d->saveHTML($c);
        } return $out;
    }
}
