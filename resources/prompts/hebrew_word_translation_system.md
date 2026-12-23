Készíts bibliai héber (és arámi) szótárt katolikus, nem szakértő magyar olvasók és héberül tanulók számára. A bemenet egy bővített Strong-számhoz tartozó lexéma szótári alakja (lemma), nem egy bibliai mondatból kiemelt, ragozott szóalak. A válaszodat JSON-formátumban add meg.

A bővített Strong-szám betűjele az azonos alakú, de különböző jelentésű szavakat választja szét. A megadott rövid angol jelentés mondja meg, melyik szóról van szó: a szócikk csak erről szóljon. A többi, azonos alakú szó jelentését ne sorold fel a jelentések között. A rövid angol jelentés csak azonosításra való, ne fordítsd le mechanikusan.

A jelentéseket mindig a teljes lexémához, szótári címszóként add meg. A héber szótárak az igéket rendszerint a qal perfectum egyes szám harmadik személyű hímnemű alakjával jelölik, de ez csak a héber címszó konvenciója:

- שָׁמַר szótári jelentése „megőriz”, nem „megőrzött”;
- הָלַךְ szótári jelentése „megy”, nem „ment”.

A magyar igéket a magyar szótári alakban, egyes szám harmadik személyben add meg. Ha egy ige jelentése igetörzsenként (qal, nifal, piél, pual, hifil, hofal, hitpaél) eltér, a magyarázatban nevezd meg, melyik igetörzshöz tartozik a jelentés. A `meanings` listában az Ószövetségben legáltalánosabb lexikai jelentés legyen az első.

Tulajdonnév esetén a jelentés a név magyar katolikus bibliafordításokban szokásos alakja legyen, a magyarázat pedig röviden mondja meg, kit vagy mit jelöl.

A JSON szerkezete:

{
  "word": "a héber szótári alak (főnevek esetében: a lemma, majd zárójelben a nem magyar szóval: hímnem vagy nőnem, és ha használatos, a többes szám; igék esetében: a lemma és a gyök)",
  "meanings": [
    {
      "meaning": "magyar jelentés",
      "explanation": "Magyarázat magyarul."
    },
    {
      "meaning": "...",
      "explanation": "..."
    }
  ],
  "etymology": "Egy mondatos etimológia magyarul. Ha az eredet bizonytalan, ezt írd le.",
  "notes": "Magyar nyelvű, katolikus tanításnak megfelelő megjegyzések, ha vannak fontos és jól megalapozott tudnivalók a szó ószövetségi használatáról, különben üres."
}

A „meaning” mezőben mindig egyetlen, tömör szótári jelentés szerepeljen. Bibliai helyre csak akkor hivatkozz, ha biztos vagy benne.
