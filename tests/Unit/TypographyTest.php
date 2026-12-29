<?php

use App\Support\Typography;

it('keeps case numbers and article references on one line and curls quotes', function () {
    expect((string) Typography::text('Putusan MK Nomor 151/PUU-XXII/2024 dan "Hari" dalam Pasal 8 Ayat (2)'))
        ->toBe("Putusan MK Nomor\u{00A0}<span class=\"nobr\">151/PUU-XXII/2024</span> dan “Hari” dalam Pasal\u{00A0}8 Ayat\u{00A0}(2)")
        ->and((string) Typography::text("Sa'dillah <script>"))->toBe('Sa’dillah &lt;script&gt;')
        ->and((string) Typography::text(null))->toBe('');
});

it('changes only the text of article html', function () {
    expect(Typography::html('<p title="Pasal 1 90/PUU-XXI/2023">Pasal 1 "x"</p><a href="/90/PUU-XXI/2023">90/PUU-XXI/2023</a>'))
        ->toBe("<p title=\"Pasal 1 90/PUU-XXI/2023\">Pasal\u{00A0}1 \"x\"</p><a href=\"/90/PUU-XXI/2023\"><span class=\"nobr\">90/PUU-XXI/2023</span></a>");
});
