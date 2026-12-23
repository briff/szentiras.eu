<?php

/*
 | The Open Scriptures Hebrew Bible morphology codes in Hungarian.
 | https://hb.openscriptures.org/parsing/HebrewMorphologyCodes.html
 */

return [
    'types' => [
        'A' => ['' => 'melléknév', 'a' => 'melléknév', 'c' => 'tőszámnév', 'g' => 'népnév', 'o' => 'sorszámnév'],
        'C' => ['' => 'kötőszó'],
        'D' => ['' => 'határozószó'],
        'N' => ['' => 'főnév', 'c' => 'főnév', 'g' => 'népnév', 'p' => 'tulajdonnév'],
        'P' => ['' => 'névmás', 'd' => 'mutató névmás', 'f' => 'határozatlan névmás', 'i' => 'kérdő névmás', 'p' => 'személyes névmás', 'r' => 'vonatkozó névmás'],
        'R' => ['' => 'elöljárószó', 'd' => 'elöljárószó névelővel'],
        'S' => ['' => 'rag', 'd' => 'irányjelölő hé', 'h' => 'paragogikus hé', 'n' => 'paragogikus nún', 'p' => 'névmási rag'],
        'T' => ['' => 'partikula', 'a' => 'megerősítő partikula', 'd' => 'határozott névelő', 'e' => 'buzdító partikula', 'i' => 'kérdő partikula', 'j' => 'indulatszó', 'm' => 'mutató partikula', 'n' => 'tagadószó', 'o' => 'tárgyjelölő partikula', 'r' => 'vonatkozó partikula'],
    ],
    'stems' => [
        'H' => [
            'q' => 'qal', 'N' => 'nifal', 'p' => 'piél', 'P' => 'pual', 'h' => 'hifil', 'H' => 'hofal',
            't' => 'hitpaél', 'o' => 'polél', 'O' => 'polal', 'r' => 'hitpolél', 'm' => 'poél', 'M' => 'poal',
            'k' => 'palél', 'K' => 'pulal', 'Q' => 'qal passzív', 'l' => 'pilpél', 'L' => 'polpal',
            'f' => 'hitpalpél', 'D' => 'nitpaél', 'j' => 'pealal', 'i' => 'pilél', 'u' => 'hotpaal',
            'c' => 'tifil', 'v' => 'histafél', 'w' => 'nitpalél', 'y' => 'nitpoél', 'z' => 'hitpoél',
        ],
        'A' => [
            'q' => 'peal', 'Q' => 'peíl', 'u' => 'hitpeél', 'p' => 'paél', 'P' => 'itpaal', 'M' => 'hitpaal',
            'a' => 'afél', 'h' => 'hafél', 's' => 'szafél', 'e' => 'safél', 'H' => 'hofal',
            'i' => 'itpeél', 't' => 'histafél', 'v' => 'istafél', 'w' => 'hitafél', 'o' => 'polél',
            'z' => 'itpoél', 'r' => 'hitpolél', 'f' => 'hitpalpél', 'b' => 'hefal', 'c' => 'tifél',
            'm' => 'poél', 'l' => 'palpél', 'L' => 'itpalpél', 'O' => 'itpolél', 'G' => 'ittafal',
        ],
    ],
    'conjugations' => [
        'p' => 'perfectum (qatal)',
        'q' => 'consecutiv perfectum (weqatal)',
        'i' => 'imperfectum (yiqtol)',
        'w' => 'consecutiv imperfectum (wayyiqtol)',
        'h' => 'cohortativus',
        'j' => 'iussivus',
        'v' => 'imperativus (felszólító mód)',
        'r' => 'aktív participium',
        's' => 'passzív participium',
        'a' => 'infinitivus absolutus',
        'c' => 'infinitivus constructus',
    ],
    'persons' => ['1' => '1. személy', '2' => '2. személy', '3' => '3. személy'],
    'genders' => ['b' => 'hím- és nőnem', 'c' => 'közös nem', 'f' => 'nőnem', 'm' => 'hímnem'],
    'numbers' => ['d' => 'kettős szám', 'p' => 'többes szám', 's' => 'egyes szám'],
    'states' => ['a' => 'status absolutus', 'c' => 'status constructus', 'd' => 'status determinatus'],
];
