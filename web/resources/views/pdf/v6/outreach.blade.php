{{-- PDF Outreach, template v6 (D-078): v5 with the two-column signing block of the new Kelurahan form, the Lurah on the left and the Petugas Outreach on the right; the Petugas signs with the Mustahik signature, so Bangga Surabaya prints the name only. Template v5 (D-075): v3 set in Carlito 11 pt like the Calibri of blank_outreach.pdf. Template v3 (D-070): the Kelurahan letterhead image, "Jenis Outreach" left-aligned under the title, and page geometry measured from docs/reference/blank_outreach.pdf (A4; table 166 mm wide from 23.6 mm, rows 5 mm, Expenses on page 2). --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        @include('pdf.v5._carlito')
        @page { size: a4 portrait; margin: 25mm 20mm 20mm 23.6mm; }
        body { font-family: Carlito, Helvetica, Arial, sans-serif; font-size: 11pt; color: #000; line-height: 0.92; }
        /* The rule of the letterhead image lies 52.2 mm from the top, from 19.4 mm to 194 mm. */
        .kop { margin: -11.4mm 0 0 -13.7mm; height: 42.2mm; }
        .kop img { width: 184.4mm; height: 42.2mm; }
        h1 { text-align: center; font-size: 12pt; font-weight: bold; text-decoration: underline; margin: 0.6mm 0 0; }
        .type { margin: 4mm 0 0 2mm; }
        .opening { margin: 5mm 0 0 2mm; }
        h2 { font-size: 11pt; font-weight: normal; margin: 5mm 0 1.5mm 9.6mm; }
        h2.next-page { page-break-before: always; margin-top: 0; }
        table.rows { width: 166.2mm; border-collapse: collapse; }
        table.rows td { border: 0.75pt solid #000; padding: 0.2mm 1.2mm; vertical-align: top; line-height: 0.86; }
        /* A zero-height first row fixes the column widths of the source form. */
        table.rows tr.sizer td { height: 0; padding: 0; border: none; line-height: 0; font-size: 0; }
        td.colon { text-align: center; padding-left: 0; padding-right: 0; }
        tr.total td { font-weight: bold; }
        .narrative { margin: 9mm 0 0 9.6mm; }
        .narrative p { margin: 1mm 0 0; white-space: pre-line; }
        /* Two signing columns of the new Kelurahan form (D-078); the date stands above the Petugas column. */
        table.approval { width: 166.2mm; margin-top: 14mm; border-collapse: collapse; page-break-inside: avoid; }
        table.approval td { width: 50%; padding: 0; text-align: center; vertical-align: top; }
        table.approval p { margin: 0; }
        table.approval .space { height: 22mm; position: relative; }
        table.approval img { max-height: 22mm; max-width: 58mm; }
        table.approval .stamp { position: absolute; left: 6mm; top: -4mm; max-height: 28mm; max-width: 28mm; opacity: 0.85; }
        table.approval .name { font-weight: bold; text-decoration: underline; }
        .attachment { page-break-before: always; }
        .attachment h3 { font-size: 11pt; margin: 0 0 4mm; }
        .attachment img { max-width: 100%; max-height: 225mm; }
    </style>
</head>
<body>
    <div class="kop"><img src="{{ $kop }}" alt=""></div>

    <h1>{{ $document['title'] }}</h1>
    <p class="type">Jenis Outreach : {{ $document['type_label'] }}</p>

    <p class="opening">{{ $document['opening'] }}</p>

    @foreach ($document['sections'] as $index => $section)
        <h2 class="{{ $index === 2 ? 'next-page' : '' }}">{{ $section['title'] }}</h2>
        <table class="rows">
            <tr class="sizer"><td style="width: 7.8mm"></td><td style="width: 62.5mm"></td><td style="width: 5.7mm"></td><td style="width: 90.2mm"></td></tr>
            @foreach ($section['rows'] as $row)
                <tr class="{{ ($row['total'] ?? false) ? 'total' : '' }}">
                    <td class="no">{{ $row['no'] }}</td>
                    <td class="label">{{ $row['label'] }}</td>
                    <td class="colon">:</td>
                    <td>{{ $row['value'] }}</td>
                </tr>
            @endforeach
        </table>
    @endforeach

    @foreach ($document['narratives'] as $narrative)
        <div class="narrative">
            {{ $narrative['title'] }} :
            <p>{{ $narrative['value'] }}</p>
        </div>
    @endforeach

    {{-- Signing block (outreach.md 8.4, D-065, D-078): the Lurah column is filled at approval. --}}
    <table class="approval">
        <tr>
            <td></td>
            <td><p>Surabaya, {{ $approval['date'] ?? '' }}</p></td>
        </tr>
        <tr>
            <td>
                <p>Mengetahui,</p>
                <p>Lurah Manukan Kulon</p>
                <div class="space">
                    @if (! empty($approval['signature']))
                        <img src="{{ $approval['signature'] }}" alt="">
                    @endif
                    @if (! empty($approval['stamp']))
                        <img class="stamp" src="{{ $approval['stamp'] }}" alt="">
                    @endif
                </div>
                <p class="name">{{ mb_strtoupper($approval['name'] ?? '') }}</p>
                @if (! empty($approval['pangkat']))
                    <p>{{ $approval['pangkat'] }}</p>
                @endif
                <p>NIP. {{ $approval['nip'] ?? '' }}</p>
            </td>
            <td>
                <p>&nbsp;</p>
                <p>Petugas Outreach</p>
                <div class="space">
                    @if (! empty($petugas['signature']))
                        <img src="{{ $petugas['signature'] }}" alt="">
                    @endif
                </div>
                <p class="name">{{ $petugas['name'] }}</p>
            </td>
        </tr>
    </table>

    {{-- Attachments on their own pages; PDF attachments as a reference page (D-034). --}}
    @foreach ($document['attachments'] as $attachment)
        <div class="attachment">
            <h3>Lampiran: {{ $attachment['label'] }}</h3>
            @if ($attachment['is_image'])
                <img src="{{ $attachment['url'] }}" alt="">
            @else
                <p>Lampiran berupa berkas PDF dengan nama <strong>{{ $attachment['name'] }}</strong>.</p>
                <p>Berkas tersimpan sebagai lampiran Outreach dan tidak dicetak ulang di dokumen ini.</p>
            @endif
        </div>
    @endforeach
</body>
</html>
