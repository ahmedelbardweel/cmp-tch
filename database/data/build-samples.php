<?php

/*
 * Builds the sample files in resources/samples from computer_lessons.php:
 *   php database/data/build-samples.php <folder for the PDF sources>
 * "--documents" instead of the folder writes only the examples and the files of every subject.
 * A file whose words differ for a woman teacher is written again as <name>-f (see female_wording.php).
 * Word, PowerPoint and Excel files are written directly. Worksheets and quizzes are written as HTML pages
 * to be printed to PDF by a browser (msedge --headless --print-to-pdf).
 */
if (PHP_SAPI !== 'cli') {
    exit;
}

$out = dirname(__DIR__, 2).'/resources/samples';
$html = $argv[1] ?? sys_get_temp_dir();
@mkdir($out, 0755, true);
if (! str_starts_with($html, '--')) {
    @mkdir($html, 0755, true);
}

const SUBJECTS = ['DIG' => 'المهارات الرقمية', 'CS' => 'التقنية الرقمية', 'DATA' => 'علم البيانات', 'IOT' => 'إنترنت الأشياء', 'AI' => 'الذكاء الاصطناعي', 'CYB' => 'الأمن السيبراني', 'SWE' => 'هندسة البرمجيات', 'AIN' => 'المدخل إلى الذكاء الاصطناعي'];
const LETTERS = ['أ', 'ب', 'ج', 'د'];

$female = false;
$wording = require __DIR__.'/female_wording.php';

/** The sentence as it is, or in the woman's wording while her files are written */
function say(string $text): string
{
    global $female, $wording;

    return $female ? $wording($text) : $text;
}

/** @return array<string, mixed> what $make gives for each ending of the file name; the woman's only when it differs */
function versions(callable $make): array
{
    global $female;
    $both = ['' => $make()];
    $female = true;
    $hers = $make();
    $female = false;

    return $hers === $both[''] ? $both : $both + ['-f' => $hers];
}

/** Splits a sentence into [text, isCode]: code and Latin words must keep their left-to-right order. */
function parts(string $text): array
{
    $code = '/((?:[A-Za-z_]\w*(?:\[\d+\])? = )?[A-Za-z_][\w.]*\((?:[^()]|\([^()]*\))*\)|\w+ = "[^"]*"|\w+ = \[[^\]]*\]|for \w+ in [^:]+:|<(?:p)>[^<]*<\/p>|<[^>]+>|\[[^\]\x{0600}-\x{06FF}]*\]|[A-Za-z0-9_#"][A-Za-z0-9_ .,:+*%=>!"\'\/\[\]()-]*[A-Za-z0-9_"\]):%]|[A-Za-z0-9#])/u';
    $found = [];
    foreach (preg_split($code, $text, -1, PREG_SPLIT_DELIM_CAPTURE) as $i => $piece) {
        if ($piece !== '') {
            $found[] = [$piece, $i % 2 === 1];
        }
    }

    return $found;
}

/** A model answer may be a program: [line, isCode] for each of its lines */
function codeLines(string $text): array
{
    return array_map(fn ($line) => [$line, str_contains($text, "\n") && preg_match('/^\s*[A-Za-z<]/', $line) === 1], explode("\n", $text));
}

function x(string $s): string
{
    return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

// ---------------------------------------------------------------- Word

function wRun(string $text, bool $bold, int $size, string $color, bool $ltr): string
{
    $font = $ltr ? 'Consolas' : 'Arial';

    return '<w:r><w:rPr><w:rFonts w:ascii="'.$font.'" w:hAnsi="'.$font.'" w:cs="Arial"/>'.($bold ? '<w:b/><w:bCs/>' : '')
        .'<w:color w:val="'.$color.'"/><w:sz w:val="'.$size.'"/><w:szCs w:val="'.$size.'"/>'.($ltr ? '' : '<w:rtl/>').'</w:rPr><w:t xml:space="preserve">'.x($text).'</w:t></w:r>';
}

function wPara(string $text, bool $bold = false, int $size = 24, string $color = '1F2A2A', int $after = 100, string $align = 'left'): string
{
    $runs = '';
    foreach (parts(say($text)) as [$piece, $ltr]) {
        $run = wRun($piece, $bold, $size, $color, $ltr);
        $runs .= $ltr ? '<w:dir w:val="ltr">'.$run.'</w:dir>' : $run;
    }

    return '<w:p><w:pPr><w:bidi/><w:spacing w:after="'.$after.'"/><w:jc w:val="'.$align.'"/></w:pPr>'.$runs.'</w:p>';
}

function wAnswer(string $text): string
{
    if (! str_contains($text, "\n")) {
        return wPara('إجابة متوقعة: '.$text, color: '5A6767');
    }

    $b = wPara('إجابة متوقعة:', color: '5A6767');
    foreach (codeLines($text) as [$line, $code]) {
        $b .= $code ? '<w:p><w:pPr><w:spacing w:after="0"/></w:pPr>'.wRun($line, false, 22, '1F2A2A', true).'</w:p>' : wPara($line, color: '5A6767');
    }

    return $b;
}

/** @param list<list<string>> $rows */
function wTable(array $rows, array $widths, bool $head = true): string
{
    $t = '<w:tbl><w:tblPr><w:bidiVisual/><w:tblW w:w="'.array_sum($widths).'" w:type="dxa"/><w:tblBorders>';
    foreach (['top', 'left', 'bottom', 'right', 'insideH', 'insideV'] as $side) {
        $t .= '<w:'.$side.' w:val="single" w:sz="4" w:space="0" w:color="B8C2C2"/>';
    }
    $t .= '</w:tblBorders><w:tblCellMar><w:top w:w="80" w:type="dxa"/><w:left w:w="110" w:type="dxa"/><w:bottom w:w="60" w:type="dxa"/><w:right w:w="110" w:type="dxa"/></w:tblCellMar></w:tblPr><w:tblGrid>';
    foreach ($widths as $w) {
        $t .= '<w:gridCol w:w="'.$w.'"/>';
    }
    $t .= '</w:tblGrid>';
    foreach ($rows as $r => $row) {
        $t .= '<w:tr>';
        foreach ($row as $c => $cell) {
            $strong = $head && $r === 0;
            $t .= '<w:tc><w:tcPr><w:tcW w:w="'.$widths[$c].'" w:type="dxa"/>'.($strong ? '<w:shd w:val="clear" w:color="auto" w:fill="E6ECEB"/>' : '').'</w:tcPr>'.wPara($cell, $strong || (! $head && $c % 2 === 0), 22, '1F2A2A', 0).'</w:tc>';
        }
        $t .= '</w:tr>';
    }

    return $t.'</w:tbl>'.wPara('', after: 60);
}

function zipFile(string $path, array $files): void
{
    @unlink($path);
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE);
    foreach ($files as $name => $content) {
        $dom = new DOMDocument;
        if (! $dom->loadXML($content)) {
            exit("Broken XML in $path: $name\n");
        }
        $zip->addFromString($name, $content);
        $zip->setMtimeName($name, 1767225600);
    }
    $zip->close();
}

