<?php

namespace App\Services;

use App\Models\Insight;
use App\Models\InsightFootnote;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InsightFootnoteService
{
    private const CONTAINER_ID = 'edulaw-footnote-fragment';

    /** Validate before touching either article or relationship data. */
    public function validate(string $html, ?Insight $insight = null): void
    {
        [$doc, $container] = $this->loadFragment($html);
        $existing = $insight?->footnotes()->get()->keyBy(fn ($note) => Str::lower($note->uuid)) ?? collect();
        $seen = [];
        $deleted = [];
        $fail = fn (string $message) => throw ValidationException::withMessages(['data.content' => $message]);
        foreach ((new DOMXPath($doc))->query('.//*[@data-footnote-deleted-id]', $container) as $node) {
            $id = Str::lower($node->getAttribute('data-footnote-deleted-id'));
            if (! Str::isUuid($id) || isset($deleted[$id]) || ! $existing->has($id)) {
                $fail('Permintaan hapus catatan tidak valid. Muat ulang artikel.');
            }
            $deleted[$id] = true;
        }
        foreach ((new DOMXPath($doc))->query('.//*[@data-footnote-content and not(self::sup[@data-footnote-id])]', $container) as $node) {
            $fail('Ada isi catatan kaki tanpa penanda yang valid.');
        }
        foreach ($this->markerNodes($doc, $container) as $index => $marker) {
            $id = Str::lower(trim($marker->getAttribute('data-footnote-id')));
            $number = $index + 1;
            if (! Str::isUuid($id) || isset($seen[$id]) || isset($deleted[$id])) {
                $fail("Catatan kaki {$number}: ID tidak valid, ganda, atau sekaligus dihapus.");
            }
            if (InsightFootnote::query()->where('uuid', $id)->when($insight, fn ($q) => $q->where('insight_id', '!=', $insight->id))->exists() && ! $existing->has($id)) {
                $fail("Catatan kaki {$number}: ID milik artikel lain.");
            }
            $text = $marker->hasAttribute('data-footnote-content') ? $marker->getAttribute('data-footnote-content') : $existing->get($id)?->content;
            if (preg_replace('/[\s\p{Z}\x{200B}\x{FEFF}]+/u', '', html_entity_decode(strip_tags(FootnoteHtml::clean((string) $text)), ENT_QUOTES | ENT_HTML5, 'UTF-8')) === '') {
                $fail("Catatan kaki {$number} belum memiliki isi. Klik nomornya untuk melengkapi atau hapus melalui menu catatan kaki.");
            }
            if (mb_strlen((string) $text) > 10000) {
                $fail("Catatan kaki {$number} melebihi 10.000 karakter.");
            }
            $seen[$id] = true;
        }
        foreach ($existing as $id => $note) {
            if (! isset($seen[$id]) && ! isset($deleted[$id])) {
                $fail("Catatan kaki {$note->sort_order} memiliki isi tetapi penandanya hilang. Pulihkan penanda atau hapus melalui menu catatan kaki.");
            }
        }
    }

    public function forEditor(Insight $insight): string
    {
        [$doc, $container] = $this->loadFragment((string) $insight->content);
        $notes = $insight->footnotes()->get()->keyBy(fn ($note) => Str::lower($note->uuid));
        foreach ($this->markerNodes($doc, $container) as $marker) {
            $note = $notes->get(Str::lower($marker->getAttribute('data-footnote-id')));
            if ($note && ! $marker->hasAttribute('data-footnote-content')) {
                $marker->setAttribute('data-footnote-content', $note->content);
                $marker->setAttribute('data-footnote-persisted', 'true');
            }
        }

        $ids = array_map(fn ($marker) => Str::lower($marker->getAttribute('data-footnote-id')), $this->markerNodes($doc, $container));
        foreach ($notes as $id => $note) {
            if (! in_array($id, $ids, true)) {
                $orphan = $doc->createElement('span', "\u{200B}");
                $orphan->setAttribute('data-footnote-orphan-id', $id);
                $orphan->setAttribute('data-footnote-persisted', 'true');
                $orphan->setAttribute('data-footnote-content', $note->content);
                $orphan->setAttribute('hidden', 'hidden');
                $container->appendChild($orphan);
            }
        }

        // Preserve unmatched old notes in the editor and surface the error, never discard.
        return $this->innerHtml($doc, $container);
    }

    public function sync(Insight $insight, ?Insight $previous = null): Collection
    {
        return DB::transaction(function () use ($insight, $previous): Collection {
            $insight->refresh();
            $insight->footnotes()->lockForUpdate()->get();
            $this->validate((string) $insight->content, $insight);
            [$document, $container] = $this->loadFragment((string) $insight->content);
            $existing = $insight->footnotes()->get()->keyBy(fn ($note) => Str::lower($note->uuid));
            foreach ((new DOMXPath($document))->query('.//*[@data-footnote-deleted-id]', $container) as $node) {
                $existing->get(Str::lower($node->getAttribute('data-footnote-deleted-id')))?->delete();
                $node->parentNode->removeChild($node);
            }
            foreach ($this->markerNodes($document, $container) as $index => $marker) {
                $id = Str::lower($marker->getAttribute('data-footnote-id'));
                $note = $existing->get($id);
                $staged = $marker->hasAttribute('data-footnote-content') ? $marker->getAttribute('data-footnote-content') : null;
                $data = ['sort_order' => $index + 1];
                // Existing data is untouched unless explicitly edited, preserving legacy strings.
                if (! $note || ($staged !== null && $staged !== $note->content)) {
                    $data['content'] = FootnoteHtml::clean((string) $staged);
                }
                $note ? $note->update($data) : $insight->footnotes()->create(['uuid' => $id, ...$data]);
                $this->normalizeMarker($document, $marker, $id, $index + 1);
            }
            $insight->forceFill(['content' => $this->innerHtml($document, $container)])->saveQuietly();

            $notes = $insight->footnotes()->get();
            if ($previous) {
                [$oldDoc, $oldContainer] = $this->loadFragment((string) $previous->content);
                $sameNotes = fn ($collection) => $collection->map(fn ($note) => $note->only(['uuid', 'content', 'sort_order']))->values()->all();
                if ($previous->title === $insight->title && $previous->excerpt === $insight->excerpt
                    && $this->innerHtml($oldDoc, $oldContainer) === $insight->content
                    && $sameNotes($previous->footnotes) === $sameNotes($notes)) {
                    $insight->forceFill(['content_modified_at' => $previous->content_modified_at])->saveQuietly();
                }
            }

            return $notes;
        });
    }

    /**
     * Build public references and an ordered list without mutating persisted content.
     *
     * @return array{html: string, footnotes: Collection<int, array{number: int, footnote: InsightFootnote}>}
     */
    public function prepareForPublic(Insight $insight): array
    {
        [$document, $container] = $this->loadFragment((string) $insight->content);
        $footnotes = ($insight->relationLoaded('footnotes') ? $insight->footnotes : $insight->footnotes()->get())
            ->keyBy(fn (InsightFootnote $footnote): string => Str::lower($footnote->uuid));
        $ordered = collect();
        $seen = [];
        $number = 0;

        foreach ($this->markerNodes($document, $container) as $marker) {
            $uuid = Str::lower(trim($marker->getAttribute('data-footnote-id')));
            $footnote = $footnotes->get($uuid);

            if (! $footnote || isset($seen[$uuid])) {
                $marker->parentNode?->removeChild($marker);

                continue;
            }

            $number++;
            $seen[$uuid] = true;
            $referenceId = "fnref-{$number}";
            $footnoteId = "fn-{$number}";

            $marker->setAttribute('id', $referenceId);
            $marker->setAttribute('class', 'edulaw-footnote-ref');
            $marker->setAttribute('data-footnote-id', $uuid);
            $marker->setAttribute('data-footnote-number', (string) $number);
            $marker->removeAttribute('data-footnote-content');
            $marker->removeAttribute('data-footnote-persisted');

            $this->clearChildren($marker);
            $link = $document->createElement('a', (string) $number);
            $link->setAttribute('href', "#{$footnoteId}");
            $link->setAttribute('aria-label', "Lihat catatan kaki {$number}");
            $marker->appendChild($link);

            $ordered->push([
                'number' => $number,
                'footnote' => $footnote,
            ]);
        }

        return [
            'html' => $this->innerHtml($document, $container),
            'footnotes' => $ordered,
        ];
    }

    /** @return array<int, DOMElement> */
    private function markerNodes(DOMDocument $document, DOMElement $container): array
    {
        $nodes = (new DOMXPath($document))->query('.//sup[@data-footnote-id]', $container);

        return $nodes ? iterator_to_array($nodes) : [];
    }

    /** @return array{DOMDocument, DOMElement} */
    private function loadFragment(string $html): array
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $encodedId = htmlspecialchars(self::CONTAINER_ID, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $document->loadHTML(
            '<?xml encoding="UTF-8"><div id="'.$encodedId.'">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $container = $document->getElementById(self::CONTAINER_ID);

        if (! $container instanceof DOMElement) {
            $container = $document->createElement('div');
            $container->setAttribute('id', self::CONTAINER_ID);
            $document->appendChild($container);
        }

        return [$document, $container];
    }

    private function normalizeMarker(DOMDocument $document, DOMElement $marker, string $uuid, int $number): void
    {
        $marker->setAttribute('class', 'edulaw-footnote-ref');
        $marker->setAttribute('data-footnote-id', $uuid);
        $marker->setAttribute('data-footnote-number', (string) $number);
        $marker->removeAttribute('data-footnote-content');
        $marker->removeAttribute('data-footnote-persisted');
        $this->clearChildren($marker);
        $marker->appendChild($document->createTextNode((string) $number));
    }

    private function clearChildren(DOMNode $node): void
    {
        while ($node->firstChild) {
            $node->removeChild($node->firstChild);
        }
    }

    private function innerHtml(DOMDocument $document, DOMElement $container): string
    {
        $html = '';

        foreach ($container->childNodes as $child) {
            $html .= $document->saveHTML($child);
        }

        return $html;
    }
}
