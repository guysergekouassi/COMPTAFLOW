<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use ZipArchive;

/**
 * Produit un document Word (.docx) à partir du HTML simple du guide
 * (h2, h3, p, ul/ol/li, table, strong/em, div.gd-note|gd-astuce|gd-attention).
 * Construit directement le paquet OOXML avec ZipArchive, sans dépendance externe.
 */
class GuideWord
{
    private const BLEU = '1E40AF';

    /** Nombre de listes numérotées : chacune repart à 1 avec sa propre instance de numérotation. */
    private int $listesNumerotees = 0;

    public function generer(string $titre, string $sousTitre, string $html): string
    {
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?><div id="racine">' . $html . '</div>');
        libxml_clear_errors();
        $racine = (new DOMXPath($dom))->query('//div[@id="racine"]')->item(0);

        $corps = $this->paragraphe($this->run($titre, ['b' => true, 'sz' => 52, 'color' => self::BLEU]), ['align' => 'center', 'after' => 200, 'before' => 2400]);
        $corps .= $this->paragraphe($this->run($sousTitre, ['sz' => 24, 'color' => '64748B']), ['align' => 'center']);
        $corps .= '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
        $corps .= $this->paragraphe($this->run('Sommaire', ['b' => true, 'sz' => 32, 'color' => self::BLEU]), ['after' => 200]);
        $corps .= '<w:p><w:r><w:fldChar w:fldCharType="begin"/></w:r><w:r><w:instrText xml:space="preserve"> TOC \o "1-2" \h \z \u </w:instrText></w:r><w:r><w:fldChar w:fldCharType="separate"/></w:r><w:r><w:t>Clic droit puis « Mettre à jour les champs » pour afficher le sommaire.</w:t></w:r><w:r><w:fldChar w:fldCharType="end"/></w:r></w:p>';

        $premier = true;
        foreach ($racine->childNodes as $noeud) {
            if ($noeud instanceof DOMElement && $noeud->tagName === 'section') {
                $corps .= '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
                $premier = false;
                $corps .= $this->blocs($noeud);
            }
        }

        $sect = '<w:sectPr><w:headerReference w:type="default" r:id="rIdEntete"/><w:footerReference w:type="default" r:id="rIdPied"/>'
            . '<w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1300" w:right="1000" w:bottom="1200" w:left="1000" w:header="600" w:footer="600" w:gutter="0"/><w:titlePg/></w:sectPr>';

        $document = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<w:body>' . $corps . $sect . '</w:body></w:document>';

        $numerotation = $this->numerotation();
        $chemin = tempnam(sys_get_temp_dir(), 'guide') . '.docx';
        $zip = new ZipArchive();
        $zip->open($chemin, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', $this->typesContenu());
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $zip->addFromString('word/_rels/document.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rIdStyles" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '<Relationship Id="rIdNum" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/numbering" Target="numbering.xml"/>'
            . '<Relationship Id="rIdSettings" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/settings" Target="settings.xml"/>'
            . '<Relationship Id="rIdEntete" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/header" Target="header1.xml"/>'
            . '<Relationship Id="rIdPied" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/footer" Target="footer1.xml"/>'
            . '</Relationships>');
        $zip->addFromString('word/document.xml', $document);
        $zip->addFromString('word/styles.xml', $this->styles());
        $zip->addFromString('word/numbering.xml', $numerotation);
        $zip->addFromString('word/settings.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:settings xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:updateFields w:val="true"/></w:settings>');
        $zip->addFromString('word/header1.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:hdr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . $this->paragraphe($this->run("Flow Compta — Guide d'utilisation", ['sz' => 16, 'color' => self::BLEU]), ['bordure' => true]) . '</w:hdr>');
        $zip->addFromString('word/footer1.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:ftr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:p><w:pPr><w:jc w:val="right"/></w:pPr>' . $this->run('Page ', ['sz' => 16, 'color' => '64748B'])
            . '<w:r><w:rPr><w:sz w:val="16"/></w:rPr><w:fldChar w:fldCharType="begin"/></w:r><w:r><w:rPr><w:sz w:val="16"/></w:rPr><w:instrText xml:space="preserve"> PAGE </w:instrText></w:r><w:r><w:rPr><w:sz w:val="16"/></w:rPr><w:fldChar w:fldCharType="separate"/></w:r><w:r><w:rPr><w:sz w:val="16"/></w:rPr><w:t>1</w:t></w:r><w:r><w:rPr><w:sz w:val="16"/></w:rPr><w:fldChar w:fldCharType="end"/></w:r>'
            . $this->run(' / ', ['sz' => 16, 'color' => '64748B'])
            . '<w:r><w:rPr><w:sz w:val="16"/></w:rPr><w:fldChar w:fldCharType="begin"/></w:r><w:r><w:rPr><w:sz w:val="16"/></w:rPr><w:instrText xml:space="preserve"> NUMPAGES </w:instrText></w:r><w:r><w:rPr><w:sz w:val="16"/></w:rPr><w:fldChar w:fldCharType="separate"/></w:r><w:r><w:rPr><w:sz w:val="16"/></w:rPr><w:t>1</w:t></w:r><w:r><w:rPr><w:sz w:val="16"/></w:rPr><w:fldChar w:fldCharType="end"/></w:r>'
            . '</w:p></w:ftr>');
        $zip->close();

        return $chemin;
    }

    private function blocs(DOMNode $parent): string
    {
        $xml = '';
        foreach ($parent->childNodes as $n) {
            if (!$n instanceof DOMElement) {
                continue;
            }
            $classe = $n->getAttribute('class');
            switch ($n->tagName) {
                case 'h2':
                    $xml .= '<w:p><w:pPr><w:pStyle w:val="Titre1"/></w:pPr>' . $this->runs($n) . '</w:p>';
                    break;
                case 'h3':
                    $xml .= '<w:p><w:pPr><w:pStyle w:val="Titre2"/></w:pPr>' . $this->runs($n) . '</w:p>';
                    break;
                case 'p':
                    $xml .= $this->paragraphe($this->runs($n), ['after' => 120]);
                    break;
                case 'ul':
                case 'ol':
                    $numId = $n->tagName === 'ol' ? 2 + (++$this->listesNumerotees) : 1;
                    foreach ($n->getElementsByTagName('li') as $li) {
                        $xml .= '<w:p><w:pPr><w:numPr><w:ilvl w:val="0"/><w:numId w:val="' . $numId . '"/></w:numPr><w:spacing w:after="60"/></w:pPr>' . $this->runs($li) . '</w:p>';
                    }
                    break;
                case 'table':
                    $xml .= $this->tableau($n);
                    break;
                case 'div':
                    $fond = str_contains($classe, 'gd-attention') ? 'FFF7ED' : (str_contains($classe, 'gd-astuce') ? 'ECFDF5' : 'EFF6FF');
                    $trait = str_contains($classe, 'gd-attention') ? 'EA580C' : (str_contains($classe, 'gd-astuce') ? '059669' : '2563EB');
                    $xml .= '<w:p><w:pPr><w:pBdr><w:left w:val="single" w:sz="24" w:space="6" w:color="' . $trait . '"/></w:pBdr><w:shd w:val="clear" w:color="auto" w:fill="' . $fond . '"/><w:spacing w:before="120" w:after="120"/><w:ind w:left="120"/></w:pPr>' . $this->runs($n) . '</w:p>';
                    break;
            }
        }
        return $xml;
    }

    private function tableau(DOMElement $table): string
    {
        $xml = '<w:tbl><w:tblPr><w:tblW w:w="5000" w:type="pct"/><w:tblBorders>'
            . '<w:top w:val="single" w:sz="4" w:color="CBD5E1"/><w:left w:val="single" w:sz="4" w:color="CBD5E1"/><w:bottom w:val="single" w:sz="4" w:color="CBD5E1"/><w:right w:val="single" w:sz="4" w:color="CBD5E1"/><w:insideH w:val="single" w:sz="4" w:color="CBD5E1"/><w:insideV w:val="single" w:sz="4" w:color="CBD5E1"/>'
            . '</w:tblBorders><w:tblCellMar><w:left w:w="80" w:type="dxa"/><w:right w:w="80" w:type="dxa"/></w:tblCellMar></w:tblPr>';
        $i = 0;
        foreach ($table->getElementsByTagName('tr') as $tr) {
            $entete = $tr->getElementsByTagName('th')->length > 0;
            $xml .= '<w:tr>' . ($entete ? '<w:trPr><w:tblHeader/></w:trPr>' : '');
            foreach ($tr->childNodes as $cell) {
                if (!$cell instanceof DOMElement) {
                    continue;
                }
                $fond = $entete ? self::BLEU : ($i % 2 ? 'F1F5F9' : 'FFFFFF');
                $xml .= '<w:tc><w:tcPr><w:shd w:val="clear" w:color="auto" w:fill="' . $fond . '"/></w:tcPr><w:p><w:pPr><w:spacing w:before="40" w:after="40"/></w:pPr>'
                    . $this->runs($cell, $entete ? ['b' => true, 'color' => 'FFFFFF', 'sz' => 18] : ['sz' => 18]) . '</w:p></w:tc>';
            }
            $xml .= '</w:tr>';
            if (!$entete) {
                $i++;
            }
        }
        return $xml . '</w:tbl><w:p/>';
    }

    private function runs(DOMNode $n, array $style = []): string
    {
        $xml = '';
        foreach ($n->childNodes as $c) {
            if ($c->nodeType === XML_TEXT_NODE) {
                $texte = preg_replace('/\s+/u', ' ', $c->nodeValue);
                if ($texte !== '') {
                    $xml .= $this->run($texte, $style);
                }
            } elseif ($c instanceof DOMElement) {
                $s = $style;
                if (in_array($c->tagName, ['strong', 'b'], true)) {
                    $s['b'] = true;
                } elseif ($c->tagName === 'em') {
                    $s['i'] = true;
                } elseif (str_contains($c->getAttribute('class'), 'gd-chemin')) {
                    $s['b'] = true;
                    $s['color'] = self::BLEU;
                }
                $xml .= $this->runs($c, $s);
            }
        }
        return $xml;
    }

    private function run(string $texte, array $s = []): string
    {
        $rpr = (!empty($s['b']) ? '<w:b/>' : '') . (!empty($s['i']) ? '<w:i/>' : '')
            . (isset($s['color']) ? '<w:color w:val="' . $s['color'] . '"/>' : '')
            . (isset($s['sz']) ? '<w:sz w:val="' . $s['sz'] . '"/>' : '');
        return '<w:r>' . ($rpr ? "<w:rPr>$rpr</w:rPr>" : '') . '<w:t xml:space="preserve">' . htmlspecialchars($texte, ENT_XML1) . '</w:t></w:r>';
    }

    private function paragraphe(string $runs, array $o = []): string
    {
        $ppr = (isset($o['align']) ? '<w:jc w:val="' . $o['align'] . '"/>' : '')
            . (!empty($o['bordure']) ? '<w:pBdr><w:bottom w:val="single" w:sz="4" w:space="4" w:color="94A3B8"/></w:pBdr>' : '')
            . ((isset($o['after']) || isset($o['before'])) ? '<w:spacing w:before="' . ($o['before'] ?? 0) . '" w:after="' . ($o['after'] ?? 0) . '"/>' : '');
        return '<w:p>' . ($ppr ? "<w:pPr>$ppr</w:pPr>" : '') . $runs . '</w:p>';
    }

    private function typesContenu(): string
    {
        $m = 'application/vnd.openxmlformats-officedocument.wordprocessingml.';
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="' . $m . 'document.main+xml"/>'
            . '<Override PartName="/word/styles.xml" ContentType="' . $m . 'styles+xml"/>'
            . '<Override PartName="/word/numbering.xml" ContentType="' . $m . 'numbering+xml"/>'
            . '<Override PartName="/word/settings.xml" ContentType="' . $m . 'settings+xml"/>'
            . '<Override PartName="/word/header1.xml" ContentType="' . $m . 'header+xml"/>'
            . '<Override PartName="/word/footer1.xml" ContentType="' . $m . 'footer+xml"/>'
            . '</Types>';
    }

    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="Calibri" w:hAnsi="Calibri" w:cs="Calibri"/><w:sz w:val="21"/><w:lang w:val="fr-FR"/></w:rPr></w:rPrDefault></w:docDefaults>'
            . '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/></w:style>'
            . '<w:style w:type="paragraph" w:styleId="Titre1"><w:name w:val="heading 1"/><w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:pPr><w:keepNext/><w:pBdr><w:bottom w:val="single" w:sz="12" w:space="4" w:color="' . self::BLEU . '"/></w:pBdr><w:spacing w:after="200"/><w:outlineLvl w:val="0"/></w:pPr><w:rPr><w:b/><w:color w:val="' . self::BLEU . '"/><w:sz w:val="34"/></w:rPr></w:style>'
            . '<w:style w:type="paragraph" w:styleId="Titre2"><w:name w:val="heading 2"/><w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:pPr><w:keepNext/><w:spacing w:before="240" w:after="100"/><w:outlineLvl w:val="1"/></w:pPr><w:rPr><w:b/><w:color w:val="1E3A8A"/><w:sz w:val="26"/></w:rPr></w:style>'
            . '</w:styles>';
    }

    private function numerotation(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:numbering xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:abstractNum w:abstractNumId="0"><w:lvl w:ilvl="0"><w:start w:val="1"/><w:numFmt w:val="bullet"/><w:lvlText w:val="•"/><w:lvlJc w:val="left"/><w:pPr><w:ind w:left="720" w:hanging="360"/></w:pPr></w:lvl></w:abstractNum>'
            . '<w:abstractNum w:abstractNumId="1"><w:lvl w:ilvl="0"><w:start w:val="1"/><w:numFmt w:val="decimal"/><w:lvlText w:val="%1."/><w:lvlJc w:val="left"/><w:pPr><w:ind w:left="720" w:hanging="360"/></w:pPr></w:lvl></w:abstractNum>'
            . '<w:num w:numId="1"><w:abstractNumId w:val="0"/></w:num><w:num w:numId="2"><w:abstractNumId w:val="1"/></w:num>'
            . implode('', array_map(fn ($i) => '<w:num w:numId="' . (2 + $i) . '"><w:abstractNumId w:val="1"/><w:lvlOverride w:ilvl="0"><w:startOverride w:val="1"/></w:lvlOverride></w:num>', range(1, max(1, $this->listesNumerotees))))
            . '</w:numbering>';
    }
}