const XML = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n";
const REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
const PKG = 'http://schemas.openxmlformats.org/package/2006/relationships';

function docx(string $path, string $body): void
{
    $w = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"';
    zipFile($path, [
        '[Content_Types].xml' => XML.'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>',
        '_rels/.rels' => XML.'<Relationships xmlns="'.PKG.'"><Relationship Id="rId1" Type="'.REL.'/officeDocument" Target="word/document.xml"/></Relationships>',
        'word/document.xml' => XML.'<w:document '.$w.'><w:body>'.$body.'<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1000" w:right="1000" w:bottom="1000" w:left="1000" w:header="500" w:footer="500" w:gutter="0"/><w:bidi/></w:sectPr></w:body></w:document>',
    ]);
}

function lessonPlan(array $l): string
{
    $h = fn ($t) => wPara($t, true, 27, '2F5D5B', 80);
    $b = wPara('تحضير درس: '.$l['lesson'], true, 36, '2F5D5B', 160, 'center');
    $b .= wTable([
        ['المادة', SUBJECTS[$l['subject']], 'الصف', $l['grade']],
        ['المعلم', '', 'التاريخ', ''],
        ['زمن الحصة', '45 دقيقة', 'الفصل', $l['semester'] === 1 ? 'الأول' : 'الثاني'],
    ], [1500, 3400, 1500, 3400], false);
    $b .= $h('نواتج التعلم');
    foreach ($l['goals'] as $i => $goal) {
        $b .= wPara(($i + 1).'. '.$goal);
    }
    $b .= $h('التهيئة (5 دقائق)').wPara($l['intro']).$h('عرض الدرس (20 دقيقة)');
    $b .= wTable([['الفكرة', 'الشرح'], ...$l['ideas']], [2600, 7200]);
    $b .= $h('النشاط (12 دقيقة): '.say($l['activity'][0]));
    foreach ($l['activity'][1] as $i => $step) {
        $b .= wPara(($i + 1).'. '.$step);
    }
    $b .= $h('التقويم الختامي (5 دقائق)').wPara($l['essay'][0]).wAnswer($l['essay'][1]);
    $b .= $h('الواجب والتمايز (3 دقائق)')
        .wPara('الواجب: حل أسئلة الاختيار من متعدد في الاختبار القصير.')
        .wPara('للمتقدمين: ابتكر سؤالًا جديدًا عن الدرس مع إجابته. ولمن يحتاج إلى دعم: أعد النشاط مع زميل خطوة بخطوة.');

    return $b;
}

/** A document of example_files.php */
function example(string $title, array $blocks, string $for = 'المهارات الرقمية | الأول المتوسط | الفصل الأول'): string
{
    $b = wPara($title, true, 36, '2F5D5B', 60, 'center').wPara($for, false, 22, '5A6767', 200, 'center');
    foreach ($blocks as $block) {
        if (is_string($block)) {
            // A line of code reads from left to right
            $b .= preg_match('/^[a-z]+(\(| = )/', $block) ? '<w:p><w:pPr><w:spacing w:after="40"/></w:pPr>'.wRun($block, false, 22, '1F2A2A', true).'</w:p>' : wPara($block);
        } elseif ($block[0] === '#') {
            $b .= wPara($block[1], true, 27, '2F5D5B', 80);
        } elseif ($block[0] === 'table') {
            // A form of two columns has its labels at the side instead of on top
            $b .= wTable($block[1], $block[2], count($block[2]) > 2 || $block[1][0][1] !== '');
        } else {
            foreach ($block as $i => $line) {
                $b .= wPara(($i + 1).'. '.$line);
            }
        }
    }

    return $b;
}

// ---------------------------------------------------------------- PowerPoint

function pText(string $text, int $size, string $color, bool $bold = false, string $align = 'r'): string
{
    $line = '';
    foreach (parts(say($text)) as [$piece, $ltr]) {
        // Marks around code keep its order inside an Arabic line
        $line .= $ltr ? "\u{202A}".$piece."\u{202C}" : $piece;
    }

    return '<a:p><a:pPr algn="'.$align.'" rtl="1"><a:spcAft><a:spcPts val="900"/></a:spcAft><a:buNone/></a:pPr><a:r><a:rPr lang="ar-SA" sz="'.($size * 100).'"'.($bold ? ' b="1"' : '').' dirty="0"><a:solidFill><a:srgbClr val="'.$color.'"/></a:solidFill><a:latin typeface="Arial"/><a:cs typeface="Arial"/></a:rPr><a:t>'.x($line).'</a:t></a:r></a:p>';
}

function pBox(int $id, string $paragraphs, array $at, ?string $fill = null, string $anchor = 't'): string
{
    [$left, $top, $width, $height] = array_map(fn ($cm) => (int) round($cm * 360000), $at);

    return '<p:sp><p:nvSpPr><p:cNvPr id="'.$id.'" name="Text '.$id.'"/><p:cNvSpPr txBox="1"/><p:nvPr/></p:nvSpPr><p:spPr><a:xfrm><a:off x="'.$left.'" y="'.$top.'"/><a:ext cx="'.$width.'" cy="'.$height.'"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom>'
        .($fill ? '<a:solidFill><a:srgbClr val="'.$fill.'"/></a:solidFill>' : '<a:noFill/>').'</p:spPr><p:txBody><a:bodyPr wrap="square" lIns="180000" tIns="90000" rIns="180000" bIns="90000" anchor="'.$anchor.'"><a:normAutofit/></a:bodyPr><a:lstStyle/>'.$paragraphs.'</p:txBody></p:sp>';
}

const NS = 'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="'.REL.'" xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main"';
const TREE = '<p:nvGrpSpPr><p:cNvPr id="1" name=""/><p:cNvGrpSpPr/><p:nvPr/></p:nvGrpSpPr><p:grpSpPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/><a:chOff x="0" y="0"/><a:chExt cx="0" cy="0"/></a:xfrm></p:grpSpPr>';

/** @param list<array{shapes:string, bg:string}> $slides */
function pptx(string $path, array $slides): void
{
    $rels = fn (array $r) => XML.'<Relationships xmlns="'.PKG.'">'.implode('', array_map(fn ($id, $v) => '<Relationship Id="'.$id.'" Type="'.REL.'/'.$v[0].'" Target="'.$v[1].'"/>', array_keys($r), $r)).'</Relationships>';
    $type = 'application/vnd.openxmlformats-officedocument.presentationml.';
    $types = $ids = '';
    $presRels = ['rId1' => ['slideMaster', 'slideMasters/slideMaster1.xml']];
    $files = [];
    foreach ($slides as $i => $s) {
        $n = $i + 1;
        $types .= '<Override PartName="/ppt/slides/slide'.$n.'.xml" ContentType="'.$type.'slide+xml"/>';
        $ids .= '<p:sldId id="'.(255 + $n).'" r:id="rId'.($n + 1).'"/>';
        $presRels['rId'.($n + 1)] = ['slide', "slides/slide$n.xml"];
        $files["ppt/slides/slide$n.xml"] = XML.'<p:sld '.NS.'><p:cSld><p:bg><p:bgPr><a:solidFill><a:srgbClr val="'.$s['bg'].'"/></a:solidFill><a:effectLst/></p:bgPr></p:bg><p:spTree>'.TREE.$s['shapes'].'</p:spTree></p:cSld><p:clrMapOvr><a:masterClrMapping/></p:clrMapOvr></p:sld>';
        $files["ppt/slides/_rels/slide$n.xml.rels"] = $rels(['rId1' => ['slideLayout', '../slideLayouts/slideLayout1.xml']]);
    }
    $presRels['rId'.(count($slides) + 2)] = ['theme', 'theme/theme1.xml'];

    $colors = '';
    foreach (['dk1' => '1F2A2A', 'lt1' => 'FFFFFF', 'dk2' => '2F5D5B', 'lt2' => 'E6ECEB', 'accent1' => '2F5D5B', 'accent2' => 'A65F13', 'accent3' => '5F8583', 'accent4' => 'D98B34', 'accent5' => '3E7C59', 'accent6' => '7A8787', 'hlink' => '2F5D5B', 'folHlink' => '5A6767'] as $k => $v) {
        $colors .= "<a:$k><a:srgbClr val=\"$v\"/></a:$k>";
    }
    $font = '<a:latin typeface="Arial"/><a:ea typeface=""/><a:cs typeface="Arial"/>';
    $fill = '<a:solidFill><a:schemeClr val="phClr"/></a:solidFill>';
    $line = '<a:ln w="9525">'.$fill.'</a:ln>';
    $effect = '<a:effectStyle><a:effectLst/></a:effectStyle>';

    zipFile($path, [
        '[Content_Types].xml' => XML.'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/ppt/presentation.xml" ContentType="'.$type.'presentation.main+xml"/><Override PartName="/ppt/slideMasters/slideMaster1.xml" ContentType="'.$type.'slideMaster+xml"/><Override PartName="/ppt/slideLayouts/slideLayout1.xml" ContentType="'.$type.'slideLayout+xml"/><Override PartName="/ppt/theme/theme1.xml" ContentType="application/vnd.openxmlformats-officedocument.theme+xml"/>'.$types.'</Types>',
        '_rels/.rels' => $rels(['rId1' => ['officeDocument', 'ppt/presentation.xml']]),
        'ppt/presentation.xml' => XML.'<p:presentation '.NS.' rtl="1"><p:sldMasterIdLst><p:sldMasterId id="2147483648" r:id="rId1"/></p:sldMasterIdLst><p:sldIdLst>'.$ids.'</p:sldIdLst><p:sldSz cx="12192000" cy="6858000"/><p:notesSz cx="6858000" cy="9144000"/></p:presentation>',
        'ppt/_rels/presentation.xml.rels' => $rels($presRels),
        'ppt/slideMasters/slideMaster1.xml' => XML.'<p:sldMaster '.NS.'><p:cSld><p:bg><p:bgPr><a:solidFill><a:srgbClr val="FFFFFF"/></a:solidFill><a:effectLst/></p:bgPr></p:bg><p:spTree>'.TREE.'</p:spTree></p:cSld><p:clrMap bg1="lt1" tx1="dk1" bg2="lt2" tx2="dk2" accent1="accent1" accent2="accent2" accent3="accent3" accent4="accent4" accent5="accent5" accent6="accent6" hlink="hlink" folHlink="folHlink"/><p:sldLayoutIdLst><p:sldLayoutId id="2147483649" r:id="rId1"/></p:sldLayoutIdLst><p:txStyles><p:titleStyle/><p:bodyStyle/><p:otherStyle/></p:txStyles></p:sldMaster>',
        'ppt/slideMasters/_rels/slideMaster1.xml.rels' => $rels(['rId1' => ['slideLayout', '../slideLayouts/slideLayout1.xml'], 'rId2' => ['theme', '../theme/theme1.xml']]),
        'ppt/slideLayouts/slideLayout1.xml' => XML.'<p:sldLayout '.NS.' type="blank" preserve="1"><p:cSld name="Blank"><p:spTree>'.TREE.'</p:spTree></p:cSld><p:clrMapOvr><a:masterClrMapping/></p:clrMapOvr></p:sldLayout>',
        'ppt/slideLayouts/_rels/slideLayout1.xml.rels' => $rels(['rId1' => ['slideMaster', '../slideMasters/slideMaster1.xml']]),
        'ppt/theme/theme1.xml' => XML.'<a:theme xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" name="Lesson"><a:themeElements><a:clrScheme name="Lesson">'.$colors.'</a:clrScheme><a:fontScheme name="Lesson"><a:majorFont>'.$font.'</a:majorFont><a:minorFont>'.$font.'</a:minorFont></a:fontScheme><a:fmtScheme name="Lesson"><a:fillStyleLst>'.str_repeat($fill, 3).'</a:fillStyleLst><a:lnStyleLst>'.str_repeat($line, 3).'</a:lnStyleLst><a:effectStyleLst>'.str_repeat($effect, 3).'</a:effectStyleLst><a:bgFillStyleLst>'.str_repeat($fill, 3).'</a:bgFillStyleLst></a:fmtScheme></a:themeElements></a:theme>',
        ...$files,
    ]);
}

/** One sheet from right to left: a cell is a text, a number or "=formula"; the first row of the table stands out */
function xlsx(string $path, array $rows, array $widths, int $headRow): void
{
    $data = '';
    foreach ($rows as $r => $row) {
        $data .= '<row r="'.($r + 1).'">';
        foreach ($row as $c => $cell) {
            $style = $r === 0 ? 2 : ($r === $headRow ? 1 : 0);
            $at = 'r="'.(chr(65 + $c)).($r + 1).'" s="'.$style.'"';
            $data .= match (true) {
                is_string($cell) && str_starts_with($cell, '=') => '<c '.$at.'><f>'.x(substr($cell, 1)).'</f></c>',
                is_string($cell) => $cell === '' ? '<c '.$at.'/>' : '<c '.$at.' t="inlineStr"><is><t>'.x($cell).'</t></is></c>',
                default => '<c '.$at.'><v>'.$cell.'</v></c>',
            };
        }
        $data .= '</row>';
    }
    $cols = implode('', array_map(fn ($w, $i) => '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.$w.'" customWidth="1"/>', $widths, array_keys($widths)));
    $main = 'xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"';
    $type = 'application/vnd.openxmlformats-officedocument.spreadsheetml.';
    $line = '<left style="thin"><color rgb="FFB8C2C2"/></left><right style="thin"><color rgb="FFB8C2C2"/></right><top style="thin"><color rgb="FFB8C2C2"/></top><bottom style="thin"><color rgb="FFB8C2C2"/></bottom><diagonal/>';
    zipFile($path, [
        '[Content_Types].xml' => XML.'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="'.$type.'sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="'.$type.'worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="'.$type.'styles+xml"/></Types>',
        '_rels/.rels' => XML.'<Relationships xmlns="'.PKG.'"><Relationship Id="rId1" Type="'.REL.'/officeDocument" Target="xl/workbook.xml"/></Relationships>',
        'xl/workbook.xml' => XML.'<workbook '.$main.' xmlns:r="'.REL.'"><sheets><sheet name="الورقة 1" sheetId="1" r:id="rId1"/></sheets><calcPr calcId="0" fullCalcOnLoad="1"/></workbook>',
        'xl/_rels/workbook.xml.rels' => XML.'<Relationships xmlns="'.PKG.'"><Relationship Id="rId1" Type="'.REL.'/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="'.REL.'/styles" Target="styles.xml"/></Relationships>',
        'xl/styles.xml' => XML.'<styleSheet '.$main.'><fonts count="3"><font><sz val="11"/><name val="Arial"/></font><font><b/><sz val="11"/><name val="Arial"/></font><font><b/><sz val="15"/><color rgb="FF2F5D5B"/><name val="Arial"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE6ECEB"/></patternFill></fill></fills><borders count="2"><border/><border>'.$line.'</border></borders><cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="3"><xf fontId="0" fillId="0" borderId="1" applyBorder="1"/><xf fontId="1" fillId="2" borderId="1" applyFont="1" applyFill="1" applyBorder="1"/><xf fontId="2" fillId="0" borderId="0" applyFont="1"/></cellXfs></styleSheet>',
        'xl/worksheets/sheet1.xml' => XML.'<worksheet '.$main.'><sheetViews><sheetView rightToLeft="1" workbookViewId="0"/></sheetViews><cols>'.$cols.'</cols><sheetData>'.$data.'</sheetData></worksheet>',
    ]);
}

/** Records and analysis: an empty form that calculates by itself */
function sheets(string $out): void
{
    $side = [['عدد الطلاب', '=COUNT(C4:C43)'], ['متوسط الدرجات', '=IFERROR(ROUND(AVERAGE(C4:C43),1),"")'], ['أعلى درجة', '=IF(COUNT(C4:C43)=0,"",MAX(C4:C43))'], ['أقل درجة', '=IF(COUNT(C4:C43)=0,"",MIN(C4:C43))'],
        ['90 فأكثر', '=COUNTIF(C4:C43,">=90")'], ['من 80 إلى أقل من 90', '=COUNTIFS(C4:C43,">=80",C4:C43,"<90")'], ['من 65 إلى أقل من 80', '=COUNTIFS(C4:C43,">=65",C4:C43,"<80")'], ['من 50 إلى أقل من 65', '=COUNTIFS(C4:C43,">=50",C4:C43,"<65")'], ['أقل من 50', '=COUNTIF(C4:C43,"<50")']];
    $rows = [['تحليل نتائج الاختبار'], ['اكتب الأسماء والدرجات من 100، وتُحسب النتائج وحدها.'], ['م', 'اسم الطالب', 'الدرجة', '', 'البند', 'النتيجة']];
    foreach (range(1, 40) as $i) {
        $rows[] = [$i, '', '', '', ...($side[$i - 1] ?? [])];
    }
    xlsx("$out/tool-results-analysis.xlsx", $rows, [5, 32, 10, 4, 26, 12], 2);

    $letters = range('C', 'L');
    $rows = [['تحليل فقرات الاختبار'], ['اكتب 1 للإجابة الصحيحة و0 للخاطئة. السهولة: نسبة من أجابوا. التمييز: كلما اقترب من 1 ميّز السؤال بين المستويات.'], ['م', 'اسم الطالب', ...array_map(fn ($n) => "س$n", range(1, 10)), 'المجموع']];
    foreach (range(4, 33) as $r) {
        $rows[] = [$r - 3, '', ...array_fill(0, 10, ''), "=IF(COUNT(C$r:L$r)=0,\"\",SUM(C$r:L$r))"];
    }
    $rows[] = ['', 'معامل السهولة', ...array_map(fn ($c) => "=IFERROR(ROUND(AVERAGE({$c}4:{$c}33),2),\"\")", $letters), ''];
    $rows[] = ['', 'معامل التمييز', ...array_map(fn ($c) => "=IFERROR(ROUND(CORREL({$c}4:{$c}33,M4:M33),2),\"\")", $letters), ''];
    xlsx("$out/tool-item-analysis.xlsx", $rows, [5, 28, ...array_fill(0, 10, 6), 10], 2);

    $rows = [['سجل التعلم النشط'], ['اكتب 0 أو 1 أو 2 لكل نشاط: لم يشارك، شارك، شارك وتميّز.'], ['م', 'اسم الطالب', ...array_map(fn ($n) => "نشاط $n", range(1, 8)), 'المجموع']];
    foreach (range(4, 43) as $r) {
        $rows[] = [$r - 3, '', ...array_fill(0, 8, ''), "=IF(COUNT(C$r:J$r)=0,\"\",SUM(C$r:J$r))"];
    }
    xlsx("$out/tool-active-record.xlsx", $rows, [5, 30, ...array_fill(0, 8, 9), 10], 2);
}

/** Five documents of a subject, written from its units: [file, document] */
function subjectFiles(array $c, int $i): array
{
    [$grade, , $semester, $subject, $units] = $c;
    $for = SUBJECTS[$subject].' | '.$grade.' | '.($semester === 1 ? 'الفصل الأول' : 'الفصل الثاني');
    $note = 'الموضوعات مقترحة. راجعها مع كتاب هذا العام وتقويم إدارتك، ثم عدّلها.';
    $week = 1;
    $plan = [['الأسابيع', 'الوحدة', 'الدروس'], ['1', 'التهيئة', 'قواعد المعمل والاختبار التشخيصي']];
    $weeks = [['الأسبوع', 'الموضوع', 'النشاط', 'الواجب'], ['1', 'التهيئة والاختبار التشخيصي', 'التعريف بقواعد المعمل', '']];
    $content = [['الوحدة', 'الدروس', 'ما يخرج به الطالب']];
    $skills = [['م', 'المهارة', 'متقن', 'غير متقن']];
    $spec = [['الوحدة', 'عدد الدروس', 'الوزن', 'تذكر وفهم', 'تطبيق', 'تفكير أعلى']];
    $all = array_sum(array_map('count', $units));
    $left = 100;
    foreach ($units as $unit => $lessons) {
        $from = $week + 1;
        foreach ($lessons as $n => $lesson) {
            $weeks[] = [(string) ++$week, $lesson, 'تطبيق عملي على الجهاز', $n === count($lessons) - 1 ? 'مراجعة الوحدة' : 'ورقة عمل'];
            $skills[] = [(string) count($skills), $lesson, '', ''];
        }
        $plan[] = ["$from - $week", $unit, implode('، ', $lessons)];
        $content[] = [$unit, implode('، ', $lessons), ''];
        $weight = $unit === array_key_last($units) ? $left : (int) round(count($lessons) / $all * 100);
        $left -= $weight;
        $spec[] = [$unit, (string) count($lessons), "$weight%", '', '', ''];
    }
    $plan[] = [($week + 1).' وما بعده', 'المراجعة', 'مراجعة عامة، والاختبار العملي، والاختبار النهائي'];
    $weeks[] = [(string) ($week + 1), 'المراجعة العامة', 'حل نموذج اختبار', ''];
    $id = sprintf('subject-%02d', $i + 1);

    return [
        "$id-curriculum-plan" => example('توزيع المنهج', [['table', $plan, [1700, 3000, 5100]], $note], $for),
        "$id-weekly-plan" => example('الخطة الأسبوعية للفصل كله', [['table', $weeks, [1200, 4000, 2700, 1900]], $note], $for),
        "$id-content-plan" => example('خطوط المحتوى', [['table', $content, [2600, 4400, 2800]], $note], $for),
        "$id-basic-skills" => example('قائمة المهارات الأساسية', [['table', $skills, [800, 5800, 1600, 1600]], $note], $for),
        "$id-final-exam" => example('جدول مواصفات الاختبار النهائي', ['الوزن محسوب من عدد الدروس. اكتب عدد الأسئلة في كل مستوى، ثم ابنِ اختبارك عليه.', ['table', $spec, [3000, 1300, 1200, 1500, 1300, 1500]], $note], $for),
    ];
}

/** An electronic portfolio: the teacher writes in every slide */
function portfolio(): array
{
    $page = fn (string $title, string $text) => ['bg' => 'FFFFFF', 'shapes' => pBox(2, pText($title, 32, '2F5D5B', true), [1.5, 1, 30.8, 2.2], null, 'ctr').pBox(3, implode('', array_map(fn ($t) => pText($t, 24, '1F2A2A'), explode("\n", $text))), [1.5, 4, 30.8, 13.2])];

    return [
        ['bg' => '2F5D5B', 'shapes' => pBox(2, pText('ملف الإنجاز الإلكتروني', 48, 'FFFFFF', true), [1.5, 5.5, 30.8, 4], null, 'b').pBox(3, pText('اسم المعلم | المدرسة | العام الدراسي', 24, 'E6ECEB'), [1.5, 10, 30.8, 2])],
        $page('السيرة الذاتية', "المؤهل والتخصص:\nسنوات الخبرة:\nرقم الرخصة المهنية:"),
        $page('رؤيتي ورسالتي', "اكتب جملتين: ماذا تريد أن يتقن طلابك؟ وكيف تساعدهم؟"),
        $page('التخطيط', "أضف صورة من تحضير درس.\nأضف رابط توزيع المنهج."),
        $page('التنفيذ', "أضف صور الأنشطة دون إظهار وجوه الطلاب.\nاكتب أثر النشاط في سطر واحد."),
        $page('التقويم', "أضف نموذج اختبار وتحليل نتائجه.\nاكتب ما غيّرته بعد التحليل."),
        $page('النمو المهني', "الدورات: الاسم، والجهة، والساعات.\nالزيارات المتبادلة ومجتمعات التعلم."),
        $page('المبادرات وخدمة المجتمع', "اسم المبادرة:\nالمستفيدون:\nالنتيجة:"),
    ];
}

function slides(array $l): array
{
    $dark = '2F5D5B';
    $page = fn (string $title, string $body) => ['bg' => 'FFFFFF', 'shapes' => pBox(2, pText($title, 32, $dark, true), [1.5, 1, 30.8, 2.2], null, 'ctr').pBox(3, $body, [1.5, 4, 30.8, 13.2])];
    $list = fn (array $items, int $size = 24) => implode('', array_map(fn ($i, $t) => pText(($i + 1).'. '.$t, $size, '1F2A2A'), array_keys($items), $items));

    $s = [
        ['bg' => $dark, 'shapes' => pBox(2, pText($l['lesson'], 48, 'FFFFFF', true), [1.5, 5.5, 30.8, 4], null, 'b').pBox(3, pText(SUBJECTS[$l['subject']].' | '.$l['grade'], 24, 'E6ECEB'), [1.5, 10, 30.8, 2])],
        $page('ماذا سنتعلم؟', $list($l['goals'])),
        $page('لنفكر معًا', pText($l['intro'], 28, '1F2A2A')),
    ];
    foreach ($l['ideas'] as [$title, $text]) {
        $s[] = $page($title, pText($text, 30, '1F2A2A'));
    }
    $s[] = $page('نشاط: '.$l['activity'][0], $list($l['activity'][1]));
    [$q, $choices, $right] = $l['mcq'][0];
    $s[] = $page('تحقق من فهمك', pText($q, 28, '1F2A2A', true).implode('', array_map(fn ($i, $c) => pText(LETTERS[$i].') '.$c, 24, '1F2A2A'), array_keys($choices), $choices)));
    $s[] = $page('الإجابة', pText($choices[$right], 32, 'A65F13', true).pText('سؤال للنقاش: '.$l['essay'][0], 24, '1F2A2A'));

    return $s;
}

// ---------------------------------------------------------------- PDF sources

function h(string $text): string
{
    $line = '';
    foreach (parts(say($text)) as [$piece, $ltr]) {
        $line .= $ltr ? '<bdi dir="ltr">'.htmlspecialchars($piece).'</bdi>' : htmlspecialchars($piece);
    }

    return $line;
}

function answer(string $text): string
{
    return implode('', array_map(fn ($l) => $l[1] ? '<pre dir="ltr">'.htmlspecialchars($l[0]).'</pre>' : '<p>'.h($l[0]).'</p>', codeLines($text)));
}

function pageHtml(string $title, array $l, string $body): string
{
    return '<!DOCTYPE html><html lang="ar" dir="rtl"><meta charset="utf-8"><title>'.htmlspecialchars($title).'</title><style>
@page{size:A4;margin:16mm}*{box-sizing:border-box}body{font:14px/1.9 "Segoe UI",Tahoma,sans-serif;color:#1f2a2a;margin:0}
h1{font-size:23px;margin:0;color:#2f5d5b}h2{font-size:16px;margin:20px 0 6px;color:#2f5d5b}
.top{border-bottom:2px solid #2f5d5b;padding-bottom:10px;margin-bottom:12px}.top p{margin:2px 0;color:#5a6767}
.name{display:flex;gap:28px;margin-bottom:8px}.name span{flex:1;border-bottom:1px dotted #7a8787}
ol{margin:4px 0;padding-inline-start:22px}li{margin-bottom:8px;break-inside:avoid}.choices{display:grid;grid-template-columns:1fr 1fr;gap:2px 20px}
.line{border-bottom:1px dotted #7a8787;height:28px}table{width:100%;border-collapse:collapse}td{border:1px solid #b8c2c2;padding:7px 10px;vertical-align:top}td:first-child{width:28%;font-weight:600;background:#eef2f1}
pre{margin:0;padding:0 12px;background:#eef2f1;font:14px/1.9 Consolas,monospace}.key{break-before:page}bdi{font-family:Consolas,monospace;font-size:.95em}</style>
<div class="top"><h1>'.h($title).'</h1><p>'.SUBJECTS[$l['subject']].' · '.$l['grade'].'</p></div>'.$body.'</html>';
}

function worksheet(array $l): string
{
    $b = '<div class="name"><span>الاسم:</span><span>الشعبة:</span><span>التاريخ:</span></div><h2>'.h('تذكّر').'</h2><table>';
    foreach ($l['ideas'] as [$k, $v]) {
        $b .= '<tr><td>'.h($k).'</td><td>'.h($v).'</td></tr>';
    }
    $b .= '</table><h2>النشاط: '.h($l['activity'][0]).'</h2><ol>';
    foreach ($l['activity'][1] as $step) {
        $b .= '<li>'.h($step).'<div class="line"></div><div class="line"></div></li>';
    }

    return $b.'</ol><h2>'.h('أجب بأسلوبك').'</h2><p>'.h($l['essay'][0]).'</p>'.str_repeat('<div class="line"></div>', 3);
}

function quiz(array $l): string
{
    $b = '<div class="name"><span>الاسم:</span><span>الشعبة:</span><span>الدرجة: &nbsp;&nbsp;&nbsp; / 10</span></div><h2>'.h('السؤال الأول: اختر الإجابة الصحيحة (6 درجات)').'</h2><ol>';
    foreach ($l['mcq'] as [$q, $choices]) {
        $b .= '<li>'.h($q).'<div class="choices">'.implode('', array_map(fn ($i, $c) => '<span>'.LETTERS[$i].') '.h($c).'</span>', array_keys($choices), $choices)).'</div></li>';
    }
    $b .= '</ol><h2>'.h('السؤال الثاني: ضع كلمة صواب أو خطأ (درجتان)').'</h2><ol>';
    foreach ($l['tf'] as [$t]) {
        $b .= '<li>'.h($t).' ( &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; )</li>';
    }
    $b .= '</ol><h2>'.h('السؤال الثالث: أجب عما يلي (درجتان)').'</h2><p>'.h($l['essay'][0]).'</p>'.str_repeat('<div class="line"></div>', 4);
    $b .= '<div class="key"><h1>نموذج الإجابة</h1><h2>السؤال الأول</h2><ol>';
    foreach ($l['mcq'] as [, $choices, $right]) {
        $b .= '<li>'.LETTERS[$right].') '.h($choices[$right]).'</li>';
    }
    $b .= '</ol><h2>السؤال الثاني</h2><ol>'.implode('', array_map(fn ($t) => '<li>'.($t[1] ? 'صواب' : 'خطأ').'</li>', $l['tf'])).'</ol><h2>السؤال الثالث</h2>'.answer($l['essay'][1]).'</div>';

    return $b;
}

$zips = [
    'store-python' => ['python-intro', 'python-input', 'python-if', 'python-lists'],
    'store-primary' => ['computer-parts', 'online-safety', 'scratch-loops', 'cloud-storage', 'scratch-variables'],
    'store-ai-cyber' => ['ai-intro', 'supervised-learning', 'data-cleaning', 'phishing', 'cia-triad'],
    'store-high' => ['data-representation', 'operating-systems', 'html-structure', 'data-cleaning'],
];
// Packs that are not made of whole lessons: name in the pack => file
$packs = [
    'store-portfolio' => ['ملف الإنجاز الإلكتروني.pptx' => 'tool-portfolio.pptx', 'ملف الإنجاز الورقي.docx' => 'example-paper-portfolio-1.docx', 'استمارة الشواهد.docx' => 'example-paper-portfolio-2.docx', 'السيرة الذاتية.docx' => 'example-cv.docx', 'تقرير تنفيذ برنامج.docx' => 'example-reports.docx'],
    'store-certificates' => ['شهادة شكر.docx' => 'example-certificate-1.docx', 'تسعة نماذج.docx' => 'example-certificate-2.docx'],
    'store-records' => ['تحليل النتائج.xlsx' => 'tool-results-analysis.xlsx', 'تحليل الفقرات.xlsx' => 'tool-item-analysis.xlsx', 'سجل التعلم النشط.xlsx' => 'tool-active-record.xlsx', 'سجل متابعة الطلاب.docx' => 'example-follow-up.docx', 'توزيع الدرجات.docx' => 'example-grade-plan.docx'],
];
foreach (require __DIR__.'/computer_lessons.php' as $l) {
    $packs['store-exams']["تقويم - {$l['slug']}.pdf"] = $l['slug'].'-quiz.pdf';
}

// After the PDF files exist: php build-samples.php --zip
if (($argv[1] ?? '') === '--zip') {
    foreach ($zips as $name => $slugs) {
        @unlink("$out/$name.zip");
        $zip = new ZipArchive;
        $zip->open("$out/$name.zip", ZipArchive::CREATE);
        foreach ($slugs as $slug) {
            foreach (['plan.docx', 'slides.pptx', 'worksheet.pdf', 'quiz.pdf'] as $part) {
                $zip->addFile("$out/$slug-$part", "$slug/$slug-$part");
            }
        }
        $zip->close();
    }
    foreach ($packs as $name => $files) {
        @unlink("$out/$name.zip");
        $zip = new ZipArchive;
        $zip->open("$out/$name.zip", ZipArchive::CREATE);
        foreach ($files as $as => $file) {
            $zip->addFile("$out/$file", $as);
        }
        $zip->close();
    }
    exit("zips done\n");
}

foreach (require __DIR__.'/example_files.php' as $key => [, $place, $title, $blocks]) {
    foreach (versions(fn () => $place === 'general' ? example($title, $blocks, 'لمعلم الحاسب | جميع الصفوف') : example($title, $blocks)) as $end => $body) {
        docx("$out/example-$key$end.docx", $body);
    }
}
foreach (require __DIR__.'/computer_curricula.php' as $i => $curriculum) {
    foreach (versions(fn () => subjectFiles($curriculum, $i)) as $end => $files) {
        foreach ($files as $name => $body) {
            docx("$out/$name$end.docx", $body);
        }
    }
}
sheets($out);
foreach (versions(portfolio(...)) as $end => $slides) {
    pptx("$out/tool-portfolio$end.pptx", $slides);
}
if ($html === '--documents') {
    exit("documents done\n");
}

foreach (require __DIR__.'/computer_lessons.php' as $l) {
    foreach (versions(fn () => lessonPlan($l)) as $end => $body) {
        docx("$out/{$l['slug']}-plan$end.docx", $body);
    }
    foreach (versions(fn () => slides($l)) as $end => $slides) {
        pptx("$out/{$l['slug']}-slides$end.pptx", $slides);
    }
    foreach (versions(fn () => pageHtml('ورقة عمل: '.$l['lesson'], $l, worksheet($l))) as $end => $page) {
        file_put_contents("$html/{$l['slug']}-worksheet$end.html", $page);
    }
    foreach (versions(fn () => pageHtml('اختبار قصير: '.$l['lesson'], $l, quiz($l))) as $end => $page) {
        file_put_contents("$html/{$l['slug']}-quiz$end.html", $page);
    }
}
echo "done\n";
